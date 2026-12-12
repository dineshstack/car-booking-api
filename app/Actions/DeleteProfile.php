<?php

namespace App\Actions;

use App\Models\Profile;
use App\Repositories\Contracts\ProfileRepository;
use App\Support\ProfilePictures;

final readonly class DeleteProfile
{
    public function __construct(
        private ProfileRepository $profiles,
        private ProfilePictures $pictures,
    ) {}

    /**
     * Removes the row and the photo for good: this is personal data, so no soft delete.
     */
    public function handle(Profile $profile): void
    {
        $this->profiles->delete($profile);
        $this->pictures->delete($profile->profile_picture_path);
    }
}
