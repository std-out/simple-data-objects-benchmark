<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Valinor;

final class SimpleData
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $countryCode,
    ) {}
}
