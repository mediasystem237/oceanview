<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_view_settings_page(): void
    {
        $manager = User::factory()->create();

        $this->actingAs($manager)->get(route('admin.settings.edit'))->assertOk();
    }

    public function test_staff_cannot_access_settings_page(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.settings.edit'))->assertForbidden();
    }

    public function test_manager_can_update_settings_and_it_reflects_on_public_site(): void
    {
        $manager = User::factory()->create();

        $response = $this->actingAs($manager)->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi Resort',
            'whatsapp' => '237699887766',
            'phone_display' => '+237 699 88 77 66',
            'email' => 'nouveau@oceanviewkribi.com',
            'admin_notification_email' => 'nouveau@oceanviewkribi.com',
            'address' => 'Route de la plage, Kribi',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('hotel_settings', ['whatsapp' => '237699887766']);

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertSee('237699887766', false);
    }
}
