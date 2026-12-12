<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Profile pictures on the default storage disk, which is private. They are
 * personal data, so they are only reachable through a link that expires.
 */
final class ProfilePictures
{
    private const string DIRECTORY = 'profile-pictures';

    private const int LINK_TTL_MINUTES = 30;

    /**
     * @return string the path to keep in the database
     */
    public function store(UploadedFile $picture): string
    {
        // store() makes up a random name, so the client's file name is never used.
        $path = $picture->store(self::DIRECTORY);

        if ($path === false) {
            throw new RuntimeException('The profile picture could not be saved.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::delete($path);
        }
    }

    public function temporaryUrl(?string $path): ?string
    {
        return $path === null
            ? null
            : Storage::temporaryUrl($path, now()->addMinutes(self::LINK_TTL_MINUTES));
    }
}
