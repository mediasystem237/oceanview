<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/** Extranet login journal: successful and failed sign-ins, lockouts, sign-outs. */
class LoginEvent extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const LOGIN = 'login';
    public const FAILED = 'failed';
    public const REFUSED = 'refused';
    public const LOCKOUT = 'lockout';
    public const LOGOUT = 'logout';
    public const IDLE_LOGOUT = 'idle_logout';

    public const TYPES = [
        self::LOGIN => ['label' => 'Connexion', 'badge' => 'badge-success badge-soft'],
        self::FAILED => ['label' => 'Échec', 'badge' => 'badge-warning badge-soft'],
        self::REFUSED => ['label' => 'Compte inactif', 'badge' => 'badge-warning'],
        self::LOCKOUT => ['label' => 'Blocage (trop d\'essais)', 'badge' => 'badge-error'],
        self::LOGOUT => ['label' => 'Déconnexion', 'badge' => 'badge-ghost'],
        self::IDLE_LOGOUT => ['label' => 'Déconnexion (inactivité)', 'badge' => 'badge-ghost'],
    ];

    protected $fillable = ['user_id', 'email', 'type', 'ip_address', 'user_agent'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $type, Request $request, ?User $user = null, ?string $email = null): self
    {
        return self::create([
            'user_id' => $user?->id ?? User::where('email', $email)->value('id'),
            'email' => mb_substr((string) ($email ?? $user?->email), 0, 255) ?: null,
            'type' => $type,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
        ]);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }

    public function typeBadge(): string
    {
        return self::TYPES[$this->type]['badge'] ?? 'badge-ghost';
    }

    /** Readable device, enough to spot an unknown machine (no fingerprinting library). */
    public function device(): string
    {
        $agent = (string) $this->user_agent;

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Navigateur inconnu',
        };
        $system = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => '',
        };

        return trim($browser.($system ? ' · '.$system : ''));
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(config('security.login_events_retention_days')));
    }
}
