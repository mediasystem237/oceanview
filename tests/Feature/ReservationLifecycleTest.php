<?php

namespace Tests\Feature;

use App\Mail\BookingStatusMail;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReservationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function transition(User $user, BookingRequest $booking, string $status, array $extra = [])
    {
        return $this->actingAs($user)->patch(route('admin.booking-requests.update', $booking), ['status' => $status] + $extra);
    }

    public function test_website_request_gets_reference_price_snapshot_deposit_and_history(): void
    {
        Mail::fake();
        $unit = Unit::factory()->create(['price_per_night' => 25000, 'capacity' => 2]);

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(6)->toDateString(),
            'guests' => 2,
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
        ])->assertRedirect(route('booking-requests.thank-you'));

        $booking = BookingRequest::first();
        $this->assertMatchesRegularExpression('/^OV-\d{4}-0001$/', $booking->reference);
        $this->assertSame(75000.0, (float) $booking->total_amount);
        $this->assertSame(22500.0, (float) $booking->deposit_amount);
        $this->assertSame('website', $booking->source);
        $this->assertSame('unpaid', $booking->paymentStatus());
        $this->assertCount(1, $booking->statusChanges);
    }

    public function test_full_stay_workflow_confirm_check_in_check_out(): void
    {
        Mail::fake();
        $staff = User::factory()->staff()->create();
        $booking = BookingRequest::factory()->stay(0, 2)->create();

        $this->transition($staff, $booking, 'confirmed')->assertSessionHasNoErrors()->assertSessionMissing('error');
        Mail::assertSent(BookingStatusMail::class);

        $this->transition($staff, $booking, 'checked_in', [
            'guest_nationality' => 'Camerounaise',
            'guest_id_type' => 'cni',
            'guest_id_number' => '123456789',
        ])->assertSessionMissing('error');

        $booking->refresh();
        $this->assertSame('checked_in', $booking->status);
        $this->assertNotNull($booking->checked_in_at);
        $this->assertSame('123456789', $booking->guest_id_number);

        $this->transition($staff, $booking, 'checked_out')->assertSessionMissing('error');
        $this->assertSame('checked_out', $booking->fresh()->status);
        $this->assertCount(3, $booking->statusChanges()->get());
    }

    public function test_invalid_transition_is_refused(): void
    {
        $booking = BookingRequest::factory()->status('pending')->create();

        $this->transition(User::factory()->create(), $booking, 'checked_out')->assertSessionHas('error');
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_cannot_check_in_before_arrival_date(): void
    {
        $booking = BookingRequest::factory()->stay(3, 5)->status('confirmed')->create();

        $this->transition(User::factory()->create(), $booking, 'checked_in')->assertSessionHas('error');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_no_show_only_from_arrival_day_and_frees_the_calendar(): void
    {
        $user = User::factory()->create();
        $future = BookingRequest::factory()->stay(3, 5)->status('confirmed')->create();
        $this->transition($user, $future, 'no_show')->assertSessionHas('error');

        $today = BookingRequest::factory()->stay(0, 3)->status('confirmed')->create();
        $this->assertFalse($today->unit->isAvailable(now()->toDateString(), now()->addDays(2)->toDateString()));

        $this->transition($user, $today, 'no_show')->assertSessionMissing('error');
        $this->assertSame('no_show', $today->fresh()->status);
        $this->assertNotNull($today->fresh()->no_show_at);
        $this->assertTrue($today->unit->isAvailable(now()->toDateString(), now()->addDays(2)->toDateString()));
    }

    public function test_cancellation_requires_reason_and_notifies_guest(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $booking = BookingRequest::factory()->stay(5, 7)->status('confirmed')->create();

        $this->transition($user, $booking, 'cancelled')->assertSessionHas('error');
        Mail::assertNothingSent();

        $this->transition($user, $booking, 'cancelled', ['cancelled_by' => 'guest', 'cancellation_reason' => 'Voyage reporté'])
            ->assertSessionMissing('error');

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('Voyage reporté', $booking->cancellation_reason);
        $this->assertSame('guest', $booking->cancelled_by);
        Mail::assertSent(BookingStatusMail::class);
    }

    public function test_early_check_out_frees_remaining_nights(): void
    {
        $user = User::factory()->create();
        $booking = BookingRequest::factory()->stay(-2, 3)->status('checked_in')->create();

        $this->transition($user, $booking, 'checked_out')->assertSessionMissing('error');

        $booking->refresh();
        $this->assertSame(now()->toDateString(), $booking->check_out->toDateString());
        $this->assertStringContainsString('Départ anticipé', $booking->statusChanges()->first()->note);
    }

    public function test_staff_can_create_a_walk_in_reservation_with_computed_price(): void
    {
        $staff = User::factory()->staff()->create();
        $unit = Unit::factory()->create(['price_per_night' => 18000]);

        $response = $this->actingAs($staff)->post(route('admin.booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'guests' => 1,
            'name' => 'Client de passage',
            'phone' => '237690000000',
            'source' => 'walk_in',
            'status' => 'confirmed',
            'total_amount' => 1,
            'discount_amount' => 5000,
        ]);

        $booking = BookingRequest::first();
        $response->assertRedirect(route('admin.booking-requests.show', $booking));
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame(36000.0, (float) $booking->total_amount, 'Staff cannot override the price.');
        $this->assertSame(0.0, (float) $booking->discount_amount, 'Staff cannot grant discounts.');
        $this->assertSame($staff->id, $booking->created_by);
    }

    public function test_manager_can_set_price_and_discount(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 18000]);

        $this->actingAs(User::factory()->create())->post(route('admin.booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'guests' => 1,
            'name' => 'Client fidèle',
            'phone' => '237690000000',
            'source' => 'phone',
            'status' => 'confirmed',
            'total_amount' => 40000,
            'discount_amount' => 5000,
        ]);

        $booking = BookingRequest::first();
        $this->assertSame(35000.0, $booking->amountDue());
    }

    public function test_confirmed_creation_refuses_unavailable_dates(): void
    {
        $existing = BookingRequest::factory()->stay(1, 4)->status('confirmed')->create();

        $this->actingAs(User::factory()->create())->post(route('admin.booking-requests.store'), [
            'unit_id' => $existing->unit_id,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'guests' => 1,
            'name' => 'Doublon',
            'phone' => '237690000000',
            'source' => 'phone',
            'status' => 'confirmed',
        ])->assertSessionHas('error');

        $this->assertSame(1, BookingRequest::count());
    }

    public function test_editing_dates_checks_availability(): void
    {
        $user = User::factory()->create();
        $first = BookingRequest::factory()->stay(1, 3)->status('confirmed')->create();
        $second = BookingRequest::factory()->stay(5, 7)->status('confirmed')->create(['unit_id' => $first->unit_id]);

        $payload = [
            'unit_id' => $second->unit_id,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(6)->toDateString(),
            'guests' => 1,
            'name' => $second->name,
            'phone' => $second->phone,
            'source' => $second->source,
        ];

        $this->actingAs($user)->put(route('admin.booking-requests.update-details', $second), $payload)->assertSessionHas('error');
        $this->assertSame(now()->addDays(5)->toDateString(), $second->fresh()->check_in->toDateString());
    }

    public function test_closed_reservation_cannot_be_edited(): void
    {
        $booking = BookingRequest::factory()->status('checked_out')->create();

        $this->actingAs(User::factory()->create())->get(route('admin.booking-requests.edit', $booking))->assertForbidden();
    }

    public function test_reservation_pages_render(): void
    {
        $user = User::factory()->staff()->create();
        $booking = BookingRequest::factory()->status('confirmed')->create();

        $this->actingAs($user)->get(route('admin.booking-requests.index', ['q' => $booking->name, 'payment' => 'unpaid']))
            ->assertOk()->assertSee($booking->reference);
        $this->actingAs($user)->get(route('admin.booking-requests.show', $booking))->assertOk()->assertSee($booking->reference);
        $this->actingAs($user)->get(route('admin.booking-requests.create'))->assertOk();
        $this->actingAs($user)->get(route('admin.booking-requests.edit', $booking))->assertOk();
    }

    public function test_unit_with_reservations_cannot_be_deleted(): void
    {
        $booking = BookingRequest::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('admin.units.destroy', $booking->unit))->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['id' => $booking->unit_id]);
    }
}
