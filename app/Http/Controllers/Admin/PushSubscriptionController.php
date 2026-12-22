<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\WebPushSender;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PushSubscriptionController extends Controller
{
    private const MAX_DEVICES = 10;

    public function store(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2000', function (string $attribute, mixed $value, \Closure $fail) {
                if (! $this->isPushService((string) $value)) {
                    $fail('Ce service de notification n\'est pas reconnu.');
                }
            }],
            'public_key' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'auth_token' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
        ]);

        $user = $request->user();

        // The same browser may be reused by a colleague: the device follows the last one who enabled it.
        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashFor($validated['endpoint'])],
            [...$validated, 'user_id' => $user->id, 'device' => Str::limit((string) $request->userAgent(), 55)],
        );

        $keep = PushSubscription::where('user_id', $user->id)->latest('updated_at')->latest('id')->limit(self::MAX_DEVICES)->pluck('id');
        PushSubscription::where('user_id', $user->id)->whereNotIn('id', $keep)->delete();

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request)
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);

        PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', PushSubscription::hashFor($request->input('endpoint')))
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function test(Request $request, WebPushSender $sender)
    {
        $sent = $sender->send($request->user(), [
            'title' => 'Notifications activées',
            'body' => 'Vous recevrez ici les alertes d\'Ocean View.',
            'url' => route('admin.dashboard', absolute: false),
        ]);

        return response()->json(['sent' => $sent]);
    }

    public function preferences(Request $request)
    {
        $types = array_keys(config('webpush.types'));
        $validated = $request->validate(['types' => ['nullable', 'array'], 'types.*' => ['string', 'in:'.implode(',', $types)]]);

        $request->user()->forceFill([
            'notification_prefs' => collect($types)->mapWithKeys(fn ($type) => [$type => in_array($type, $validated['types'] ?? [], true)])->all(),
        ])->save();

        return back()->with('status', 'Préférences de notification enregistrées.');
    }

    private function isPushService(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        foreach (config('webpush.allowed_hosts') as $allowed) {
            if (str_starts_with($allowed, '.') ? str_ends_with($host, $allowed) : $host === $allowed) {
                return true;
            }
        }

        return false;
    }
}
