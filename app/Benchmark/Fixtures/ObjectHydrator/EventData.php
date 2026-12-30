<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\ObjectHydrator;

use DateTimeImmutable;
use EventSauce\ObjectHydrator\PropertyCasters\CastToDateTimeImmutable;

final class EventData
{
    public function __construct(
        public readonly string $name,
        #[CastToDateTimeImmutable('Y-m-d')]
        public readonly DateTimeImmutable $startsAt,
    ) {}
}
