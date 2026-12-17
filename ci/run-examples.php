<?php

// Runs the examples of the user guide (documentation/examples/) against
// the server ci/run-examples.sh starts the way the guide does: admin
// with the password password, and a demo cache. Exits with 1 if any
// example fails.
//
// Not run, only checked with php -l: the connection examples, which
// connect to hosts and certificates that do not exist here (except the
// basic intelligence one, which uses this server), and the
// server task, which needs a task deployed on the server.

$examples = dirname(__DIR__) . '/documentation/examples';
require "$examples/cache-operations.php";
require "$examples/features.php";
require "$examples/connecting.php";
require "$examples/protostream.php";
require "$examples/queries.php";
// google/protobuf and the classes generated from shop.proto.
require "$examples/vendor/autoload.php";

$failed = 0;
function run(string $name, callable $example): void
{
    global $failed;
    try {
        ob_start();
        $example();
        ob_end_clean();
        echo "ok   $name\n";
    } catch (Throwable $e) {
        ob_end_clean();
        $failed++;
        echo "FAIL $name: ", get_class($e), ': ', $e->getMessage(), "\n";
    }
}

run('getting-started', function () use ($examples) {
    require "$examples/getting-started.php";
});

$client = new Infinispan\Client([
    'servers' => '127.0.0.1:11222',
    'username' => 'admin',
    'password' => 'password',
]);
$cache = $client->cache('demo');

// The near cache and multimap examples use caches named config and
// tags. Queries read
// Protobuf values and transactions need a transactional cache, so each
// gets a cache of its own.
$admin = $client->admin();
foreach (['config', 'tags'] as $name) {
    $admin->getOrCreateCache($name, configuration: '{"local-cache": {}}', volatile: true);
}
$admin->getOrCreateCache(
    'products',
    configuration: '<local-cache><encoding media-type="application/x-protostream"/></local-cache>',
    volatile: true,
);
$admin->getOrCreateCache(
    'stock',
    configuration: '<local-cache><encoding media-type="application/octet-stream"/>'
        . '<transaction mode="NON_XA" locking="OPTIMISTIC"/></local-cache>',
    volatile: true,
);

run('basic', fn () => basic($cache));
run('expiration', fn () => expiration($cache));
run('conditional', fn () => conditional($cache));
run('versioned', fn () => versioned($cache));
run('metadata', fn () => metadata($cache));
run('bulk', fn () => bulk($cache));
run('streams', function () use ($cache) {
    $dir = sys_get_temp_dir() . '/infinispan-examples-' . getmypid();
    mkdir($dir);
    chdir($dir);
    // Three full chunks of 64 KiB and part of a fourth.
    file_put_contents('video.mp4', random_bytes(3 * 65536 + 100));
    streams($cache);
    if (file_get_contents('copy.mp4') !== file_get_contents('video.mp4')) {
        throw new RuntimeException('the copy differs from the original');
    }
});
run('near-cache', fn () => nearCache($client));
run('near-cache-statistics', fn () => nearCacheStatistics($client));
run('listener', function () use ($cache) {
    $running = false; // one pass: open the listener, then close it
    listener($cache, $running);
});
run('listener-options', fn () => listenerOptions($cache));
run('counters', fn () => counters($client));
run('counter-listener', fn () => counterListener($client));
run('counter-operations', fn () => counterOperations($client));
run('query', function () use ($client, $examples) {
    chdir($examples); // the example reads shop.proto from there
    query($client, $client->cache('products'));
});
run('share-product', fn () => shareProduct($client->cache('products')));
run('integer-keys', fn () => integerKeys($client->cache('products')));
run('schema-errors', fn () => schemaErrors($client));
run('query-products', fn () => queryProducts($client->cache('products')));
run('store-products', fn () => storeProducts($client->cache('products')));
run('filter', fn () => filtering($client->cache('products')));
run('aggregation', fn () => aggregation($client->cache('products')));
run('pagination', fn () => pagination($client->cache('products')));
run('indexed-cache', function () use ($client, $examples) {
    chdir($examples); // the example reads person.proto from there
    indexedCache($client);
});
foreach (['restaurant' => 'Restaurant', 'article' => 'Article'] as $file => $type) {
    $client->registerProtoSchema("$file.proto", file_get_contents("$examples/$file.proto"));
    $admin->getOrCreateCache(
        "{$file}s",
        configuration: '<distributed-cache><encoding media-type="application/x-protostream"/>'
            . '<indexing storage="local-heap"><indexed-entities>'
            . "<indexed-entity>guide.$type</indexed-entity>"
            . '</indexed-entities></indexing></distributed-cache>',
        volatile: true,
    );
}
run('nested', fn () => nestedQuery($client->cache('people')));
run('spatial', fn () => spatialQueries($client->cache('restaurants')));
run('vector-and-full-text', fn () => vectorQueries($client->cache('articles')));
run('continuous-query', fn () => continuousQuery($client->cache('products')));
run('projection', fn () => projection($client->cache('products')));
run('statement', fn () => statement($client->cache('products')));
run('iteration', fn () => iteration($cache));
run('iteration-batch', fn () => iterationBatch($cache));
run('transaction', fn () => transaction($client->cache('stock')));
run('transaction-conflict', fn () => transactionConflict($client->cache('stock')));
run('multimap', fn () => multimap($client));
run('multimap-metadata', fn () => multimapMetadata($client));
run('administration', fn () => administration($client));
run('statistics', fn () => statistics($client, $cache));
run('errors', fn () => errors($cache));
run('basic-intelligence', fn () => basicIntelligence());
exit($failed === 0 ? 0 : 1);
