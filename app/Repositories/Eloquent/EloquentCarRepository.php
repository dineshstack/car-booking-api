<?php

namespace App\Repositories\Eloquent;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Repositories\Contracts\CarRepository;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentCarRepository implements CarRepository
{
    public function paginateAvailableBetween(
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        int $perPage,
    ): LengthAwarePaginator {
        return Car::query()
            ->where('status', CarStatus::Active)
            ->whereDoesntHave('bookings', fn (Builder $bookings) => $bookings
                ->blocking()
                ->overlapping($startsAt, $endsAt))
            ->with('branch')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findAndLock(int $carId): Car
    {
        return Car::query()->lockForUpdate()->findOrFail($carId);
    }
}
