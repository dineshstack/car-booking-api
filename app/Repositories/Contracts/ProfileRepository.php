<?php

namespace App\Repositories\Contracts;

use App\Exceptions\ProfileConflict;
use App\Models\Profile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProfileRepository
{
    /**
     * @return LengthAwarePaginator<int, Profile>
     */
    public function paginate(int $perPage): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws ProfileConflict when the user or the email already has a profile
     */
    public function create(array $attributes): Profile;

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws ProfileConflict when the email already has a profile
     */
    public function update(Profile $profile, array $attributes): Profile;

    public function delete(Profile $profile): void;
}
