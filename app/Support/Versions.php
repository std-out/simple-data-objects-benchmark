<?php

declare(strict_types=1);

namespace App\Support;

use Composer\InstalledVersions;
use RuntimeException;

final class Versions
{
    public static function currentLabel(): string
    {
        return getenv('SDO_CURRENT') ?: (string) InstalledVersions::getPrettyVersion('std-out/simple-data-objects');
    }

    public static function previousLabel(): string
    {
        return getenv('SDO_PREVIOUS') ?: 'previous';
    }

    public static function previousCommand(string $command): ?string
    {
        $source = getenv('SDO_PREVIOUS_SRC') ?: '/opt/sdo-previous/src';

        return is_dir($source) ? 'SDO_SRC_OVERRIDE='.escapeshellarg($source).' '.$command : null;
    }

    /** @return array<string, mixed> */
    public static function current(string ...$arguments): array
    {
        return self::json(self::currentCommand(WarmedCaches::artisan(...$arguments)));
    }

    public static function currentCommand(string $command): string
    {
        return 'SDO_SRC_OVERRIDE='.escapeshellarg(base_path('vendor/std-out/simple-data-objects/src')).' '.$command;
    }

    /** @return array<string, mixed>|null */
    public static function previous(string ...$arguments): ?array
    {
        $command = self::previousCommand(WarmedCaches::artisan(...$arguments));

        return $command === null ? null : self::json($command);
    }

    /** @return array<string, mixed> */
    private static function json(string $command): array
    {
        exec($command.' 2>&1', $output, $exitCode);
        $result = json_decode((string) end($output), true);

        if ($exitCode !== 0 || ! is_array($result)) {
            throw new RuntimeException("Benchmark run failed:\n".implode("\n", $output));
        }

        return $result;
    }
}
