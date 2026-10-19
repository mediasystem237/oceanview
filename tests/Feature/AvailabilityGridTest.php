<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityGridTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_manager_can_view_the_grid(): void
    {
        Unit::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.availability'))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.availability'))->assertOk();
    }

    public function test_grid_reflects_bookings_blocks_and_pending_requests(): void
    {
        $unit = Unit::factory()->create();
        $start = now()->startOfDay();

        BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'name' => 'Client Confirmé',
            'check_in' => $start->copy()->addDays(1),
            'check_out' => $start->copy()->addDays(3),
            'status' => BookingRequest::STATUS_CONFIRMED,
        ]);

        BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'name' => 'Client En Attente',
            'check_in' => $start->copy()->addDays(5),
            'check_out' => $start->copy()->addDays(6),
            'status' => BookingRequest::STATUS_PENDING,
        ]);

        BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'name' => 'Client Refusé',
            'check_in' => $start->copy()->addDays(8),
            'check_out' => $start->copy()->addDays(9),
            'status' => BookingRequest::STATUS_REFUSED,
        ]);

        BlockedDate::factory()->for($unit)->create([
            'start_date' => $start->copy()->addDays(10),
            'end_date' => $start->copy()->addDays(11),
            'reason' => 'Travaux',
        ]);

        $response = $this->actingAs(User::factory()->create())->get(route('admin.availability'));

        $grid = $response->viewData('grid')[$unit->id];

        $this->assertSame('free', $grid[0]['state']);
        $this->assertSame('booked', $grid[1]['state']);
        $this->assertTrue($grid[1]['starts']);
        $this->assertSame('booked', $grid[2]['state']);
        $this->assertSame('free', $grid[3]['state'], 'Departure day must be free again.');
        $this->assertSame('pending', $grid[5]['state']);
        $this->assertSame('free', $grid[8]['state'], 'Refused requests must not appear.');
        $this->assertSame('blocked', $grid[10]['state']);

        $response->assertSee('Client Confirmé');
        $response->assertDontSee('Client Refusé');
    }

    public function test_grid_supports_navigation_and_30_day_span(): void
    {
        Unit::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.availability', ['debut' => now()->addDays(14)->toDateString(), 'jours' => 30]));

        $response->assertOk();
        $this->assertCount(30, $response->viewData('days'));
    }

    public function test_invalid_parameters_fall_back_to_defaults(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.availability', ['debut' => 'pas-une-date', 'jours' => 999]));

        $response->assertOk();
        $this->assertCount(14, $response->viewData('days'));
    }

    public function test_guest_cannot_view_the_grid(): void
    {
        $this->get(route('admin.availability'))->assertRedirect(route('login'));
    }
}
