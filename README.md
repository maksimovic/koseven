# Koseven

[![Tests](https://github.com/maksimovic/koseven/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/maksimovic/koseven/actions/workflows/tests.yml)

Koseven is an object oriented HMVC framework for PHP, built on Kohana. This repository continues Koseven from its last release, 3.3.10, and runs on PHP 7.4 to 8.6.

Released under a [BSD license](LICENSE.md), Koseven can be used for any open source, commercial, or personal project.

## Requirements

PHP 7.4 to 8.6, with the extensions listed in the [installation guide](system/guide/kohana/install.md). Modules such as cache, database, encrypt and image need the extensions of the drivers you use.

## Installation

Install it with Composer:

    composer require maksimovic/koseven

The package holds the framework (`system/`), the modules (`modules/`) and a sample application (`application/`, `public/`). To start a new application, copy the sample application into your project:

    cp -R vendor/maksimovic/koseven/application vendor/maksimovic/koseven/public .

Then point the `$modules` and `$system` paths in `public/index.php` at `vendor/maksimovic/koseven/modules` and `vendor/maksimovic/koseven/system`. An existing application needs only these two paths changed in its `index.php`. The [installation guide](system/guide/kohana/install.md) has the rest of the setup.

The package replaces `koseven/koseven` and `kohana/core` 3.3.*, so modules that require either of them install with it.

Coming from Koseven 3.3.10? The [changelog](CHANGELOG.md) lists what changed, with the breaking changes and what to check before upgrading at the top.

## Documentation

The guide is in `system/guide` and in each module's `guide` directory, written in Markdown. Enable the `userguide` module in `application/bootstrap.php` to read it, along with an API browser, at `/guide` in your application.

## Contributing

Bug reports and pull requests are welcome on [GitHub](https://github.com/maksimovic/koseven/issues). See [CONTRIBUTING.md](CONTRIBUTING.md) for how to run the tests.

## History

Kohana was developed by the Kohana Team until it was retired in 2017. The Koseven Team then carried Kohana 3.3 forward as Koseven, kept it running on PHP 7, and archived the project in 2026. This repository picks it up from Koseven 3.3.10 so applications built on it can move to PHP 8. Thanks to both teams and everyone who contributed to them.
