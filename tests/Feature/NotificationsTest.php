<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\NotificationController;
use App\Models\BookingRequest;
use App\Models\User;
use App\Notifications\ExtranetNotification;
use App\Notifications\LoginLockoutNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function notifyWithUrl(User $user, string $url): string
    {
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id,
            'type' => LoginLockoutNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['kind' => 'info', 'title' => 'T', 'body' => 'B', 'url' => $url]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    public function test_guests_cannot_reach_notifications(): void
    {
        $this->get(route('admin.notifications.summary'))->assertRedirect(route('login'));
        $this->get(route('admin.notifications.index'))->assertRedirect(route('login'));
    }

    public function test_summary_returns_unread_count_and_tasks_once(): void
    {
        $user = User::factory()->create();
        $this->notifyWithUrl($user, '/admin');
        BookingRequest::factory()->status(BookingRequest::STATUS_PENDING)->create();

        $this->actingAs($user)->getJson(route('admin.notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('todo', 1)
            ->assertJsonCount(1, 'items')
            ->assertJsonCount(1, 'tasks');
    }

    public function test_task_count_matches_task_list(): void
    {
        BookingRequest::factory()->status(BookingRequest::STATUS_PENDING)->count(3)->create();
        BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->stay(0, 2)->create();
        BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->stay(3, 5)->create();
        BookingRequest::factory()->status(BookingRequest::STATUS_CHECKED_IN)->stay(-2, 0)->create();
        BookingRequest::factory()->status(BookingRequest::STATUS_CHECKED_IN)->stay(-1, 3)->create();

        // 1 arrival today + 1 departure today + 1 "pending" line (3 pending requests count as one task)
        $this->assertSame(3, NotificationController::todayTaskCount());
        $this->assertCount(NotificationController::todayTaskCount(), NotificationController::todayTasks());
    }

    public function test_opening_a_notification_marks_it_read_and_redirects(): void
    {
        $user = User::factory()->create();
        $id = $this->notifyWithUrl($user, '/admin/reservations');

        $this->actingAs($user)->get(route('admin.notifications.open', $id))->assertRedirect('/admin/reservations');

        $this->assertNotNull(DB::table('notifications')->where('id', $id)->value('read_at'));
    }

    public function test_external_urls_fall_back_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        foreach (['https://evil.example/x', '//evil.example/x'] as $url) {
            $id = $this->notifyWithUrl($user, $url);
            $this->actingAs($user)->get(route('admin.notifications.open', $id))->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_a_user_cannot_open_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $id = $this->notifyWithUrl($owner, '/admin');

        $this->actingAs($other)->get(route('admin.notifications.open', $id))->assertNotFound();
    }

    public function test_mark_all_read(): void
    {
        $user = User::factory()->create();
        $this->notifyWithUrl($user, '/admin');
        $this->notifyWithUrl($user, '/admin');

        $this->actingAs($user)->postJson(route('admin.notifications.read-all'))->assertOk();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_polling_does_not_keep_the_session_alive(): void
    {
        config(['security.idle_timeout_minutes' => 30]);
        $user = User::factory()->create();
        $past = now()->subMinutes(10)->timestamp;

        $this->actingAs($user)->withSession(['last_activity_at' => $past])
            ->getJson(route('admin.notifications.summary'))->assertOk();
        $this->assertSame($past, session('last_activity_at'));

        $this->get(route('admin.dashboard'));
        $this->assertGreaterThan($past, session('last_activity_at'));
    }

    public function test_team_dispatch_reaches_managers_only_when_asked(): void
    {
        $manager = User::factory()->create();
        $staff = User::factory()->staff()->create();

        ExtranetNotification::dispatchToTeam(new LoginLockoutNotification('a@b.c', '127.0.0.1'), managersOnly: true);

        $this->assertSame(1, $manager->notifications()->count());
        $this->assertSame(0, $staff->notifications()->count());
    }

    public function test_prune_command_removes_only_old_read_notifications(): void
    {
        $user = User::factory()->create();
        $old = $this->notifyWithUrl($user, '/admin');
        $oldUnread = $this->notifyWithUrl($user, '/admin');
        $recent = $this->notifyWithUrl($user, '/admin');

        DB::table('notifications')->whereIn('id', [$old, $oldUnread])->update(['created_at' => now()->subDays(100)]);
        DB::table('notifications')->where('id', $old)->update(['read_at' => now()->subDays(95)]);
        DB::table('notifications')->where('id', $recent)->update(['read_at' => now()]);

        $this->artisan('notifications:prune')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$oldUnread, $recent], DB::table('notifications')->pluck('id')->all());
    }
}
