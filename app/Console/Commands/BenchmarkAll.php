<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Benchmark\Fixtures\Own\EventData as OwnEventData;
use App\Benchmark\Fixtures\Own\FlatData as OwnFlatData;
use App\Benchmark\Fixtures\Own\PersonData as OwnPersonData;
use App\Benchmark\Fixtures\Own\SimpleData as OwnSimpleData;
use App\Benchmark\Fixtures\Own\TeamData as OwnTeamData;
use App\Benchmark\Fixtures\Spatie\EventData as SpatieEventData;
use App\Benchmark\Fixtures\Spatie\FlatData as SpatieFlatData;
use App\Benchmark\Fixtures\Spatie\PersonData as SpatiePersonData;
use App\Benchmark\Fixtures\Spatie\SimpleData as SpatieSimpleData;
use App\Benchmark\Fixtures\Spatie\TeamData as SpatieTeamData;
use App\Support\Bench;
use App\Support\CsvStream;
use App\Support\CsvUsers;
use App\Support\WarmedCaches;
use Illuminate\Console\Command;

final class BenchmarkAll extends Command
{
    protected $signature = 'benchmark:all {path=storage/users.csv} {--rounds=7 : Timed rounds per scenario; the median is reported} {--round-ms=100 : Length of one round}';
    protected $description = 'Run equivalent SDO and laravel-data benchmarks';

    public function handle(): int
    {
        $path = str_starts_with((string) $this->argument('path'), '/')
            ? (string) $this->argument('path')
            : base_path((string) $this->argument('path'));

        if (! is_file($path)) {
            CsvUsers::writeSample($path, 100_000);
        }

        $rounds = max(1, (int) $this->option('rounds'));
        $roundMilliseconds = max(1, (int) $this->option('round-ms'));
        $bench = new Bench($rounds, $roundMilliseconds);

        WarmedCaches::warm();
        WarmedCaches::assertServedFromFiles(OwnSimpleData::class, OwnPersonData::class, OwnTeamData::class, OwnEventData::class, OwnFlatData::class);

        // Build a fresh input array (including nested arrays) for every DTO
        // invocation so the benchmark does not reuse one input object.
        $simple = static fn (): array => ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'country_code' => 'GB'];
        $nested = static fn (): array => ['name' => 'Ada Lovelace', 'address' => ['street' => '12 Analytical Engine Ave', 'city' => 'London', 'zip' => 'SW1A 1AA']];
        $team = static fn (): array => [
            'name' => 'Engineering',
            'members' => array_map(static fn (int $i): array => ['name' => "Member {$i}", 'email' => "member{$i}@example.com"], range(1, 20)),
        ];
        $event = static fn (): array => ['name' => 'PHP Conference', 'startsAt' => '2026-01-15'];

        $this->info(WarmedCaches::describeRuntime()." | median of {$rounds} rounds, {$roundMilliseconds} ms each");
        $this->line('Same payloads, equivalent DTO shapes, same process and Laravel runtime.');
        $this->newLine();

        $ownSimple = OwnSimpleData::from($simple());
        $spatieSimple = SpatieSimpleData::from($simple());
        $ownPerson = OwnPersonData::from($nested());
        $spatiePerson = SpatiePersonData::from($nested());
        $ownTeam = OwnTeamData::from($team());
        $spatieTeam = SpatieTeamData::from($team());

        $hydration = [
            'flat hydration' => [static fn () => OwnSimpleData::from($simple()), static fn () => SpatieSimpleData::from($simple())],
            'nested hydration' => [static fn () => OwnPersonData::from($nested()), static fn () => SpatiePersonData::from($nested())],
            'collection hydration (20)' => [static fn () => OwnTeamData::from($team()), static fn () => SpatieTeamData::from($team())],
            'date cast hydration' => [static fn () => OwnEventData::from($event()), static fn () => SpatieEventData::from($event())],
        ];
        $serialization = [
            'flat serialization' => [static fn () => $ownSimple->toArray(), static fn () => $spatieSimple->toArray()],
            'nested serialization' => [static fn () => $ownPerson->toArray(), static fn () => $spatiePerson->toArray()],
            'collection serialization (20)' => [static fn () => $ownTeam->toArray(), static fn () => $spatieTeam->toArray()],
        ];

        $results = array_map(static fn (array $pair): array => $bench->compare(...$pair), [...$hydration, ...$serialization]);

        $this->comparison('Throughput', 'ops/s', $results, 'ops', 0, true);
        $this->comparison('CPU', 'CPU us/op', $results, 'cpu', 2, false);
        $this->comparison('Retained memory', 'bytes/op', array_map(static fn (array $pair): array => [
            'own' => ['bytes' => Bench::retainedBytes($pair[0])],
            'spatie' => ['bytes' => Bench::retainedBytes($pair[1])],
        ], $hydration), 'bytes', 0, false);

        $this->table(CsvStream::HEADERS, [CsvStream::row($path, $rounds)]);

        $this->newLine();
        $this->comment('Numbers are machine-specific. Publish them with PHP, OS, CPU and lockfile.');

        return self::SUCCESS;
    }

    /** @param array<string, array{own: array<string, int|float>, spatie: array<string, int|float>}> $results */
    private function comparison(string $title, string $unit, array $results, string $metric, int $decimals, bool $higherIsBetter): void
    {
        $rows = [];

        foreach ($results as $scenario => ['own' => $own, 'spatie' => $spatie]) {
            $rows[] = [
                $scenario,
                number_format($own[$metric], $decimals),
                number_format($spatie[$metric], $decimals),
                Bench::percent((float) $own[$metric], (float) $spatie[$metric], $higherIsBetter),
            ];
        }

        $this->table([$title, "DataObject {$unit}", "laravel-data {$unit}", 'DataObject advantage'], $rows);
    }
}
