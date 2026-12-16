<?php
/**
 * Tests Log_StdOut and Log_StdErr in a PHP process of their own, as they
 * write to the process's standard output and error
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.logging
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Log_StdTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_messages_go_to_standard_output_and_error()
	{
		$process = proc_open(
			[PHP_BINARY, SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'log_writers.php'],
			[['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
			$pipes,
			DOCROOT
		);

		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);

		$this->assertSame(0, proc_close($process));
		$this->assertSame('1970-01-01 --- INFO: to stdout in unittest.php:1'.PHP_EOL, $output);
		$this->assertSame('1970-01-01 --- ERROR: to stderr in unittest.php:2'.PHP_EOL, $errors);
	}
}
