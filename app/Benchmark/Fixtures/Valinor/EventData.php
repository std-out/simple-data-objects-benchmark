<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Valinor;

use DateTimeImmutable;

final class EventData
{
    public function __construct(
        public readonly string $name,
        public readonly DateTimeImmutable $startsAt,
    ) {}
}
