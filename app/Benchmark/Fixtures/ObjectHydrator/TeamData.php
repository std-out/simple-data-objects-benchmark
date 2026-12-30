<?php

declare(strict_types=1);

namespace App\Benchmark\Fixtures\ObjectHydrator;

use EventSauce\ObjectHydrator\PropertyCasters\CastListToType;

final class TeamData
{
    /** @param list<MemberData> $members */
    public function __construct(
        public readonly string $name,
        #[CastListToType(MemberData::class)]
        public readonly array $members,
    ) {}
}
