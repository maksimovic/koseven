<?php
/**
 * Tests Response::send_file() up to the headers it sends. What it sends after
 * them is tested in Kohana_Response_SendFileOutputTest.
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
class Kohana_Response_SendFileTest extends Unittest_TestCase
{
	/**
	 * @var  string  directory for the files of a test
	 */
	protected $directory;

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
	 * Calls send_file() on a response that stops when it sends the headers
	 *
	 * @param   string|resource|bool  $file      what to send
	 * @param   string                $download  download name
	 * @param   array                 $options
	 * @param   string                $body      response body, to send it as a file
	 * @return  Response
	 */
	protected function _send($file, $download = NULL, array $options = [], $body = NULL)
	{
		$response = new Kohana_Response_SendFileTest_Response;

		if ($body !== NULL)
		{
			$response->body($body);
		}

		try
		{
			$response->send_file($file, $download, $options);
		}
		catch (Exception $e)
		{
			if ( ! $response->headers_sent)
			{
				throw $e;
			}
		}

		return $response;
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
		$response = $this->_send($this->_numbers());

		$this->assertSame(200, $response->status());
		$this->assertSame('attachment; filename="numbers.txt"', $response->headers('content-disposition'));
		$this->assertSame('text/plain', $response->headers('content-type'));
		$this->assertSame('10', $response->headers('content-length'));
		$this->assertNull($response->headers('content-range'));
		$this->assertNull($response->headers('accept-ranges'));
	}

	/**
	 * @test
	 */
	public function test_download_name_inline_and_mime_type()
	{
		$response = $this->_send($this->_numbers(), 'report.csv', ['inline' => TRUE, 'mime_type' => 'application/x-unittest']);

		$this->assertSame('inline; filename="report.csv"', $response->headers('content-disposition'));
		$this->assertSame('application/x-unittest', $response->headers('content-type'));
	}

	/**
	 * @test
	 */
	public function test_body_is_sent_as_a_file()
	{
		$response = $this->_send(TRUE, 'greeting.txt', [], 'hello');

		$this->assertSame('attachment; filename="greeting.txt"', $response->headers('content-disposition'));
		$this->assertSame('text/plain', $response->headers('content-type'));
		$this->assertSame('5', $response->headers('content-length'));
	}

	/**
	 * @test
	 */
	public function test_stream_is_sent_as_a_file()
	{
		$stream = fopen($this->_numbers(), 'rb');

		try
		{
			$response = $this->_send($stream, 'digits.txt');
		}
		finally
		{
			fclose($stream);
		}

		$this->assertSame('attachment; filename="digits.txt"', $response->headers('content-disposition'));
		$this->assertSame('text/plain', $response->headers('content-type'));
		$this->assertSame('10', $response->headers('content-length'));
	}

	/**
	 * @return  array
	 */
	public function provider_byte_ranges()
	{
		return [
			'from and to'   => ['bytes=2-5', 'bytes 2-5/10', '4'],
			'from'          => ['bytes=7-', 'bytes 7-9/10', '3'],
			'last bytes'    => ['bytes=-3', 'bytes 7-9/10', '3'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_byte_ranges
	 */
	public function test_byte_ranges_of_resumable_downloads($range, $content_range, $length)
	{
		$this->setEnvironment(['_SERVER' => ['HTTP_RANGE' => $range] + $_SERVER]);

		$response = $this->_send($this->_numbers(), NULL, ['resumable' => TRUE]);

		$this->assertSame(206, $response->status());
		$this->assertSame($content_range, $response->headers('content-range'));
		$this->assertSame('bytes', $response->headers('accept-ranges'));
		$this->assertSame($length, $response->headers('content-length'));
	}

	/**
	 * @test
	 */
	public function test_download_that_is_not_resumable_ignores_byte_ranges()
	{
		$this->setEnvironment(['_SERVER' => ['HTTP_RANGE' => 'bytes=2-5'] + $_SERVER]);

		$response = $this->_send($this->_numbers());

		$this->assertSame(200, $response->status());
		$this->assertSame('10', $response->headers('content-length'));
		$this->assertNull($response->headers('content-range'));
	}

	/**
	 * @test
	 */
	public function test_whole_file_of_a_resumable_download()
	{
		$response = $this->_send($this->_numbers(), NULL, ['resumable' => TRUE]);

		$this->assertSame(200, $response->status());
		$this->assertSame('bytes 0-9/10', $response->headers('content-range'));
		$this->assertSame('bytes', $response->headers('accept-ranges'));
		$this->assertSame('10', $response->headers('content-length'));
	}

	/**
	 * @test
	 */
	public function test_internet_explorer_does_not_sniff_the_type()
	{
		$this->setEnvironment([
			'Request::$user_agent' => 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 6.1)',
			'Request::$initial'    => Request::factory('download'),
		]);

		$response = $this->_send($this->_numbers());

		$this->assertSame('nosniff', $response->headers('x-content-type-options'));
		$this->assertNull($response->headers('pragma'));
	}

	/**
	 * @test
	 */
	public function test_internet_explorer_may_cache_a_file_sent_over_https()
	{
		$this->setEnvironment([
			'Request::$user_agent' => 'Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 6.1)',
			'Request::$initial'    => Request::factory('download')->secure(TRUE),
		]);

		$response = $this->_send($this->_numbers());

		$this->assertSame('public', $response->headers('pragma'));
		$this->assertSame('public', $response->headers('cache-control'));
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

/**
 * Stops send_file() when it sends the headers, as it sends the file and ends
 * the script after them
 */
class Kohana_Response_SendFileTest_Response extends Response
{
	/**
	 * @var  bool  whether send_file() got as far as sending the headers
	 */
	public $headers_sent = FALSE;

	public function send_headers($replace = FALSE, $callback = NULL)
	{
		$this->headers_sent = TRUE;

		throw new Exception('Unittest stops send_file() before it sends the file');
	}
}
