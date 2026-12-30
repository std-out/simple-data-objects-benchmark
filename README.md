# Simple Data Objects vs Laravel Data — Benchmark

Runnable companion project comparing:

- [`std-out/simple-data-objects`](https://github.com/std-out/simple-data-objects)
- [`spatie/laravel-data`](https://github.com/spatie/laravel-data)

## Run it

Everything in Docker, dependencies included — this suite followed by the
[XML feed benchmark](#xml-feed-import):

```sh
make bench
```

The image holds the dependencies and both sample files, so only the first
run builds anything. For the throughput figures alone, as the mean of five
separate runs:

```sh
make bench-quick
```

Every table also shows the previous release next to the installed one, and the
difference between them. Each version is measured in its own process, under the
same conditions. The previous release is the tag named by `PREVIOUS` (3.7.1 by
default): `make bench PREVIOUS=3.6.0`.

The comparison with `laravel-data` is given both as a percentage and as a
multiple: `+5,134.0% (×52)` means 52 times the throughput.

To measure a local checkout of the library instead of the installed release,
point `SDO_SRC` at its `src` directory, and optionally `PREVIOUS_SRC` at the
`src` to compare it with:
`make bench-quick SDO_SRC=../simple-data-objects/src`.

Or on your own PHP 8.4+ with Composer, OPcache and the `mbstring`/`xml` extensions:

```sh
composer install
php artisan csv:sample storage/users.csv --rows=100000
php -d opcache.enable_cli=1 -d opcache.jit=tracing -d opcache.jit_buffer_size=64M artisan benchmark:all
```

The first line of the output shows whether OPcache and JIT are on. Both are off
by default on the command line, and the numbers are not comparable without them.

`benchmark:all` compares both libraries on flat and nested hydration, a 20-item
typed collection, date casts, flat/nested/collection serialization, retained
memory, and 100,000-row streaming CSV hydration. `benchmark:csv` runs just the
CSV scenario.

Both libraries' caches (`sdo:warm` and `data:cache-structures`) are warmed first,
in a separate process, the way a deployment does it. A process that builds the
metadata itself keeps running `eval()`'d closures, which OPcache and JIT skip, so
the benchmark stops with an error if a DataObject class is not served from its
cache file.

Each library is timed in a process of its own for each scenario, in 7 rounds of
about 100 ms, and the median is reported. Change that with `--rounds` and
`--round-ms`. Timing everything in one process lets the JIT state left by the
earlier scenarios slow the later ones down, by up to half in the serialization
rows.

## Other libraries

```sh
make bench-libraries
```

`benchmark:libraries` runs the same hydration and serialization scenarios
against three more libraries next to `laravel-data`:

- [`cuyz/valinor`](https://github.com/CuyZ/Valinor) — `MapperBuilder` and
  `NormalizerBuilder` with a `FileSystemCache`;
- [`symfony/serializer`](https://github.com/symfony/serializer) —
  `ObjectNormalizer` with cached class metadata, property types and property
  paths (`PhpFilesAdapter`);
- [`eventsauce/object-hydrator`](https://github.com/EventSaucePHP/ObjectHydrator)
  — the mapper dumped by `ObjectMapperCodeGenerator`, not the reflection one.

Every library gets the same payloads and a DTO of the same shape, written with
its own attributes (`app/Benchmark/Fixtures`). Each one's cache is filled in a
separate process before anything is timed, and the run stops if a library
writes to its cache while being measured, or if the libraries do not produce
the same data from a scenario.

## XML feed import

```sh
php artisan xml:sample storage/offers.xml --nodes=100000
php -d opcache.enable_cli=1 -d opcache.jit=tracing -d opcache.jit_buffer_size=64M artisan benchmark:xml
```

Or in Docker: `make bench-xml` for this benchmark alone (`make bench` runs it after the main suite).

`benchmark:xml` reads the 100,000-offer price feed written by `xml:sample`
(about 52 MB) and turns it into the same typed DTOs six different ways:

- `lazyXml()` — the DTO describes the element, the file is streamed;
- SimpleXML, collecting every row before hydrating (both libraries);
- SimpleXML, hydrating node by node without accumulating anything;
- a hand-rolled `XMLReader` loop with a hand-written element-to-array
  mapping (both libraries — `spatie/laravel-data` has no XML support of its
  own, so this is what streaming looks like there).

Each scenario runs in its own PHP process and reports time, peak PHP heap
and peak process RSS. The two memory columns differ on purpose: the libxml
tree behind SimpleXML is allocated outside PHP's memory manager, so
`memory_get_peak_usage()` does not see it while the process RSS does. A
checksum over all offers confirms every scenario produced the same data.

## Other commands

```sh
php artisan showcase:data
php artisan sdo:typescript app/Data --output=resources/js/types/data-objects.d.ts
```

`showcase:data` demonstrates nested DTOs, typed collections, casts, pipes,
computed/hidden fields, key transformation, schema generation, and immutable
updates. `sdo:typescript` generates a TypeScript contract from the same DTO
metadata.

## Publishing results

For a fair comparison, commit `composer.lock` and record the PHP/Laravel/
package versions and hardware alongside the numbers.
