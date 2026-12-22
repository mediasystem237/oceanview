<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoginEventController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(LoginEvent::TYPES))],
            'user' => ['nullable', 'integer'],
            'alerts' => ['nullable', 'boolean'],
        ]);

        $events = LoginEvent::with('user')
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['user'] ?? null, fn ($q, $user) => $q->where('user_id', $user))
            ->when($filters['alerts'] ?? false, fn ($q) => $q->whereIn('type', [LoginEvent::FAILED, LoginEvent::LOCKOUT, LoginEvent::REFUSED]))
            ->latest('created_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $since = now()->subDays(7);

        return view('admin.login-events.index', [
            'events' => $events,
            'filters' => $filters,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'summary' => [
                'logins' => LoginEvent::where('type', LoginEvent::LOGIN)->where('created_at', '>=', $since)->count(),
                'failed' => LoginEvent::where('type', LoginEvent::FAILED)->where('created_at', '>=', $since)->count(),
                'lockouts' => LoginEvent::where('type', LoginEvent::LOCKOUT)->where('created_at', '>=', $since)->count(),
                'ips' => LoginEvent::where('type', LoginEvent::LOGIN)->where('created_at', '>=', $since)->distinct()->count('ip_address'),
            ],
        ]);
    }
}
