<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Payment;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_switches_to_english_and_remembers_it(): void
    {
        Unit::factory()->create(['name' => ['fr' => 'Chambre Jardin', 'en' => 'Garden Room']]);

        $this->get('/?lang=en')
            ->assertOk()
            ->assertSee('Your apart-hotel residence in Kribi, facing the ocean')
            ->assertSee('Garden Room')
            ->assertSee('lang="en"', false);

        $this->get(route('units.index'))->assertSee('Our accommodations');

        $this->get('/?lang=fr')->assertSee('Votre résidence hôtelière à Kribi, face à l\'océan');
    }

    public function test_unsupported_language_is_ignored(): void
    {
        $this->get('/?lang=de')->assertOk()->assertSee('Votre résidence hôtelière');
    }

    public function test_back_office_stays_in_french_even_after_choosing_english(): void
    {
        $this->get('/?lang=en');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.booking-requests.index'))
            ->assertOk()
            ->assertSee('Réservations');
    }

    public function test_validation_messages_are_in_french(): void
    {
        $unit = Unit::factory()->create();

        $this->from(route('booking-requests.create', $unit))
            ->post(route('booking-requests.store'), ['unit_id' => $unit->id])
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.']);
    }

    public function test_validation_messages_follow_english_choice(): void
    {
        $unit = Unit::factory()->create(['capacity' => 2]);
        $this->get('/?lang=en');

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'guests' => 5,
            'name' => 'John',
            'email' => 'john@example.com',
            'phone' => '237600000000',
        ])->assertSessionHasErrors(['guests' => 'This accommodation sleeps up to 2 guest(s).']);
    }

    public function test_legal_page_exists_in_both_languages_and_is_linked(): void
    {
        $this->get(route('legal'))->assertOk()->assertSee('Données personnelles');
        $this->get(route('legal', ['lang' => 'en']))->assertOk()->assertSee('Personal data');
        $this->get('/')->assertSee(route('legal'), false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_robots_in_production_points_to_absolute_sitemap(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    public function test_custom_error_pages_are_in_french(): void
    {
        $this->get('/cette-page-nexiste-pas')->assertNotFound()->assertSee('Page introuvable');
    }

    public function test_purge_removes_only_old_unfinished_requests_without_payment(): void
    {
        $oldPending = BookingRequest::factory()->status('pending')->create(['created_at' => now()->subMonths(13)]);
        $oldRefused = BookingRequest::factory()->status('refused')->create(['created_at' => now()->subMonths(14)]);
        $oldPendingPaid = BookingRequest::factory()->status('pending')->create(['created_at' => now()->subMonths(13)]);
        Payment::factory()->create(['booking_request_id' => $oldPendingPaid->id]);
        $oldStay = BookingRequest::factory()->status('checked_out')->create(['created_at' => now()->subMonths(20)]);
        $recentPending = BookingRequest::factory()->status('pending')->create();

        $this->artisan('reservations:purge-stale', ['--dry-run' => true])->expectsOutput('2 demande(s) seraient supprimées.');
        $this->assertSame(5, BookingRequest::count());

        $this->artisan('reservations:purge-stale')->assertSuccessful();

        $this->assertModelMissing($oldPending);
        $this->assertModelMissing($oldRefused);
        $this->assertModelExists($oldPendingPaid);
        $this->assertModelExists($oldStay);
        $this->assertModelExists($recentPending);
    }
}
