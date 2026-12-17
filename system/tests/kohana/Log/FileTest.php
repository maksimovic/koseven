<?php
/**
 * Tests Log_File and the message format of Log_Writer
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.logging
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Log_FileTest extends Unittest_TestCase
{
	/**
	 * @var  string  directory the logs are written to
	 */
	protected $directory;

	public function setUp(): void
	{
		parent::setUp();

		$this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven-log-'.uniqid();
		mkdir($this->directory);

		$this->setEnvironment([
			'Log_Writer::$timestamp' => 'Y-m-d H:i:s',
			'Log_Writer::$timezone'  => 'UTC',
		]);
	}

	public function tearDown(): void
	{
		$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);

		foreach ($files as $file)
		{
			$file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
		}

		rmdir($this->directory);

		parent::tearDown();
	}

	/**
	 * @param   string  $body
	 * @param   array   $additional
	 * @return  array   a message as Log keeps it
	 */
	protected function _message($body, array $additional = [])
	{
		return [
			'time'       => 0,
			'level'      => Log::ERROR,
			'body'       => $body,
			'trace'      => [],
			'file'       => '/app/classes/Broken.php',
			'line'       => 12,
			'class'      => NULL,
			'function'   => NULL,
			'additional' => $additional,
		];
	}

	/**
	 * @test
	 */
	public function test_format_message()
	{
		$writer = new Log_File($this->directory);

		$this->assertSame('1970-01-01 00:00:00 --- ERROR: Broken in /app/classes/Broken.php:12', $writer->format_message($this->_message('Broken')));
		$this->assertSame('ERROR Broken', $writer->format_message($this->_message('Broken'), 'level body'));
	}

	/**
	 * @test
	 */
	public function test_format_message_adds_the_trace_of_an_exception()
	{
		$writer = new Log_File($this->directory);
		$exception = new Exception('Broken');

		$this->assertSame(
			"ERROR Broken\nDEBUG ".$exception->getTraceAsString(),
			str_replace(PHP_EOL, "\n", $writer->format_message($this->_message('Broken', ['exception' => $exception]), 'level body'))
		);
	}

	/**
	 * @test
	 */
	public function test_write_appends_to_the_file_of_the_day()
	{
		$writer = new Log_File($this->directory);

		$writer->write([$this->_message('First')]);
		$writer->write([$this->_message('Second'), $this->_message('Third')]);

		$file = $this->directory.DIRECTORY_SEPARATOR.date('Y').DIRECTORY_SEPARATOR.date('m').DIRECTORY_SEPARATOR.date('d').EXT;

		$this->assertSame(
			PHP_EOL.'1970-01-01 00:00:00 --- ERROR: First in /app/classes/Broken.php:12'
			.PHP_EOL.'1970-01-01 00:00:00 --- ERROR: Second in /app/classes/Broken.php:12'
			.PHP_EOL.'1970-01-01 00:00:00 --- ERROR: Third in /app/classes/Broken.php:12',
			file_get_contents($file)
		);
	}

	/**
	 * @test
	 */
	public function test_directory_must_exist()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('must be writable');

		new Log_File($this->directory.DIRECTORY_SEPARATOR.'missing');
	}
}
