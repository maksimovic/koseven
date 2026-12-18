# Changelog

## 3.5.0 (2026-12-18)

The first release of `maksimovic/koseven`, which continues Koseven from its last release, 3.3.10, and runs on PHP 7.4 to 8.6. Before upgrading, read the breaking changes and the PHP 8.6 session defaults.

### Breaking changes

- PHP 7.4 or newer is required.
- The Composer package is now `maksimovic/koseven`: require it instead of `koseven/koseven`. Packages that require `koseven/koseven` or `kohana/core` in version 3.3.* still install, because this package stands in for both.
- The APC cache driver is removed; use `'driver' => 'apcu'`, which reads the same storage.
- The MemcacheTag cache driver is removed (the patched Memcache extension it requires was abandoned around 2010).
- The Wincache cache driver is removed (Wincache runs on Windows only, and has no PHP 8 version).
- `Request_Client_HTTP` is removed: it needed the pecl_http extension, which runs on PHP 5 only. Outgoing requests keep using the curl request client (the default) or the stream request client.
- The `SET NAMES` fallback for MySQL 4 client libraries is removed, and with it the property `Database_MySQLi::$_set_names`.
- `Database_MySQLi::disconnect()` now really closes the connection, as the PDO driver does. The next query opens a new one, so an open transaction, temporary tables and session variables do not survive a `disconnect()`.

### PHP 8.6 session defaults

- `session.cookie_samesite` defaults to `Lax`: the native session cookie is no longer sent with cross-site POST requests. Where you need that, set `Cookie::$samesite` to `None` together with `Cookie::$secure`.
- `session.use_strict_mode` defaults to on: `Session::instance('native', $id)` with an id the server does not know gets a new id. Set `session.use_strict_mode` to 0 to keep the old behaviour.

### New features

- `Cookie::$samesite` sets the SameSite attribute of cookies and of the native session cookie.

### Changed

- OpenSSL is the default encryption engine where the mcrypt extension is not loaded (with mcrypt loaded the default stays mcrypt).
- `public/index.php` leaves deprecation notices out of error reporting, as Kohana's error handler turned each one into a failed request.
- `Kohana::init()` no longer sets `xdebug.collect_params`, which Xdebug 3 removed and warns about on every request.
- `Security::token()` and the OpenSSL encryption engine take random bytes from `random_bytes()` only, and throw where PHP has no source of randomness instead of falling back to weaker ones.
- The file and SQLite caches no longer stop the application when they cannot read or write: the error is logged, reads return the default and writes return FALSE. A cache that is set up wrong and data that cannot be serialized still throw.
- The install page asks for PHP 7.4 and the mbstring extension, drops the checks that no longer apply (SPL, Reflection, iconv, URI determination, pecl_http), and adds optional checks for Imagick and OpenSSL.
- `Kohana::VERSION` is `3.5.0` and `Kohana::CODENAME` is `octave`; 3.3.10 still reported 3.3.9.

### Bug fixes

**Requests and HTTP**

- Sending an open file as a request's body (`$request->body(fopen($path, 'r'))`) failed; it works now.
- The stream request client could only send GET requests, and failed on 4xx and 5xx responses instead of returning them.
- The stream request client failed with a TypeError or warnings for an unreachable server or a status line that is not HTTP/1.x; it throws `Request_Exception` now.
- `HTTP_Header::parse_accept_header()` accepted nothing for a missing or empty header instead of everything.
- `HTTP_Header::preferred_language()` preferred a language matched only by `*` over the ones the client listed.
- `HTTP_Header::parse_cache_control()` failed for a response with more than one `Cache-Control` header.
- `HTTP::check_cache()` sent `must-revalidate` without a lifetime, so browsers could reuse a response for hours; it sends `no-cache` now, and its 304 repeats the Cache-Control header.
- The HTTP cache kept responses with only an `Expires` header for about 57 years, ignored `private` and `must-revalidate`, and ignored how old a response already was.
- `Response::send_file()` sent part of a file as if it were the whole file, when a browser asked for a range of a download that is not resumable.
- `Response::send_file()` with a stream and no `mime_type` option failed with "Undefined variable: mime".
- `HTTP_Exception_305` (Use Proxy) could not be used: it rejected every proxy address as not being an absolute URI.

**Sessions**

- A native session whose stored data PHP could not decode failed with "Error reading session data", instead of starting afresh.
- A native session that PHP opened with a notice (for example when session garbage collection could not read the save directory) lost its data.

**Cache**

- `increment()` and `decrement()` always failed in the Memcache and APCu caches.
- With the cache module loaded, `Fragment::delete()` did not delete, and fragments ignored the lifetime given to `Fragment::load()`.
- The file cache could not delete without an `ignore_on_delete` list, could treat a fresh entry as expired, and never created a missing cache directory.

**Database and ORM**

- MySQLi query results were never freed.
- A failed MySQLi connection could go unnoticed until later queries failed; `connect()` now throws `Database_Exception`.
- Refreshing a cached query with a lifetime of 0 failed with a TypeError.
- The DELETE, UPDATE and JOIN builders' `reset()` left ORDER BY, LIMIT and USING clauses behind.
- An INSERT ... SELECT run on a database other than the default one quoted the names in its SELECT by the default database's rules.
- `Database::instance()` for a group missing from the config raised a notice instead of the exception "Database type not defined in ... configuration".
- ORM `as_object()` failed with "Array to string conversion" for serialized columns holding arrays.
- The ORM Guid behaviour failed with "Class 'UUID' not found" whenever a model was loaded by its GUID.
- ORM behaviours given as closures failed with "Class 'ORM_Behavior_1' not found".
- The ORM Slug behaviour treated most integer ids from 0 to 255 as slugs, so the model was looked up by slug instead of by id.

**Auth and encryption**

- `Auth_Bcrypt::logged_in($role)` ignored the role.
- `Auth_File::check_password()` returned FALSE for the right password.
- The auth schemas' `user_tokens` columns were too short for the Bcrypt driver's user-agent hash and for PostgreSQL tokens, so remembered logins failed. Existing databases need `user_tokens.user_agent` widened to 64 characters and, on PostgreSQL, `user_tokens.token` to 40.
- The encrypt config could not be loaded without the mcrypt extension.
- The OpenSSL encryption engine raised a warning for an unsupported cipher instead of the exception "No valid encryption cipher is defined in the encryption configuration".

**Images**

- The GD image driver could not open WebP files.
- The Imagick driver's `reflection()` failed whenever deprecation notices were reported.

**Minion**

- Every Minion task converted to a string gave the name of the first one converted.
- Asking Minion for a class that is not a task failed with a conversion error instead of "is not a valid minion task".
- On PHP 7.4, `Minion_CLI::options('name')` also returned the command's positional arguments.

**Errors and views**

- `Kohana_Exception::text()` and `response()` failed with "Undefined constant" for something that is not an exception, instead of throwing `InvalidArgumentException`.
- An `Error` thrown in a view left the view's output buffer open.
- With Xdebug 3 outside develop mode, the error page for a fatal error showed Xdebug's warning instead of the error.

### PHP 8 compatibility

- On PHP 8 the GD image driver saved and rendered the original image, with none of the operations applied. `rotate()` also failed from PHP 8.3 on.
- Reading a config value by dot path (`Kohana::$config->load('database.default')`), and `Arr::path()` on an object, failed with a TypeError.
- Every new database session failed, because NULL was passed to `uniqid()`.
- The Memcached cache could not be created for a server configured without a port or weight.
- MySQLi errors are thrown as `Database_Exception` again, now that mysqli throws its own exceptions.
- `as_object($class, $params)` passes `$params` to the constructor by position, as on PHP 7; PHP 8 read string keys as parameter names.
- `Image::factory()` and `Response::send_file()` throw their own exceptions for a missing file instead of PHP's `ValueError`.
- `Kohana::find_file()` treats a name with a NUL byte as not found, so such a URL gets a 404 instead of an error page.
- The file cache throws `Cache_Exception` for data it cannot serialize, now that PHP raises a warning instead of a notice.
- `Upload::image()` checks a file that is not an image without warnings.
- The install page no longer fails with "Undefined constant MB_OVERLOAD_STRING".
- ORM models serialize through `__serialize()` on PHP 8.1 and newer, and every version reads both formats.
- `ArrayAccess`, `Iterator` and `Countable` methods are marked `#[\ReturnTypeWillChange]`, so subclasses that override them stay compatible.
- Deprecation notices for NULL passed to PHP's string functions are gone from validation, exceptions, cookies, routes, URLs, requests, headers, `Date`, `Text`, `UTF8`, the stream request client and the ORM Slug behaviour.
- `Arr::get()` and `Arr::path()` with a NULL key still read the `''` key, now without a deprecation notice.
- Validation rules such as `digit` and `alpha_numeric`, and the ORM Guid and Slug behaviours, no longer raise deprecation notices for numbers and NULL.
- Validation error messages no longer raise a deprecation notice when a rule parameter is NULL or a float.
- `Date::months()` reads month names with `nl_langinfo()`, or intl on Windows, instead of `strftime()`.
- SQLite connections through PDO use `Pdo\Sqlite` for `create_function()` and `create_aggregate()` on PHP 8.4 and newer.
- Deprecated PHP features are no longer used: implicitly nullable parameters (`array $x = NULL`), `E_STRICT`, `FILTER_SANITIZE_STRING` (`Valid::email()` in strict mode gives the same results), `utf8_decode()`, `ord()` on more than one byte, `curl_close()`, the two-argument `stream_context_set_option()` and `spl_object_hash()`.
