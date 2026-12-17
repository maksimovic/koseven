<?php
/**
 * Tests the HTTP exceptions that need headers
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.http
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_HTTP_ExceptionTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_use_proxy_needs_an_absolute_location()
	{
		$e = HTTP_Exception::factory(305);
		$this->assertSame($e, $e->location('http://proxy.example.com:8080/'));
		$this->assertSame('http://proxy.example.com:8080/', $e->location());

		$response = $e->get_response();
		$this->assertSame(305, $response->status());
		$this->assertSame('http://proxy.example.com:8080/', $response->headers('location'));
	}

	/**
	 * @return  array
	 */
	public function provider_use_proxy_without_an_absolute_location()
	{
		return [
			'missing'  => [NULL, "A 'location' must be specified for a redirect"],
			'relative' => ['/proxy', 'An absolute URI to the proxy server must be specified'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_use_proxy_without_an_absolute_location
	 */
	public function test_use_proxy_without_an_absolute_location($location, $message)
	{
		$e = HTTP_Exception::factory(305);

		if ($location !== NULL)
		{
			$e->location($location);
		}

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage($message);

		$e->get_response();
	}

	/**
	 * @test
	 */
	public function test_unauthorized_needs_a_challenge()
	{
		$e = HTTP_Exception::factory(401);
		$this->assertSame($e, $e->authenticate('Basic realm="unittest"'));
		$this->assertSame('Basic realm="unittest"', $e->authenticate());
		$this->assertSame('Basic realm="unittest"', $e->get_response()->headers('www-authenticate'));

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage("A 'www-authenticate' header must be specified for a HTTP 401 Unauthorized");

		HTTP_Exception::factory(401)->get_response();
	}

	/**
	 * @test
	 */
	public function test_method_not_allowed_needs_the_allowed_methods()
	{
		$this->assertSame('GET,POST', HTTP_Exception::factory(405)->allowed(['GET', 'POST'])->get_response()->headers('allow'));
		$this->assertSame('GET', HTTP_Exception::factory(405)->allowed('GET')->get_response()->headers('allow'));

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('A list of allowed methods must be specified');

		HTTP_Exception::factory(405)->get_response();
	}

	/**
	 * @test
	 */
	public function test_redirect_needs_a_location()
	{
		$e = HTTP_Exception::factory(302)->location('http://example.com/next');
		$this->assertSame('http://example.com/next', $e->location());

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage("A 'location' must be specified for a redirect");

		HTTP_Exception::factory(302)->get_response();
	}
}
