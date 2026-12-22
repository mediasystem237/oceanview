<?php

namespace App\Http\Middleware;

use App\Support\Currency;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Public site: ?devise=XAF|EUR|USD, remembered in the session (display only, payments stay in FCFA). */
class SetCurrency
{
    public function handle(Request $request, Closure $next): Response
    {
        $requested = strtoupper((string) $request->query('devise'));

        if ($requested !== '' && in_array($requested, Currency::available(), true)) {
            $request->session()->put(Currency::SESSION_KEY, $requested);
        }

        return $next($request);
    }
}
