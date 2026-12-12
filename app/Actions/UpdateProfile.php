<?php

namespace App\Actions;

use App\Models\Profile;
use App\Repositories\Contracts\ProfileRepository;
use App\Support\ProfilePictures;
use Illuminate\Support\Arr;
use Throwable;

final readonly class UpdateProfile
{
    public function __construct(
        private ProfileRepository $profiles,
        private ProfilePictures $pictures,
    ) {}

    /**
     * Leaving profile_picture out keeps the current picture; sending null removes it.
     *
     * @param  array<string, mixed>  $data  validated input, holding only the fields to change
     */
    public function handle(Profile $profile, array $data): Profile
    {
        if (! array_key_exists('profile_picture', $data)) {
            return $this->profiles->update($profile, $data);
        }

        $picture = Arr::pull($data, 'profile_picture');
        $oldPath = $profile->profile_picture_path;
        $newPath = $picture === null ? null : $this->pictures->store($picture);

        try {
            $profile = $this->profiles->update($profile, [...$data, 'profile_picture_path' => $newPath]);
        } catch (Throwable $e) {
            $this->pictures->delete($newPath);

            throw $e;
        }

        // Only now is the old file unused. Deleting it earlier could lose it if the update failed.
        $this->pictures->delete($oldPath);

        return $profile;
    }
}
