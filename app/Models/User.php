<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name', 'email', 'password', 'role',
    'invited_by', 'invitation_token', 'invitation_expires_at', 'invitation_accepted_at',
    'last_login_at', 'deactivated_at',
])]
#[Hidden(['password', 'remember_token', 'invitation_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MANAGER = 'manager';
    public const ROLE_STAFF = 'staff';

    public const INVITATION_DAYS = 7;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'invitation_expires_at' => 'datetime',
            'invitation_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'notification_prefs' => 'array',
        ];
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by');
    }

    public function createdReservations(): HasMany
    {
        return $this->hasMany(BookingRequest::class, 'created_by');
    }

    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    public function scopeActiveManagers(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_MANAGER)
            ->whereNull('deactivated_at')
            ->where(fn ($q) => $q->whereNull('invitation_token')->orWhereNotNull('invitation_accepted_at'));
    }

    /** Every alert is on until the user switches it off in their profile. */
    public function wantsPush(string $type): bool
    {
        return $this->notification_prefs[$type] ?? true;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function roleLabel(): string
    {
        return config("roles.roles.{$this->role}.label", $this->role);
    }

    public function isPendingInvitation(): bool
    {
        return ! is_null($this->invitation_token) && is_null($this->invitation_accepted_at);
    }

    public function invitationHasExpired(): bool
    {
        return $this->invitation_expires_at !== null && $this->invitation_expires_at->isPast();
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /** @return 'active'|'pending'|'expired'|'deactivated' */
    public function accountStatus(): string
    {
        return match (true) {
            $this->isDeactivated() => 'deactivated',
            $this->isPendingInvitation() && $this->invitationHasExpired() => 'expired',
            $this->isPendingInvitation() => 'pending',
            default => 'active',
        };
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('');
    }

    /** Whether the user left traces that must be kept (reservations entered, money received). */
    public function hasActivity(): bool
    {
        return $this->createdReservations()->exists() || $this->receivedPayments()->exists();
    }
}
