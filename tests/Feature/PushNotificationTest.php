<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    /** Messages "sent", without calling any push service. */
    private function fakeSender(): \ArrayObject
    {
        $sent = new \ArrayObject;
        $this->app->instance(WebPushSender::class, new class($sent) extends WebPushSender
        {
            public function __construct(private \ArrayObject $sent) {}

            public function send(User $user, array $message): int
            {
                $this->sent[] = ['user' => $user->id, ...$message];

                return 1;
            }
        });

        return $sent;
    }

    private function subscription(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
    {
        return ['endpoint' => $endpoint, 'public_key' => 'BPublicKey_-123', 'auth_token' => 'authToken_-1'];
    }

    public function test_a_device_is_saved_once_and_follows_the_last_user(): void
    {
        [$first, $second] = User::factory()->count(2)->create();

        $this->actingAs($first)->postJson(route('admin.push.subscribe'), $this->subscription())->assertOk();
        $this->actingAs($second)->postJson(route('admin.push.subscribe'), $this->subscription())->assertOk();

        $this->assertSame(1, PushSubscription::count());
        $this->assertSame($second->id, PushSubscription::first()->user_id);

        $this->actingAs($first)->deleteJson(route('admin.push.unsubscribe'), ['endpoint' => $this->subscription()['endpoint']])->assertOk();
        $this->assertSame(1, PushSubscription::count(), 'Nobody removes the device of a colleague.');
    }

    public function test_only_known_push_services_are_accepted(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://evil.example/x', 'https://fcm.googleapis.com.evil.example/x'] as $url) {
            $this->postJson(route('admin.push.subscribe'), $this->subscription($url))->assertUnprocessable();
        }
        $this->postJson(route('admin.push.subscribe'), $this->subscription('https://web.push.apple.com/abc'))->assertOk();
    }

    public function test_guests_cannot_subscribe(): void
    {
        $this->postJson(route('admin.push.subscribe'), $this->subscription())->assertUnauthorized();
    }

    public function test_contact_message_is_pushed_to_those_who_want_it(): void
    {
        Mail::fake();
        $sent = $this->fakeSender();
        $wants = User::factory()->create();
        $muted = User::factory()->create();
        $this->actingAs($muted)->put(route('admin.push.preferences'), ['types' => ['booking']])->assertSessionHasNoErrors();
        auth()->logout();

        $this->post(route('contact.store'), ['name' => 'Awa', 'email' => 'awa@example.com', 'message' => 'Bonjour, une chambre ?'])
            ->assertSessionHasNoErrors();

        $this->assertSame([$wants->id], array_column($sent->getArrayCopy(), 'user'));
        $this->assertSame('Message de Awa', $sent[0]['title']);
        $this->assertSame(1, $muted->notifications()->count(), 'The bell keeps every alert.');
    }

    public function test_pending_requests_are_reminded_once_after_two_hours(): void
    {
        $sent = $this->fakeSender();
        User::factory()->create();
        BookingRequest::factory()->status(BookingRequest::STATUS_PENDING)->create(['created_at' => now()->subHours(3)]);
        BookingRequest::factory()->status(BookingRequest::STATUS_PENDING)->create();

        $this->artisan('notifications:remind-pending')->assertSuccessful();
        $this->artisan('notifications:remind-pending')->assertSuccessful();
        // Once only: terminate() replays every callback registered so far.
        $this->app->terminate();

        $this->assertCount(1, $sent);
        $this->assertSame('1 demande(s) sans réponse', $sent[0]['title']);
    }

    public function test_morning_summary_is_sent_only_when_there_is_something(): void
    {
        $sent = $this->fakeSender();
        User::factory()->create();

        $this->artisan('notifications:daily-digest')->assertSuccessful();
        $this->app->terminate();
        $this->assertCount(0, $sent);

        BookingRequest::factory()->status(BookingRequest::STATUS_CONFIRMED)->stay(0, 2)->create();
        $this->artisan('notifications:daily-digest')->assertSuccessful();
        $this->app->terminate();

        $this->assertSame('1 arrivée(s)', $sent[0]['body']);
    }

    public function test_sender_does_nothing_without_keys_or_devices(): void
    {
        $user = User::factory()->create();
        $message = ['title' => 'T', 'body' => 'B', 'url' => '/admin'];

        $this->assertSame(0, app(WebPushSender::class)->send($user, $message));
    }

    public function test_profile_shows_the_notification_settings(): void
    {
        config(['webpush.public_key' => 'BKey']);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_STAFF]))->get(route('profile.edit'))
            ->assertOk()->assertSee('Activer sur cet appareil')->assertDontSee('Connexion bloquée');
    }
}
