<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Another request took the same user or email between validation and saving.
 * Rendered as 409 Conflict in bootstrap/app.php.
 */
final class ProfileConflict extends RuntimeException
{
    public static function alreadyExists(): self
    {
        return new self('A profile with this user or email already exists.');
    }
}
