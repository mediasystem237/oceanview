<?php

namespace Tests\Feature;

use App\Mail\NewBookingRequestMail;
use App\Models\BookingRequest;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\User;
use App\Support\GuestIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_numbers_are_normalized(): void
    {
        foreach (['+237 6 55 00 00 00', '00237655000000', '655 00 00 00', '237-655-000-000'] as $raw) {
            $this->assertSame('237655000000', GuestIdentity::phone($raw), $raw);
        }
        $this->assertNull(GuestIdentity::phone('abc'));
        $this->assertSame('jean@example.com', GuestIdentity::email('  Jean@Example.COM '));
    }

    public function test_reservations_with_the_same_phone_share_one_guest_file(): void
    {
        $first = BookingRequest::factory()->create(['phone' => '+237 655 00 00 00', 'email' => 'a@example.com', 'name' => 'Jean M.']);
        $second = BookingRequest::factory()->create(['phone' => '655000000', 'email' => '', 'name' => 'Jean Mbarga', 'source' => 'phone']);

        $this->assertNotNull($first->guest_id);
        $this->assertSame($first->guest_id, $second->guest_id);
        $this->assertSame(1, Guest::count());
        $this->assertSame('Jean Mbarga', $first->guest->fresh()->name, 'Latest staff-entered details win (a public request never overwrites, see IntegrityTest).');
        $this->assertSame('a@example.com', $first->guest->fresh()->email, 'A missing email does not erase the known one.');
    }

    public function test_falls_back_to_email_when_the_phone_differs(): void
    {
        $first = BookingRequest::factory()->create(['phone' => '237655000001', 'email' => 'Awa@Example.com']);
        $second = BookingRequest::factory()->create(['phone' => '237699999999', 'email' => 'awa@example.com']);

        $this->assertSame($first->guest_id, $second->guest_id);
    }

    public function test_different_people_get_different_files(): void
    {
        $a = BookingRequest::factory()->create(['phone' => '237655000001', 'email' => 'a@example.com']);
        $b = BookingRequest::factory()->create(['phone' => '237655000002', 'email' => 'b@example.com']);

        $this->assertNotSame($a->guest_id, $b->guest_id);
    }

    public function test_identity_captured_at_check_in_reaches_the_guest_file(): void
    {
        $booking = BookingRequest::factory()->create();
        $booking->update(['guest_nationality' => 'Camerounaise', 'guest_id_type' => 'cni', 'guest_id_number' => '123456']);

        $this->assertSame('123456', $booking->guest->fresh()->id_number);
    }

    public function test_stats_loyalty_and_risk(): void
    {
        $guest = Guest::factory()->create(['phone' => '237655000000']);
        $make = fn (string $status, int $from, int $to) => BookingRequest::factory()->stay($from, $to)->create([
            'phone' => '237655000000', 'status' => $status, 'total_amount' => 30000 * ($to - $from),
        ]);

        $stay1 = $make('checked_out', -30, -27);
        $make('checked_out', -10, -8);
        $make('no_show', -5, -4);
        $make('cancelled', 10, 12)->update(['cancelled_by' => 'guest']);
        Payment::factory()->create(['booking_request_id' => $stay1->id, 'amount' => 90000]);

        $guest->refresh();
        $this->assertSame(2, $guest->stayCount());
        $this->assertSame(5, $guest->nightCount());
        $this->assertSame(90000.0, $guest->totalSpent());
        $this->assertSame(1, $guest->noShowCount());
        $this->assertSame(1, $guest->guestCancellationCount());
        $this->assertTrue($guest->isLoyal());
        $this->assertTrue($guest->isAtRisk());
    }

    public function test_staff_can_browse_and_search_guests(): void
    {
        BookingRequest::factory()->create(['name' => 'Awa Ngono', 'phone' => '237677112233']);
        BookingRequest::factory()->create(['name' => 'Paul Biya', 'phone' => '237699000000']);
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.guests.index'))->assertOk()->assertSee('Awa Ngono')->assertSee('Paul Biya');
        $this->actingAs($staff)->get(route('admin.guests.index', ['q' => '677 11 22 33']))->assertOk()->assertSee('Awa Ngono')->assertDontSee('Paul Biya');

        $guest = Guest::where('name', 'Awa Ngono')->first();
        $this->actingAs($staff)->get(route('admin.guests.show', $guest))->assertOk()->assertSee($guest->bookingRequests->first()->reference);
    }

    public function test_staff_edits_notes_but_only_the_manager_flags(): void
    {
        $guest = BookingRequest::factory()->create()->guest;
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->patch(route('admin.guests.update', $guest), ['notes' => '<p>Préfère la vue mer</p><script>x</script>', 'flag' => 'blacklist', 'flag_reason' => 'x']);
        $guest->refresh();
        $this->assertSame('<p>Préfère la vue mer</p>', $guest->notes);
        $this->assertNull($guest->flag, 'Staff cannot flag a guest.');

        $manager = User::factory()->create();
        $this->actingAs($manager)->patch(route('admin.guests.update', $guest), ['flag' => 'blacklist'])->assertSessionHasErrors('flag_reason');
        $this->actingAs($manager)->patch(route('admin.guests.update', $guest), ['flag' => 'blacklist', 'flag_reason' => 'Dégâts non réglés']);
        $this->assertSame('blacklist', $guest->fresh()->flag);
        $this->assertSame('<p>Préfère la vue mer</p>', $guest->fresh()->notes, 'Flagging keeps the notes.');

        $this->actingAs($manager)->patch(route('admin.guests.update', $guest), ['flag' => '']);
        $this->assertNull($guest->fresh()->flag_reason);
    }

    public function test_flagged_guest_is_highlighted_on_reservations_and_in_the_alert_email(): void
    {
        $old = BookingRequest::factory()->create(['phone' => '237655000000']);
        $old->guest->update(['flag' => 'blacklist', 'flag_reason' => 'Dégâts non réglés']);
        $new = BookingRequest::factory()->create(['phone' => '237655000000']);

        $manager = User::factory()->create();
        $this->actingAs($manager)->get(route('admin.booking-requests.show', $new))->assertOk()->assertSee('Client signalé')->assertSee('Liste noire');
        $this->actingAs($manager)->get(route('admin.booking-requests.index'))->assertOk()->assertSee('Liste noire');

        $this->assertStringContainsString('Attention, client signalé', (new NewBookingRequestMail($new->fresh()))->render());
    }

    public function test_guest_pages_require_login(): void
    {
        $this->get(route('admin.guests.index'))->assertRedirect(route('login'));
    }
}
