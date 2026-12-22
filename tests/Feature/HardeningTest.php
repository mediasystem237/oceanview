<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\ExtranetNotification;
use App\Notifications\LoginLockoutNotification;
use App\Notifications\NewBookingRequestNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Notifications must never break the caller; the auth forms must not leak accounts. */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_booking_still_succeeds_when_notifications_blow_up(): void
    {
        Mail::fake();
        $unit = Unit::factory()->create(['capacity' => 2]);
        User::factory()->create();

        // The table is gone: the bell cannot be written, the booking must still be saved.
        DB::statement('DROP TABLE notifications');

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'guests' => 1,
            'name' => 'Client Test',
            'email' => 'client@example.com',
            'phone' => '237655000111',
        ])->assertRedirect(route('booking-requests.thank-you'));

        $this->assertSame(1, BookingRequest::count());
    }

    public function test_a_failing_builder_closure_does_not_throw(): void
    {
        ExtranetNotification::dispatchToTeam(fn () => throw new \RuntimeException('boom'));

        $this->assertTrue(true);
    }

    public function test_new_booking_request_notifies_active_team_members_only(): void
    {
        Mail::fake();
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $deactivated = User::factory()->create(['deactivated_at' => now()]);
        $invited = User::factory()->pendingInvitation()->create();
        $unit = Unit::factory()->create(['capacity' => 2]);

        $this->post(route('booking-requests.store'), [
            'unit_id' => $unit->id,
            'check_in' => now()->addDays(3)->toDateString(),
            'check_out' => now()->addDays(5)->toDateString(),
            'guests' => 1,
            'name' => 'Client Test',
            'email' => 'client@example.com',
            'phone' => '237655000222',
        ]);

        $this->assertSame(1, $manager->notifications()->where('type', NewBookingRequestNotification::class)->count());
        $this->assertSame(1, $staff->notifications()->count());
        $this->assertSame(0, $deactivated->notifications()->count());
        $this->assertSame(0, $invited->notifications()->count());
    }

    public function test_guest_cancellation_notifies_the_team(): void
    {
        Mail::fake();
        $manager = User::factory()->create();
        $booking = BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->create(['check_in' => now()->addDays(20), 'check_out' => now()->addDays(22)]);

        $this->post(URL::signedRoute('guest.booking.cancel', ['reference' => $booking->reference]), ['confirm' => '1', 'reason' => 'Imprévu'])->assertRedirect();

        $this->assertSame(1, $manager->notifications()->count());
    }

    public function test_lockout_alerts_managers_once_per_ip_even_when_the_email_changes(): void
    {
        Cache::flush();
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create();

        foreach (range(1, 3) as $n) {
            $email = "cible{$n}@example.com";
            foreach (range(1, 6) as $try) {
                $this->post('/login', ['email' => $email, 'password' => 'mauvais']);
            }
        }

        $this->assertSame(1, $manager->notifications()->where('type', LoginLockoutNotification::class)->count());
        $this->assertSame(0, $staff->notifications()->count(), 'Security alerts are for managers.');
    }

    public function test_lockout_notification_truncates_the_attacker_supplied_email(): void
    {
        $manager = User::factory()->create();

        ExtranetNotification::dispatchToTeam(new LoginLockoutNotification(str_repeat('a', 500).'@x.test', '10.0.0.1'), managersOnly: true);

        $body = $manager->notifications()->first()->data['body'];
        $this->assertLessThanOrEqual(120, mb_strlen($body));
    }

    public function test_open_rejects_backslash_tricks(): void
    {
        $user = User::factory()->create();

        foreach (['/\\evil.example', '/ok\\path'] as $url) {
            $id = (string) Str::uuid();
            DB::table('notifications')->insert([
                'id' => $id, 'type' => LoginLockoutNotification::class, 'notifiable_type' => User::class, 'notifiable_id' => $user->id,
                'data' => json_encode(['kind' => 'info', 'title' => 'T', 'body' => 'B', 'url' => $url]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->actingAs($user)->get(route('admin.notifications.open', $id))->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_prune_keeps_old_notifications_that_were_read_recently(): void
    {
        $user = User::factory()->create();
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id, 'type' => LoginLockoutNotification::class, 'notifiable_type' => User::class, 'notifiable_id' => $user->id,
            'data' => '{}', 'read_at' => now()->subDay(), 'created_at' => now()->subDays(200), 'updated_at' => now(),
        ]);

        $this->artisan('notifications:prune')->assertSuccessful();

        $this->assertSame(1, DB::table('notifications')->count());
    }

    public function test_forgot_password_gives_the_same_answer_for_unknown_and_known_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'personne@example.com']);

        $known->assertSessionHas('status')->assertSessionHasNoErrors();
        $unknown->assertSessionHas('status')->assertSessionHasNoErrors();
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_forgot_password_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => "x{$i}@example.com"])->assertSessionHasNoErrors();
        }

        $this->post('/forgot-password', ['email' => 'x6@example.com'])->assertStatus(429);
    }

    public function test_changing_the_email_requires_the_current_password(): void
    {
        $user = User::factory()->create(['email' => 'avant@example.com']);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'apres@example.com'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'apres@example.com', 'current_password' => 'faux'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('avant@example.com', $user->refresh()->email);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'apres@example.com', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame('apres@example.com', $user->refresh()->email);
    }

    public function test_changing_only_the_name_needs_no_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'Nouveau Nom', 'email' => $user->email])->assertSessionHasNoErrors();

        $this->assertSame('Nouveau Nom', $user->refresh()->name);
    }

    public function test_visitor_sees_the_currency_note_on_the_page(): void
    {
        $this->get('/?devise=EUR')->assertSee('parité fixe', false);
        $this->get('/?devise=XAF')->assertDontSee('parité fixe', false);
    }
}
