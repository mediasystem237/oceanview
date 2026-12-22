<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_see_the_daily_guide_without_the_manager_parts(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]))->get(route('admin.help'))
            ->assertOk()->assertSee('Arrivée du client')->assertDontSee('Modifier le site');
    }

    public function test_managers_also_see_how_to_add_staff_and_edit_the_site(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.help'))
            ->assertOk()->assertSee('Ajouter un membre de l')->assertSee('Modifier le site');
    }
}
