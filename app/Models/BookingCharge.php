<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An extra added to a stay (restaurant, bar, laundry, damage...), billed with the accommodation. */
class BookingCharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_request_id',
        'category',
        'description',
        'quantity',
        'unit_price',
        'charged_on',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'charged_on' => 'date:Y-m-d',
    ];

    protected static function booted(): void
    {
        static::saving(function (BookingCharge $charge) {
            $charge->amount = $charge->quantity * (float) $charge->unit_price;
        });

        static::saved(fn (BookingCharge $charge) => $charge->bookingRequest->refreshExtrasAmount());
        static::deleted(fn (BookingCharge $charge) => $charge->bookingRequest->refreshExtrasAmount());
    }

    public function bookingRequest(): BelongsTo
    {
        return $this->belongsTo(BookingRequest::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return config("reservations.charge_categories.{$this->category}", $this->category);
    }
}
