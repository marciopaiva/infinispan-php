<?php

// Examples for the chapter on sharing data with other clients
// (topics/protostream.adoc). Shop\Product is generated from shop.proto
// by protoc into generated/; google/protobuf comes from Composer.

use Infinispan\ProtoStream;
use Shop\Product;

function shareProduct(Infinispan\Cache $products): void
{
    // tag::put[]
    $pen = (new Product())->setName('pen')->setPrice(3);

    $products->put(
        ProtoStream::wrapString('p1'),
        ProtoStream::wrapMessage('shop.Product', $pen->serializeToString()),
    );
    // end::put[]

    // tag::get[]
    $stored = $products->get(ProtoStream::wrapString('p1'));
    $value = ProtoStream::unwrap($stored);
    // ['type' => 'message', 'type_name' => 'shop.Product', 'type_id' => null, 'message' => '...']
    $product = new Product();
    $product->mergeFromString($value['message']);
    // end::get[]
    if ($product->getName() !== 'pen') {
        throw new RuntimeException('read back ' . $product->getName());
    }
}

function integerKeys(Infinispan\Cache $products): void
{
    // tag::int-keys[]
    $ink = ProtoStream::wrapMessage(
        'shop.Product',
        (new Product())->setName('ink')->setPrice(30)->serializeToString(),
    );
    $products->put(ProtoStream::wrapInt32(42), $ink);  // a Java Integer key

    $products->get(ProtoStream::wrapInt32(42));        // the entry
    $products->get(ProtoStream::wrapInt64(42));        // null: a Java Long key is another key
    // end::int-keys[]
    if ($products->get(ProtoStream::wrapInt64(42)) !== null) {
        throw new RuntimeException('an int64 key found the int32 entry');
    }
}

function continuousQuery(Infinispan\Cache $products): void
{
    // tag::continuous-query[]
    $changes = $products->continuousQuery(
        'FROM shop.Product WHERE price < :max',
        ['max' => 10],
        existing: true,
    );
    // end::continuous-query[]

    $clip = (new Product())->setName('clip')->setPrice(1);
    $products->put(ProtoStream::wrapString('p9'), ProtoStream::wrapMessage('shop.Product', $clip->serializeToString()));
    $products->remove(ProtoStream::wrapString('p9'));

    $seen = [];
    // tag::continuous-query-events[]
    while (($change = $changes->next(timeout: 1.0)) !== null) {
        $key = ProtoStream::unwrap($change['key'])['value'];
        if ($change['type'] === 'leaving') {
            echo $key, " left\n";
        } else {
            $product = new Product();
            $product->mergeFromString($change['value']);
            echo $key, ' ', $change['type'], ': ', $product->getName(), "\n";
        }
        // end::continuous-query-events[]
        $seen[] = $change['type'] . ' ' . $key;
        // tag::continuous-query-events[]
    }
    $changes->close();
    // end::continuous-query-events[]
    if (!in_array('joining p9', $seen, true) || !in_array('leaving p9', $seen, true)) {
        throw new RuntimeException('saw ' . implode(', ', $seen));
    }
}

function queryProducts(Infinispan\Cache $products): void
{
    // tag::query[]
    $result = $products->query('FROM shop.Product WHERE price < :max ORDER BY price', ['max' => 10]);
    foreach ($result['rows'] as $bytes) {
        $product = new Product();
        $product->mergeFromString($bytes);
        echo $product->getName(), ': ', $product->getPrice(), "\n";
    }
    // end::query[]
    if (count($result['rows']) === 0) {
        throw new RuntimeException('the query found nothing');
    }
}

/** Stores the products the query examples look for. */
function storeProducts(Infinispan\Cache $products): void
{
    $catalog = ['p1' => ['pen', 3], 'p2' => ['pencil', 2], 'p3' => ['paper', 8], 'p4' => ['notebook', 12], 'p5' => ['stapler', 25]];
    foreach ($catalog as $key => [$name, $price]) {
        $product = (new Product())->setName($name)->setPrice($price);
        $products->put(
            ProtoStream::wrapString($key),
            ProtoStream::wrapMessage('shop.Product', $product->serializeToString()),
        );
    }
}

function filtering(Infinispan\Cache $products): void
{
    // tag::filter[]
    $result = $products->query(
        "FROM shop.Product WHERE price BETWEEN :min AND :max AND name LIKE 'pen%'",
        ['min' => 1, 'max' => 10],
    );
    // end::filter[]
    $names = array_map(function (string $bytes) {
        $product = new Product();
        $product->mergeFromString($bytes);
        return $product->getName();
    }, $result['rows']);
    sort($names);
    if ($names !== ['pen', 'pencil']) {
        throw new RuntimeException('found ' . implode(', ', $names));
    }
}

function aggregation(Infinispan\Cache $products): void
{
    // tag::aggregation[]
    $result = $products->query('SELECT COUNT(*), MIN(price), MAX(price) FROM shop.Product WHERE price < 20');
    [$count, $cheapest, $dearest] = $result['rows'][0];
    // end::aggregation[]
    if ([$count, $cheapest, $dearest] !== [4, 2, 12]) {
        throw new RuntimeException(json_encode($result['rows']));
    }
}

function pagination(Infinispan\Cache $products): void
{
    // tag::pagination[]
    $page = $products->query(
        'SELECT name FROM shop.Product WHERE price < 20 ORDER BY price',
        offset: 2,
        limit: 2,
    );
    // $page['rows'] holds the third and fourth names, and
    // $page['hit_count'] the number of matches on every page.
    // end::pagination[]
    if ($page['rows'] !== [['paper'], ['notebook']] || $page['hit_count'] !== 4) {
        throw new RuntimeException(json_encode($page));
    }
}

