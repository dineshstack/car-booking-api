<?php

namespace App\Repositories\Contracts;

use App\Models\Car;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

interface CarRepository
{
    /**
     * Rentable cars that are free for the whole range, with their branch loaded.
     *
     * @return LengthAwarePaginator<int, Car>
     */
    public function paginateAvailableBetween(
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        int $perPage,
    ): LengthAwarePaginator;

    /**
     * Lock the car until the surrounding transaction ends. Call it inside DB::transaction().
     *
     * @throws ModelNotFoundException
     */
    public function findAndLock(int $carId): Car;
}
