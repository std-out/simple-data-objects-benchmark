<?php

declare(strict_types=1);

namespace App\Support;

use App\Benchmark\Fixtures\ObjectHydrator\EventData;
use App\Benchmark\Fixtures\ObjectHydrator\PersonData;
use App\Benchmark\Fixtures\ObjectHydrator\SimpleData;
use App\Benchmark\Fixtures\ObjectHydrator\TeamData;
use CuyZ\Valinor\Cache\FileSystemCache;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use CuyZ\Valinor\Normalizer\ArrayNormalizer;
use CuyZ\Valinor\Normalizer\Format;
use CuyZ\Valinor\NormalizerBuilder;
use EventSauce\ObjectHydrator\DefinitionProvider;
use EventSauce\ObjectHydrator\KeyFormatterWithoutConversion;
use EventSauce\ObjectHydrator\ObjectMapper;
use EventSauce\ObjectHydrator\ObjectMapperCodeGenerator;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\Cache\Adapter\PhpFilesAdapter;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyInfo\Extractor\PhpStanExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoCacheExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\Mapping\Factory\CacheClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\NameConverter\MetadataAwareNameConverter;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

final class Mappers
{
    private const string GENERATED_HYDRATOR = 'App\\Benchmark\\Generated\\ObjectHydratorMapper';

    public static function valinor(): TreeMapper
    {
        return new MapperBuilder()
            ->withCache(new FileSystemCache(self::directory('valinor')))
            ->registerKeyConverter(static fn (string $key): string => $key === 'country_code' ? 'countryCode' : $key)
            ->supportDateFormats('Y-m-d')
            ->mapper();
    }

    public static function valinorNormalizer(): ArrayNormalizer
    {
        return new NormalizerBuilder()
            ->withCache(new FileSystemCache(self::directory('valinor')))
            ->normalizer(Format::array());
    }

    public static function symfony(): Serializer
    {
        $cache = new PhpFilesAdapter('serializer', 0, self::directory('symfony'));
        $metadata = new CacheClassMetadataFactory(new ClassMetadataFactory(new AttributeLoader), $cache);
        $types = new PropertyInfoCacheExtractor(
            new PropertyInfoExtractor(typeExtractors: [new PhpStanExtractor, new ReflectionExtractor]),
            $cache,
        );
        $accessor = PropertyAccess::createPropertyAccessorBuilder()->setCacheItemPool($cache)->getPropertyAccessor();

        return new Serializer([
            new DateTimeNormalizer,
            new ArrayDenormalizer,
            new ObjectNormalizer($metadata, new MetadataAwareNameConverter($metadata), $accessor, $types),
        ]);
    }

    public static function objectHydrator(): ObjectMapper
    {
        $file = self::generatedHydratorFile();

        if (! is_file($file)) {
            throw new RuntimeException('The ObjectHydrator mapper has not been generated.');
        }

        require_once $file;

        return new (self::GENERATED_HYDRATOR);
    }

    public static function generateObjectHydrator(): void
    {
        $generator = new ObjectMapperCodeGenerator(new DefinitionProvider(keyFormatter: new KeyFormatterWithoutConversion));

        file_put_contents(
            self::generatedHydratorFile(),
            $generator->dump([SimpleData::class, PersonData::class, TeamData::class, EventData::class], self::GENERATED_HYDRATOR),
        );
    }

    /** @return list<string> */
    public static function cacheFiles(): array
    {
        $files = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::directory(''), FilesystemIterator::SKIP_DOTS)) as $file) {
            $files[] = $file->getPathname();
        }

        sort($files);

        return $files;
    }

    /** @param list<string> $filesBeforeUse */
    public static function assertWarm(array $filesBeforeUse): void
    {
        if ($filesBeforeUse === [] || self::cacheFiles() !== $filesBeforeUse) {
            throw new RuntimeException('A library wrote to its cache during the benchmark run: the caches were not warm.');
        }

        if (function_exists('opcache_get_status') && opcache_get_status(false) !== false) {
            foreach (['valinor', 'symfony', 'object-hydrator'] as $library) {
                $cached = array_filter($filesBeforeUse, static fn (string $file): bool => str_contains($file, "/{$library}/") && opcache_is_script_cached($file));

                if ($cached === []) {
                    throw new RuntimeException("The {$library} cache is not served from OPcache.");
                }
            }
        }
    }

    private static function generatedHydratorFile(): string
    {
        return self::directory('object-hydrator').'/ObjectHydratorMapper.php';
    }

    private static function directory(string $library): string
    {
        $directory = rtrim(storage_path('framework/cache/mappers/'.$library), '/');
        is_dir($directory) || mkdir($directory, 0777, true);

        return $directory;
    }
}
