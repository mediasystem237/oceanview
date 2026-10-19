<?php

namespace Tests\Feature;

use App\Mail\BookingReceivedMail;
use App\Mail\BookingStatusMail;
use App\Mail\GuestCancelledMail;
use App\Mail\NewBookingRequestMail;
use App\Models\BookingRequest;
use App\Models\HotelSetting;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GuestBookingTest extends TestCase
{
    use RefreshDatabase;

    private function submitRequest(array $overrides = [])
    {
        $unit = Unit::factory()->create(['capacity' => 2]);

        return $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2,
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
            ...$overrides,
        ]);
    }

    public function test_guest_receives_an_acknowledgement_with_a_link_to_the_booking(): void
    {
        Mail::fake();

        $this->submitRequest()
            ->assertRedirect(route('booking-requests.thank-you'))
            ->assertSessionHas('bookingUrl');

        Mail::assertSent(NewBookingRequestMail::class);
        Mail::assertSent(BookingReceivedMail::class, fn ($mail) => $mail->hasTo('jean@example.com'));
    }

    public function test_acknowledgement_is_sent_in_the_language_the_guest_booked_in(): void
    {
        Mail::fake();

        $this->withSession(['locale' => 'en'])->submitRequest();

        $booking = BookingRequest::firstOrFail();
        $this->assertSame('en', $booking->locale);

        $html = (new BookingReceivedMail($booking))->render();
        $this->assertStringContainsString('We have received your request', $html);
        $this->assertStringContainsString($booking->reference, $html);
        $this->assertStringContainsString('/ma-reservation/'.$booking->reference, $html);
    }

    public function test_a_mail_failure_does_not_lose_the_booking(): void
    {
        config(['mail.default' => 'failing-test']);
        config(['mail.mailers.failing-test' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);

        $this->submitRequest()->assertRedirect(route('booking-requests.thank-you'));

        $this->assertDatabaseCount('booking_requests', 1);
    }

    public function test_thank_you_page_links_to_the_booking(): void
    {
        $booking = BookingRequest::factory()->create();

        $this->withSession(['bookingReference' => $booking->reference, 'bookingUrl' => $booking->guestUrl()])
            ->get(route('booking-requests.thank-you'))
            ->assertOk()
            ->assertSee('Suivre ma réservation');
    }

    public function test_lookup_with_reference_and_email_redirects_to_the_signed_page(): void
    {
        $booking = BookingRequest::factory()->create(['email' => 'Marie@Example.com']);

        $this->get(route('guest.lookup'))->assertOk();

        $response = $this->post(route('guest.lookup.submit'), [
            'reference' => strtolower($booking->reference),
            'email' => 'marie@example.com',
        ]);

        $response->assertRedirect();
        $this->assertStringContainsString('signature=', $response->headers->get('Location'));
        $this->get($response->headers->get('Location'))->assertOk()->assertSee($booking->reference);
    }

    public function test_lookup_with_wrong_email_fails(): void
    {
        $booking = BookingRequest::factory()->create(['email' => 'marie@example.com']);

        $this->from(route('guest.lookup'))
            ->post(route('guest.lookup.submit'), ['reference' => $booking->reference, 'email' => 'autre@example.com'])
            ->assertRedirect(route('guest.lookup'))
            ->assertSessionHasErrors('reference');
    }

    public function test_booking_page_requires_a_valid_signature(): void
    {
        $booking = BookingRequest::factory()->create();

        $this->get('/ma-reservation/'.$booking->reference)->assertForbidden();
        $this->get($booking->guestUrl().'x')->assertForbidden();
        $this->get($booking->guestUrl())->assertOk()->assertSee($booking->name);
    }

    public function test_payment_instructions_show_on_a_confirmed_booking_with_a_balance(): void
    {
        HotelSetting::current()->update(['payment_instructions' => '<p>Orange Money 699 00 00 00</p>']);

        $pending = BookingRequest::factory()->stay(5, 7)->create();
        $confirmed = BookingRequest::factory()->stay(5, 7)->status(BookingRequest::STATUS_CONFIRMED)->create();

        $this->get($pending->guestUrl())->assertOk()->assertDontSee('Orange Money 699');
        $this->get($confirmed->guestUrl())->assertOk()->assertSee('Orange Money 699', false);
    }

    public function test_guest_can_cancel_an_upcoming_booking(): void
    {
        Mail::fake();
        $booking = BookingRequest::factory()->stay(5, 7)->status(BookingRequest::STATUS_CONFIRMED)->create();
        $cancelUrl = URL::signedRoute('guest.booking.cancel', ['reference' => $booking->reference]);

        $this->get($booking->guestUrl())->assertSee('Annuler ma réservation');

        $this->post($cancelUrl, ['reason' => 'Vol annulé'])->assertSessionHasErrors('confirm');
        $this->assertSame(BookingRequest::STATUS_CONFIRMED, $booking->fresh()->status);

        $this->post($cancelUrl, ['confirm' => '1', 'reason' => 'Vol annulé'])->assertRedirect();

        $booking->refresh();
        $this->assertSame(BookingRequest::STATUS_CANCELLED, $booking->status);
        $this->assertSame('guest', $booking->cancelled_by);
        $this->assertStringContainsString('Vol annulé', $booking->cancellation_reason);
        Mail::assertSent(GuestCancelledMail::class);
        Mail::assertSent(BookingStatusMail::class, fn ($mail) => $mail->hasTo($booking->email));
    }

    public function test_guest_cannot_cancel_once_the_stay_has_started(): void
    {
        $booking = BookingRequest::factory()->stay(0, 3)->status(BookingRequest::STATUS_CHECKED_IN)->create();

        $this->get($booking->guestUrl())->assertOk()->assertDontSee('Confirmer l\'annulation');

        $this->post(URL::signedRoute('guest.booking.cancel', ['reference' => $booking->reference]), ['confirm' => '1'])
            ->assertSessionHas('error');
        $this->assertSame(BookingRequest::STATUS_CHECKED_IN, $booking->fresh()->status);
    }

    public function test_cancel_route_requires_a_signature(): void
    {
        $booking = BookingRequest::factory()->stay(5, 7)->create();

        $this->post('/ma-reservation/'.$booking->reference.'/annuler', ['confirm' => '1'])->assertForbidden();
        $this->assertSame(BookingRequest::STATUS_PENDING, $booking->fresh()->status);
    }

    public function test_guest_emails_render(): void
    {
        $booking = BookingRequest::factory()->create();

        $this->assertStringContainsString($booking->reference, (new BookingReceivedMail($booking))->render());
        $this->assertStringContainsString($booking->reference, (new GuestCancelledMail($booking))->render());
    }
}
