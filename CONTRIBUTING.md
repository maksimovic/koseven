# Contributing

Bug reports and pull requests are welcome on [GitHub](https://github.com/maksimovic/koseven).

## Pull requests

- Branch from `master` and open the pull request against `master`.
- Keep a pull request to one change, with tests for it.
- Changes must work on every supported PHP version, 7.4 to 8.6, and keep existing applications working.
- CI runs the tests on every supported PHP version. A pull request is merged when they pass.

## Running the tests

    composer install
    vendor/bin/phpunit

`phpunit.xml` runs the tests of the framework and of every module. They run with all errors reported, and a deprecation fails the test that triggers it.

Some tests need a service or an extension:

- The database and ORM tests run against MySQL when `KOSEVEN_TEST_MYSQL_HOST` is set. `KOSEVEN_TEST_MYSQL_PORT` (default 3306), `KOSEVEN_TEST_MYSQL_DATABASE` (default `koseven`, which must exist), `KOSEVEN_TEST_MYSQL_USER` (default `root`) and `KOSEVEN_TEST_MYSQL_PASSWORD` set the rest. Without MySQL they run against SQLite only.
- With the memcache extension loaded, the Memcache tests need a server at `localhost:11211`. The Memcached tests use the same server, and are skipped when none answers.
- The APCu, Imagick, mcrypt and other driver tests are skipped without their extension.

## Releases

Releases are tagged on `master`. A tag is the version number, without a `v` prefix.
