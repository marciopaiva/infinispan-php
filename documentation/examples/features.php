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
