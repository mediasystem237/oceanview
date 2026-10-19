<?php

namespace Tests\Feature;

use App\Models\HotelSetting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmenitiesTest extends TestCase
{
    use RefreshDatabase;

    private function unitPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => Unit::TYPE_APPARTEMENT,
            'name_fr' => 'Appartement Palmier',
            'name_en' => 'Palm Apartment',
            'capacity' => 3,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_manager_can_save_selected_amenities(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.units.store'), $this->unitPayload([
            'amenities' => ['kitchenette', 'living_room', 'double_bed'],
        ]))->assertRedirect(route('admin.units.index'));

        $this->assertSame(['kitchenette', 'living_room', 'double_bed'], Unit::first()->amenities);
    }

    public function test_unknown_amenity_keys_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.units.store'), $this->unitPayload([
            'amenities' => ['kitchenette', 'jacuzzi_sur_le_toit'],
        ]))->assertSessionHasErrors('amenities.1');

        $this->assertDatabaseCount('units', 0);
    }

    public function test_old_studio_type_is_no_longer_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.units.store'), $this->unitPayload(['type' => 'studio']))
            ->assertSessionHasErrors('type');
    }

    public function test_type_label_and_public_page_show_amenities(): void
    {
        $unit = Unit::factory()->create([
            'type' => Unit::TYPE_CHAMBRE,
            'amenities' => ['kitchenette', 'private_bathroom', 'double_bed'],
        ]);

        $this->assertSame('Chambre', $unit->typeLabel());

        $this->get(route('units.show', $unit))
            ->assertOk()
            ->assertSee('Équipements')
            ->assertSee('Kitchenette équipée')
            ->assertSee('Lit double')
            ->assertDontSee('Salon');
    }

    public function test_create_form_preselects_defaults_for_appartement(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.units.create'));

        $response->assertOk();
        $response->assertSee('Toilettes visiteurs');
        $this->assertStringContainsString('guest_toilet', $response->getContent());
    }

    public function test_manager_can_choose_residence_services_and_they_appear_publicly(): void
    {
        $this->actingAs(User::factory()->create())->put(route('admin.settings.update'), [
            'name' => 'Ocean View Kribi',
            'services' => ['restaurant', 'generator'],
        ])->assertRedirect();

        $this->assertSame(['restaurant', 'generator'], HotelSetting::first()->services);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Groupe électrogène')
            ->assertDontSee('Navette sur demande');
    }
}
