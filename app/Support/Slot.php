<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class Slot
{
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly int $capacity,
        public readonly int $booked,
    ) {}

    public function remaining(): int
    {
        return max(0, $this->capacity - $this->booked);
    }

    public function isAvailable(): bool
    {
        return $this->remaining() > 0;
    }
}
