<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Benchmark\Fixtures\Own\FlatData;
use App\Support\CsvStream;
use App\Support\Versions;
use App\Support\WarmedCaches;
use Illuminate\Console\Command;

final class BenchmarkCsv extends Command
{
    protected $signature = 'benchmark:csv {path=storage/users.csv} {--rounds=7} {--measure : Internal — print the figures of the loaded version as JSON}';
    protected $description = 'Compare streaming CSV DTO hydration';

    public function handle(): int
    {
        $path = (string) $this->argument('path');
        $path = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_file($path)) {
            $this->error("CSV not found. Run: php artisan csv:sample {$this->argument('path')}");

            return self::FAILURE;
        }

        $rounds = max(1, (int) $this->option('rounds'));

        if ($this->option('measure')) {
            WarmedCaches::warm();
            WarmedCaches::assertServedFromFiles(FlatData::class);
            $this->line((string) json_encode(CsvStream::compare($path, $rounds)));

            return self::SUCCESS;
        }

        $arguments = ['benchmark:csv', $path, '--measure', "--rounds={$rounds}"];
        $previous = Versions::previous(...$arguments);
        $current = Versions::current(...$arguments);

        $this->info(WarmedCaches::describeRuntime()." | median of {$rounds} rounds");
        $this->line('DataObject '.Versions::currentLabel().', compared with '.Versions::previousLabel().' and laravel-data.');
        $this->line('Rows are read through a generator; no database or network I/O is included.');
        $this->table(CsvStream::headers(), [CsvStream::row($current, $previous)]);

        return self::SUCCESS;
    }
}
