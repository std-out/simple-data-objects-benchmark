<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Benchmark\Fixtures\Own\EventData;
use App\Benchmark\Fixtures\Own\PersonData;
use App\Benchmark\Fixtures\Own\SimpleData;
use App\Benchmark\Fixtures\Own\TeamData;
use App\Benchmark\Scenarios;
use App\Support\Mappers;
use App\Support\Shape;
use App\Support\Versions;
use App\Support\WarmedCaches;
use Composer\InstalledVersions;
use Illuminate\Console\Command;

final class BenchmarkLibraries extends Command
{
    private const array PACKAGES = [
        'laravel-data' => 'spatie/laravel-data',
        'Valinor' => 'cuyz/valinor',
        'Symfony Serializer' => 'symfony/serializer',
        'ObjectHydrator' => 'eventsauce/object-hydrator',
    ];

    protected $signature = 'benchmark:libraries {--rounds=7 : Timed rounds per scenario; the median is reported} {--round-ms=100 : Length of one round}';
    protected $description = 'Compare SDO with laravel-data, Valinor, Symfony Serializer and EventSauce ObjectHydrator';

    public function handle(): int
    {
        $rounds = max(1, (int) $this->option('rounds'));
        $roundMilliseconds = max(1, (int) $this->option('round-ms'));

        WarmedCaches::warm();
        WarmedCaches::assertServedFromFiles(SimpleData::class, PersonData::class, TeamData::class, EventData::class);

        $cacheFiles = Mappers::cacheFiles();
        $scenarios = new Scenarios;
        $all = [...$scenarios->hydration, ...$scenarios->serialization];

        foreach ($all as $scenario => $callbacks) {
            Shape::assertSame($scenario, $callbacks);
        }

        Mappers::assertWarm($cacheFiles);

        $this->info(WarmedCaches::describeRuntime()." | median of {$rounds} rounds, {$roundMilliseconds} ms each");
        $this->line('DataObject '.Versions::currentLabel().'; '.implode(', ', array_map(
            static fn (string $library, string $package): string => $library.' '.InstalledVersions::getPrettyVersion($package),
            array_keys(self::PACKAGES),
            self::PACKAGES,
        )).'.');
        $this->line('Same payloads, equivalent DTO shapes, every cache warmed beforehand; each library and scenario is timed in a process of its own.');
        $this->line('(×N) is DataObject throughput divided by that library\'s; below 1 means the library is faster.');
        $this->newLine();

        $rows = [];

        foreach ($all as $scenario => $callbacks) {
            $results = [];

            foreach (array_keys($callbacks) as $library) {
                $results[$library] = Versions::json(WarmedCaches::artisan('benchmark:scenario', $scenario, $library, "--rounds={$rounds}", "--round-ms={$roundMilliseconds}"));
            }

            $own = $results[Scenarios::OWN]['ops'];
            $row = [$scenario];

            foreach ($results as $library => $result) {
                $times = $own / $result['ops'];
                $row[] = number_format($result['ops']).($library === Scenarios::OWN ? '' : ' (×'.number_format($times, $times >= 10 ? 0 : 1).')');
            }

            $rows[] = $row;
        }

        $this->table(['Throughput, ops/s', ...array_keys(reset($all))], $rows);
        $this->comment('Numbers are machine-specific. Publish them with PHP, OS, CPU and lockfile.');

        return self::SUCCESS;
    }
}
