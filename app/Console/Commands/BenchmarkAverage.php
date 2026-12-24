<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Bench;
use App\Support\Versions;
use App\Support\WarmedCaches;
use Illuminate\Console\Command;

final class BenchmarkAverage extends Command
{
    protected $signature = 'benchmark:average {--runs=5 : Separate processes to average over} {--rounds=5 : Timed rounds per scenario in each run}';
    protected $description = 'Run the throughput benchmark several times and report the mean';

    public function handle(): int
    {
        $runs = max(1, (int) $this->option('runs'));
        $rounds = max(1, (int) $this->option('rounds'));
        $arguments = ['benchmark:all', '--measure', '--skip-csv', "--rounds={$rounds}"];
        $samples = [];

        for ($run = 0; $run < $runs; $run++) {
            foreach (Versions::previous(...$arguments)['throughput'] ?? [] as $scenario => $pair) {
                $samples[$scenario]['previous'][] = $pair['own']['ops'];
            }

            foreach (Versions::current(...$arguments)['throughput'] as $scenario => $pair) {
                $samples[$scenario]['own'][] = $pair['own']['ops'];
                $samples[$scenario]['spatie'][] = $pair['spatie']['ops'];
            }
        }

        $this->info(WarmedCaches::describeRuntime()." | mean of {$runs} runs, {$rounds} rounds each");
        $this->line('DataObject '.Versions::currentLabel().', compared with '.Versions::previousLabel().' and laravel-data.');

        $rows = [];

        foreach ($samples as $scenario => $sample) {
            $own = array_sum($sample['own']) / $runs;
            $spatie = array_sum($sample['spatie']) / $runs;
            $previous = isset($sample['previous']) ? array_sum($sample['previous']) / $runs : null;
            $rows[] = [
                $scenario,
                number_format($own),
                number_format(min($sample['own'])).' – '.number_format(max($sample['own'])),
                $previous === null ? '—' : number_format($previous),
                Bench::change($own, $previous, true),
                number_format($spatie),
                Bench::versus($own, $spatie, true),
            ];
        }

        $label = Versions::previousLabel();
        $this->table(['Throughput', 'DataObject ops/s', 'DataObject min – max', "{$label} ops/s", "vs {$label}", 'laravel-data ops/s', 'vs laravel-data'], $rows);

        return self::SUCCESS;
    }
}
