<?php

// The first program of the guide (topics/getting-started.adoc).
// Run it against the server the guide starts: php getting-started.php

// tag::quick-start[]
$client = new Infinispan\Client([
    'servers' => '127.0.0.1:11222',
    'username' => 'admin',
    'password' => 'password',
]);
$cache = $client->cache('demo');

$cache->put('hello', 'world');
var_dump($cache->get('hello'));
// end::quick-start[]
