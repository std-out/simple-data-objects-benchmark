<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Symfony;

final class AddressData
{
    public function __construct(
        public readonly string $street,
        public readonly string $city,
        public readonly ?string $zip = null,
    ) {}
}
