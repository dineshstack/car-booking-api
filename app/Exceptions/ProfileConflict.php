<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Another request took the same user or email between validation and saving.
 * The parent class makes it a 409 response, and keeps it out of the error log.
 */
final class ProfileConflict extends ConflictHttpException
{
    public static function alreadyExists(): self
    {
        return new self('A profile with this user or email already exists.');
    }
}
