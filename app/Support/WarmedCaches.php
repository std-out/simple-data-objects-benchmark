<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use ReflectionFunction;
use RuntimeException;
use StdOut\SimpleDataObjects\Support\HydratorCompiler;
use StdOut\SimpleDataObjects\Support\MetadataRegistry;

final class WarmedCaches
{
    /**
     * Warming has to happen in another process: the process that builds the
     * metadata keeps running eval()'d closures, which OPcache and JIT skip.
     */
    public static function warm(): void
    {
        exec(self::artisan('benchmark:warm').' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException("Cache warming failed:\n".implode("\n", $output));
        }
    }

    /** @param class-string ...$classes */
    public static function assertServedFromFiles(string ...$classes): void
    {
        foreach ($classes as $class) {
            MetadataRegistry::get($class);
            $hydrator = HydratorCompiler::$hydrators[$class] ?? null;
            $file = $hydrator instanceof Closure ? (string) new ReflectionFunction($hydrator)->getFileName() : '';

            if (! str_ends_with($file, '.meta.php') || (self::opcacheEnabled() && ! opcache_is_script_cached($file))) {
                throw new RuntimeException("{$class} is not served from the warmed cache.");
            }
        }
    }

    public static function describeRuntime(): string
    {
        $jit = self::opcacheEnabled() && (opcache_get_status(false)['jit']['on'] ?? false);

        return 'PHP '.PHP_VERSION.' | OPcache: '.(self::opcacheEnabled() ? 'on' : 'OFF').' | JIT: '.($jit ? 'on' : 'OFF').' | both caches warmed';
    }

    public static function artisan(string ...$arguments): string
    {
        $settings = ['memory_limit' => '-1'];

        foreach (['opcache.enable_cli', 'opcache.jit', 'opcache.jit_buffer_size'] as $name) {
            $value = ini_get($name);

            if ($value !== false && $value !== '') {
                $settings[$name] = $value;
            }
        }

        $flags = array_map(static fn (string $name, string $value): string => "-d{$name}={$value}", array_keys($settings), $settings);

        return implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, ...$flags, base_path('artisan'), ...$arguments]));
    }

    private static function opcacheEnabled(): bool
    {
        return function_exists('opcache_get_status') && opcache_get_status(false) !== false;
    }
}
