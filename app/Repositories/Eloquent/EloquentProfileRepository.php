<?php

namespace App\Repositories\Eloquent;

use App\Exceptions\ProfileConflict;
use App\Models\Profile;
use App\Repositories\Contracts\ProfileRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;

final class EloquentProfileRepository implements ProfileRepository
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return Profile::query()->orderBy('id')->paginate($perPage);
    }

    public function create(array $attributes): Profile
    {
        // Validation checks for duplicates first, but two simultaneous requests can both
        // pass it. The unique indexes then reject the second one.
        try {
            return Profile::query()->create($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ProfileConflict::alreadyExists();
        }
    }

    public function update(Profile $profile, array $attributes): Profile
    {
        try {
            $profile->update($attributes);
        } catch (UniqueConstraintViolationException) {
            throw ProfileConflict::alreadyExists();
        }

        return $profile;
    }

    public function delete(Profile $profile): void
    {
        $profile->delete();
    }
}
