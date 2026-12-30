<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\ObjectHydrator;

use EventSauce\ObjectHydrator\MapFrom;

final class SimpleData
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        #[MapFrom('country_code')]
        public readonly string $countryCode,
    ) {}
}
