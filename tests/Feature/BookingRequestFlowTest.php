<?php

namespace Tests\Feature;

use App\Mail\BookingStatusMail;
use App\Mail\NewBookingRequestMail;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookingRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_submit_a_booking_request(): void
    {
        Mail::fake();

        $unit = Unit::factory()->create(['capacity' => 2]);

        $response = $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(8)->toDateString(),
            'guests' => 2,
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
            'message' => 'Arrivée tardive possible ?',
        ]);

        $response->assertRedirect(route('booking-requests.thank-you'));

        $this->assertDatabaseHas('booking_requests', [
            'unit_id' => $unit->id,
            'email' => 'jean@example.com',
            'status' => BookingRequest::STATUS_PENDING,
        ]);

        Mail::assertSent(NewBookingRequestMail::class);
    }

    public function test_honeypot_field_blocks_spam_submissions(): void
    {
        $unit = Unit::factory()->create();

        $response = $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(8)->toDateString(),
            'guests' => 1,
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'phone' => '237600000000',
            'website' => 'http://spam.example.com',
        ]);

        $response->assertSessionHasErrors('website');
        $this->assertDatabaseCount('booking_requests', 0);
    }

    public function test_guests_cannot_exceed_unit_capacity(): void
    {
        $unit = Unit::factory()->create(['capacity' => 2]);

        $response = $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(5)->toDateString(),
            'check_out' => now()->addDays(8)->toDateString(),
            'guests' => 5,
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
        ]);

        $response->assertSessionHasErrors('guests');
    }

    public function test_cannot_request_already_confirmed_dates(): void
    {
        $unit = Unit::factory()->create(['capacity' => 2]);

        BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(5),
            'check_out' => now()->addDays(8),
            'status' => BookingRequest::STATUS_CONFIRMED,
        ]);

        $response = $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(6)->toDateString(),
            'check_out' => now()->addDays(7)->toDateString(),
            'guests' => 1,
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
        ]);

        $response->assertSessionHasErrors('check_in');
    }

    public function test_admin_can_confirm_a_pending_request(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $bookingRequest = BookingRequest::factory()->create();

        $response = $this->actingAs($admin)->patch(
            route('admin.booking-requests.update', $bookingRequest),
            ['status' => BookingRequest::STATUS_CONFIRMED]
        );

        $response->assertRedirect();
        $this->assertSame(BookingRequest::STATUS_CONFIRMED, $bookingRequest->fresh()->status);
        Mail::assertSent(BookingStatusMail::class);
    }

    public function test_admin_cannot_confirm_a_request_that_conflicts_with_an_existing_confirmed_booking(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $unit = Unit::factory()->create();

        BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(5),
            'check_out' => now()->addDays(8),
            'status' => BookingRequest::STATUS_CONFIRMED,
        ]);

        $conflicting = BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(6),
            'check_out' => now()->addDays(7),
            'status' => BookingRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)->patch(
            route('admin.booking-requests.update', $conflicting),
            ['status' => BookingRequest::STATUS_CONFIRMED]
        );

        $response->assertSessionHas('error');
        $this->assertSame(BookingRequest::STATUS_PENDING, $conflicting->fresh()->status);
        Mail::assertNotSent(BookingStatusMail::class);
    }

    public function test_guest_cannot_access_admin_booking_requests(): void
    {
        $this->get(route('admin.booking-requests.index'))->assertRedirect(route('login'));
    }
}
