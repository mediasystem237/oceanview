<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function dates(int $in, int $out): array
    {
        return ['arrivee' => now()->addDays($in)->toDateString(), 'depart' => now()->addDays($out)->toDateString()];
    }

    public function test_home_shows_the_search_bar(): void
    {
        $this->get('/')->assertOk()->assertSee('Rechercher')->assertSee('name="arrivee"', false);
    }

    public function test_search_lists_free_units_cheapest_first_with_stay_total(): void
    {
        $expensive = Unit::factory()->create(['name' => ['fr' => 'Grand Appartement', 'en' => 'Big'], 'price_per_night' => 40000, 'weekend_price' => null, 'capacity' => 4, 'min_nights' => 1]);
        $cheap = Unit::factory()->create(['name' => ['fr' => 'Petite Chambre', 'en' => 'Small'], 'price_per_night' => 15000, 'weekend_price' => null, 'capacity' => 2, 'min_nights' => 1]);

        $response = $this->get(route('units.index', $this->dates(10, 13) + ['personnes' => 2]));

        $response->assertOk()
            ->assertSee('2 hébergements disponibles')
            ->assertSeeInOrder(['Petite Chambre', 'Grand Appartement'])
            ->assertSee('45 000 FCFA')
            ->assertSee('pour 3 nuit(s)');

        $available = $response->viewData('results')['available'];
        $this->assertSame([$cheap->id, $expensive->id], $available->pluck('unit.id')->all());
    }

    public function test_booked_too_small_and_minimum_stay_units_are_set_apart_with_reason(): void
    {
        $booked = Unit::factory()->create(['capacity' => 4, 'min_nights' => 1]);
        BookingRequest::factory()->stay(9, 15)->status('confirmed')->create(['unit_id' => $booked->id]);
        $small = Unit::factory()->create(['capacity' => 1, 'min_nights' => 1]);
        $longStay = Unit::factory()->create(['capacity' => 4, 'min_nights' => 5]);
        $free = Unit::factory()->create(['capacity' => 4, 'min_nights' => 1]);

        $response = $this->get(route('units.index', $this->dates(10, 12) + ['personnes' => 2]));

        $results = $response->viewData('results');
        $this->assertSame([$free->id], $results['available']->pluck('unit.id')->all());
        $this->assertEqualsCanonicalizing(
            [$booked->id => 'booked', $small->id => 'capacity', $longStay->id => 'min_nights'],
            $results['unavailable']->mapWithKeys(fn ($i) => [$i['unit']->id => $i['reason']])->all(),
        );
        $response->assertSee('Complet à ces dates')->assertSee('Trop petit pour votre groupe');
    }

    public function test_pending_requests_do_not_hide_a_unit(): void
    {
        $unit = Unit::factory()->create(['capacity' => 2, 'min_nights' => 1]);
        BookingRequest::factory()->stay(10, 12)->status('pending')->create(['unit_id' => $unit->id]);

        $results = $this->get(route('units.index', $this->dates(10, 12)))->viewData('results');

        $this->assertSame([$unit->id], $results['available']->pluck('unit.id')->all());
    }

    public function test_everything_booked_shows_a_friendly_empty_state(): void
    {
        $unit = Unit::factory()->create(['min_nights' => 1]);
        BookingRequest::factory()->stay(5, 20)->status('confirmed')->create(['unit_id' => $unit->id]);

        $this->get(route('units.index', $this->dates(6, 8)))
            ->assertOk()
            ->assertSee('Tout est réservé pour ces dates.');
    }

    public function test_invalid_or_past_dates_are_ignored_not_errors(): void
    {
        Unit::factory()->create();

        foreach ([
            ['arrivee' => 'demain', 'depart' => 'jamais'],
            $this->dates(-3, -1),
            $this->dates(5, 3),
            $this->dates(1, 200),
        ] as $query) {
            $response = $this->get(route('units.index', $query));
            $response->assertOk();
            $this->assertNull($response->viewData('criteria')['check_in']);
        }
    }

    public function test_results_link_to_the_unit_with_the_search_kept(): void
    {
        $unit = Unit::factory()->create(['min_nights' => 1, 'capacity' => 2]);
        $dates = $this->dates(10, 12);

        $this->get(route('units.index', $dates + ['personnes' => 2]))
            ->assertSee(route('units.show', [$unit] + $dates + ['personnes' => 2]));

        $this->get(route('units.show', [$unit] + $dates + ['personnes' => 2]))
            ->assertOk()
            ->assertViewHas('criteria', fn ($c) => $c['check_in'] === $dates['arrivee'] && $c['guests'] === 2);

        $this->get(route('booking-requests.create', [$unit] + $dates + ['personnes' => 2]))
            ->assertOk()
            ->assertSee($dates['arrivee']);
    }

    public function test_availability_calendar_reports_booked_blocked_and_priced_nights(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => null]);
        BookingRequest::factory()->stay(3, 5)->status('confirmed')->create(['unit_id' => $unit->id]);
        BookingRequest::factory()->stay(6, 7)->status('pending')->create(['unit_id' => $unit->id]);
        BlockedDate::factory()->for($unit)->create(['start_date' => now()->addDays(8), 'end_date' => now()->addDays(9)]);

        $days = $this->getJson(route('units.availability', ['unit' => $unit, 'debut' => now()->toDateString(), 'fin' => now()->addDays(12)->toDateString()]))
            ->assertOk()
            ->json('days');

        $day = fn (int $offset) => $days[now()->addDays($offset)->toDateString()];
        $this->assertSame(['free' => true, 'price' => 20000], $day(2));
        $this->assertFalse($day(3)['free']);
        $this->assertFalse($day(4)['free']);
        $this->assertTrue($day(5)['free'], 'Departure day is free again.');
        $this->assertTrue($day(6)['free'], 'Pending requests do not block.');
        $this->assertFalse($day(8)['free']);
        $this->assertNull($day(3)['price']);
    }

    public function test_availability_calendar_is_bounded_and_hidden_for_inactive_units(): void
    {
        $unit = Unit::factory()->create();

        $days = $this->getJson(route('units.availability', ['unit' => $unit, 'debut' => now()->subYear()->toDateString(), 'fin' => now()->addYears(3)->toDateString()]))
            ->assertOk()
            ->json('days');

        $this->assertLessThanOrEqual(92, count($days));
        $this->assertSame(now()->toDateString(), array_key_first($days), 'Past days are never returned.');

        $hidden = Unit::factory()->create(['is_active' => false]);
        $this->getJson(route('units.availability', $hidden))->assertNotFound();
    }

    public function test_search_works_in_english(): void
    {
        Unit::factory()->create(['min_nights' => 1]);

        $this->get(route('units.index', $this->dates(10, 12) + ['lang' => 'en']))
            ->assertOk()
            ->assertSee('1 accommodation available')
            ->assertSee('for 2 night(s)');
    }
}
