<?php

// Examples for the indexed queries of topics/queries.adoc. The classes
// in Guide\ are generated from person.proto, restaurant.proto and
// article.proto by protoc into generated/:
//
//   protoc --php_out=generated person.proto restaurant.proto article.proto

use Guide\Address;
use Guide\Article;
use Guide\Person;
use Guide\Restaurant;
use Infinispan\ProtoStream;

function indexedCache(Infinispan\Client $client): void
{
    // tag::indexed-cache[]
    $client->registerProtoSchema('person.proto', file_get_contents('person.proto'));
    $client->admin()->getOrCreateCache('people', configuration: <<<'XML'
        <distributed-cache>
          <encoding media-type="application/x-protostream"/>
          <indexing storage="local-heap">
            <indexed-entities>
              <indexed-entity>guide.Person</indexed-entity>
            </indexed-entities>
          </indexing>
        </distributed-cache>
        XML);
    // end::indexed-cache[]
}

/** Stores $messages under their keys, wrapped as the other clients do. */
function store(Infinispan\Cache $cache, string $type, array $messages): void
{
    foreach ($messages as $key => $message) {
        $cache->put(
            ProtoStream::wrapString($key),
            ProtoStream::wrapMessage($type, $message->serializeToString()),
        );
    }
}

/** The first column of every row. */
function firstColumn(array $result): array
{
    return array_map(fn (array $row) => $row[0], $result['rows']);
}

function expect(array $actual, array $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('got ' . json_encode($actual) . ', expected ' . json_encode($expected));
    }
}

function nestedQuery(Infinispan\Cache $people): void
{
    $person = function (string $name, int $age, array $cities): Person {
        $addresses = array_map(
            fn (array $city) => (new Address())->setCity($city[0])->setCountry($city[1]),
            $cities,
        );
        return (new Person())->setName($name)->setAge($age)->setAddresses($addresses);
    };
    store($people, 'guide.Person', [
        'ada' => $person('Ada', 36, [['London', 'UK']]),
        'grace' => $person('Grace', 45, [['New York', 'US'], ['London', 'UK']]),
        'linus' => $person('Linus', 21, [['Helsinki', 'FI']]),
    ]);

    // tag::nested[]
    $result = $people->query(
        'SELECT p.name FROM guide.Person p WHERE p.addresses.city = :city ORDER BY p.name',
        ['city' => 'London'],
    );
    // end::nested[]
    expect(firstColumn($result), ['Ada', 'Grace']);
}

function spatialQueries(Infinispan\Cache $restaurants): void
{
    $at = fn (string $name, float $latitude, float $longitude) =>
        (new Restaurant())->setName($name)->setLatitude($latitude)->setLongitude($longitude);
    store($restaurants, 'guide.Restaurant', [
        'trevi' => $at('Trevi', 41.9009, 12.4833),
        'navona' => $at('Navona', 41.8992, 12.4731),
        'ostia' => $at('Ostia', 41.7325, 12.2793),
    ]);

    // tag::circle[]
    $near = $restaurants->query(
        'SELECT r.name FROM guide.Restaurant r
         WHERE r.location WITHIN CIRCLE(41.9, 12.48, :distance km) ORDER BY r.name',
        ['distance' => 2.0],
    );
    // end::circle[]
    expect(firstColumn($near), ['Navona', 'Trevi']);

    // tag::box[]
    $inBox = $restaurants->query(
        'SELECT r.name FROM guide.Restaurant r WHERE r.location WITHIN BOX(41.91, 12.47, 41.89, 12.48)',
    );
    // end::box[]
    expect(firstColumn($inBox), ['Navona']);

    // tag::polygon[]
    $inPolygon = $restaurants->query(
        'SELECT r.name FROM guide.Restaurant r WHERE r.location WITHIN
         POLYGON((41.91, 12.48), (41.91, 12.49), (41.89, 12.49), (41.89, 12.48))',
    );
    // end::polygon[]
    expect(firstColumn($inPolygon), ['Trevi']);

    // tag::distance[]
    $byDistance = $restaurants->query(
        'SELECT r.name, distance(r.location, 41.9, 12.48) FROM guide.Restaurant r
         ORDER BY distance(r.location, 41.9, 12.48)',
    );
    foreach ($byDistance['rows'] as [$name, $meters]) {
        printf("%s is %.0f m away\n", $name, $meters);
    }
    // end::distance[]
    expect(firstColumn($byDistance), ['Trevi', 'Navona', 'Ostia']);
}

function vectorQueries(Infinispan\Cache $articles): void
{
    $article = fn (string $title, string $topic, string $summary, array $embedding) =>
        (new Article())->setTitle($title)->setTopic($topic)->setSummary($summary)->setEmbedding($embedding);
    store($articles, 'guide.Article', [
        'rockets' => $article('Rockets', 'space', 'a trip to the moon', [0.9, 0.1, 0.1]),
        'planets' => $article('Planets', 'space', 'a tour of the planets', [0.8, 0.3, 0.1]),
        'bread' => $article('Bread', 'food', 'a trip to the bakery', [0.1, 0.9, 0.2]),
    ]);

    // tag::knn[]
    $embedding = [0.9, 0.1, 0.1];
    $similar = $articles->query(
        'SELECT a.title, score(a) FROM guide.Article a
         WHERE a.embedding <-> [' . implode(', ', $embedding) . ']~:k',
        ['k' => 2],
    );
    foreach ($similar['rows'] as [$title, $score]) {
        printf("%s: %.2f\n", $title, $score);
    }
    // end::knn[]
    expect(firstColumn($similar), ['Rockets', 'Planets']);

    // tag::knn-filter[]
    $similarFood = $articles->query(
        "SELECT a.title FROM guide.Article a
         WHERE a.embedding <-> [0.9, 0.1, 0.1]~3 FILTERING a.topic = 'food'",
    );
    // end::knn-filter[]
    expect(firstColumn($similarFood), ['Bread']);

    // tag::full-text[]
    $trips = $articles->query(
        "SELECT a.title FROM guide.Article a WHERE a.summary : 'trip' ORDER BY a.title",
    );
    // end::full-text[]
    expect(firstColumn($trips), ['Bread', 'Rockets']);
}
