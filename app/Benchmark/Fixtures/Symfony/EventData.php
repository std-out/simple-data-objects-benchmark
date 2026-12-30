<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Symfony;

use DateTimeImmutable;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

final class EventData
{
    public function __construct(
        public readonly string $name,
        #[Context([DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'])]
        public readonly DateTimeImmutable $startsAt,
    ) {}
}
