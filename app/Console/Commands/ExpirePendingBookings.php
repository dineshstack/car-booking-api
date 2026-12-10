<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ExpirePendingBookings extends Command
{
    public const int PENDING_TTL_MINUTES = 30;

    protected $signature = 'bookings:expire';

    protected $description = 'Expire pending bookings that were not paid within 30 minutes';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(self::PENDING_TTL_MINUTES);
        $expired = 0;

        // chunkById() pages with "id > last seen id", so updating rows we already read
        // cannot make it skip rows, as offset-based chunk() would.
        Booking::query()
            ->select('id')
            ->where('status', BookingStatus::Pending)
            ->where('created_at', '<=', $cutoff)
            ->chunkById(500, function (Collection $bookings) use (&$expired): void {
                $expired += Booking::query()
                    ->whereKey($bookings->modelKeys())
                    ->where('status', BookingStatus::Pending) // a payment may have landed meanwhile
                    ->update(['status' => BookingStatus::Expired]);
            });

        $this->info("Expired {$expired} pending ".Str::plural('booking', $expired).'.');

        return self::SUCCESS;
    }
}
