<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public site language: chosen with ?lang=fr|en and remembered in the session.
 * The extranet (admin, login, invitations) is French-only.
 */
class SetLocale
{
    public const SUPPORTED = ['fr', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $default = config('app.locale', 'fr');

        if ($this->isBackOffice($request)) {
            $this->apply($default);

            return $next($request);
        }

        $requested = $request->query('lang');
        if (is_string($requested) && in_array($requested, self::SUPPORTED, true)) {
            $request->session()->put('locale', $requested);
        }

        $locale = $request->session()->get('locale', $default);
        $this->apply(in_array($locale, self::SUPPORTED, true) ? $locale : $default);

        return $next($request);
    }

    private function isBackOffice(Request $request): bool
    {
        return $request->is('admin', 'admin/*', 'profile', 'login', 'logout', 'forgot-password', 'reset-password/*', 'reset-password', 'invitations/*', 'verify-email*', 'confirm-password', 'password', 'email/*');
    }

    private function apply(string $locale): void
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);
    }
}
