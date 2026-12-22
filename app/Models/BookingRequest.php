<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reservation. The table keeps its historical name (booking_requests);
 * a row starts as a request from the website or is created by the staff.
 */
class BookingRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_NO_SHOW = 'no_show';
    public const STATUS_REFUSED = 'refused';

    /** Statuses that lock the calendar for new requests. */
    public const BLOCKING_STATUSES = [self::STATUS_CONFIRMED, self::STATUS_CHECKED_IN];

    /** Statuses that count as a sold night (calendar grid, occupancy, revenue). */
    public const OCCUPIED_STATUSES = [self::STATUS_CONFIRMED, self::STATUS_CHECKED_IN, self::STATUS_CHECKED_OUT];

    public const SOURCE_WEBSITE = 'website';

    protected $fillable = [
        'unit_id',
        'check_in',
        'check_out',
        'guests',
        'name',
        'email',
        'phone',
        'guest_nationality',
        'guest_id_type',
        'guest_id_number',
        'message',
        'status',
        'source',
        'locale',
        'total_amount',
        'discount_amount',
        'deposit_amount',
        'price_breakdown',
        'cancellation_reason',
        'cancelled_by',
        'confirmed_at',
        'checked_in_at',
        'checked_out_at',
        'cancelled_at',
        'no_show_at',
        'created_by',
    ];

    protected $casts = [
        'check_in' => 'date:Y-m-d',
        'check_out' => 'date:Y-m-d',
        'total_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'extras_amount' => 'decimal:2',
        'price_breakdown' => 'array',
        'confirmed_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'no_show_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Every reservation belongs to a guest file, matched on phone then email.
        static::saving(function (BookingRequest $booking) {
            if (! $booking->guest_id || $booking->isDirty(['name', 'phone', 'email', 'guest_nationality', 'guest_id_type', 'guest_id_number'])) {
                $booking->guest_id = Guest::attach($booking)->id;
            }
        });

        static::created(function (BookingRequest $booking) {
            if (! $booking->reference) {
                $booking->forceFill([
                    'reference' => 'OV-'.$booking->created_at->format('ym').'-'.str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class)->orderBy('charged_on')->orderBy('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(BookingNote::class)->latest();
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(BookingStatusChange::class)->latest()->latest('id');
    }

    public function scopeOccupied(Builder $query): Builder
    {
        return $query->whereIn('status', self::OCCUPIED_STATUSES);
    }

    /** SQL twins of amountDue() / amountPaid() (see paymentStatus()), for lists that must not load every reservation. */
    private const SQL_PAID = "(SELECT COALESCE(SUM(CASE WHEN p.type = 'refund' THEN -p.amount ELSE p.amount END), 0) FROM payments p WHERE p.booking_request_id = booking_requests.id)";

    private const SQL_DUE = '((CASE WHEN COALESCE(booking_requests.total_amount, 0) - COALESCE(booking_requests.discount_amount, 0) > 0 THEN COALESCE(booking_requests.total_amount, 0) - COALESCE(booking_requests.discount_amount, 0) ELSE 0 END) + COALESCE(booking_requests.extras_amount, 0))';

    /** Same buckets as paymentStatus(): not_priced, unpaid, partial, overpaid, paid. */
    public function scopeWherePaymentStatus(Builder $query, string $status): Builder
    {
        $paid = 'ROUND('.self::SQL_PAID.', 2)';
        $due = 'ROUND('.self::SQL_DUE.', 2)';

        return match ($status) {
            'not_priced' => $query->whereNull('booking_requests.total_amount'),
            'unpaid' => $query->whereNotNull('booking_requests.total_amount')->whereRaw("$paid <= 0 AND $due > 0"),
            'partial' => $query->whereNotNull('booking_requests.total_amount')->whereRaw("$paid < $due AND NOT ($paid <= 0 AND $due > 0)"),
            'overpaid' => $query->whereNotNull('booking_requests.total_amount')->whereRaw("$paid > $due"),
            'paid' => $query->whereNotNull('booking_requests.total_amount')->whereRaw("$paid = $due"),
            default => $query,
        };
    }

    /**
     * Number of reservations with money still due and the total left to collect
     * (confirmed, in-house or finished stays that are priced).
     *
     * @return array{count: int, total: float}
     */
    public static function outstandingSummary(): array
    {
        $balance = 'ROUND('.self::SQL_DUE.' - '.self::SQL_PAID.', 2)';

        $row = static::query()
            ->whereIn('status', [self::STATUS_CONFIRMED, self::STATUS_CHECKED_IN, self::STATUS_CHECKED_OUT])
            ->whereNotNull('total_amount')
            ->whereRaw("$balance > 0")
            ->selectRaw("COUNT(*) AS aggregate_count, COALESCE(SUM($balance), 0) AS aggregate_total")
            ->first();

        return ['count' => (int) $row->aggregate_count, 'total' => (float) $row->aggregate_total];
    }

    /** Reservations whose stay overlaps [from, to). */
    public function scopeOverlapping(Builder $query, string $from, string $to): Builder
    {
        return $query->where('check_in', '<', $to)->where('check_out', '>', $from);
    }

    /** Signed link letting the guest view and manage this reservation without an account. */
    public function guestUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('guest.booking.show', ['reference' => $this->reference]);
    }

    public function guestCanCancel(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true)
            && $this->check_in->isAfter(today());
    }

    public function nights(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }

    // ---- Status ---------------------------------------------------------

    public function statusLabel(): string
    {
        return config("reservations.statuses.{$this->status}.label", $this->status);
    }

    /** @return array<int, string> */
    public function allowedTransitions(): array
    {
        return config("reservations.transitions.{$this->status}", []);
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_CHECKED_IN], true);
    }

    public function sourceLabel(): string
    {
        return config("reservations.sources.{$this->source}", $this->source);
    }

    // ---- Money ----------------------------------------------------------

    /** Accommodation only, after discount (occupancy, ADR and revenue reports), or null while not priced. */
    public function accommodationDue(): ?float
    {
        if ($this->total_amount === null) {
            return null;
        }

        return max(0, (float) $this->total_amount - (float) $this->discount_amount);
    }

    public function extrasTotal(): float
    {
        return (float) $this->extras_amount;
    }

    /** Everything the guest owes: accommodation plus extras, or null while the stay is not priced. */
    public function amountDue(): ?float
    {
        $accommodation = $this->accommodationDue();

        return $accommodation === null ? null : $accommodation + $this->extrasTotal();
    }

    public function refreshExtrasAmount(): void
    {
        $this->forceFill(['extras_amount' => (float) $this->charges()->sum('amount')])->saveQuietly();
    }

    public function amountPaid(): float
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return (float) $payments->sum(fn (Payment $payment) => $payment->signedAmount());
    }

    public function balance(): ?float
    {
        $due = $this->amountDue();

        return $due === null ? null : $due - $this->amountPaid();
    }

    public function paymentStatus(): string
    {
        $due = $this->amountDue();
        $paid = $this->amountPaid();

        return match (true) {
            $due === null => 'not_priced',
            $paid <= 0 && $due > 0 => 'unpaid',
            $paid < $due => 'partial',
            $paid > $due => 'overpaid',
            default => 'paid',
        };
    }

    public static function suggestedDeposit(?float $total): ?float
    {
        if ($total === null) {
            return null;
        }

        $percentage = (int) (HotelSetting::cached()?->deposit_percentage ?? 30);

        return round($total * $percentage / 100, -2);
    }

    /** Nights of this stay that fall within [from, to). */
    public function nightsWithin(string $from, string $to): int
    {
        $start = max($this->check_in->toDateString(), $from);
        $end = min($this->check_out->toDateString(), $to);

        return $start < $end ? (int) \Illuminate\Support\Carbon::parse($start)->diffInDays(\Illuminate\Support\Carbon::parse($end)) : 0;
    }
}
