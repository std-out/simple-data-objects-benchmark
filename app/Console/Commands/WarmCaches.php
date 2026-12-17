<?php

declare(strict_types=1);

namespace App\Console\Commands;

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

        foreach (glob(config('simple-data-objects.cache_path').'/*.meta.php') as $file) {
            touch($file, time() - 3600);
        }

        return self::SUCCESS;
    }
}
