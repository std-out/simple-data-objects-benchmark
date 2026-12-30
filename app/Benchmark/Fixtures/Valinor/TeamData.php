<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\Valinor;

final class TeamData
{
    /** @param list<MemberData> $members */
    public function __construct(
        public readonly string $name,
        public readonly array $members,
    ) {}
}
