<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Valinor;

final class MemberData
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
    ) {}
}
