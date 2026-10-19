<?php

namespace Tests\Feature;

use App\Models\LoginEvent;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        $this->assertFalse($response->headers->has('Strict-Transport-Security'), 'HSTS only over HTTPS.');
    }

    public function test_csp_and_hsts_when_enabled_over_https(): void
    {
        config(['security.csp.enabled' => true]);

        $response = $this->get('https://localhost/');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'unsafe-eval'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('upgrade-insecure-requests', $csp);
        $this->assertStringContainsString('max-age=31536000', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_csp_can_run_in_report_only_mode(): void
    {
        config(['security.csp.enabled' => true, 'security.csp.report_only' => true]);

        $response = $this->get('/');

        $this->assertTrue($response->headers->has('Content-Security-Policy-Report-Only'));
        $this->assertFalse($response->headers->has('Content-Security-Policy'));
    }

    public function test_views_contain_no_inline_event_handlers(): void
    {
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')
                && preg_match('/\son(click|submit|change|input|load|focus|blur|key\w+|mouse\w+)=/i', file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getPathname();
            }
        }

        $this->assertSame([], $offenders, 'Inline on* handlers are blocked by the CSP: use data-confirm, data-open-dialog, data-close-dialog or Alpine.');
    }

    public function test_back_office_pages_are_not_cached(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_login_journal_records_success_failure_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'gerant@example.com']);

        $this->post(route('login'), ['email' => 'gerant@example.com', 'password' => 'mauvais']);
        $this->post(route('login'), ['email' => 'inconnu@example.com', 'password' => 'x']);
        $this->post(route('login'), ['email' => 'gerant@example.com', 'password' => 'password'])->assertRedirect();
        $this->post(route('logout'));

        $this->assertSame(
            [LoginEvent::FAILED, LoginEvent::FAILED, LoginEvent::LOGIN, LoginEvent::LOGOUT],
            LoginEvent::orderBy('id')->pluck('type')->all(),
        );
        $this->assertSame($user->id, LoginEvent::first()->user_id, 'A failure on a known email is linked to the account.');
        $this->assertNull(LoginEvent::where('email', 'inconnu@example.com')->value('user_id'));
    }

    public function test_deactivated_account_is_journaled_as_refused_not_as_login(): void
    {
        User::factory()->create(['email' => 'ancien@example.com', 'deactivated_at' => now()]);

        $this->post(route('login'), ['email' => 'ancien@example.com', 'password' => 'password']);

        $this->assertSame([LoginEvent::REFUSED], LoginEvent::pluck('type')->all());
        $this->assertGuest();
    }

    public function test_lockout_is_journaled(): void
    {
        User::factory()->create(['email' => 'cible@example.com']);

        foreach (range(1, 6) as $attempt) {
            $this->post(route('login'), ['email' => 'cible@example.com', 'password' => 'faux'.$attempt]);
        }

        $this->assertTrue(LoginEvent::where('type', LoginEvent::LOCKOUT)->exists());
    }

    public function test_remember_me_is_ignored(): void
    {
        User::factory()->create(['email' => 'gerant@example.com']);

        $response = $this->post(route('login'), ['email' => 'gerant@example.com', 'password' => 'password', 'remember' => 'on']);

        $this->assertEmpty(collect($response->headers->getCookies())->filter(fn ($c) => str_starts_with($c->getName(), 'remember_web_')));
    }

    public function test_idle_user_is_logged_out_of_the_extranet(): void
    {
        $user = User::factory()->create();
        config(['security.idle_timeout_minutes' => 30]);

        $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subMinutes(31)->timestamp])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertTrue(LoginEvent::where('type', LoginEvent::IDLE_LOGOUT)->where('user_id', $user->id)->exists());
    }

    public function test_activity_keeps_the_session_alive(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['last_activity_at' => now()->subMinutes(10)->timestamp])
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertAuthenticated();
    }

    public function test_only_the_manager_sees_the_login_journal(): void
    {
        $manager = User::factory()->create();
        LoginEvent::create(['user_id' => $manager->id, 'email' => $manager->email, 'type' => LoginEvent::LOGIN, 'ip_address' => '41.202.207.1', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36']);

        $this->actingAs(User::factory()->staff()->create())->get(route('admin.login-events.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.login-events.index'))
            ->assertOk()
            ->assertSee('41.202.207.1')
            ->assertSee('Chrome · Windows');
    }

    public function test_old_login_events_are_pruned(): void
    {
        $old = LoginEvent::create(['type' => LoginEvent::FAILED, 'email' => 'x@example.com']);
        $old->forceFill(['created_at' => now()->subDays(200)])->save();
        LoginEvent::create(['type' => LoginEvent::FAILED, 'email' => 'y@example.com']);

        Artisan::call('model:prune', ['--model' => [LoginEvent::class]]);

        $this->assertSame(['y@example.com'], LoginEvent::pluck('email')->all());
    }

    public function test_public_site_still_renders_with_csp_enabled(): void
    {
        config(['security.csp.enabled' => true]);
        Unit::factory()->create();

        $this->get(route('units.index'))->assertOk();
    }
}
