<?php

namespace App\Http\Requests\Concerns;

use Carbon\CarbonImmutable;

/**
 * Dates are stored and compared in UTC. Clients may send any ISO 8601 offset.
 */
trait HasBookingDates
{
    public function startsAt(): CarbonImmutable
    {
        return $this->date('starts_at')->toImmutable()->utc();
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->date('ends_at')->toImmutable()->utc();
    }
}
