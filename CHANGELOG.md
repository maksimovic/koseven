# Changelog

## 3.5.0

The first release of `maksimovic/koseven`, which continues Koseven from its last release, 3.3.10, and runs on PHP 7.4 to 8.6. Before upgrading, read the breaking changes and the PHP 8.6 session defaults.

### Breaking changes

- PHP 7.4 or newer is required
- The Composer package is `maksimovic/koseven`; it replaces `koseven/koseven` and `kohana/core` 3.3.*
- The APC cache driver is removed; use `'driver' => 'apcu'`, which reads the same storage.
- The MemcacheTag cache driver is removed (the patched Memcache extension it requires was abandoned around 2010).
- The Wincache cache driver is removed (Wincache runs on Windows only, and has no PHP 8 version).
- `Request_Client_HTTP` is removed: it needed pecl_http extension, which runs on PHP 5 only. Outgoing requests keep using the curl client (the default) or the stream client.
- `Database_MySQLi::$_set_names` is removed, with the `SET NAMES` fallback for MySQL 4 client libraries.
- `Database_MySQLi::disconnect()` now closes the connection, so a disconnected object can no longer be used, as with PDO.

### New features

- `Cookie::$samesite` sets the SameSite attribute of cookies and of the native session cookie.

### Changed

- OpenSSL is the default encryption engine where the mcrypt extension is not loaded (with mcrypt loaded the default stays mcrypt).
- `public/index.php` leaves deprecation notices out of error reporting, as Kohana's error handler turned each one into a failed request.
- `Kohana::init()` no longer sets `xdebug.collect_params`, which Xdebug 3 removed and warns about on every request.
- `Security::token()` and the OpenSSL encryption engine take random bytes from `random_bytes()` only, and throw where PHP has no source of randomness instead of falling back to weaker ones.
- The install page improved and adjusted for up-to-date requirements.

### Bug fixes

- `increment()` and `decrement()` always failed in the Memcache and APCu caches.
- MySQLi query results were never freed.
- A failed MySQLi connection could go unnoticed until later queries failed; `connect()` now throws `Database_Exception`.
- Sending an open file as a request's body (`$request->body(fopen($path, 'r'))`) failed; it works now.
- The stream request client could only send GET requests, and failed on 4xx and 5xx responses instead of returning them.
- The stream request client failed with a TypeError or warnings for an unreachable server or a status line that is not HTTP/1.x; it throws `Request_Exception` now.
- `HTTP_Header::parse_accept_header()` accepted nothing for a missing or empty header instead of everything.
- `HTTP_Header::preferred_language()` preferred a language matched only by `*` over the ones the client listed.
- `HTTP_Header::parse_cache_control()` failed for a response with more than one `Cache-Control` header.
- `HTTP::check_cache()` sent `must-revalidate` without a lifetime, so browsers could reuse a response for hours; it sends `no-cache` now, and its 304 repeats the Cache-Control header.
- The HTTP cache kept responses with only an `Expires` header for about 57 years (!), ignored `private` and `must-revalidate`, and ignored how old a response already was.
- `Response::send_file()` sent part of a file as if it were the whole file, when a browser asked for a range of a download that is not resumable.
- `Response::send_file()` with a stream and no `mime_type` option failed with "Undefined variable: mime".
- `HTTP_Exception_305` rejected every location.
- `Kohana_Exception::text()` and `response()` failed with "Undefined constant" for something that is not an exception, instead of throwing `InvalidArgumentException`.
- An `Error` thrown in a view left the view's output buffer open.
- With Xdebug 3 outside develop mode, the error page for a fatal error showed Xdebug's warning instead of the error.
- A native session whose stored data PHP could not decode failed with "Error reading session data", instead of starting afresh.
- With the cache module loaded, `Fragment::delete()` did not delete, and fragments ignored the lifetime given to `Fragment::load()`.
- The file cache could not delete without an `ignore_on_delete` list, could treat a fresh entry as expired, and never created a missing cache directory.
- The SQLite cache let a `PDOException` through instead of `Cache_Exception`, because its `catch` misspelled the class name.
- Refreshing a cached query with a lifetime of 0 failed with a TypeError.
- The DELETE, UPDATE and JOIN builders' `reset()` left ORDER BY, LIMIT and USING clauses behind.
- An INSERT ... SELECT quoted its SELECT for the default database instead of the one it was compiled for.
- `Database::instance()` for a group missing from the config raised a notice instead of its exception.
- ORM `as_object()` failed with "Array to string conversion" for serialized columns holding arrays.
- The ORM Guid behaviour failed with "Class 'UUID' not found" whenever a model was loaded by its GUID.
- ORM behaviours given as closures failed with "Class 'ORM_Behavior_1' not found".
- The ORM Slug behaviour looked up models loaded by an integer id from 0 to 255 as slugs.
- `Auth_Bcrypt::logged_in($role)` ignored the role.
- `Auth_File::check_password()` returned FALSE for the right password.
- The auth schemas' `user_tokens` columns were too short for the Bcrypt driver's user-agent hash and for PostgreSQL tokens, so remembered logins failed; existing databases need them widened by hand.
- The encrypt config could not be loaded without the mcrypt extension.
- The OpenSSL encryption engine raised a warning for an unsupported cipher instead of its exception.
- The GD image driver could not open WebP files.
- The Imagick driver's `reflection()` failed whenever deprecation notices were reported.
- Every Minion task converted to a string gave the name of the first one converted.
- Asking Minion for a class that is not a task failed with a conversion error instead of "is not a valid minion task".
- On PHP 7.4, `Minion_CLI::options('name')` also returned the command's positional arguments.

### PHP 8 compatibility

- Config values read by dot path and `Arr::path()` no longer pass objects to `array_key_exists()`.
- `ArrayAccess`, `Iterator` and `Countable` methods are marked `#[\ReturnTypeWillChange]`, so subclasses that override them stay compatible.
- Typed parameters that default to NULL are declared nullable.
- NULL is no longer passed to string parameters of built-in functions, in validation, exceptions, cookies, routes, URLs, requests, headers, `Date`, `Text`, `UTF8`, the stream client and the ORM Slug behaviour.
- Database sessions no longer pass NULL to `uniqid()`, which made every new session fail.
- The Memcached cache driver passes 0 instead of NULL for a server without a port or weight, which stopped the cache from being created.
- `Arr::get()` and `Arr::path()` read the empty string key for a NULL key without a deprecation.
- Validation rules such as `digit` and `alpha_numeric`, and the ORM Guid and Slug behaviours, no longer raise deprecation notices for numbers and NULL.
- `Date::months()` reads month names with `nl_langinfo()`, or intl on Windows, instead of `strftime()`.
- `Valid::email()` in strict mode no longer uses `FILTER_SANITIZE_STRING`, with the same result.
- The `UTF8::strlen()` and `UTF8::ord()` fallbacks no longer use `utf8_decode()` or pass `ord()` more than one byte.
- `E_STRICT` is written as its value.
- Validation messages convert NULL and float label keys the way PHP did.
- ORM models serialize through `__serialize()` on PHP 8.1 and newer, and every version reads both formats.
- `as_object($class, $params)` passes constructor parameters by position instead of as named arguments.
- MySQLi errors are thrown as `Database_Exception` again, now that mysqli throws its own exceptions.
- SQLite connections through PDO use `Pdo\Sqlite` for `create_function()` and `create_aggregate()` on PHP 8.4 and newer.
- The GD image driver works on the same image instead of reloading the original before each operation, and no longer calls `imagedestroy()` on objects or passes `imagerotate()` a fourth argument.
- The file cache throws `Cache_Exception` for data it cannot serialize or unserialize, now that PHP warns instead of notices.
- `Image::factory()` and `Response::send_file()` throw their own exceptions for a missing file instead of PHP's `ValueError`.
- `curl_close()` is only called before PHP 8.0, and the stream client uses `stream_context_set_options()` where PHP has it.
- Query builder constructors no longer return a value.
- `Log_Writer` and `Debug::dump()` hash objects with `spl_object_id()` on PHP 8.1 and newer.
- `Kohana::find_file()` treats a name with a NUL byte as not found, so such a URL gets a 404 instead of an error page.
- `Upload::image()` checks a file that is not an image without warnings.
- The install page no longer fails with "Undefined constant MB_OVERLOAD_STRING".

**PHP 8.6 session defaults.** `session.cookie_samesite` is `Lax`, so the native session cookie is no longer sent with cross-site POST requests (set `Cookie::$samesite` to `None`, with `Cookie::$secure`, where needed), and `session.use_strict_mode` is on, so `Session::instance('native', $id)` with an id the server does not have gets a new one (set it to 0 to keep the old behaviour).
