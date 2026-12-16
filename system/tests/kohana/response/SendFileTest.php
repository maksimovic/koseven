<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Tests Response::send_file(), through PHP's built-in web server since it
 * ends the request it sends the file in
 *
 * @group      kohana
 * @group      kohana.core
 * @group      kohana.core.response
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Response_SendFileTest extends Kohana_WebServerTestCase
{
	/**
	 * @var  string  directory for the files of a test
	 */
	protected $directory;

	protected static function _router()
	{
		return SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'send_file_server.php';
	}

	public function setUp(): void
	{
		parent::setUp();

		$this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven_send_file_'.uniqid();
		mkdir($this->directory);

		file_put_contents($this->directory.DIRECTORY_SEPARATOR.'numbers.txt', '0123456789');
	}

	public function tearDown(): void
	{
		foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*') as $file)
		{
			unlink($file);
		}

		rmdir($this->directory);

		parent::tearDown();
	}

	/**
	 * Asks the web server to send a file
	 *
	 * @param   array  $query    what to send, see tests/test_data/send_file_server.php
	 * @param   array  $headers  request headers
	 * @return  Response
	 */
	protected function _send(array $query, array $headers = [])
	{
		if ( ! extension_loaded('curl'))
		{
			$this->markTestSkipped('The curl extension is not available.');
		}

		$request = Request::factory(static::$url)
			->client(Request_Client_External::factory([], 'Request_Client_Curl'))
			->query($query);

		foreach ($headers as $name => $value)
		{
			$request->headers($name, $value);
		}

		return $request->execute();
	}

	/**
	 * @return  string  path of the file with the digits 0 to 9
	 */
	protected function _numbers()
	{
		return $this->directory.DIRECTORY_SEPARATOR.'numbers.txt';
	}

	/**
	 * @test
	 */
	public function test_file_is_sent_as_an_attachment()
	{
		$response = $this->_send(['source' => 'file', 'path' => $this->_numbers()]);

		$this->assertSame(200, $response->status());
		$this->assertSame('0123456789', $response->body());
		$this->assertSame('attachment; filename="numbers.txt"', $response->headers('content-disposition'));
		$this->assertStringStartsWith('text/plain', $response->headers('content-type'));
		$this->assertSame('10', $response->headers('content-length'));
	}

	/**
	 * @test
	 */
	public function test_download_name_inline_and_mime_type()
	{
		$response = $this->_send([
			'source'   => 'file',
			'path'     => $this->_numbers(),
			'download' => 'report.csv',
			'options'  => ['inline' => 1, 'mime_type' => 'application/x-unittest'],
		]);

		$this->assertSame('0123456789', $response->body());
		$this->assertSame('inline; filename="report.csv"', $response->headers('content-disposition'));
		$this->assertSame('application/x-unittest', $response->headers('content-type'));
	}

	/**
	 * @test
	 */
	public function test_body_is_sent_as_a_file()
	{
		$response = $this->_send(['source' => 'body', 'body' => 'hello', 'download' => 'greeting.txt']);

		$this->assertSame('hello', $response->body());
		$this->assertSame('attachment; filename="greeting.txt"', $response->headers('content-disposition'));
		$this->assertStringStartsWith('text/plain', $response->headers('content-type'));
		$this->assertSame('5', $response->headers('content-length'));
	}

	/**
	 * @test
	 */
	public function test_stream_is_sent_as_a_file()
	{
		$response = $this->_send([
			'source'   => 'stream',
			'path'     => $this->_numbers(),
			'download' => 'digits.txt',
		]);

		$this->assertSame('0123456789', $response->body());
		$this->assertSame('attachment; filename="digits.txt"', $response->headers('content-disposition'));
		$this->assertStringStartsWith('text/plain', $response->headers('content-type'));
	}

	/**
	 * @return  array
	 */
	public function provider_byte_ranges()
	{
		return [
			'from and to'   => ['bytes=2-5', '2345', 'bytes 2-5/10'],
			'from'          => ['bytes=7-', '789', 'bytes 7-9/10'],
			'last bytes'    => ['bytes=-3', '789', 'bytes 7-9/10'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_byte_ranges
	 */
	public function test_byte_ranges_of_resumable_downloads($range, $body, $content_range)
	{
		$response = $this->_send(
			['source' => 'file', 'path' => $this->_numbers(), 'options' => ['resumable' => 1]],
			['range' => $range]
		);

		$this->assertSame(206, $response->status());
		$this->assertSame($body, $response->body());
		$this->assertSame($content_range, $response->headers('content-range'));
		$this->assertSame('bytes', $response->headers('accept-ranges'));
		$this->assertSame((string) strlen($body), $response->headers('content-length'));
	}

	/**
	 * @test
	 */
	public function test_whole_file_of_a_resumable_download()
	{
		$response = $this->_send(['source' => 'file', 'path' => $this->_numbers(), 'options' => ['resumable' => 1]]);

		$this->assertSame(200, $response->status());
		$this->assertSame('0123456789', $response->body());
		$this->assertSame('bytes 0-9/10', $response->headers('content-range'));
	}

	/**
	 * @test
	 */
	public function test_file_is_deleted_after_sending()
	{
		$file = $this->directory.DIRECTORY_SEPARATOR.'temporary.txt';
		file_put_contents($file, 'gone soon');

		$response = $this->_send(['source' => 'file', 'path' => $file, 'options' => ['delete' => 1]]);

		$this->assertSame('gone soon', $response->body());

		// The server deletes the file after the response is complete
		for ($tries = 0; $tries < 50 AND file_exists($file); $tries++)
		{
			usleep(20000);
		}

		$this->assertFileDoesNotExist($file);
	}

	/**
	 * @test
	 */
	public function test_internet_explorer_does_not_sniff_the_type()
	{
		// Exposing Kohana sends its version as the user agent
		$this->setEnvironment(['Kohana::$expose' => FALSE]);

		$response = $this->_send(
			['source' => 'file', 'path' => $this->_numbers()],
			['user-agent' => 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 6.1)']
		);

		$this->assertSame('nosniff', $response->headers('x-content-type-options'));
	}

	/**
	 * @test
	 */
	public function test_body_needs_a_download_name()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Download name must be provided for streaming files');

		Response::factory()->body('hello')->send_file(TRUE);
	}

	/**
	 * @test
	 */
	public function test_stream_needs_a_download_name()
	{
		$stream = fopen($this->_numbers(), 'rb');

		try
		{
			$this->expectException(Kohana_Exception::class);
			$this->expectExceptionMessage('Download name must be provided for streaming files');

			Response::factory()->send_file($stream);
		}
		finally
		{
			fclose($stream);
		}
	}

	/**
	 * @test
	 */
	public function test_stream_must_be_seekable()
	{
		$stream = fopen('php://output', 'w');

		try
		{
			$this->expectException(Kohana_Exception::class);
			$this->expectExceptionMessage('Resource must be a file handle');

			Response::factory()->send_file($stream, 'output.txt');
		}
		finally
		{
			fclose($stream);
		}
	}

	/**
	 * @test
	 */
	public function test_missing_file_cannot_be_read_without_error_handling()
	{
		$level = error_reporting();
		set_error_handler(NULL);
		error_reporting($level & ~E_WARNING);

		try
		{
			$this->expectException(Kohana_Exception::class);
			$this->expectExceptionMessage('Could not read file to send');

			Response::factory()->send_file($this->directory.DIRECTORY_SEPARATOR.'missing.txt');
		}
		finally
		{
			error_reporting($level);
			restore_error_handler();
		}
	}

	/**
	 * @test
	 */
	public function test_unreadable_file_cannot_be_read_without_error_handling()
	{
		if (Kohana::$is_windows OR (function_exists('posix_geteuid') AND posix_geteuid() === 0))
		{
			$this->markTestSkipped('File permissions do not limit this user');
		}

		chmod($this->_numbers(), 0000);

		$level = error_reporting();
		set_error_handler(NULL);
		error_reporting($level & ~E_WARNING);

		try
		{
			$this->expectException(Kohana_Exception::class);
			$this->expectExceptionMessage('Could not read file to send: numbers.txt');

			Response::factory()->send_file($this->_numbers());
		}
		finally
		{
			error_reporting($level);
			restore_error_handler();
		}
	}
}
