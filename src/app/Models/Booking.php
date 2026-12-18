<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_code', 'court_id', 'customer_id', 'date', 'start_time', 'end_time', 'duration',
    'hourly_rate', 'total_amount', 'dp_amount', 'status', 'expires_at', 'period', 'reschedule',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'expires_at' => 'datetime',
            'reschedule' => 'array',
        ];
    }

    /** @return BelongsTo<Court, $this> */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    #[Scope]
    protected function holding(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::holding())
            ->where(function (Builder $query): void {
                $query->where('status', '!=', BookingStatus::PendingPayment->value)
                    ->orWhere('expires_at', '>', CarbonImmutable::now('UTC'));
            });
    }
}
