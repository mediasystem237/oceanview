<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\HotelSetting;
use App\Models\RatePeriod;
use App\Models\Unit;
use App\Models\User;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = app(PricingService::class);
    }

    // 2026-11-30 is a Monday; 2026-12-04 is a Friday.

    public function test_base_price_is_charged_per_night(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => null, 'min_nights' => 1]);

        $quote = $this->pricing->quote($unit, '2026-11-02', '2026-11-05');

        $this->assertSame(3, $quote['night_count']);
        $this->assertEquals(60000, $quote['total']);
        $this->assertTrue($quote['priced']);
    }

    public function test_weekend_price_applies_to_friday_and_saturday_nights_only(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => 26000]);

        // Thu, Fri, Sat, Sun nights (6 → 10 November 2026).
        $quote = $this->pricing->quote($unit, '2026-11-05', '2026-11-09');

        $this->assertSame([20000.0, 26000.0, 26000.0, 20000.0], array_column($quote['nights'], 'price'));
        $this->assertEquals(92000, $quote['total']);
        $this->assertSame(['Tarif standard', 'Week-end'], array_column($quote['breakdown'], 'label'));
        $this->assertSame([2, 2], array_column($quote['breakdown'], 'nights'));
    }

    public function test_percent_season_adjusts_normal_and_weekend_prices(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => 30000]);
        RatePeriod::factory()->create(['name' => 'Fêtes', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'value' => 25]);

        // Thu 3 Dec (normal) and Fri 4 Dec (weekend).
        $quote = $this->pricing->quote($unit, '2026-12-03', '2026-12-05');

        $this->assertSame([25000.0, 37500.0], array_column($quote['nights'], 'price'));
        $this->assertSame('Fêtes', $quote['nights'][0]['label']);
    }

    public function test_unit_specific_season_wins_over_global_and_fixed_price_replaces_it(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000]);
        $other = Unit::factory()->create(['price_per_night' => 20000]);
        RatePeriod::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'value' => 10]);
        RatePeriod::factory()->create(['name' => 'Promo vue mer', 'unit_id' => $unit->id, 'mode' => 'fixed', 'value' => 35000, 'start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $this->assertEquals(35000, $this->pricing->quote($unit, '2026-12-10', '2026-12-11')['total']);
        $this->assertEquals(22000, $this->pricing->quote($other, '2026-12-10', '2026-12-11')['total']);
        $this->assertEquals(22000, $this->pricing->quote($unit, '2026-12-13', '2026-12-14')['total'], 'Outside the unit rule, the global season applies.');
    }

    public function test_season_end_date_is_the_last_night_included(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000]);
        RatePeriod::factory()->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-21', 'value' => 50]);

        $quote = $this->pricing->quote($unit, '2026-12-19', '2026-12-23');

        $this->assertSame([20000.0, 30000.0, 30000.0, 20000.0], array_column($quote['nights'], 'price'));
    }

    public function test_inactive_season_is_ignored(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000]);
        RatePeriod::factory()->create(['is_active' => false, 'value' => 50]);

        $this->assertEquals(20000, $this->pricing->quote($unit, '2026-12-10', '2026-12-11')['total']);
    }

    public function test_minimum_stay_comes_from_unit_or_season(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'min_nights' => 2]);
        RatePeriod::factory()->create(['start_date' => '2026-12-24', 'end_date' => '2026-12-31', 'min_nights' => 4]);

        $this->assertFalse($this->pricing->quote($unit, '2026-11-10', '2026-11-11')['meets_min_nights']);
        $this->assertTrue($this->pricing->quote($unit, '2026-11-10', '2026-11-12')['meets_min_nights']);

        $festive = $this->pricing->quote($unit, '2026-12-24', '2026-12-27');
        $this->assertSame(4, $festive['min_nights']);
        $this->assertFalse($festive['meets_min_nights']);
    }

    public function test_long_stay_discounts_use_the_best_reached_tier(): void
    {
        HotelSetting::current()->update(['long_stay_nights' => 7, 'long_stay_discount' => 10, 'monthly_stay_nights' => 28, 'monthly_stay_discount' => 25]);
        $unit = Unit::factory()->create(['price_per_night' => 10000, 'weekend_price' => null]);

        $this->assertEquals(0, $this->pricing->quote($unit, '2026-11-02', '2026-11-08')['discount']);

        $week = $this->pricing->quote($unit, '2026-11-02', '2026-11-09');
        $this->assertEquals(7000, $week['discount']);
        $this->assertEquals(63000, $week['total']);
        $this->assertSame(['nights' => 7, 'percent' => 10], $week['discount_rule']);

        $month = $this->pricing->quote($unit, '2026-11-02', '2026-11-30');
        $this->assertEquals(70000, $month['discount']);
    }

    public function test_unpriced_unit_gives_no_total(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => null, 'weekend_price' => null]);

        $quote = $this->pricing->quote($unit, '2026-11-02', '2026-11-04');

        $this->assertFalse($quote['priced']);
        $this->assertNull($quote['total']);
    }

    public function test_website_request_stores_seasonal_price_breakdown_and_discount(): void
    {
        HotelSetting::current()->update(['long_stay_nights' => 3, 'long_stay_discount' => 10]);
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => null, 'capacity' => 2]);
        $checkIn = now()->addMonth()->startOfWeek();

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkIn->copy()->addDays(3)->toDateString(),
            'guests' => 2,
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
        ])->assertRedirect(route('booking-requests.thank-you'));

        $booking = BookingRequest::first();
        $this->assertEquals(60000, $booking->total_amount);
        $this->assertEquals(6000, $booking->discount_amount);
        $this->assertEquals(54000, $booking->amountDue());
        $this->assertEquals(16200, $booking->deposit_amount);
        $this->assertSame(3, $booking->price_breakdown['lines'][0]['nights']);
        $this->assertSame(['nights' => 3, 'percent' => 10], $booking->price_breakdown['discount_rule']);
    }

    public function test_public_request_shorter_than_minimum_stay_is_refused(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'min_nights' => 3, 'capacity' => 2]);
        $checkIn = now()->addMonth();

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkIn->copy()->addDay()->toDateString(),
            'guests' => 1,
            'name' => 'Jean',
            'email' => 'jean@example.com',
            'phone' => '237655000000',
        ])->assertSessionHasErrors(['check_out' => 'Pour ces dates, le séjour minimum est de 3 nuit(s).']);
    }

    public function test_changing_dates_reprices_but_keeps_a_manual_manager_price(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => null]);
        $booking = BookingRequest::factory()->stay(10, 12)->status('confirmed')->create(['unit_id' => $unit->id, 'total_amount' => 40000]);
        $payload = fn (array $extra) => $extra + [
            'unit_id' => $unit->id, 'guests' => 1, 'name' => $booking->name, 'phone' => $booking->phone, 'source' => 'phone',
        ];

        $this->actingAs(User::factory()->staff()->create())->put(route('admin.booking-requests.update-details', $booking), $payload([
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(14)->toDateString(),
        ]))->assertRedirect();
        $this->assertEquals(80000, $booking->fresh()->total_amount);

        $this->actingAs(User::factory()->create())->put(route('admin.booking-requests.update-details', $booking), $payload([
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(15)->toDateString(),
            'total_amount' => 70000,
        ]))->assertRedirect();
        $this->assertEquals(70000, $booking->fresh()->total_amount);
    }

    public function test_quote_endpoint_returns_localised_breakdown(): void
    {
        $unit = Unit::factory()->create(['price_per_night' => 20000, 'weekend_price' => null, 'min_nights' => 1]);

        $this->getJson(route('quote', ['unit' => $unit->id, 'arrivee' => '2026-11-02', 'depart' => '2026-11-04']))
            ->assertOk()
            ->assertJson([
                'available' => true,
                'nights' => 2,
                'total' => '40 000 FCFA',
                'deposit' => '12 000 FCFA',
                'meets_min_nights' => true,
            ])
            ->assertJsonPath('lines.0.label', 'Tarif standard');

        $this->getJson(route('quote', ['unit' => $unit->id, 'arrivee' => '2026-11-04', 'depart' => '2026-11-02']))->assertUnprocessable();
    }

    public function test_quote_endpoint_hides_inactive_units_from_the_public(): void
    {
        $unit = Unit::factory()->create(['is_active' => false]);

        $this->getJson(route('quote', ['unit' => $unit->id, 'arrivee' => '2026-11-02', 'depart' => '2026-11-04']))->assertNotFound();
    }

    public function test_rates_admin_is_manager_only_and_validates_rules(): void
    {
        $manager = User::factory()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($manager)->get(route('admin.rates.index'))->assertOk()->assertSee('Simulateur');
        $this->actingAs($manager)->get(route('admin.rates.create'))->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get(route('admin.rates.index'))->assertForbidden();

        $this->actingAs($manager)->post(route('admin.rates.store'), [
            'name' => 'Prix fixe sans hébergement', 'start_date' => '2026-12-01', 'end_date' => '2026-12-05', 'mode' => 'fixed', 'value' => 30000,
        ])->assertSessionHasErrors('unit_id');

        $this->actingAs($manager)->post(route('admin.rates.store'), [
            'name' => 'Fêtes', 'unit_id' => $unit->id, 'start_date' => '2026-12-20', 'end_date' => '2026-12-31',
            'mode' => 'percent', 'value' => 30, 'min_nights' => 3, 'is_active' => '1',
        ])->assertRedirect(route('admin.rates.index'));
        $this->assertDatabaseHas('rate_periods', ['name' => 'Fêtes', 'min_nights' => 3]);

        $this->actingAs($manager)->put(route('admin.rates.long-stay'), [
            'long_stay_nights' => 7, 'long_stay_discount' => 10, 'monthly_stay_nights' => 5, 'monthly_stay_discount' => 20,
        ])->assertSessionHasErrors('monthly_stay_nights');
    }

    public function test_availability_grid_shows_night_prices(): void
    {
        Unit::factory()->create(['price_per_night' => 25000, 'weekend_price' => null]);

        $response = $this->actingAs(User::factory()->create())->get(route('admin.availability'));

        $response->assertOk()->assertSee('25k');
    }
}
