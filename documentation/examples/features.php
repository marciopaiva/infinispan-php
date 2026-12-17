<?php

// Examples for the remaining chapters of the guide. Each function is
// one example.

function nearCache(Infinispan\Client $client): void
{
    // tag::near-cache[]
    $config = $client->nearCache('config', size: 1000);
    $flags = $config->get('feature-flags'); // from this process's memory when it can
    $config->statistics();                  // ['hits' => ..., 'misses' => ..., 'invalidations' => ...]
    // end::near-cache[]
}

function listener(Infinispan\Cache $cache, bool &$running): void
{
    // tag::listener[]
    $listener = $cache->listen(events: ['created', 'modified', 'removed']);
    while ($running) {
        $event = $listener->next(timeout: 1.0); // null when nothing came
        if ($event !== null) {
            echo $event['type'], ' ', $event['key'], "\n";
        }
    }
    $listener->close();
    // end::listener[]
}

function counterListener(Infinispan\Client $client): void
{
    // tag::counter-listener[]
    $changes = $client->counters()->strong('orders')->listen();
    $change = $changes->next(timeout: 1.0);
    if ($change !== null) {
        echo $change['old_value'], ' -> ', $change['new_value'], "\n";
    }
    // end::counter-listener[]
}

function query(Infinispan\Client $client, Infinispan\Cache $cache): void
{
    // tag::query[]
    $client->registerProtoSchema('shop.proto', file_get_contents('shop.proto'));

    $result = $cache->query(
        'FROM shop.Product WHERE price < :max',
        ['max' => 10],
        limit: 20,
    );
    foreach ($result['rows'] as $bytes) {
        // Decode the Protobuf bytes, for example with google/protobuf.
    }
    // end::query[]
}

function schemaErrors(Infinispan\Client $client): void
{
    // tag::schema-errors[]
    foreach ($client->protoSchemaErrors() as $file => $reason) {
        throw new RuntimeException("The server cannot use $file: $reason");
    }
    // end::schema-errors[]
}

function projection(Infinispan\Cache $cache): void
{
    // tag::projection[]
    $result = $cache->query('SELECT name, price FROM shop.Product ORDER BY price');
    foreach ($result['rows'] as [$name, $price]) {
        echo $name, ': ', $price, "\n";
    }
    echo $result['hit_count'], " matches\n";
    // end::projection[]
}

function statement(Infinispan\Cache $cache): void
{
    // tag::statement[]
    $deleted = $cache->executeStatement('DELETE FROM shop.Product WHERE price = 0');
    // end::statement[]
}

function iteration(Infinispan\Cache $cache): void
{
    // tag::iteration[]
    foreach ($cache->iterate(batch: 500) as $key => $value) {
        echo $key, ' = ', strlen($value), " bytes\n";
    }
    // end::iteration[]
}

function transaction(Infinispan\Cache $cache): void
{
    // tag::transaction[]
    do {
        $committed = $cache->transaction(function (Infinispan\Transaction $tx) {
            $stock = (int) $tx->get('stock');
            $tx->put('stock', (string) ($stock - 1));
            $tx->put('order:42', 'reserved');
        });
    } while (! $committed);
    // end::transaction[]
}

function counters(Infinispan\Client $client): void
{
    // tag::counters[]
    $counters = $client->counters();
    $counters->defineStrong('orders', initial: 0);
    $counters->defineStrong('seats', initial: 0, lower: 0, upper: 100);
    $counters->defineWeak('page-views');

    $orders = $counters->strong('orders');
    $next = $orders->incrementAndGet();
    $swapped = $orders->compareAndSet($next, $next + 1);

    $views = $counters->weak('page-views');
    $views->increment();
    $approximate = $views->value();
    // end::counters[]
}

function multimap(Infinispan\Client $client): void
{
    // tag::multimap[]
    $tags = $client->multimap('tags');
    $tags->put('post:1', 'rust');
    $tags->put('post:1', 'php');
    $tags->get('post:1');                   // ['rust', 'php'], in no set order
    $tags->removeValue('post:1', 'rust');
    $tags->containsEntry('post:1', 'php');  // true
    // end::multimap[]
}

function administration(Infinispan\Client $client): void
{
    // tag::administration[]
    $admin = $client->admin();
    $admin->getOrCreateCache('reports', configuration: '<distributed-cache/>');
    $admin->createCache('scratch', configuration: '{"local-cache": {}}', volatile: true);
    $names = $admin->cacheNames();
    $admin->removeCache('scratch');
    // end::administration[]
}

function tasks(Infinispan\Cache $cache): void
{
    // tag::tasks[]
    $result = $cache->execute('word-count', ['text' => 'to be or not to be']);
    // end::tasks[]
}

function statistics(Infinispan\Client $client, Infinispan\Cache $cache): void
{
    // tag::statistics[]
    $stats = $cache->clientStatistics();
    printf("hit ratio %.2f, average read %.2f ms\n",
        $stats['hits'] / max(1, $stats['hits'] + $stats['misses']),
        $stats['average_read_ms']);

    $server = $cache->stats();          // the server's own statistics
    $pools = $client->poolStatistics(); // one row per connection pool
    $process = infinispan_process_info();
    // end::statistics[]
}

function errors(Infinispan\Cache $cache): void
{
    // tag::errors[]
    try {
        $value = $cache->get('user:42');
    } catch (Infinispan\TimeoutException | Infinispan\ConnectionException $e) {
        $value = null; // the cluster is unreachable: serve without the cache
    } catch (Infinispan\Exception $e) {
        throw $e;      // authentication, server errors: a bug or a misconfiguration
    }
    // end::errors[]
}

function nearCacheStatistics(Infinispan\Client $client): void
{
    $config = $client->nearCache('config', size: 1000);
    $config->put('feature-flags', 'dark-mode');
    $config->get('feature-flags'); // a miss: read from the server
    $config->get('feature-flags'); // a hit: read from memory
    // tag::near-cache-statistics[]
    $stats = $config->statistics();
    printf("%d hits, %d misses, %d invalidations\n",
        $stats['hits'], $stats['misses'], $stats['invalidations']);
    // end::near-cache-statistics[]
    if ($stats['hits'] < 1) {
        throw new RuntimeException('no hit: ' . json_encode($stats));
    }
}

function listenerOptions(Infinispan\Cache $cache): void
{
    $cache->put('session:1', 'alice');
    // tag::listener-options[]
    $listener = $cache->listen(
        events: ['created', 'removed'],
        existing: true, // the entries already there arrive first, as created
    );
    // end::listener-options[]
    $keys = [];
    while (($event = $listener->next(timeout: 1.0)) !== null) {
        $keys[] = $event['type'] . ' ' . $event['key'];
    }
    $listener->close();
    if (!in_array('created session:1', $keys, true)) {
        throw new RuntimeException('saw ' . implode(', ', $keys));
    }
}

function iterationBatch(Infinispan\Cache $cache): void
{
    // tag::iteration-batch[]
    $count = 0;
    foreach ($cache->iterate(batch: 50) as $key => $value) {
        $count++;
    }
    echo $count, " entries\n";
    // end::iteration-batch[]
    if ($count === 0) {
        throw new RuntimeException('the iteration found nothing');
    }
}

function transactionConflict(Infinispan\Cache $cache): void
{
    $cache->put('stock', '10');
    // tag::transaction-conflict[]
    $committed = $cache->transaction(function (Infinispan\Transaction $tx) use ($cache) {
        $stock = (int) $tx->get('stock');

        // Another client changes the entry after the transaction read it.
        $cache->put('stock', '50');

        $tx->put('stock', (string) ($stock - 1));
    });
    // $committed is false, and stock is still 50.
    // end::transaction-conflict[]
    if ($committed !== false || $cache->get('stock') !== '50') {
        throw new RuntimeException('the conflicting transaction committed');
    }
}

function counterOperations(Infinispan\Client $client): void
{
    $counters = $client->counters();
    $counters->defineStrong('tickets', initial: 100, lower: 0, upper: 100);
    // tag::counter-operations[]
    $tickets = $counters->strong('tickets');
    $current = $tickets->value();
    $left = $tickets->addAndGet(-2);
    $swapped = $tickets->compareAndSet(98, 90); // true: it was 98
    $previous = $tickets->getAndSet(50);         // 90
    $tickets->reset();                           // back to the initial value
    // end::counter-operations[]
    if ([$current, $left, $swapped, $previous] !== [100, 98, true, 90]) {
        throw new RuntimeException(json_encode([$current, $left, $swapped, $previous]));
    }

    // tag::counter-bounded[]
    try {
        $tickets->addAndGet(-101);
    } catch (Infinispan\CounterOutOfBoundsException $e) {
        echo "not enough tickets\n";
    }
    echo $tickets->value(), "\n"; // 0: the server moved the counter to the bound
    // end::counter-bounded[]
    if ($tickets->value() !== 0) {
        throw new RuntimeException('the counter is at ' . $tickets->value());
    }
    $tickets->reset();

    // tag::counter-manage[]
    foreach ($counters->names() as $name) {
        echo $name, ': ', json_encode($counters->configuration($name)), "\n";
    }
    // end::counter-manage[]
    $configuration = $counters->configuration('tickets');
    if ($configuration['lower'] !== 0 || $configuration['upper'] !== 100 || $configuration['weak']) {
        throw new RuntimeException(json_encode($configuration));
    }
    $counters->remove('tickets');
}

function multimapMetadata(Infinispan\Client $client): void
{
    $tags = $client->multimap('tags');
    $tags->put('post:2', 'rust', ttl: 3600);
    $tags->put('post:2', 'php');
    // tag::multimap-metadata[]
    $entry = $tags->getWithMetadata('post:2');
    // ['values' => [...], 'version' => ..., 'created' => ..., 'last_used' => ...,
    //  'lifespan' => ..., 'max_idle' => ...]
    echo count($entry['values']), ' values, lifespan ', $entry['lifespan'], "\n";
    // end::multimap-metadata[]
    if (count($entry['values']) !== 2) {
        throw new RuntimeException(json_encode($entry));
    }

    // tag::multimap-checks[]
    $tags->containsKey('post:2');            // true
    $tags->containsValue('php');             // true, under any key
    $tags->containsEntry('post:2', 'rust');  // true
    $pairs = $tags->size();                  // every value of every key
    // end::multimap-checks[]

    // tag::multimap-remove[]
    $tags->removeValue('post:2', 'rust'); // true: one value
    $tags->remove('post:2');              // true: the key and the rest
    // end::multimap-remove[]
    if ($tags->containsKey('post:2')) {
        throw new RuntimeException('post:2 is still there');
    }
}

