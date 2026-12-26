<div align="center">

<img src="https://raw.githubusercontent.com/marciopaiva/infinispan-hotrod-rs/main/docs/assets/logo.svg" width="96" alt="">

# infinispan-php

**Install the [Infinispan](https://infinispan.org) and Red Hat Data Grid extension for PHP, with [PIE](https://github.com/php/pie).**

[![Install](https://img.shields.io/github/actions/workflow/status/marciopaiva/infinispan-php/install.yml?branch=main&style=flat-square&label=Install)](https://github.com/marciopaiva/infinispan-php/actions/workflows/install.yml)
[![Packagist](https://img.shields.io/packagist/v/marciopaiva/infinispan-php?style=flat-square&label=packagist&color=6366f1)](https://packagist.org/packages/marciopaiva/infinispan-php)
[![PHP](https://img.shields.io/packagist/dependency-v/marciopaiva/infinispan-php/php?style=flat-square&label=PHP&color=0ea5e9)](https://packagist.org/packages/marciopaiva/infinispan-php)

[Guide](https://marciopaiva.github.io/infinispan-php/) · [Install](#install) · [Usage](#usage) · [Frameworks](#frameworks) · [Source code](https://github.com/marciopaiva/infinispan-hotrod-rs/tree/main/php-ext)

</div>

- **Prebuilt binaries**: nothing to compile
- **Native Hot Rod**, Infinispan's binary protocol, with connections kept open across requests
- **Cluster aware**: talks to the node that owns each key, and fails over when a node goes away
- **PHP-FPM and FrankenPHP**, on Linux and macOS

The extension is pre-1.0: the API may still change.

## Install

```shell
pie install marciopaiva/infinispan-php
```

You need PIE 1.6.0 or newer and PHP 8.2 to 8.5.

| System | Builds |
|---|---|
| Linux, glibc 2.28 or newer (RHEL 8, Debian 11, Ubuntu 20.04) or musl (Alpine) | x86_64 and arm64, thread-safe or not |
| macOS 12 or newer, with PHP from Homebrew or `setup-php` | Apple Silicon and Intel, not thread-safe |

On macOS, install the Xcode Command Line Tools first: `xcode-select --install`.

PIE cannot build this extension from source. To do it yourself, see the [source repository](https://github.com/marciopaiva/infinispan-hotrod-rs/tree/main/php-ext#development).

## Usage

```php
$client = new Infinispan\Client([
    'servers' => ['127.0.0.1:11222'],
    'username' => 'admin',
    'password' => 'secret',
]);
$cache = $client->cache('my-cache');

$cache->put('key', 'value', 300); // TTL in seconds
echo $cache->get('key');
```

No server at hand? The [quick start](https://github.com/marciopaiva/infinispan-hotrod-rs#quick-start) starts one in a container and creates the cache.

The [guide](https://marciopaiva.github.io/infinispan-php/) covers every feature and option. Each release also has it as HTML, in `docs.zip`.

## Frameworks

| You use | Install |
|---|---|
| Laravel | [`composer require marciopaiva/infinispan-laravel`](https://github.com/marciopaiva/infinispan-laravel) |
| Symfony | [`composer require marciopaiva/infinispan-symfony`](https://github.com/marciopaiva/infinispan-symfony) |
| Any framework (PSR-6, PSR-16, sessions) | [`composer require marciopaiva/infinispan-psr`](https://github.com/marciopaiva/infinispan-psr) |
| An IDE, PHPStan or Psalm | [`composer require --dev marciopaiva/infinispan-stubs`](https://github.com/marciopaiva/infinispan-stubs) |

## About this repository

It holds the PIE package, the release workflow and the source of the guide. The code of the extension lives in [infinispan-hotrod-rs](https://github.com/marciopaiva/infinispan-hotrod-rs/tree/main/php-ext).

<details>
<summary><b>Releasing a new version</b></summary>

1. In the source repository, set the version in `php-ext/Cargo.toml` and tag that commit `php-ext-vX.Y.Z`.
2. Here, push the tag `X.Y.Z`, without a `v`: PIE looks for files named exactly after the tag.

The Release workflow then builds the 40 binaries from the source tag, attaches them and `docs.zip` to the release, and copies the stub to [infinispan-stubs](https://github.com/marciopaiva/infinispan-stubs) under the same tag, with the secret `STUBS_DEPLOY_KEY`. The Install workflow checks `pie install`.

</details>

## Help

Ask questions in the [Discussions](https://github.com/marciopaiva/infinispan-hotrod-rs/discussions), shared by every Infinispan package here, and report bugs as [issues](https://github.com/marciopaiva/infinispan-php/issues).

## License

[MIT](LICENSE-MIT) or [Apache-2.0](LICENSE-APACHE), at your option.
