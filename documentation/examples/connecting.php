<?php

// Connection examples for the guide (topics/connecting.adoc and
// topics/security.adoc). Each function is one example.

function options(): Infinispan\Client
{
    // tag::options[]
    $client = new Infinispan\Client([
        'servers' => ['cache-1.example.com:11222', 'cache-2.example.com:11222'],
        'username' => 'app',
        'password' => 'secret',
        'timeout' => 10,
        'max_retries' => 3,
    ]);
    $cache = $client->cache('sessions');
    // end::options[]
    return $client;
}

function uri(): Infinispan\Client
{
    // tag::uri[]
    $client = new Infinispan\Client([
        'uri' => 'hotrods://app:s%40cret@cache-1,cache-2:11322?trust_ca=/etc/ca.pem',
    ]);
    // end::uri[]
    return $client;
}

function uriWithOptions(): Infinispan\Client
{
    // tag::uri-with-options[]
    $client = new Infinispan\Client([
        'uri' => 'hotrods://cache-1,cache-2?trust_ca=/etc/ca.pem',
        'username' => 'app',
        'password' => getenv('INFINISPAN_PASSWORD'),
        'timeout' => 2.5,
    ]);
    // end::uri-with-options[]
    return $client;
}

function failover(): Infinispan\Client
{
    // tag::failover[]
    $client = new Infinispan\Client([
        'servers' => ['site-a-1:11222', 'site-a-2:11222'],
        'clusters' => [
            'site-b' => ['site-b-1:11222', 'site-b-2:11222'],
        ],
        'server_failure_timeout' => 30,
    ]);
    // end::failover[]
    return $client;
}

function mechanisms(): void
{
    // tag::mechanisms[]
    $scram = new Infinispan\Client([
        'username' => 'app',
        'password' => 'secret',
    ]);
    $scram256 = new Infinispan\Client([
        'username' => 'app',
        'password' => 'secret',
        'sasl_mechanism' => 'SCRAM-SHA-256',
    ]);
    $digest = new Infinispan\Client([
        'username' => 'app',
        'password' => 'secret',
        'sasl_mechanism' => 'DIGEST-SHA-256',
    ]);
    $oauth = new Infinispan\Client([
        'oauth_token' => getenv('INFINISPAN_TOKEN'),
        'tls' => true,
    ]);
    // end::mechanisms[]
}

function external(): void
{
    // tag::external[]
    $client = new Infinispan\Client([
        'servers' => 'cache-1.example.com:11222',
        'sasl_mechanism' => 'EXTERNAL',
        'tls' => [
            'ca_file' => '/etc/infinispan/ca.pem',
            'cert_file' => '/etc/infinispan/client.pem',
            'key_file' => '/etc/infinispan/client-key.pem',
        ],
    ]);
    // end::external[]
}

function tls(): Infinispan\Client
{
    // tag::tls[]
    $client = new Infinispan\Client([
        'servers' => 'cache-1.example.com:11222',
        'username' => 'app',
        'password' => 'secret',
        'tls' => [
            'server_name' => 'cache-1.example.com',
            'ca_file' => '/etc/infinispan/ca.pem',
        ],
    ]);
    // end::tls[]
    return $client;
}

function mutualTls(): Infinispan\Client
{
    // tag::mutual-tls[]
    $client = new Infinispan\Client([
        'servers' => 'cache-1.example.com:11222',
        'tls' => [
            'ca_file' => '/etc/infinispan/ca.pem',
            'cert_file' => '/etc/infinispan/client.pem',
            'key_file' => '/etc/infinispan/client.key',
        ],
    ]);
    // end::mutual-tls[]
    return $client;
}

function basicIntelligence(): Infinispan\Client
{
    // tag::basic-intelligence[]
    $client = new Infinispan\Client([
        'servers' => '127.0.0.1:11222',
        'username' => 'admin',
        'password' => 'password',
        'intelligence' => 'basic',
    ]);
    $client->cache('demo')->put('greeting', 'hello');
    // end::basic-intelligence[]
    return $client;
}
