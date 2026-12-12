<?php

namespace App\Console\Commands;

use App\Repositories\Contracts\BookingRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ExpirePendingBookings extends Command
{
    public const int PENDING_TTL_MINUTES = 30;

    protected $signature = 'bookings:expire';

    protected $description = 'Expire pending bookings that were not paid within 30 minutes';

    public function handle(BookingRepository $bookings): int
    {
        $expired = $bookings->expirePendingCreatedBefore(now()->subMinutes(self::PENDING_TTL_MINUTES));

        $this->info("Expired {$expired} pending ".Str::plural('booking', $expired).'.');

        return self::SUCCESS;
    }
}
