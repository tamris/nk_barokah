<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingCrewWage extends Model
{
    protected $fillable = [
        'booking_id',
        'wage_type_name',
        'unit',
        'length_m',
        'width_m',
        'meters',
        'rate_per_meter',
        'subtotal',
        'notes',
        'is_paid',
        'paid_at',
    ];

    protected $casts = [
        'length_m'       => 'decimal:2',
        'width_m'        => 'decimal:2',
        'meters'         => 'decimal:2',
        'rate_per_meter' => 'decimal:2',
        'subtotal'       => 'decimal:2',
        'is_paid'        => 'boolean',
        'paid_at'        => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
