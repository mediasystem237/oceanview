<?php

namespace App\Models;

use App\Support\GuestIdentity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Guest file: every reservation made with the same phone (or email) belongs to one guest.
 * Stats are computed from the reservations, never stored.
 */
class Guest extends Model
{
    use HasFactory;

    public const FLAG_VIP = 'vip';
    public const FLAG_WATCH = 'watch';
    public const FLAG_BLACKLIST = 'blacklist';

    /** Completed stays from which a guest counts as a regular. */
    public const LOYAL_AFTER = 2;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'nationality',
        'id_type',
        'id_number',
        'flag',
        'flag_reason',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saving(function (Guest $guest) {
            $guest->phone_normalized = GuestIdentity::phone($guest->phone);
            $guest->email_normalized = GuestIdentity::email($guest->email);
        });
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class)->latest('check_in');
    }

    /** Existing guest with this phone, otherwise this email. */
    public static function findMatching(?string $phone, ?string $email): ?self
    {
        $phone = GuestIdentity::phone($phone);
        $email = GuestIdentity::email($email);

        return ($phone ? self::where('phone_normalized', $phone)->first() : null)
            ?? ($email ? self::where('email_normalized', $email)->first() : null);
    }

    /**
     * Attach a reservation to its guest file, creating it if needed.
     *
     * Staff entries and later staff edits keep the latest contact details. A brand-new request from the
     * public website is unverified: it may only fill the blanks of an existing file, never replace data
     * the staff already trust (anyone can type someone else's phone number).
     */
    public static function attach(BookingRequest $booking): self
    {
        $existing = self::findMatching($booking->phone, $booking->email);

        $details = array_filter([
            'name' => $booking->name,
            'phone' => $booking->phone,
            'email' => $booking->email,
            'nationality' => $booking->guest_nationality,
            'id_type' => $booking->guest_id_type,
            'id_number' => $booking->guest_id_number,
        ], fn ($value) => filled($value));

        $untrusted = $existing && ! $booking->exists && $booking->source === BookingRequest::SOURCE_WEBSITE;
        if ($untrusted) {
            $details = array_filter($details, fn ($value, $key) => blank($existing->{$key}), ARRAY_FILTER_USE_BOTH);
        }

        $guest = $existing ?? new self();
        $guest->fill($details)->save();

        return $guest;
    }

    // ---- Flags ----------------------------------------------------------

    public function flagLabel(): ?string
    {
        return $this->flag ? config("reservations.guest_flags.{$this->flag}.label") : null;
    }

    public function flagBadge(): string
    {
        return config("reservations.guest_flags.{$this->flag}.badge", 'badge-ghost');
    }

    public function isBlacklisted(): bool
    {
        return $this->flag === self::FLAG_BLACKLIST;
    }

    // ---- Stats (from loaded reservations) -------------------------------

    private function bookings(): Collection
    {
        return $this->relationLoaded('bookingRequests') ? $this->bookingRequests : $this->bookingRequests()->with('payments')->get();
    }

    public function stays(): Collection
    {
        return $this->bookings()->whereIn('status', [BookingRequest::STATUS_CHECKED_IN, BookingRequest::STATUS_CHECKED_OUT]);
    }

    public function stayCount(): int
    {
        return $this->stays()->count();
    }

    public function nightCount(): int
    {
        return (int) $this->stays()->sum(fn (BookingRequest $b) => $b->nights());
    }

    /** Net amount actually collected from this guest. */
    public function totalSpent(): float
    {
        return (float) $this->bookings()->sum(fn (BookingRequest $b) => $b->amountPaid());
    }

    public function noShowCount(): int
    {
        return $this->bookings()->where('status', BookingRequest::STATUS_NO_SHOW)->count();
    }

    public function guestCancellationCount(): int
    {
        return $this->bookings()->where('status', BookingRequest::STATUS_CANCELLED)->where('cancelled_by', 'guest')->count();
    }

    public function lastStayDate(): ?\Illuminate\Support\Carbon
    {
        return $this->stays()->sortByDesc('check_in')->first()?->check_in;
    }

    public function isLoyal(): bool
    {
        return $this->stayCount() >= self::LOYAL_AFTER;
    }

    /** Worth a second look before confirming: flagged, or has already not shown up. */
    public function isAtRisk(): bool
    {
        return in_array($this->flag, [self::FLAG_WATCH, self::FLAG_BLACKLIST], true) || $this->noShowCount() > 0;
    }
}
