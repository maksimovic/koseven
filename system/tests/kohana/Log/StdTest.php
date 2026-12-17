<?php
include_once(Kohana::find_file('tests/test_data', 'output_capture'));

/**
 * Tests Log_StdOut and Log_StdErr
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
class Kohana_Log_StdTest extends Unittest_TestCase
{
	public function setUp(): void
	{
		parent::setUp();

		$this->setEnvironment([
			'Log_Writer::$timestamp' => 'Y-m-d',
			'Log_Writer::$timezone'  => 'UTC',
		]);
	}

	/**
	 * @return  array  two messages to write
	 */
	protected function _messages()
	{
		return [
			['time' => 0, 'level' => Log::INFO, 'body' => 'first', 'file' => 'unittest.php', 'line' => 1],
			['time' => 0, 'level' => Log::ERROR, 'body' => 'second', 'file' => 'unittest.php', 'line' => 2],
		];
	}

	/**
	 * @test
	 */
	public function test_messages_go_to_standard_output()
	{
		$output = Kohana_OutputCapture::written_to(STDOUT, function ()
		{
			(new Log_StdOut)->write($this->_messages());
		});

		$this->assertSame(
			'1970-01-01 --- INFO: first in unittest.php:1'.PHP_EOL.'1970-01-01 --- ERROR: second in unittest.php:2'.PHP_EOL,
			$output
		);
	}

	/**
	 * @test
	 */
	public function test_messages_go_to_standard_error()
	{
		$errors = Kohana_OutputCapture::written_to(STDERR, function ()
		{
			(new Log_StdErr)->write($this->_messages());
		});

		$this->assertSame(
			'1970-01-01 --- INFO: first in unittest.php:1'.PHP_EOL.'1970-01-01 --- ERROR: second in unittest.php:2'.PHP_EOL,
			$errors
		);
	}
}
