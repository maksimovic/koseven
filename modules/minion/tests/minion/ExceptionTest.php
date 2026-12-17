<?php
/**
 * Tests Minion_Exception::handler() in a PHP process of its own, as it exits
 *
 * @group      kohana
 * @group      kohana.minion
 * @package    Kohana/Minion
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Minion_ExceptionTest extends Unittest_TestCase
{
	/**
	 * Runs tests/test_data/minion_cli.php with this case
	 *
	 * @param   string  $case
	 * @return  array   exit code and output
	 */
	protected function _handle($case)
	{
		$process = proc_open(
			[PHP_BINARY, MODPATH.'minion/tests/test_data/minion_cli.php', $case],
			[['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
			$pipes,
			DOCROOT
		);

		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);

		return [proc_close($process), $output.$errors];
	}

	/**
	 * @test
	 */
	public function test_minion_exceptions_are_formatted_for_the_command_line()
	{
		$this->assertSame([1, 'ERROR: Task unittest is not valid'.PHP_EOL], $this->_handle('invalid_task'));
	}

	/**
	 * @test
	 */
	public function test_other_exceptions_exit_with_their_code()
	{
		list($code, $output) = $this->_handle('error');

		$this->assertSame(3, $code);
		$this->assertStringStartsWith('RuntimeException [ 3 ]: Unittest failed', $output);
	}

	/**
	 * @test
	 */
	public function test_exceptions_without_a_code_exit_with_one()
	{
		list($code, $output) = $this->_handle('error_without_code');

		$this->assertSame(1, $code);
		$this->assertStringStartsWith('RuntimeException [ 0 ]: Unittest failed', $output);
	}

	/**
	 * @test
	 */
	public function test_failure_while_handling_shows_that_failure()
	{
		list($code, $output) = $this->_handle('broken_log');

		$this->assertSame(1, $code);
		$this->assertStringStartsWith('Exception [ 0 ]: Unittest log writer failed', $output);
	}
}
