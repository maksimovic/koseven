<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Tests what Response::send_file() sends, through PHP's built-in web server
 * since it ends the request it sends the file in
 *
 * @group      kohana
 * @group      kohana.core
 * @group      kohana.core.response
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Response_SendFileOutputTest extends Kohana_WebServerTestCase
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
	public function test_file_is_sent_after_the_headers()
	{
		$response = $this->_send(['source' => 'file', 'path' => $this->_numbers()]);

		$this->assertSame(200, $response->status());
		$this->assertSame('attachment; filename="numbers.txt"', $response->headers('content-disposition'));
		$this->assertSame('0123456789', $response->body());
	}

	/**
	 * @test
	 */
	public function test_body_is_sent_as_a_file()
	{
		$response = $this->_send(['source' => 'body', 'body' => 'hello', 'download' => 'greeting.txt']);

		$this->assertSame('hello', $response->body());
	}

	/**
	 * @test
	 */
	public function test_stream_is_sent_as_a_file()
	{
		$response = $this->_send(['source' => 'stream', 'path' => $this->_numbers(), 'download' => 'digits.txt']);

		$this->assertSame('0123456789', $response->body());
	}

	/**
	 * @return  array
	 */
	public function provider_byte_ranges()
	{
		return [
			'from and to'   => ['bytes=2-5', '2345'],
			'from'          => ['bytes=7-', '789'],
			'last bytes'    => ['bytes=-3', '789'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_byte_ranges
	 */
	public function test_byte_ranges_of_resumable_downloads($range, $body)
	{
		$response = $this->_send(
			['source' => 'file', 'path' => $this->_numbers(), 'options' => ['resumable' => 1]],
			['range' => $range]
		);

		$this->assertSame(206, $response->status());
		$this->assertSame($body, $response->body());
	}

	/**
	 * @test
	 */
	public function test_whole_file_of_a_download_that_is_not_resumable()
	{
		$response = $this->_send(['source' => 'file', 'path' => $this->_numbers()], ['range' => 'bytes=2-5']);

		$this->assertSame(200, $response->status());
		$this->assertSame('0123456789', $response->body());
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
}
