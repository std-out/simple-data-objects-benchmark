<?php

declare(strict_types=1);

namespace App\Benchmark;

use App\Benchmark\Fixtures\ObjectHydrator;
use App\Benchmark\Fixtures\Own;
use App\Benchmark\Fixtures\Spatie;
use App\Benchmark\Fixtures\Symfony;
use App\Benchmark\Fixtures\Valinor;
use App\Support\Mappers;
use Closure;

final readonly class Scenarios
{
    public const string OWN = 'DataObject';

    public const string SPATIE = 'laravel-data';

    /** @var array<string, array<string, Closure>> */
    public array $hydration;

    /** @var array<string, array<string, Closure>> */
    public array $serialization;

    public function __construct()
    {
        $valinor = Mappers::valinor();
        $normalizer = Mappers::valinorNormalizer();
        $symfony = Mappers::symfony();
        $hydrator = Mappers::objectHydrator();

        $simple = Payloads::SIMPLE;
        $nested = Payloads::NESTED;
        $team = Payloads::team();
        $event = Payloads::EVENT;

        $this->hydration = [
            'flat hydration' => [
                self::OWN => static fn () => Own\SimpleData::from($simple),
                self::SPATIE => static fn () => Spatie\SimpleData::from($simple),
                'Valinor' => static fn () => $valinor->map(Valinor\SimpleData::class, $simple),
                'Symfony Serializer' => static fn () => $symfony->denormalize($simple, Symfony\SimpleData::class),
                'ObjectHydrator' => static fn () => $hydrator->hydrateObject(ObjectHydrator\SimpleData::class, $simple),
            ],
            'nested hydration' => [
                self::OWN => static fn () => Own\PersonData::from($nested),
                self::SPATIE => static fn () => Spatie\PersonData::from($nested),
                'Valinor' => static fn () => $valinor->map(Valinor\PersonData::class, $nested),
                'Symfony Serializer' => static fn () => $symfony->denormalize($nested, Symfony\PersonData::class),
                'ObjectHydrator' => static fn () => $hydrator->hydrateObject(ObjectHydrator\PersonData::class, $nested),
            ],
            'collection hydration (20)' => [
                self::OWN => static fn () => Own\TeamData::from($team),
                self::SPATIE => static fn () => Spatie\TeamData::from($team),
                'Valinor' => static fn () => $valinor->map(Valinor\TeamData::class, $team),
                'Symfony Serializer' => static fn () => $symfony->denormalize($team, Symfony\TeamData::class),
                'ObjectHydrator' => static fn () => $hydrator->hydrateObject(ObjectHydrator\TeamData::class, $team),
            ],
            'date cast hydration' => [
                self::OWN => static fn () => Own\EventData::from($event),
                self::SPATIE => static fn () => Spatie\EventData::from($event),
                'Valinor' => static fn () => $valinor->map(Valinor\EventData::class, $event),
                'Symfony Serializer' => static fn () => $symfony->denormalize($event, Symfony\EventData::class),
                'ObjectHydrator' => static fn () => $hydrator->hydrateObject(ObjectHydrator\EventData::class, $event),
            ],
        ];

        $this->serialization = [
            'flat serialization' => $this->serializers('flat hydration', $normalizer, $symfony, $hydrator),
            'nested serialization' => $this->serializers('nested hydration', $normalizer, $symfony, $hydrator),
            'collection serialization (20)' => $this->serializers('collection hydration (20)', $normalizer, $symfony, $hydrator),
        ];
    }

    /** @return array<string, Closure> */
    private function serializers(string $hydration, mixed $normalizer, mixed $symfony, mixed $hydrator): array
    {
        $objects = array_map(static fn (Closure $hydrate): object => $hydrate(), $this->hydration[$hydration]);

        return [
            self::OWN => static fn () => $objects[self::OWN]->toArray(),
            self::SPATIE => static fn () => $objects[self::SPATIE]->toArray(),
            'Valinor' => static fn () => $normalizer->normalize($objects['Valinor']),
            'Symfony Serializer' => static fn () => $symfony->normalize($objects['Symfony Serializer']),
            'ObjectHydrator' => static fn () => $hydrator->serializeObject($objects['ObjectHydrator']),
        ];
    }
}
