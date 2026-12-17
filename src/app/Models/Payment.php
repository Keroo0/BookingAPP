<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_id', 'type', 'amount', 'status', 'proof_path', 'proof_name', 'proof_mime', 'proof_size',
])]
class Payment extends Model
{
    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return HasMany<PaymentHistory, $this> */
    public function histories(): HasMany
    {
        return $this->hasMany(PaymentHistory::class);
    }
}
