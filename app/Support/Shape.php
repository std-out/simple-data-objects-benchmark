<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use DateTimeInterface;
use RuntimeException;
use Traversable;

final class Shape
{
    /** @param array<string, Closure> $callbacks */
    public static function assertSame(string $scenario, array $callbacks): void
    {
        $shapes = array_map(static fn (Closure $callback): mixed => self::of($callback()), $callbacks);
        $expected = reset($shapes);

        foreach ($shapes as $library => $shape) {
            if ($shape !== $expected) {
                throw new RuntimeException("{$library} does not produce the same data in \"{$scenario}\":\n".json_encode([key($callbacks) => $expected, $library => $shape]));
            }
        }
    }

    private static function of(mixed $value): mixed
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            $value instanceof Traversable => self::values(iterator_to_array($value, false)),
            is_object($value) => self::values(get_object_vars($value)),
            is_array($value) => self::values($value),
            default => $value,
        };
    }

    /** @param array<array-key, mixed> $values */
    private static function values(array $values): array
    {
        return array_values(array_map(self::of(...), $values));
    }
}
