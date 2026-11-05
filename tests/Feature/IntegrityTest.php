<?php

namespace Tests\Feature;

use App\Exceptions\ReservationException;
use App\Models\BookingRequest;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** Double bookings, guest-file protection, money bounds, Excel formulas and the hotel timezone. */
class IntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_runs_on_cameroon_time(): void
    {
        $this->assertSame('Africa/Douala', config('app.timezone'));
    }

    public function test_back_to_back_stays_are_both_allowed_at_sql_level(): void
    {
        $unit = Unit::factory()->create();
        BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->create([
            'unit_id' => $unit->id,
            'check_in' => '2027-03-10',
            'check_out' => '2027-03-13',
        ]);

        $this->assertTrue($unit->isAvailable('2027-03-13', '2027-03-15'), 'Arrival on the departure day is allowed.');
        $this->assertTrue($unit->isAvailable('2027-03-07', '2027-03-10'), 'Departure on the arrival day is allowed.');
        $this->assertFalse($unit->isAvailable('2027-03-12', '2027-03-14'));
        $this->assertFalse($unit->isAvailable('2027-03-09', '2027-03-11'));
    }

    public function test_confirming_twice_is_refused_and_logged_once(): void
    {
        Mail::fake();
        $service = app(ReservationService::class);
        $booking = BookingRequest::factory()->stay(5, 7)->create();

        $service->transition($booking, BookingRequest::STATUS_CONFIRMED, null);

        // A second click works on a stale copy of the same booking.
        $stale = BookingRequest::find($booking->id);
        $stale->status = BookingRequest::STATUS_PENDING;

        try {
            $service->transition($stale, BookingRequest::STATUS_CONFIRMED, null);
            $this->fail('The second confirmation should be refused.');
        } catch (ReservationException) {
            // expected
        }

        $this->assertSame(1, $booking->statusChanges()->count(), 'One confirmation logged, not two.');
        Mail::assertSentCount(1);
    }

    public function test_two_pending_requests_cannot_both_be_confirmed(): void
    {
        Mail::fake();
        $unit = Unit::factory()->create();
        $first = BookingRequest::factory()->create(['unit_id' => $unit->id, 'check_in' => '2027-04-01', 'check_out' => '2027-04-04']);
        $second = BookingRequest::factory()->create(['unit_id' => $unit->id, 'check_in' => '2027-04-02', 'check_out' => '2027-04-05']);
        $service = app(ReservationService::class);

        $service->transition($first, BookingRequest::STATUS_CONFIRMED, null);

        $this->expectException(ReservationException::class);
        $service->transition($second, BookingRequest::STATUS_CONFIRMED, null);
    }

    public function test_public_request_never_overwrites_an_existing_guest_file(): void
    {
        Mail::fake();
        $unit = Unit::factory()->create(['capacity' => 2]);
        BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'name' => 'Client Fiable',
            'email' => 'fiable@example.com',
            'phone' => '237655111222',
            'guest_nationality' => 'Camerounaise',
            'guest_id_type' => 'cni',
            'guest_id_number' => 'CNI-777',
            'source' => 'phone',
        ]);
        $guest = Guest::first();

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'guests' => 1,
            'name' => 'Imposteur',
            'email' => 'imposteur@example.com',
            'phone' => '237655111222',
        ])->assertRedirect(route('booking-requests.thank-you'));

        $this->assertSame(1, Guest::count());
        $guest->refresh();
        $this->assertSame('Client Fiable', $guest->name);
        $this->assertSame('fiable@example.com', $guest->email);
        $this->assertSame('CNI-777', $guest->id_number);
        $this->assertSame(2, $guest->bookingRequests()->count(), 'The request is still attached to the file.');
    }

    public function test_staff_edit_still_updates_the_guest_file(): void
    {
        $booking = BookingRequest::factory()->create(['name' => 'Ancien Nom', 'phone' => '237655999888']);

        $booking->update(['name' => 'Nouveau Nom']);

        $this->assertSame('Nouveau Nom', Guest::find($booking->guest_id)->name);
    }

    public function test_text_starting_with_equals_is_exported_as_plain_text(): void
    {
        $manager = User::factory()->create();
        $booking = BookingRequest::factory()->create([
            'status' => 'cancelled',
            'name' => '=HYPERLINK("http://evil.example","clic")',
            'check_in' => '2026-06-03',
            'check_out' => '2026-06-06',
            'cancelled_at' => '2026-06-02 10:00:00',
            'cancellation_reason' => '+cmd|calc',
            'cancelled_by' => 'guest',
        ]);

        $response = $this->actingAs($manager)->get(route('admin.reports.export', ['annulations', 'xlsx', 'du' => '2026-06-01', 'au' => '2026-06-30']));
        $response->assertOk();
        $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());

        $found = false;
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                foreach ($row->getCellIterator() as $cell) {
                    if ($cell->getValue() === $booking->name) {
                        $found = true;
                        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType(), 'Must not be a formula.');
                    }
                }
            }
        }
        $this->assertTrue($found, 'The name appears in the cancellation report.');
    }

    public function test_payment_amounts_are_bounded(): void
    {
        $staff = User::factory()->staff()->create();
        $booking = BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->create();
        $base = ['type' => 'payment', 'method' => array_key_first(config('reservations.payment_methods')), 'paid_at' => now()->toDateString()];

        $this->actingAs($staff)->post(route('admin.payments.store', $booking), $base + ['amount' => 5_000_000_000])->assertSessionHasErrors('amount');
        $this->actingAs($staff)->post(route('admin.payments.store', $booking), $base + ['amount' => '100.123'])->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::count());

        $this->actingAs($staff)->post(route('admin.payments.store', $booking), $base + ['amount' => 25000])->assertSessionHasNoErrors();
        $this->assertSame(1, Payment::count());
    }

    public function test_refund_cannot_exceed_what_was_paid(): void
    {
        $manager = User::factory()->create();
        $booking = BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->create();
        Payment::factory()->create(['booking_request_id' => $booking->id, 'amount' => 10000]);
        $base = ['type' => 'refund', 'method' => array_key_first(config('reservations.payment_methods')), 'paid_at' => now()->toDateString()];

        $this->actingAs($manager)->post(route('admin.payments.store', $booking), $base + ['amount' => 10001])->assertSessionHas('error');
        $this->assertSame(1, Payment::count());

        $this->actingAs($manager)->post(route('admin.payments.store', $booking), $base + ['amount' => 10000])->assertSessionMissing('error');
        $this->assertSame(2, Payment::count());
    }
}
