<?php

/**
 * Unit tests for response class
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.response
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_ResponseTest extends Unittest_TestCase
{
	/**
	 * Provider for test_body
	 *
	 * @return array
	 */
	public function provider_body()
	{
		$view = $this->createMock('View');
		$view->expects($this->any())
			->method('__toString')
			->will($this->returnValue('foo'));

		return [
			['unit test', 'unit test'],
			[$view, 'foo'],
		];
	}

	/**
	 * Tests that we can set and read a body of a response
	 * 
	 * @test
	 * @dataProvider provider_body
	 *
	 * @return null
	 */
	public function test_body($source, $expected)
	{
		$response = new Response;
		$response->body($source);
		$this->assertSame($response->body(), $expected);

		$response = (string) $response;
		$this->assertSame($response, $expected);
	}

	/**
	 * Provides data for test_body_string_zero()
	 *
	 * @return array
	 */
	public function provider_body_string_zero()
	{
		return [
			['0', '0'],
			["0", '0'],
			[0, '0']
		];
	}

	/**
	 * Test that Response::body() handles numerics correctly
	 *
	 * @test
	 * @dataProvider provider_body_string_zero
	 * @param string $string 
	 * @param string $expected 
	 * @return void
	 */
	public function test_body_string_zero($string, $expected)
	{
		$response = new Response;
		$response->body($string);

		$this->assertSame($expected, $response->body());
	}

	/**
	 * provider for test_cookie_set()
	 *
	 * @return array
	 */
	public function provider_cookie_set()
	{
		return [
			[
				'test1',
				'foo',
				[
					'test1' => [
						'value' => 'foo',
						'expiration' => Cookie::$expiration
					],
				]
			],
			[
				[
					'test2' => 'stfu',
					'test3' => [
						'value' => 'snafu',
						'expiration' => 123456789
					]
				],
				NULL,
				[
					'test2' => [
						'value' => 'stfu',
						'expiration' => Cookie::$expiration
					],
					'test3' => [
						'value' => 'snafu',
						'expiration' => 123456789
					]
				]
			]
		];
	}

	/**
	 * Tests the Response::cookie() method, ensures
	 * correct values are set, including defaults
	 *
	 * @test
	 * @dataProvider provider_cookie_set
	 * @param string $key 
	 * @param string $value 
	 * @param string $expected 
	 * @return void
	 */
	public function test_cookie_set($key, $value, $expected)
	{
		// Setup the Response and apply cookie
		$response = new Response;
		$response->cookie($key, $value);

		foreach ($expected as $_key => $_value)
		{
			$cookie = $response->cookie($_key);

			$this->assertSame($_value['value'], $cookie['value']);
			$this->assertSame($_value['expiration'], $cookie['expiration']);
		}
	}

	/**
	 * Tests the Response::cookie() get functionality
	 *
	 * @return void
	 */
	public function test_cookie_get()
	{
		$response = new Response;

		// Test for empty cookies
		$this->assertSame([], $response->cookie());

		// Test for no specific cookie
		$this->assertNull($response->cookie('foobar'));

		$response->cookie('foo', 'bar');
		$cookie = $response->cookie('foo');

		$this->assertSame('bar', $cookie['value']);
		$this->assertSame(Cookie::$expiration, $cookie['expiration']);
	}

	/**
	 * Test the content type is sent when set
	 * 
	 * @test
	 */
	public function test_content_type_when_set()
	{
		$content_type = 'application/json';
		$response = new Response;
		$response->headers('content-type', $content_type);
		$headers  = $response->send_headers()->headers();
		$this->assertSame($content_type, (string) $headers['content-type']);
	}

	/**
	 * @test
	 */
	public function test_construct_applies_config()
	{
		$response = new Response([
			'_status'   => 404,
			'_body'     => 'Not here',
			'_header'   => ['x-test' => 'yes'],
			'_protocol' => 'HTTP/1.0',
			'_unknown'  => 'ignored',
		]);

		$this->assertSame(404, $response->status());
		$this->assertSame('Not here', (string) $response);
		$this->assertSame('yes', $response->headers('x-test'));
		$this->assertSame('HTTP/1.0', $response->protocol());
	}

	/**
	 * @test
	 */
	public function test_protocol_defaults_to_http_protocol()
	{
		$this->assertSame(HTTP::$protocol, Response::factory()->protocol());
		$this->assertSame('HTTP/2', Response::factory()->protocol('http/2')->protocol());
	}

	/**
	 * @test
	 */
	public function test_status_rejects_unknown_codes()
	{
		$this->assertSame(201, Response::factory()->status(201)->status());

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('unknown status value : 799');

		Response::factory()->status(799);
	}

	/**
	 * @test
	 */
	public function test_headers()
	{
		$response = Response::factory()->headers(['content-type' => 'text/plain', 'x-one' => '1']);

		$this->assertInstanceOf('HTTP_Header', $response->headers());
		$this->assertSame('text/plain', $response->headers('content-type'));
		$this->assertSame('2', $response->headers('x-two', '2')->headers('x-two'));
		$this->assertNull($response->headers('missing'));
		$this->assertSame(5, $response->body('hello')->content_length());
	}

	/**
	 * @test
	 */
	public function test_cookies()
	{
		$response = Response::factory()->cookie([
			'plain'  => 'value',
			'expiry' => ['value' => 'kept', 'expiration' => 100],
			'array'  => ['value' => 'default'],
		]);

		$this->assertSame(['value' => 'value', 'expiration' => Cookie::$expiration], $response->cookie('plain'));
		$this->assertSame(['value' => 'kept', 'expiration' => 100], $response->cookie('expiry'));
		$this->assertSame(Cookie::$expiration, $response->cookie('array')['expiration']);
		$this->assertCount(3, $response->cookie());

		$this->assertSame(['expiry', 'array'], array_keys($response->delete_cookie('plain')->cookie()));
		$this->assertSame([], $response->delete_cookies()->cookie());
	}

	/**
	 * @test
	 */
	public function test_render()
	{
		$this->setEnvironment(['Kohana::$expose' => TRUE]);

		$response = Response::factory(['_protocol' => 'HTTP/1.1'])
			->status(202)
			->body('Accepted')
			->cookie('name', ['value' => 'value', 'expiration' => 0]);

		$output = $response->render();

		$this->assertStringStartsWith("HTTP/1.1 202 Accepted\r\n", $output);
		$this->assertStringEndsWith("\r\n\r\nAccepted", $output);
		$this->assertSame(Kohana::$content_type.'; charset='.Kohana::$charset, $response->headers('content-type'));
		$this->assertSame('8', $response->headers('content-length'));
		$this->assertSame(Kohana::version(), $response->headers('user-agent'));

		if ( ! extension_loaded('http'))
		{
			$this->assertSame(['name=value; expires='.date('l, d M Y H:i:s T', 0)], $response->headers('set-cookie'));
		}
	}

	/**
	 * @test
	 */
	public function test_generate_etag()
	{
		$response = Response::factory()->body('content');

		$this->assertMatchesRegularExpression('/^"[0-9a-f]{40}"$/', $response->generate_etag());

		$this->expectException(Request_Exception::class);

		Response::factory()->generate_etag();
	}

	/**
	 * @test
	 */
	public function test_send_headers_through_a_callback()
	{
		$response = Response::factory(['_protocol' => 'HTTP/1.1'])->headers('x-test', 'yes');
		$sent = NULL;

		$response->send_headers(TRUE, function ($response, $headers, $replace) use ( & $sent)
		{
			$sent = [$headers, $replace];
		});

		$this->assertSame('HTTP/1.1 200 OK', $sent[0][0]);
		$this->assertContains('X-Test: yes', $sent[0]);
		$this->assertTrue($sent[1]);
	}

	/**
	 * Provides Range headers, file sizes and the bytes send_file() sends
	 *
	 * @return array
	 */
	public function provider_byte_range()
	{
		return [
			[NULL, 100, [0, 99]],
			['bytes=10-19', 100, [10, 19]],
			['bytes=90-', 100, [90, 99]],
			['bytes=-10', 100, [90, 99]],
			['bytes=50-500', 100, [50, 99]],
			['bytes=80-20', 100, [0, 20]],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_byte_range
	 */
	public function test_byte_range($range, $size, $expected)
	{
		$this->setEnvironment(['_SERVER' => ($range === NULL) ? [] : ['HTTP_RANGE' => $range]]);

		$this->assertSame($expected, (new Kohana_ResponseTest_Ranged)->byte_range($size));
	}
}

/**
 * Exposes the byte range send_file() sends, which cannot be tested itself
 * as it ends the script
 */
class Kohana_ResponseTest_Ranged extends Response
{
	public function byte_range($size)
	{
		return $this->_calculate_byte_range($size);
	}
}
