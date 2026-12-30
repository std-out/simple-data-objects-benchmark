<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Symfony;

use Symfony\Component\Serializer\Attribute\SerializedName;

final class SimpleData
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        #[SerializedName('country_code')]
        public readonly string $countryCode,
    ) {}
}
