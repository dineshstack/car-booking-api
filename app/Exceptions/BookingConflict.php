<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * The request is valid, but the booking's current state does not allow it.
 * The parent class makes it a 409 response, and keeps it out of the error log.
 */
final class BookingConflict extends ConflictHttpException
{
    public static function carUnavailable(): self
    {
        return new self('The car is not available for the selected dates.');
    }

    public static function notCancellable(): self
    {
        return new self('Only pending or confirmed bookings can be cancelled.');
    }
}
