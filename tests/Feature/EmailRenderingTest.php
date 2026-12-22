<?php

namespace Tests\Feature;

use App\Mail\BookingStatusMail;
use App\Mail\ContactMessageMail;
use App\Mail\NewBookingRequestMail;
use App\Mail\UserInvitationMail;
use App\Models\BookingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Renders every email for real. Mail::fake() never renders templates, which once
 * hid a crash (markdown components rendered as a plain view) on every booking.
 */
class EmailRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_booking_request_email_renders(): void
    {
        $booking = BookingRequest::factory()->create(['name' => 'Jean Dupont']);

        $html = (new NewBookingRequestMail($booking))->render();

        $this->assertStringContainsString('Jean Dupont', $html);
        $this->assertStringContainsString($booking->reference ?? '', $html);
    }

    public function test_status_emails_render_for_every_notified_status(): void
    {
        foreach (['confirmed', 'refused', 'cancelled'] as $status) {
            $booking = BookingRequest::factory()->create(['status' => $status, 'cancellation_reason' => 'Voyage reporté']);

            $html = (new BookingStatusMail($booking))->render();

            $this->assertStringContainsString($booking->reference, $html, "Status {$status}");
        }
    }

    public function test_contact_and_invitation_emails_render(): void
    {
        $this->assertStringContainsString('Bonjour', (new ContactMessageMail('Marie', 'marie@example.com', 'Bonjour'))->render());

        $invited = User::factory()->staff()->pendingInvitation()->create();
        $this->assertStringContainsString('/invitations/'.$invited->invitation_token, (new UserInvitationMail($invited))->render());
    }

    public function test_real_website_request_sends_without_crashing(): void
    {
        config(['mail.default' => 'array']);
        $booking = BookingRequest::factory()->make();

        $this->post(route('booking-requests.store'), [
            'unit_id' => $booking->unit_id,
            'check_in' => now()->addDays(20)->toDateString(),
            'check_out' => now()->addDays(22)->toDateString(),
            'guests' => 1,
            'name' => 'Client Réel',
            'email' => 'client@example.com',
            'phone' => '237655000000',
        ])->assertRedirect(route('booking-requests.thank-you'));
    }

    public function test_emails_use_the_ocean_palette_of_the_logo(): void
    {
        $booking = BookingRequest::factory()->create();

        $html = (new NewBookingRequestMail($booking))->render();

        $this->assertStringContainsString('#1a66e8', $html, 'Action button in azure.');
        $this->assertStringContainsString('#0a2ea8', $html, 'Links in the logo dark blue.');
        $this->assertStringNotContainsString('#18181b', $html, 'No leftover of the default black theme.');
    }
}
