<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Base for tests of external request clients against PHP's built-in web
 * server, which describes each request it receives as JSON
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
abstract class Request_Client_ServerTestCase extends Kohana_WebServerTestCase
{
	protected static function _router()
	{
		return realpath(__DIR__.'/../../../test_data/http_server.php');
	}

	/**
	 * Returns the client to test
	 *
	 * @return  Request_Client_External
	 */
	abstract protected function _client();

	/**
	 * Sends a request through the client
	 *
	 * @param   Request  $request
	 * @return  array    the response and what the server received
	 */
	protected function _send(Request $request)
	{
		$response = $request->client($this->_client())->execute();

		return [$response, json_decode($response->body(), TRUE)];
	}

	/**
	 * @test
	 */
	public function test_get_with_a_query_and_headers()
	{
		list($response, $received) = $this->_send(
			Request::factory(static::$url.'page')
				->query(['name' => 'value'])
				->headers('x-request', 'sent')
		);

		$this->assertSame(200, $response->status());
		$this->assertSame('received', $response->headers('x-unittest'));
		$this->assertSame('GET', $received['method']);
		$this->assertSame('/page', $received['path']);
		$this->assertSame(['name' => 'value'], $received['query']);
		$this->assertSame('sent', $received['headers']['x-request']);
	}

	/**
	 * @test
	 */
	public function test_post_of_form_fields()
	{
		list($response, $received) = $this->_send(
			Request::factory(static::$url.'form')
				->method(Request::POST)
				->post(['name' => 'value', 'list' => ['a', 'b']])
		);

		$this->assertSame('POST', $received['method']);
		$this->assertSame(['name' => 'value', 'list' => ['a', 'b']], $received['post']);
	}

	/**
	 * @test
	 */
	public function test_put_of_a_body()
	{
		list($response, $received) = $this->_send(
			Request::factory(static::$url.'item')
				->method(Request::PUT)
				->headers('content-type', 'text/plain')
				->body('raw body')
		);

		$this->assertSame('PUT', $received['method']);
		$this->assertSame('raw body', $received['body']);
	}

	/**
	 * @test
	 */
	public function test_cookies_are_sent()
	{
		$this->setEnvironment(['Cookie::$salt' => 'unittest salt']);

		list($response, $received) = $this->_send(
			Request::factory(static::$url)->cookie('name', 'value')
		);

		$this->assertSame(['name' => 'value'], $received['cookies']);
	}

	/**
	 * @test
	 */
	public function test_status_of_the_response()
	{
		list($response) = $this->_send(Request::factory(static::$url)->query(['status' => 404]));

		$this->assertSame(404, $response->status());
	}
}
