<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\ExtranetVisit;
use App\Models\User;
use App\Support\Tutorial;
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

    public function test_tasks_tick_themselves_from_what_happened(): void
    {
        $this->travelTo(today()->setTime(8, 0));
        $user = User::factory()->create(['role' => User::ROLE_STAFF]);
        $tick = fn (string $label) => collect((new Tutorial($user))->today())->merge((new Tutorial($user))->week())->firstWhere('label', $label)['done'];
        BookingRequest::factory()->status(BookingRequest::STATUS_PENDING)->create();

        $this->assertFalse($tick('Ouvrir l\'extranet le matin'));
        $this->assertFalse($tick('Vérifier les disponibilités'));
        $this->assertFalse($tick('Répondre aux demandes'));

        $this->actingAs($user)->get(route('admin.availability'))->assertOk();
        BookingRequest::query()->update(['status' => BookingRequest::STATUS_REFUSED]);

        $this->assertTrue($tick('Ouvrir l\'extranet le matin'));
        $this->assertTrue($tick('Vérifier les disponibilités'));
        $this->assertTrue($tick('Répondre aux demandes'));
        $this->assertFalse($tick('Faire le point du soir'));
    }

    public function test_only_managers_see_the_team_follow_up_and_the_bell_is_not_counted(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'name' => 'Awa Réception']);
        $this->actingAs($staff)->getJson(route('admin.notifications.summary'))->assertOk();
        $this->assertSame(0, ExtranetVisit::count());

        $this->get(route('admin.help'))->assertOk()->assertDontSee('Suivi de l');
        $this->get(route('admin.help'))->assertOk();
        $this->assertSame(1, ExtranetVisit::count(), 'One row per hour and section.');

        $this->actingAs(User::factory()->create())->get(route('admin.help'))->assertSee('Suivi de l')->assertSee('Awa Réception');
    }
}
