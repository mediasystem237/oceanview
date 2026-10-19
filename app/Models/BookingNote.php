<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingNote extends Model
{
    public const TYPE_NOTE = 'note';
    public const TYPE_INCIDENT = 'incident';

    protected $fillable = [
        'booking_request_id',
        'user_id',
        'type',
        'category',
        'body',
    ];

    public function bookingRequest(): BelongsTo
    {
        return $this->belongsTo(BookingRequest::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isIncident(): bool
    {
        return $this->type === self::TYPE_INCIDENT;
    }

    public function categoryLabel(): ?string
    {
        return $this->category ? config("reservations.incident_categories.{$this->category}", $this->category) : null;
    }
}
