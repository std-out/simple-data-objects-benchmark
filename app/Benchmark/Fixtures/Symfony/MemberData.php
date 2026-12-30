<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Symfony;

final class MemberData
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
    ) {}
}
