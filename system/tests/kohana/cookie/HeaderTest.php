<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Tests the Set-Cookie headers Cookie sends, through PHP's built-in web
 * server, as PHP's command line does not keep the headers it sends
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.cookie
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Cookie_HeaderTest extends Kohana_WebServerTestCase
{
	protected static function _router()
	{
		return SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'cookie_server.php';
	}

	/**
	 * Asks the web server to set or delete a cookie
	 *
	 * @param   array  $query  what to do, see tests/test_data/cookie_server.php
	 * @return  string  the Set-Cookie header
	 */
	protected function _set_cookie(array $query = [])
	{
		if ( ! extension_loaded('curl'))
		{
			$this->markTestSkipped('The curl extension is not available.');
		}

		return Request::factory(static::$url)
			->client(Request_Client_External::factory([], 'Request_Client_Curl'))
			->query($query)
			->execute()
			->headers('set-cookie');
	}

	/**
	 * @test
	 */
	public function test_cookie_without_samesite()
	{
		$this->assertMatchesRegularExpression('/^unittest=[0-9a-f]{40}~value; path=\/$/', $this->_set_cookie());
	}

	/**
	 * @test
	 */
	public function test_cookie_with_samesite()
	{
		$this->assertMatchesRegularExpression(
			'/^unittest=[0-9a-f]{40}~value; path=\/; SameSite=Strict$/',
			$this->_set_cookie(['samesite' => 'Strict'])
		);
	}

	/**
	 * @test
	 */
	public function test_deleted_cookie_with_samesite()
	{
		$this->assertMatchesRegularExpression(
			'/^unittest=deleted; expires=[^;]+; Max-Age=0; path=\/; SameSite=Strict$/',
			$this->_set_cookie(['samesite' => 'Strict', 'delete' => 1])
		);
	}
}
