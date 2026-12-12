<?php

namespace App\Actions;

use App\Models\Profile;
use App\Repositories\Contracts\ProfileRepository;
use App\Support\ProfilePictures;
use Illuminate\Support\Arr;
use Throwable;

final readonly class CreateProfile
{
    public function __construct(
        private ProfileRepository $profiles,
        private ProfilePictures $pictures,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input; profile_picture is an UploadedFile, null or absent
     */
    public function handle(array $data): Profile
    {
        $picture = Arr::pull($data, 'profile_picture');
        $path = $picture === null ? null : $this->pictures->store($picture);

        try {
            return $this->profiles->create([...$data, 'profile_picture_path' => $path]);
        } catch (Throwable $e) {
            // A database rollback does not remove files, so clean up the upload here.
            $this->pictures->delete($path);

            throw $e;
        }
    }
}
