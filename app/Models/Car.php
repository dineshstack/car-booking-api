<?php

namespace App\Models;

use App\Enums\CarStatus;
use Carbon\CarbonInterface;
use Database\Factories\CarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['branch_id', 'plate', 'model', 'daily_rate_fils', 'status'])]
class Car extends Model
{
    /** @use HasFactory<CarFactory> */
    use HasFactory;

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Active cars with no blocking booking overlapping the given range.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAvailableBetween(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $query->where('status', CarStatus::Active)
            ->whereDoesntHave('bookings', fn (Builder $bookings) => $bookings
                ->blocking()
                ->overlapping($startsAt, $endsAt));
    }

    protected function casts(): array
    {
        return [
            'daily_rate_fils' => 'integer',
            'status' => CarStatus::class,
        ];
    }
}
