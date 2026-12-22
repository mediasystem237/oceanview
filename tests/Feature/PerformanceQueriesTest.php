<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\HotelSetting;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The SQL shortcuts used by the lists must give exactly what the PHP model computes. */
class PerformanceQueriesTest extends TestCase
{
    use RefreshDatabase;

    /** One booking per payment bucket, plus extras and a refund. */
    private function seedAllBuckets(): void
    {
        $make = fn (array $attrs = []) => BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->create($attrs + ['total_amount' => 50000, 'discount_amount' => 0]);

        $make();                                                                                 // unpaid
        $partial = $make();
        Payment::factory()->create(['booking_request_id' => $partial->id, 'amount' => 20000]);   // partial
        $paid = $make();
        Payment::factory()->create(['booking_request_id' => $paid->id, 'amount' => 50000]);      // paid
        $over = $make();
        Payment::factory()->create(['booking_request_id' => $over->id, 'amount' => 60000]);      // overpaid
        $refunded = $make();
        Payment::factory()->create(['booking_request_id' => $refunded->id, 'amount' => 50000]);
        Payment::factory()->create(['booking_request_id' => $refunded->id, 'amount' => 30000, 'type' => Payment::TYPE_REFUND]); // partial after refund
        $make(['total_amount' => null]);                                                         // not priced
        $discounted = $make(['discount_amount' => 10000]);
        Payment::factory()->create(['booking_request_id' => $discounted->id, 'amount' => 40000]); // paid after discount
        $withExtras = $make();
        Payment::factory()->create(['booking_request_id' => $withExtras->id, 'amount' => 50000]);
        $withExtras->charges()->create(['category' => array_key_first(config('reservations.charge_categories')), 'description' => 'Boissons', 'quantity' => 2, 'unit_price' => 5000, 'charged_on' => today()->toDateString()]); // 10000 still due
    }

    public function test_sql_payment_status_matches_the_php_status(): void
    {
        $this->seedAllBuckets();

        foreach (['not_priced', 'unpaid', 'partial', 'overpaid', 'paid'] as $status) {
            $expected = BookingRequest::with('payments')->get()
                ->filter(fn (BookingRequest $b) => $b->paymentStatus() === $status)
                ->pluck('id')->sort()->values()->all();
            $actual = BookingRequest::wherePaymentStatus($status)->pluck('id')->sort()->values()->all();

            $this->assertSame($expected, $actual, "Bucket {$status} differs between SQL and PHP.");
        }
    }

    public function test_sql_outstanding_summary_matches_the_php_balance(): void
    {
        $this->seedAllBuckets();

        $php = BookingRequest::with('payments')
            ->whereIn('status', [BookingRequest::STATUS_CONFIRMED, BookingRequest::STATUS_CHECKED_IN, BookingRequest::STATUS_CHECKED_OUT])
            ->get()
            ->filter(fn (BookingRequest $b) => ($b->balance() ?? 0) > 0);

        $sql = BookingRequest::outstandingSummary();

        $this->assertSame($php->count(), $sql['count']);
        $this->assertEqualsWithDelta($php->sum(fn ($b) => $b->balance()), $sql['total'], 0.01);
    }

    public function test_admin_list_paginates_in_sql_and_filters_by_payment(): void
    {
        BookingRequest::factory()->count(30)->create();
        $user = User::factory()->create();

        $page = $this->actingAs($user)->get(route('admin.booking-requests.index'));
        $page->assertOk();
        $this->assertCount(25, $page->viewData('bookingRequests')->items());
        $this->assertSame(30, $page->viewData('bookingRequests')->total());

        $this->actingAs($user)->get(route('admin.booking-requests.index', ['payment' => 'paid']))
            ->assertOk()
            ->assertViewHas('bookingRequests', fn ($p) => $p->total() === 0);
    }

    public function test_hotel_settings_are_read_once_and_refreshed_on_save(): void
    {
        HotelSetting::current();
        DB::flushQueryLog();
        DB::enableQueryLog();

        HotelSetting::cached();
        HotelSetting::cached();
        HotelSetting::cached();

        $this->assertCount(1, DB::getQueryLog(), 'Three reads, one query.');

        HotelSetting::cached()->update(['deposit_percentage' => 55]);
        $this->assertSame(55, (int) HotelSetting::cached()->deposit_percentage, 'A save drops the memoised row.');
    }
}
