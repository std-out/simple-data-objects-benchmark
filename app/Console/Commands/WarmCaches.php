<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Benchmark\Scenarios;
use App\Support\Mappers;
use Closure;
use Illuminate\Console\Command;

final class WarmCaches extends Command
{
    protected $signature = 'benchmark:warm';
    protected $description = 'Warm the metadata caches of both libraries';

    public function handle(): int
    {
        config()->set('data.structure_caching.directories', [base_path('app/Benchmark/Fixtures/Spatie')]);

        if ($this->call('sdo:warm') !== self::SUCCESS || $this->call('data:cache-structures') !== self::SUCCESS) {
            return self::FAILURE;
        }

        Mappers::generateObjectHydrator();
        $scenarios = new Scenarios;

        foreach ([...$scenarios->hydration, ...$scenarios->serialization] as $callbacks) {
            array_map(static fn (Closure $callback): mixed => $callback(), $callbacks);
        }

        foreach ([...glob(config('simple-data-objects.cache_path').'/*.meta.php'), ...Mappers::cacheFiles()] as $file) {
            touch($file, time() - 3600);
        }

        return self::SUCCESS;
    }
}
