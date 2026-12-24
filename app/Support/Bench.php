<?php

declare(strict_types=1);

namespace App\Support;

use Closure;

final readonly class Bench
{
    public function __construct(private int $rounds, private int $roundMilliseconds) {}

    /** @return array{own: array{ops: float, cpu: float}, spatie: array{ops: float, cpu: float}} */
    public function compare(Closure $own, Closure $spatie): array
    {
        $callbacks = ['own' => $own, 'spatie' => $spatie];
        $iterations = array_map($this->calibrate(...), $callbacks);
        $samples = [];

        for ($round = 0; $round < $this->rounds; $round++) {
            foreach ($callbacks as $name => $callback) {
                $sample = self::run($callback, $iterations[$name]);
                $samples[$name]['ops'][] = $iterations[$name] / $sample['seconds'];
                $samples[$name]['cpu'][] = $sample['cpu'] * 1e6 / $iterations[$name];
            }
        }

        return array_map(static fn (array $metrics): array => array_map(self::median(...), $metrics), $samples);
    }

    /** @param non-empty-list<int|float> $values */
    public static function median(array $values): float
    {
        sort($values);
        $middle = intdiv(count($values), 2);

        return count($values) % 2 === 1 ? (float) $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    public static function retainedBytes(Closure $callback): int
    {
        $callback();
        gc_collect_cycles();
        $keep = array_fill(0, 1000, null);
        $before = memory_get_usage();

        for ($i = 0; $i < 1000; $i++) {
            $keep[$i] = $callback();
        }

        return (int) round((memory_get_usage() - $before) / 1000);
    }

    public static function bytes(int|float $bytes): string
    {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : number_format($bytes / 1024, 1).' KB';
    }

    public static function percent(float $own, float $other, bool $higherIsBetter): string
    {
        if ($other == 0.0) {
            return 'n/a';
        }

        $value = $higherIsBetter ? ($own / $other - 1) * 100 : (1 - $own / $other) * 100;

        return ($value >= 0 ? '+' : '').number_format($value, 1).'%';
    }

    public static function versus(float $own, float $other, bool $higherIsBetter): string
    {
        if ($own == 0.0 || $other == 0.0) {
            return 'n/a';
        }

        $times = $higherIsBetter ? $own / $other : $other / $own;

        return self::percent($own, $other, $higherIsBetter).' (×'.number_format($times, $times >= 10 ? 0 : 1).')';
    }

    public static function change(float $current, ?float $previous, bool $higherIsBetter): string
    {
        return $previous === null ? '—' : self::percent($current, $previous, $higherIsBetter);
    }

    private function calibrate(Closure $callback): int
    {
        $target = $this->roundMilliseconds / 1000;
        $iterations = 100;

        while (($seconds = self::run($callback, $iterations)['seconds']) < $target) {
            $iterations *= 2;
        }

        return max(1, (int) ($iterations * $target / $seconds));
    }

    /** @return array{seconds: float, cpu: float} */
    private static function run(Closure $callback, int $iterations): array
    {
        $cpu = self::cpuSeconds();
        $start = hrtime(true);

        for ($i = 0; $i < $iterations; $i++) {
            $callback();
        }

        return ['seconds' => (hrtime(true) - $start) / 1e9, 'cpu' => self::cpuSeconds() - $cpu];
    }

    private static function cpuSeconds(): float
    {
        $usage = getrusage();

        return $usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'] + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1e6;
    }
}
