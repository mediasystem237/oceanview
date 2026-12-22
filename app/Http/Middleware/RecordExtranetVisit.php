<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RecordExtranetVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Pages a person opened: not form posts, nor the bell that refreshes itself every minute.
        if ($request->isMethod('GET') && ! $request->expectsJson() && $response->isSuccessful() && $request->user()) {
            try {
                DB::table('extranet_visits')->insertOrIgnore([
                    'user_id' => $request->user()->id,
                    'visited_on' => today()->toDateString(),
                    'hour' => now()->hour,
                    'section' => explode('.', (string) $request->route()?->getName())[1] ?? 'other',
                ]);
            } catch (\Throwable $e) {
                report($e); // never breaks the page
            }
        }

        return $response;
    }
}
