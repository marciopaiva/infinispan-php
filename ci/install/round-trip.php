<?php

// Talks to the servers ci/install/server.sh starts, through the installed
// extension: SCRAM over plain Hot Rod and over TLS, both by the host name
// localhost, so the binary's name resolution, SASL and TLS stack (rustls
// on aws-lc-rs) run for real, not only its loading. Exits with 1 on the
// first failure.

$ca = __DIR__ . '/generated/ca-cert.pem';

function check(string $what, bool $ok): void
{
    if (! $ok) {
        fwrite(STDERR, "FAIL $what\n");
        exit(1);
    }
    echo "ok   $what\n";
}

function roundTrip(string $what, Infinispan\Cache $cache): void
{
    $key = 'install-' . bin2hex(random_bytes(4));
    $value = str_repeat('infinispan ', 100) . PHP_VERSION;
    $cache->put($key, $value);
    check("$what: get returns what put stored", $cache->get($key) === $value);
    check("$what: remove deletes it", $cache->remove($key) && $cache->get($key) === null);
}

$plain = new Infinispan\Client([
    'servers' => 'localhost:11222',
    'username' => 'admin',
    'password' => 'password',
]);
$plain->admin()->getOrCreateCache('install', configuration: '{"local-cache": {}}', volatile: true);
roundTrip('plain, SCRAM', $plain->cache('install'));

$tls = new Infinispan\Client([
    'servers' => 'localhost:11322',
    'username' => 'testuser',
    'password' => 'testpass',
    'tls' => ['ca_file' => $ca],
]);
roundTrip('TLS, SCRAM', $tls->cache('default'));

// Without the CA, the certificate must be refused: TLS that accepted any
// certificate would pass the round trip above too.
try {
    $untrusted = new Infinispan\Client([
        'servers' => 'localhost:11322',
        'username' => 'testuser',
        'password' => 'testpass',
        'tls' => true,
        'timeout' => 5,
    ]);
    $untrusted->cache('default')->get('anything');
    check('TLS refuses a certificate it cannot verify', false);
} catch (Infinispan\ConnectionException $e) {
    check('TLS refuses a certificate it cannot verify', true);
}

echo 'the extension ', phpversion('infinispan'), ' works on PHP ', PHP_VERSION, ' (', PHP_OS, ' ', php_uname('m'), ")\n";
