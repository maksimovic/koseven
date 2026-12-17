<?php
include_once(Kohana::find_file('tests/kohana/request/client', 'ServerTestCase'));

/**
 * Tests Request_Client_Stream against PHP's built-in web server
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
class Kohana_Request_Client_StreamTest extends Request_Client_ServerTestCase
{
	protected function _client()
	{
		return new Request_Client_Stream;
	}

	public function provider_unreachable_server()
	{
		return [
			'warning thrown by Kohana'   => [TRUE],
			'warning not reported'       => [FALSE],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_unreachable_server
	 */
	public function test_unreachable_server($kohana_error_handler)
	{
		$socket = stream_socket_server('tcp://127.0.0.1:0');
		$address = stream_socket_get_name($socket, FALSE);
		fclose($socket);

		$level = error_reporting();

		if ($kohana_error_handler)
		{
			set_error_handler(['Kohana', 'error_handler']);
		}
		else
		{
			set_error_handler(NULL);
			error_reporting($level & ~E_WARNING);
		}

		try
		{
			Request::factory('http://'.$address.'/')->client($this->_client())->execute();
			$this->fail('The request returned without a response');
		}
		catch (Request_Exception $e)
		{
			$this->assertStringStartsWith('Error fetching remote http://'.$address.'/', $e->getMessage());
			$this->assertStringContainsString('Connection refused', $e->getMessage());
		}
		finally
		{
			error_reporting($level);
			restore_error_handler();
		}
	}

	/**
	 * PHP's http wrapper accepts any first line, as long as the server sends one
	 *
	 * @test
	 */
	public function test_unreadable_status_line()
	{
		$server = proc_open([
			PHP_BINARY,
			realpath(__DIR__.'/../../../test_data/raw_http_server.php'),
			"HTTP/2 200\r\nContent-Length: 4\r\nConnection: close\r\n\r\nbody",
		], [1 => ['pipe', 'w']], $pipes);

		$address = trim(fgets($pipes[1]));

		$this->expectException(Request_Exception::class);
		$this->expectExceptionMessage('unreadable status line: HTTP/2 200');

		try
		{
			Request::factory('http://'.$address.'/')->client($this->_client())->execute();
		}
		finally
		{
			fclose($pipes[1]);
			proc_close($server);
		}
	}
}
