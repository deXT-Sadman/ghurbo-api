<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'code',
        'user_id',
        'departure_id',
        'status',
        'seats',
        'traveler_details',
        'total_amount',
        'hold_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'traveler_details' => 'array',
            'total_amount' => 'decimal:2',
            'hold_expires_at' => 'datetime',
        ];
    }

    /**
     * A booking can still be cancelled while pending payment or confirmed.
     */
    public function isCancellable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING_PAYMENT, self::STATUS_CONFIRMED], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(PackageDeparture::class, 'departure_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
