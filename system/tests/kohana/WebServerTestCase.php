<?php
/**
 * Base for tests that send requests to PHP's built-in web server, running
 * a router script of the test's choosing
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class Kohana_WebServerTestCase extends Unittest_TestCase
{
	/**
	 * @var  resource  the web server process
	 */
	protected static $server;

	/**
	 * @var  string  URL of the web server
	 */
	protected static $url;

	/**
	 * Returns the path of the router script the web server runs
	 *
	 * @return  string
	 */
	abstract protected static function _router();

	public static function setUpBeforeClass(): void
	{
		$socket = stream_socket_server('tcp://127.0.0.1:0');
		$address = stream_socket_get_name($socket, FALSE);
		fclose($socket);

		$null = (DIRECTORY_SEPARATOR === '\\') ? 'NUL' : '/dev/null';

		static::$server = proc_open(
			[PHP_BINARY, '-S', $address, static::_router()],
			[['file', $null, 'r'], ['file', $null, 'w'], ['file', $null, 'w']],
			$pipes,
			DOCROOT
		);
		static::$url = 'http://'.$address.'/';

		for ($tries = 0; $tries < 100 AND ! $connection = @fsockopen('127.0.0.1', parse_url(static::$url, PHP_URL_PORT)); $tries++)
		{
			usleep(50000);
		}

		if (isset($connection) AND $connection)
		{
			fclose($connection);
		}
	}

	public static function tearDownAfterClass(): void
	{
		if (static::$server)
		{
			proc_terminate(static::$server);
			proc_close(static::$server);
			static::$server = NULL;
		}
	}
}
