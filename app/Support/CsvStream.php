<?php

declare(strict_types=1);

namespace App\Support;

use App\Benchmark\Fixtures\Own\FlatData as OwnFlatData;
use App\Benchmark\Fixtures\Spatie\FlatData as SpatieFlatData;
use Closure;
use Generator;

final class CsvStream
{
    private const int WARMUP_ROWS = 500;

    /** @return list<string> */
    public static function headers(): array
    {
        $previous = Versions::previousLabel();

        return ['Scenario', 'DataObject rows/s', "{$previous} rows/s", "vs {$previous}", 'laravel-data rows/s', 'vs laravel-data', 'DataObject peak', "{$previous} peak", 'laravel-data peak', 'memory vs laravel-data'];
    }

    /** @return array<string, array{speed: float, peak: float}> */
    public static function compare(string $path, int $rounds): array
    {
        $factories = [
            'own' => static fn (iterable $rows): iterable => OwnFlatData::lazyCollection($rows),
            'spatie' => static function (iterable $rows): Generator {
                foreach ($rows as $row) {
                    yield SpatieFlatData::from($row);
                }
            },
        ];

        foreach ($factories as $factory) {
            self::measure($factory, $path, self::WARMUP_ROWS);
        }

        $samples = [];

        for ($round = 0; $round < $rounds; $round++) {
            foreach ($factories as $name => $factory) {
                $sample = self::measure($factory, $path);
                $samples[$name]['speed'][] = $sample['rows'] / $sample['seconds'];
                $samples[$name]['peak'][] = $sample['peak'];
            }
        }

        return array_map(static fn (array $metrics): array => array_map(Bench::median(...), $metrics), $samples);
    }

    /**
     * @param  array<string, array{speed: float, peak: float}>  $current
     * @param  array<string, array{speed: float, peak: float}>|null  $previous
     * @return list<string>
     */
    public static function row(array $current, ?array $previous): array
    {
        ['own' => $own, 'spatie' => $spatie] = $current;
        $before = $previous['own'] ?? null;

        return [
            'CSV streaming',
            number_format($own['speed']),
            $before === null ? '—' : number_format($before['speed']),
            Bench::change($own['speed'], $before['speed'] ?? null, true),
            number_format($spatie['speed']),
            Bench::versus($own['speed'], $spatie['speed'], true),
            Bench::bytes($own['peak']),
            $before === null ? '—' : Bench::bytes($before['peak']),
            Bench::bytes($spatie['peak']),
            Bench::versus($own['peak'], $spatie['peak'], false),
        ];
    }

    /** @return array{rows: int, seconds: float, peak: int} */
    private static function measure(Closure $factory, string $path, int $limit = PHP_INT_MAX): array
    {
        gc_collect_cycles();
        $base = memory_get_usage();
        $peak = 0;
        $rows = 0;
        $start = hrtime(true);

        foreach ($factory(CsvUsers::rows($path)) as $_) {
            $peak = max($peak, memory_get_usage() - $base);

            if (++$rows >= $limit) {
                break;
            }
        }

        return ['rows' => $rows, 'seconds' => (hrtime(true) - $start) / 1e9, 'peak' => $peak];
    }
}
