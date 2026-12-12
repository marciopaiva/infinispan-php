<?php

// Cache operation examples for the guide (topics/cache-operations.adoc).
// Each function is one example.

function basic(Infinispan\Cache $cache): void
{
    // tag::basic[]
    $cache->put('user:42', serialize(['name' => 'Ana']));
    $user = unserialize($cache->get('user:42') ?? 'N;');

    $cache->containsKey('user:42'); // true
    $cache->remove('user:42');      // true: there was a value
    $cache->get('user:42');         // null
    // end::basic[]
}

function expiration(Infinispan\Cache $cache): void
{
    // tag::expiration[]
    $cache->put('otp:42', '913204', 300);  // expires in five minutes
    $cache->put('config', 'v2');           // the cache's own lifespan
    // end::expiration[]
}

function conditional(Infinispan\Cache $cache): void
{
    // tag::conditional[]
    $stored = $cache->putIfAbsent('lock:report', (string) getmypid(), 30);
    $replaced = $cache->replace('config', 'v3');
    // end::conditional[]
}

function versioned(Infinispan\Cache $cache): void
{
    // tag::versioned[]
    do {
        $entry = $cache->getWithVersion('stock');
        $stock = (int) ($entry['value'] ?? 0);
        $done = $entry === null
            ? $cache->putIfAbsent('stock', '99')
            : $cache->replaceWithVersion('stock', (string) ($stock - 1), $entry['version'], $entry['ttl']);
    } while (! $done);
    // end::versioned[]
}

function metadata(Infinispan\Cache $cache): void
{
    // tag::metadata[]
    $entry = $cache->getWithMetadata('otp:42');
    if ($entry !== null) {
        printf("version %d, created %s, lifespan %s\n",
            $entry['version'], $entry['created'] ?? '-', $entry['lifespan'] ?? '-');
    }
    // end::metadata[]
}

function bulk(Infinispan\Cache $cache): void
{
    // tag::bulk[]
    $cache->putMultiple(['a' => '1', 'b' => '2'], 60);
    $values = $cache->getMultiple(['a', 'b', 'c']); // ['a' => '1', 'b' => '2', 'c' => null]
    // end::bulk[]
}

function streams(Infinispan\Cache $cache): void
{
    // tag::streams[]
    $in = fopen('video.mp4', 'rb');
    $cache->putStream('video', (function () use ($in) {
        while (! feof($in)) {
            yield fread($in, 65536);
        }
    })());

    $out = fopen('copy.mp4', 'wb');
    $found = $cache->getStream('video', function (string $chunk) use ($out) {
        fwrite($out, $chunk);
    });
    // end::streams[]
}
