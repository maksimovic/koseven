<?php

/**
 * Tests HTTP
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.http
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_HTTPTest extends Unittest_TestCase {

	protected $_initial_request;

	/**
	 * Sets up the environment
	 */
	// @codingStandardsIgnoreStart
	public function setUp(): void
	// @codingStandardsIgnoreEnd
	{
		parent::setUp();
		Kohana::$config->load('url')->set('trusted_hosts', ['www\.example\.com']);
		$this->_initial_request = Request::$initial;
		Request::$initial = new Request('/');
	}

	/**
	 * Tears down whatever is setUp
	 */
	// @codingStandardsIgnoreStart
	public function tearDown(): void
	// @codingStandardsIgnoreEnd
	{
		Request::$initial = $this->_initial_request;
		parent::tearDown();
	}
	// @codingStandardsIgnoreStart

	/**
	 * Defaults for this test
	 * @var array
	 */
	// @codingStandardsIgnoreStart
	protected $environmentDefault = [
		'Kohana::$base_url'    => '/kohana/',
		'Kohana::$index_file'  => 'index.php',
		'HTTP_HOST'	           => 'www.example.com',
	];
	// @codingStandardsIgnoreEnd

	/**
	 * Provides test data for test_attributes()
	 *
	 * @return array
	 */
	public function provider_redirect()
	{
		return [
			[
				'http://www.example.org/',
				301,
				'HTTP_Exception_301',
				'http://www.example.org/'
			],
			[
				'/page_one',
				302,
				'HTTP_Exception_302',
				'http://www.example.com/kohana/index.php/page_one'
			],
			[
				'page_two',
				303,
				'HTTP_Exception_303',
				'http://www.example.com/kohana/index.php/page_two'
			],
		];
	}

	/**
	 * Tests HTTP::redirect()
	 *
	 * @test
	 * @dataProvider provider_redirect
	 * @param array  $location            Location to redirect to
	 * @param array  $code                HTTP Code to use for the redirect
	 * @param string $expected_exception  Expected exception
	 * @param string $expected_location   Expected exception
	 */
	public function test_redirect($location, $code, $expected_exception, $expected_location)
	{
		try
		{
			HTTP::redirect($location, $code);
		}
		catch (HTTP_Exception_Redirect $e)
		{
			$response = $e->get_response();

			$this->assertInstanceOf($expected_exception, $e);
			$this->assertEquals($expected_location, $response->headers('Location'));
			
			return;
		}

		$this->fail('HTTP_Exception_Redirect not thrown');
	}

	/**
	 * Provides test data for test_request_headers
	 *
	 * @return array
	 */
	public function provider_request_headers()
	{
		return [
			[
				[
					'CONTENT_TYPE' => 'text/html; charset=utf-8',
					'CONTENT_LENGTH' => '3547',
					'HTTP_ACCEPT' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
					'HTTP_ACCEPT_ENCODING' => 'gzip, deflate, sdch',
					'HTTP_ACCEPT_LANGUAGE' => 'en-US,en;q=0.8,fr;q=0.6,hy;q=0.4',
				],
				[
					'content-type' => 'text/html; charset=utf-8',
					'content-length' => '3547',
					'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
					'accept-encoding'=>'gzip, deflate, sdch',
					'accept-language'=>'en-US,en;q=0.8,fr;q=0.6,hy;q=0.4',
				]
			],
			[
				[
					'HTTP_WEIRD_HTTP_HEADER' => 'A weird value for a weird header',
				],
				[
					'weird-http-header' => 'A weird value for a weird header',
				]
			],
		];
	}

	/**
	 * Tests HTTP::request_headers()
	 *
	 * HTTP::request_headers relies on the $_SERVER superglobal if the function
	 * `apache_request_headers` is not available.
	 *
	 * The test feeds the $_SERVER superglobal with the test cases' datasets
	 * and then restores the $_SERVER superglobal so that it does not affect
	 * other tests.
	 *
	 * @test
	 * @dataProvider provider_request_headers
	 * @param array  $server_globals      globals to feed $_SERVER
	 * @param array  $expected_headers    Expected, cleaned HTTP headers
	 */
	public function test_request_headers(array $server_globals, array $expected_headers)
	{
		// save the $_SERVER super-global into temporary local var
		$tmp_server = $_SERVER;

		$_SERVER = array_replace_recursive($_SERVER, $server_globals);
		$headers = HTTP::request_headers();

		$actual_headers = array_intersect_key($headers->getArrayCopy(), $expected_headers);

		$this->assertSame($expected_headers, $actual_headers);

		// revert the super-global to its previous state
		$_SERVER = $tmp_server;
	}

	/**
	 * @test
	 */
	public function test_redirect_needs_a_redirect_code()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage("Invalid redirect code '404'");

		HTTP::redirect('/page', 404);
	}

	/**
	 * @test
	 */
	public function test_check_cache_sets_the_etag()
	{
		$response = Response::factory()->body('content');
		$etag = $response->generate_etag();

		$this->assertSame($response, HTTP::check_cache(Request::factory('/'), $response));
		$this->assertSame($etag, $response->headers('etag'));
	}

	/**
	 * @return array
	 */
	public function provider_check_cache_control()
	{
		return [
			'no lifetime: stored, checked before every use' => [NULL, 'no-cache'],
			'a lifetime: checked once it runs out'          => ['max-age=60', 'max-age=60, must-revalidate'],
		];
	}

	/**
	 * @dataProvider provider_check_cache_control
	 *
	 * @param string|null $cache_control
	 * @param string      $expected
	 */
	public function test_check_cache_sets_cache_control($cache_control, $expected)
	{
		$response = Response::factory();

		if ($cache_control !== NULL)
		{
			$response->headers('cache-control', $cache_control);
		}

		HTTP::check_cache(Request::factory('/'), $response, '"given"');

		$this->assertSame($expected, $response->headers('cache-control'));
	}

	/**
	 * @dataProvider provider_check_cache_control
	 *
	 * @param string|null $cache_control
	 * @param string      $expected
	 */
	public function test_check_cache_answers_a_matching_etag_with_not_modified($cache_control, $expected)
	{
		$response = Response::factory();

		if ($cache_control !== NULL)
		{
			$response->headers('cache-control', $cache_control);
		}

		$this->assertInstanceOf('Response', HTTP::check_cache(Request::factory('/')->headers('if-none-match', '"other"'), Response::factory(), '"given"'));

		try
		{
			HTTP::check_cache(Request::factory('/')->headers('if-none-match', '"given"'), $response, '"given"');
			$this->fail('HTTP_Exception_304 not thrown');
		}
		catch (HTTP_Exception_304 $e)
		{
			$this->assertSame(304, $e->get_response()->status());
			$this->assertSame('"given"', $e->get_response()->headers('etag'));
			$this->assertSame($expected, $e->get_response()->headers('cache-control'));
		}
	}

	/**
	 * @test
	 */
	public function test_parse_header_string()
	{
		$headers = HTTP::parse_header_string("HTTP/1.1 200 OK\r\nContent-Type: text/html\r\nSet-Cookie: a=1\r\nSet-Cookie: b=2\r\nSet-Cookie: c=3\r\nX-Folded: one\r\n two\r\n\r\n");

		$this->assertInstanceOf('HTTP_Header', $headers);
		$this->assertSame([
			'content-type' => 'text/html',
			'set-cookie'   => ['a=1', 'b=2', 'c=3'],
			'x-folded'     => "one\r\n two",
		], $headers->getArrayCopy());
		$this->assertSame([], HTTP::parse_header_string('')->getArrayCopy());
	}

	/**
	 * @test
	 */
	public function test_www_form_urlencode()
	{
		$this->assertNull(HTTP::www_form_urlencode());
		$this->assertSame('a=b%20c&d=%C3%A9&e=1&f=', HTTP::www_form_urlencode(['a' => 'b c', 'd' => 'é', 'e' => 1, 'f' => NULL]));
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_request_headers_from_apache()
	{
		if (function_exists('apache_request_headers'))
		{
			$this->markTestSkipped('apache_request_headers() is already defined');
		}

		eval('function apache_request_headers() { return ["Content-Type" => "text/plain", "X-Unittest" => "1"]; }');

		$this->assertSame(['content-type' => 'text/plain', 'x-unittest' => '1'], HTTP::request_headers()->getArrayCopy());
	}
}
