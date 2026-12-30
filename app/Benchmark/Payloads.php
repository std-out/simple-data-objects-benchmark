<?php

declare(strict_types=1);

namespace App\Benchmark;

final class Payloads
{
    public const array SIMPLE = ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'country_code' => 'GB'];

    public const array NESTED = ['name' => 'Ada Lovelace', 'address' => ['street' => '12 Analytical Engine Ave', 'city' => 'London', 'zip' => 'SW1A 1AA']];

    public const array EVENT = ['name' => 'PHP Conference', 'startsAt' => '2026-01-15'];

    /** @return array{name: string, members: list<array{name: string, email: string}>} */
    public static function team(): array
    {
        return [
            'name' => 'Engineering',
            'members' => array_map(static fn (int $i): array => ['name' => "Member {$i}", 'email' => "member{$i}@example.com"], range(1, 20)),
        ];
    }
}
