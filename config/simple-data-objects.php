<?php

declare(strict_types=1);

return [
    'cache_path' => storage_path('framework/cache/data-objects'.(getenv('SDO_SRC_OVERRIDE') ? '-'.md5((string) getenv('SDO_SRC_OVERRIDE')) : '')),
    'paths' => [
        base_path('app/Benchmark/Fixtures/Own'),
        base_path('app/Data'),
    ],
];
