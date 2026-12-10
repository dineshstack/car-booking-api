<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /**
     * Statuses that hold the car, so a new booking may not overlap them.
     *
     * @return list<self>
     */
    public static function blocking(): array
    {
        return [self::Pending, self::Confirmed, self::Paid];
    }

    /**
     * Statuses the customer may still cancel from.
     *
     * @return list<self>
     */
    public static function cancellable(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /**
     * Statuses a successful payment may move to paid.
     *
     * @return list<self>
     */
    public static function payable(): array
    {
        return [self::Pending, self::Confirmed];
    }

    public function isCancellable(): bool
    {
        return in_array($this, self::cancellable(), true);
    }
}
