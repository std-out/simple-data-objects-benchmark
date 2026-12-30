<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Benchmark\Fixtures\Own\EventData;
use App\Benchmark\Fixtures\Own\PersonData;
use App\Benchmark\Fixtures\Own\SimpleData;
use App\Benchmark\Fixtures\Own\TeamData;
use App\Benchmark\Scenarios;
use App\Support\Bench;
use App\Support\Mappers;
use App\Support\WarmedCaches;
use Illuminate\Console\Command;

final class BenchmarkScenario extends Command
{
    protected $signature = 'benchmark:scenario {scenario} {library} {--rounds=7} {--round-ms=100}';
    protected $description = 'Internal — time one library in one scenario and print the result as JSON';

    public function handle(): int
    {
        WarmedCaches::assertServedFromFiles(SimpleData::class, PersonData::class, TeamData::class, EventData::class);

        $cacheFiles = Mappers::cacheFiles();
        $scenarios = new Scenarios;
        $library = (string) $this->argument('library');
        $callback = [...$scenarios->hydration, ...$scenarios->serialization][(string) $this->argument('scenario')][$library];
        $bench = new Bench(max(1, (int) $this->option('rounds')), max(1, (int) $this->option('round-ms')));
        $result = $bench->measure([$library => $callback])[$library];

        Mappers::assertWarm($cacheFiles);
        $this->line((string) json_encode($result));

        return self::SUCCESS;
    }
}
