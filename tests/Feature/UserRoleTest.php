<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_access_dashboard_and_booking_requests(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.booking-requests.index'))->assertOk();
    }

    public function test_staff_can_view_units_index_and_calendar(): void
    {
        $staff = User::factory()->staff()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($staff)->get(route('admin.units.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.units.calendar', $unit))->assertOk();
    }

    public function test_staff_can_block_dates(): void
    {
        $staff = User::factory()->staff()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($staff)->post(route('admin.units.blocked-dates.store', $unit), [
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('blocked_dates', ['unit_id' => $unit->id]);
    }

    public function test_staff_cannot_access_unit_management_routes(): void
    {
        $staff = User::factory()->staff()->create();
        $unit = Unit::factory()->create();

        $this->actingAs($staff)->get(route('admin.units.create'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.units.edit', $unit))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.units.destroy', $unit))->assertForbidden();
        $this->assertDatabaseHas('units', ['id' => $unit->id]);
    }

    public function test_staff_cannot_access_user_management(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.create'))->assertForbidden();
    }

    public function test_manager_can_access_unit_management(): void
    {
        $manager = User::factory()->create();

        $this->actingAs($manager)->get(route('admin.units.create'))->assertOk();
    }

    public function test_manager_can_invite_a_staff_user(): void
    {
        Mail::fake();

        $manager = User::factory()->create();

        $response = $this->actingAs($manager)->post(route('admin.users.store'), [
            'name' => 'Réceptionniste',
            'email' => 'staff@example.com',
            'role' => User::ROLE_STAFF,
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $invited = User::where('email', 'staff@example.com')->first();
        $this->assertNotNull($invited);
        $this->assertSame(User::ROLE_STAFF, $invited->role);
        $this->assertTrue($invited->isPendingInvitation());
        $this->assertSame($manager->id, $invited->invited_by);

        Mail::assertSent(UserInvitationMail::class);
    }

    public function test_invited_user_can_accept_invitation_and_set_their_password(): void
    {
        $invited = User::factory()->staff()->pendingInvitation()->create();

        $response = $this->post(route('invitations.store', $invited->invitation_token), [
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $invited->refresh();
        $this->assertFalse($invited->isPendingInvitation());
        $this->assertNotNull($invited->invitation_accepted_at);
        $this->assertNull($invited->invitation_token);
        $this->assertAuthenticatedAs($invited);
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $invited = User::factory()->staff()->pendingInvitation()->create([
            'invitation_expires_at' => now()->subDay(),
        ]);

        $this->get(route('invitations.accept', $invited->invitation_token))->assertStatus(410);
    }

    public function test_manager_can_resend_a_pending_invitation(): void
    {
        Mail::fake();

        $manager = User::factory()->create();
        $invited = User::factory()->staff()->pendingInvitation()->create();

        $response = $this->actingAs($manager)->post(route('admin.users.resend-invitation', $invited));

        $response->assertRedirect();
        Mail::assertSent(UserInvitationMail::class);
    }

    public function test_manager_cannot_delete_their_own_account(): void
    {
        $manager = User::factory()->create();

        $response = $this->actingAs($manager)->delete(route('admin.users.destroy', $manager));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $manager->id]);
    }

    public function test_last_manager_cannot_demote_themselves_to_staff(): void
    {
        $manager = User::factory()->create();

        $response = $this->actingAs($manager)->put(route('admin.users.update', $manager), [
            'name' => $manager->name,
            'email' => $manager->email,
            'role' => User::ROLE_STAFF,
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(User::ROLE_MANAGER, $manager->fresh()->role);
    }

    public function test_a_manager_can_be_demoted_when_another_manager_remains(): void
    {
        $manager = User::factory()->create();
        $otherManager = User::factory()->create();

        $response = $this->actingAs($manager)->put(route('admin.users.update', $otherManager), [
            'name' => $otherManager->name,
            'email' => $otherManager->email,
            'role' => User::ROLE_STAFF,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertSame(User::ROLE_STAFF, $otherManager->fresh()->role);
    }

    public function test_guest_is_redirected_from_admin_routes(): void
    {
        $this->get(route('admin.units.create'))->assertRedirect(route('login'));
    }
}
