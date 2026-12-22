<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => ['title' => 'Nouvelle demande', 'body' => 'Test', 'url' => '/admin'],
        ]);
    }

    public function test_one_notification_can_be_marked_as_read_or_deleted(): void
    {
        $user = User::factory()->create();
        [$first, $second] = [$this->notify($user), $this->notify($user)];

        $this->actingAs($user)->postJson(route('admin.notifications.read', $first->id))->assertOk();
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($second->fresh()->read_at);

        $this->actingAs($user)->deleteJson(route('admin.notifications.destroy', $first->id))->assertOk();
        $this->assertModelMissing($first);
        $this->assertModelExists($second);
    }

    public function test_clearing_all_leaves_the_other_accounts_alone(): void
    {
        [$me, $colleague] = User::factory()->count(2)->create();
        $this->notify($me);
        $theirs = $this->notify($colleague);

        $this->actingAs($me)->deleteJson(route('admin.notifications.destroy', $theirs->id))->assertNotFound();
        $this->actingAs($me)->postJson(route('admin.notifications.read', $theirs->id))->assertNotFound();
        $this->actingAs($me)->deleteJson(route('admin.notifications.destroy-all'))->assertOk();

        $this->assertSame(0, $me->notifications()->count());
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_the_page_and_the_bell_offer_the_actions(): void
    {
        $user = User::factory()->create();
        $notification = $this->notify($user);

        $this->actingAs($user)->get(route('admin.notifications.index'))->assertOk()
            ->assertSee('Tout effacer')->assertSee(route('admin.notifications.destroy', $notification->id), false);
        $this->actingAs($user)->getJson(route('admin.notifications.summary'))->assertOk()
            ->assertJsonPath('items.0.deleteUrl', route('admin.notifications.destroy', $notification->id));
    }
}
