<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The request is valid, but the booking's current state does not allow it.
 * Rendered as 409 Conflict in bootstrap/app.php.
 */
final class BookingConflict extends RuntimeException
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
