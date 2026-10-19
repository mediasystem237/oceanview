<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_page_shows_stats_permissions_and_filters(): void
    {
        $manager = User::factory()->create(['name' => 'Gérant Principal']);
        User::factory()->staff()->create(['name' => 'Réceptionniste']);
        User::factory()->staff()->pendingInvitation()->create(['name' => 'Nouvel Employé']);

        $this->actingAs($manager)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Réceptionniste')
            ->assertSee('Invitation envoyée')
            ->assertSee('Rôles et permissions')
            ->assertSee('Rembourser ou supprimer un encaissement');

        $this->actingAs($manager)->get(route('admin.users.index', ['statut' => 'pending']))
            ->assertOk()
            ->assertSee('Nouvel Employé')
            ->assertDontSee('Réceptionniste');
    }

    public function test_invitation_link_is_shown_even_when_mail_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $manager = User::factory()->create();

        $response = $this->actingAs($manager)->post(route('admin.users.store'), [
            'name' => 'Jeanne Réception',
            'email' => 'jeanne@example.com',
            'role' => 'staff',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $invitation = session('invitation');
        $this->assertFalse($invitation['mailed']);
        $this->assertStringContainsString('/invitations/', $invitation['url']);
        $this->assertTrue(User::where('email', 'jeanne@example.com')->first()->isPendingInvitation());
    }

    public function test_new_invitation_link_invalidates_the_old_one(): void
    {
        Mail::fake();
        $manager = User::factory()->create();
        $invited = User::factory()->staff()->pendingInvitation()->create();
        $oldToken = $invited->invitation_token;

        $this->actingAs($manager)->post(route('admin.users.resend-invitation', $invited))->assertRedirect();

        $this->get(route('invitations.accept', $oldToken))->assertNotFound();
        $this->get(route('invitations.accept', $invited->fresh()->invitation_token))->assertOk();
    }

    public function test_successful_login_records_last_login(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-password'])->assertRedirect();

        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_deactivated_user_cannot_log_in_and_is_logged_out_of_open_session(): void
    {
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create(['password' => 'secret-password']);

        $this->actingAs($manager)->post(route('admin.users.deactivate', $staff))->assertSessionHas('status');
        $this->assertTrue($staff->fresh()->isDeactivated());

        $this->actingAs($staff->fresh())->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => $staff->email, 'password' => 'secret-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($manager)->post(route('admin.users.reactivate', $staff));
        $this->assertFalse($staff->fresh()->isDeactivated());
    }

    public function test_pending_invitation_cannot_log_in(): void
    {
        $invited = User::factory()->staff()->pendingInvitation()->create(['password' => 'secret-password']);

        $this->post(route('login'), ['email' => $invited->email, 'password' => 'secret-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_manager_cannot_change_own_role_or_deactivate_self(): void
    {
        $manager = User::factory()->create();
        User::factory()->create();

        $this->actingAs($manager)->put(route('admin.users.update', $manager), [
            'name' => $manager->name, 'email' => $manager->email, 'role' => 'staff',
        ])->assertSessionHas('error');
        $this->assertTrue($manager->fresh()->isManager());

        $this->actingAs($manager)->post(route('admin.users.deactivate', $manager))->assertSessionHas('error');
        $this->assertFalse($manager->fresh()->isDeactivated());
    }

    public function test_last_active_manager_cannot_be_deactivated_or_demoted(): void
    {
        $manager = User::factory()->create();
        $other = User::factory()->create();
        $other->update(['deactivated_at' => now()]);

        // $other is deactivated, so $manager is the last active manager — try acting as a second, active manager.
        $acting = User::factory()->create();
        $this->actingAs($acting)->post(route('admin.users.deactivate', $manager))->assertSessionHas('status');

        $this->actingAs($acting)->post(route('admin.users.deactivate', $other->fresh()))->assertSessionHas('status');
        $this->actingAs($acting)->put(route('admin.users.update', $acting), [
            'name' => $acting->name, 'email' => $acting->email, 'role' => 'staff',
        ])->assertSessionHas('error');

        $this->assertSame(1, User::activeManagers()->count());
    }

    public function test_user_with_activity_is_deactivated_not_deleted(): void
    {
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create();
        BookingRequest::factory()->create(['created_by' => $staff->id]);

        $this->actingAs($manager)->delete(route('admin.users.destroy', $staff))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $staff->id]);
    }

    public function test_pending_invitation_can_be_cancelled(): void
    {
        $manager = User::factory()->create();
        $invited = User::factory()->staff()->pendingInvitation()->create();

        $this->actingAs($manager)->delete(route('admin.users.destroy', $invited))->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $invited->id]);
    }

    public function test_user_edit_page_renders_with_activity(): void
    {
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($manager)->get(route('admin.users.edit', $staff))->assertOk()->assertSee('Désactiver le compte');
        $this->actingAs($manager)->get(route('admin.users.edit', $manager))->assertOk()->assertSee('Vous ne pouvez pas modifier votre propre rôle');
    }
}
