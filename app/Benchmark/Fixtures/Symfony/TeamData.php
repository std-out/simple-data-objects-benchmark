<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Symfony;

final class TeamData
{
    /** @param list<MemberData> $members */
    public function __construct(
        public readonly string $name,
        public readonly array $members,
    ) {}
}
