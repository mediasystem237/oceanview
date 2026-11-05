<?php

namespace App\Http\Middleware;

use App\Models\LoginEvent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extranet: signs the user out after `security.idle_timeout_minutes` without any request,
 * so a front-desk computer left open does not stay logged in.
 */
class LogoutIdleUsers
{
    private const KEY = 'last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $last = (int) $request->session()->get(self::KEY, 0);
        $limit = config('security.idle_timeout_minutes') * 60;

        if ($last > 0 && now()->timestamp - $last > $limit) {
            LoginEvent::record(LoginEvent::IDLE_LOGOUT, $request, $user);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Vous avez été déconnecté après '.config('security.idle_timeout_minutes').' minutes d\'inactivité.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 401)
                : redirect()->guest(route('login'))->with('status', $message);
        }

        // The bell polls every minute: that is not user activity, it must not keep the session alive.
        if (! $request->routeIs('admin.notifications.summary')) {
            $request->session()->put(self::KEY, now()->timestamp);
        }

        return $next($request);
    }
}
