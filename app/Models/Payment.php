<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    public const TYPE_PAYMENT = 'payment';
    public const TYPE_REFUND = 'refund';

    protected $fillable = [
        'booking_request_id',
        'type',
        'amount',
        'method',
        'reference',
        'paid_at',
        'note',
        'received_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'date:Y-m-d',
    ];

    public function bookingRequest(): BelongsTo
    {
        return $this->belongsTo(BookingRequest::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isRefund(): bool
    {
        return $this->type === self::TYPE_REFUND;
    }

    /** Positive for money received, negative for money given back. */
    public function signedAmount(): float
    {
        return $this->isRefund() ? -(float) $this->amount : (float) $this->amount;
    }

    public function methodLabel(): string
    {
        return config("reservations.payment_methods.{$this->method}", $this->method);
    }

    public function receiptNumber(): string
    {
        return ($this->isRefund() ? 'RB-' : 'RC-').$this->paid_at->format('ym').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
