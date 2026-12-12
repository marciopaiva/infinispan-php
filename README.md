# infinispan-php

[![Release](https://github.com/marciopaiva/infinispan-php/actions/workflows/release.yml/badge.svg)](https://github.com/marciopaiva/infinispan-php/actions/workflows/release.yml)
[![Install](https://github.com/marciopaiva/infinispan-php/actions/workflows/install.yml/badge.svg)](https://github.com/marciopaiva/infinispan-php/actions/workflows/install.yml)
[![Packagist](https://img.shields.io/packagist/v/marciopaiva/infinispan-php.svg)](https://packagist.org/packages/marciopaiva/infinispan-php)
[![PHP](https://img.shields.io/packagist/dependency-v/marciopaiva/infinispan-php/php.svg)](https://packagist.org/packages/marciopaiva/infinispan-php)
[![License](https://img.shields.io/badge/license-MIT%20OR%20Apache--2.0-blue.svg)](#license)

The [PIE](https://github.com/php/pie) package for the `infinispan` PHP
extension, a client for [Infinispan](https://infinispan.org) and Red Hat
Data Grid over Hot Rod, their binary protocol.

The extension is written in Rust. Its source, documentation and issue
tracker live in
[marciopaiva/infinispan-hotrod-rs](https://github.com/marciopaiva/infinispan-hotrod-rs/tree/main/php-ext).
This repository holds the package definition, the workflow that
attaches prebuilt binaries to each release, and the source of the
[user guide](https://marciopaiva.github.io/infinispan-php/).

**Status: pre-release.** The extension covers the Hot Rod client's
features apart from server-side listener filters and converters. Its
API may still change before 1.0.

## Install

```sh
pie install marciopaiva/infinispan-php
```

PIE 1.6.0 or newer picks the binary for your PHP version, CPU and libc
from the release. Binaries exist for:

- PHP 8.2, 8.3, 8.4 and 8.5;
- Linux on x86_64 and arm64, with glibc 2.28 or newer (RHEL 8 and
  its rebuilds, Debian 11, Ubuntu 20.04 and later) or musl (Alpine),
  non-thread-safe (the PHP-FPM default) and thread-safe (FrankenPHP);
- macOS 12 or newer on Apple Silicon and Intel, non-thread-safe, for
  PHP from Homebrew or `setup-php`. PIE needs the Xcode Command Line
  Tools (`xcode-select --install`) to recognize macOS. Herd's PHP
  should load the same binary, but CI does not test it.

The extension cannot be built from source by PIE (`pie build`). To build
it yourself, see the
[source repository](https://github.com/marciopaiva/infinispan-hotrod-rs/tree/main/php-ext#build-and-install).

## Use

```php
$cache = (new Infinispan\Client([
    'servers' => ['cache-1.example.com:11222'],
    'username' => 'app',
    'password' => 'secret',
]))->cache('sessions');

$cache->put('user:42', serialize($user), 300);
```

The [user guide](https://marciopaiva.github.io/infinispan-php/) covers each feature with examples, the client
options, and the Laravel, Symfony and PSR packages. Each release also
attaches it as HTML, in `docs.zip`.

## Releasing

1. In the source repository, set `php-ext/Cargo.toml` to the new version
   and tag that commit `php-ext-vX.Y.Z`.
2. Here, push the tag `X.Y.Z`, without a `v`: PIE looks for assets
   named after the tag exactly as it is spelled. The Release workflow
   builds the 40 binaries from the source tag and attaches them to the
   release `X.Y.Z`. The Install workflow then checks `pie install`.
   Its last job copies `php-ext/infinispan.stub.php` from the source tag
   to [marciopaiva/infinispan-stubs](https://github.com/marciopaiva/infinispan-stubs)
   and tags it `X.Y.Z` there, using the secret `STUBS_DEPLOY_KEY`.
   Another job builds the user guide at the tag and attaches it as
   `docs.zip`.

## Questions and bug reports

Ask questions in the
[Discussions](https://github.com/marciopaiva/infinispan-hotrod-rs/discussions)
of the source repository, shared by every Infinispan package here.
Report bugs in this package as [issues](https://github.com/marciopaiva/infinispan-php/issues).

## License

MIT or Apache-2.0, at your option.
