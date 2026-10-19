<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use App\Services\AvailabilityGrid;
use App\Services\AvailabilitySearch;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityGridTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $start;

    protected function setUp(): void
    {
        parent::setUp();
        $this->start = CarbonImmutable::today();
    }

    private function stay(Unit $unit, int $from, int $to, string $status = BookingRequest::STATUS_CONFIRMED, string $name = 'Client'): BookingRequest
    {
        return BookingRequest::factory()->create([
            'unit_id' => $unit->id,
            'name' => $name,
            'check_in' => $this->start->addDays($from),
            'check_out' => $this->start->addDays($to),
            'status' => $status,
        ]);
    }

    private function build(int $span = 14): array
    {
        return app(AvailabilityGrid::class)->build(Unit::orderBy('id')->get(), $this->start, $span);
    }

    public function test_staff_and_manager_can_view_the_grid(): void
    {
        Unit::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('admin.availability'))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.availability'))->assertOk();
    }

    public function test_a_stay_is_one_bar_from_mid_arrival_to_mid_departure(): void
    {
        $unit = Unit::factory()->create();
        $this->stay($unit, 1, 4, name: 'Jean Mbarga');

        $row = $this->build()['rows'][0];

        $this->assertCount(1, $row['bars']);
        $bar = $row['bars'][0];
        $this->assertSame([1.5, 4.5, 3], [$bar['left'], $bar['right'], $bar['nights']]);
        $this->assertFalse($bar['clipped_start']);
        $this->assertFalse($bar['clipped_end']);
        $this->assertSame([false, true, true, true, false], array_column(array_slice($row['nights'], 0, 5), 'taken'), 'Departure day is free again.');
    }

    public function test_stay_starting_before_the_window_is_clipped_but_keeps_its_name(): void
    {
        $unit = Unit::factory()->create();
        $this->stay($unit, -3, 2, name: 'Arrivé Avant');

        $bar = $this->build()['rows'][0]['bars'][0];

        $this->assertTrue($bar['clipped_start']);
        $this->assertSame(0.0, $bar['left']);
        $this->assertSame(2.5, $bar['right']);
        $this->assertSame('Arrivé Avant', $bar['label']);
    }

    public function test_stay_running_past_the_window_is_clipped_at_the_end(): void
    {
        $unit = Unit::factory()->create();
        $this->stay($unit, 12, 20);

        $bar = $this->build(14)['rows'][0]['bars'][0];

        $this->assertTrue($bar['clipped_end']);
        $this->assertSame(14.0, $bar['right']);
    }

    public function test_consecutive_stays_are_two_bars_on_the_same_lane(): void
    {
        $unit = Unit::factory()->create();
        $this->stay($unit, 1, 3, name: 'Premier');
        $this->stay($unit, 3, 5, name: 'Second');

        $row = $this->build()['rows'][0];

        $this->assertCount(2, $row['bars']);
        $this->assertSame(1, $row['lanes']);
        [$first, $second] = $row['bars'];
        $this->assertSame(['Premier', 'Second'], [$first['label'], $second['label']]);
        $this->assertSame($first['right'], $second['left'], 'They meet on the changeover day; the view insets each bar so they never merge.');
    }

    public function test_pending_request_overlapping_a_confirmed_stay_gets_its_own_lane_and_does_not_block(): void
    {
        $unit = Unit::factory()->create();
        Unit::factory()->create();
        $this->stay($unit, 2, 5, name: 'Confirmé');
        $this->stay($unit, 4, 7, BookingRequest::STATUS_PENDING, 'Demandeur');

        $grid = $this->build();
        $row = $grid['rows'][0];

        $this->assertSame(2, $row['lanes']);
        $pending = collect($row['bars'])->firstWhere('kind', 'pending');
        $this->assertSame('Demandeur · en attente', $pending['label']);
        $this->assertSame(1, $pending['lane']);

        // Night 6: only the pending request -> still free, counted as pending.
        $this->assertFalse($row['nights'][6]['taken']);
        $this->assertSame(['free' => 2, 'pending' => 1], $grid['totals'][6]);
        // Night 4: confirmed + pending on the first unit.
        $this->assertSame(['free' => 1, 'pending' => 1], $grid['totals'][4]);
        $this->assertTrue($grid['has_pending']);
    }

    public function test_free_total_ignores_refused_and_pending_but_counts_blocks(): void
    {
        [$a, $b, $c] = Unit::factory()->count(3)->create();
        $this->stay($a, 0, 2);
        $this->stay($b, 0, 2, BookingRequest::STATUS_REFUSED);
        $this->stay($b, 1, 2, BookingRequest::STATUS_PENDING);
        BlockedDate::factory()->for($c)->create(['start_date' => $this->start, 'end_date' => $this->start->addDay(), 'reason' => 'Travaux']);

        $grid = $this->build();

        $this->assertSame(1, $grid['totals'][0]['free']); // a booked, c blocked
        $this->assertSame(2, $grid['totals'][1]['free']); // only a booked
        $this->assertSame(3, $grid['totals'][2]['free']); // departure day
        $this->assertSame('Travaux', collect($grid['rows'][2]['bars'])->first()['label']);
        $this->assertFalse(collect($grid['rows'][1]['bars'])->contains('kind', 'booked'), 'Refused requests are not drawn.');
    }

    public function test_public_calendar_api_uses_the_same_rule(): void
    {
        $unit = Unit::factory()->create();
        $this->stay($unit, 1, 3);
        $this->stay($unit, 4, 6, BookingRequest::STATUS_PENDING);

        $api = app(AvailabilitySearch::class)->calendar($unit, $this->start->toDateString(), $this->start->addDays(14)->toDateString());
        $grid = $this->build()['rows'][0]['nights'];

        foreach ($grid as $i => $night) {
            $this->assertSame(! $night['taken'], $api[$night['date']]['free'], "Night {$i}");
        }
    }

    public function test_page_renders_bars_totals_and_accessible_labels(): void
    {
        $unit = Unit::factory()->create();
        $this->stay($unit, 1, 4, name: 'Jean Mbarga');
        $this->stay($unit, 5, 6, BookingRequest::STATUS_PENDING, 'Awa Ngono');

        foreach ([14, 30] as $span) {
            $response = $this->actingAs(User::factory()->create())->get(route('admin.availability', ['jours' => $span]));

            $response->assertOk()
                ->assertSee('--days: '.$span, false)
                ->assertSee('Jean Mbarga, du', false)
                ->assertSee('Awa Ngono · en attente')
                ->assertSee('En attente')
                ->assertSee('Libres');
        }
    }

    public function test_invalid_parameters_fall_back_to_defaults(): void
    {
        Unit::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.availability', ['debut' => 'pas-une-date', 'jours' => 999]));

        $response->assertOk();
        $this->assertSame(14, $response->viewData('span'));
        $this->assertCount(14, $response->viewData('grid')['days']);
    }

    public function test_empty_state_when_there_is_no_unit(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.availability'))
            ->assertOk()->assertSee('Aucun hébergement');
    }

    public function test_guest_cannot_view_the_grid(): void
    {
        $this->get(route('admin.availability'))->assertRedirect(route('login'));
    }
}
