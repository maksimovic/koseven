<?php
include_once(Kohana::find_file('tests/kohana/request/client', 'ServerTestCase'));

/**
 * Tests Request_Client_Curl against PHP's built-in web server
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.request
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Request_Client_CurlTest extends Request_Client_ServerTestCase
{
	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('curl'))
		{
			$this->markTestSkipped('The curl extension is not available.');
		}
	}

	protected function _client()
	{
		return new Request_Client_Curl;
	}

	/**
	 * @test
	 */
	public function test_stream_body_of_unknown_length_is_sent_in_chunks()
	{
		list($read, $write) = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
		fwrite($write, 'socket body');
		fclose($write);

		list($response, $received) = $this->_send(
			Request::factory(static::$url.'item')
				->method(Request::POST)
				->body($read)
		);

		$this->assertSame('chunked', $received['headers']['transfer-encoding']);
		$this->assertArrayNotHasKey('content-length', $received['headers']);
		$this->assertSame('socket body', $received['body']);
	}

	/**
	 * @test
	 */
	public function test_unreachable_server()
	{
		$socket = stream_socket_server('tcp://127.0.0.1:0');
		$address = stream_socket_get_name($socket, FALSE);
		fclose($socket);

		$this->expectException(Request_Exception::class);
		$this->expectExceptionMessage('Error fetching remote');

		Request::factory('http://'.$address.'/')->client($this->_client())->execute();
	}

	/**
	 * @test
	 */
	public function test_options_curl_rejects()
	{
		$this->expectException(Request_Exception::class);
		$this->expectExceptionMessage('Failed to set CURL options, check CURL documentation: http://php.net/curl_setopt_array');

		Request::factory(static::$url)
			->client($this->_client()->options(CURLOPT_SSLVERSION, 9999))
			->execute();
	}
}
