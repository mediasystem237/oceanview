<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_for_authenticated_user(): void
    {
        $admin = User::factory()->create();
        Unit::factory()->create();
        BookingRequest::factory()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_dashboard_redirects_guests_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_booking_requests_index_renders_with_status_filter(): void
    {
        $admin = User::factory()->create();
        BookingRequest::factory()->create(['status' => BookingRequest::STATUS_PENDING]);

        $this->actingAs($admin)
            ->get(route('admin.booking-requests.index', ['status' => 'pending']))
            ->assertOk();
    }

    public function test_units_index_renders(): void
    {
        $admin = User::factory()->create();
        Unit::factory()->count(2)->create();

        $this->actingAs($admin)->get(route('admin.units.index'))->assertOk();
    }

    public function test_units_create_page_renders(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.units.create'))->assertOk();
    }

    public function test_admin_can_create_a_unit(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.units.store'), [
            'type' => Unit::TYPE_APPARTEMENT,
            'name_fr' => 'Appartement Cocotier',
            'name_en' => 'Coconut Apartment',
            'description_fr' => '<p>Un appartement au calme.</p>',
            'description_en' => '<p>A quiet apartment.</p>',
            'capacity' => 2,
            'price_per_night' => 20000,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.units.index'));
        $this->assertDatabaseHas('units', ['type' => Unit::TYPE_APPARTEMENT, 'capacity' => 2]);

        $unit = Unit::first();
        $this->assertSame('Appartement Cocotier', $unit->getTranslation('name', 'fr'));
        $this->assertSame('Coconut Apartment', $unit->getTranslation('name', 'en'));
    }

    public function test_unit_description_is_purified_on_create(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.units.store'), [
            'type' => Unit::TYPE_APPARTEMENT,
            'name_fr' => 'Appartement Test',
            'name_en' => 'Test Apartment',
            'description_fr' => '<p onclick="alert(1)">Texte</p><script>alert(2)</script>',
            'description_en' => '<p>Text</p>',
            'capacity' => 2,
            'is_active' => '1',
        ]);

        $unit = Unit::first();
        $this->assertStringNotContainsString('<script>', $unit->getTranslation('description', 'fr'));
        $this->assertStringNotContainsString('onclick', $unit->getTranslation('description', 'fr'));
    }

    public function test_units_edit_page_renders(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($admin)->get(route('admin.units.edit', $unit))->assertOk();
    }

    public function test_admin_can_update_a_unit(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.units.update', $unit), [
            'type' => $unit->type,
            'name_fr' => 'Nom modifié',
            'name_en' => 'Updated name',
            'description_fr' => '',
            'description_en' => '',
            'capacity' => 3,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.units.index'));
        $this->assertSame('Nom modifié', $unit->fresh()->getTranslation('name', 'fr'));
        $this->assertSame(3, $unit->fresh()->capacity);
    }

    public function test_admin_can_delete_a_unit(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.units.destroy', $unit));

        $response->assertRedirect(route('admin.units.index'));
        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }

    public function test_unit_calendar_page_renders(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($admin)->get(route('admin.units.calendar', $unit))->assertOk();
    }

    public function test_admin_can_block_dates(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.units.blocked-dates.store', $unit), [
            'start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
            'reason' => 'Maintenance',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('blocked_dates', ['unit_id' => $unit->id, 'reason' => 'Maintenance']);
    }

    public function test_admin_can_remove_a_blocked_date(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::factory()->create();
        $blockedDate = BlockedDate::factory()->for($unit)->create();

        $response = $this->actingAs($admin)->delete(route('admin.units.blocked-dates.destroy', [$unit, $blockedDate]));

        $response->assertRedirect();
        $this->assertDatabaseMissing('blocked_dates', ['id' => $blockedDate->id]);
    }

    public function test_profile_page_has_no_delete_account_route(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('profile.destroy'));
    }
}
