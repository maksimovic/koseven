<?php
/**
 * Tests Kohana's handling of uncaught exceptions and fatal errors, in a PHP
 * process of their own since both end it
 *
 * @group      kohana
 * @group      kohana.core
 * @group      kohana.core.exception
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Exception_HandlerTest extends Unittest_TestCase
{
	/**
	 * Runs tests/test_data/exception_handler.php, which fails as told
	 *
	 * @param   string  $failure
	 * @return  array   exit code and output
	 */
	protected function _fail($failure)
	{
		$process = proc_open(
			[PHP_BINARY, SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'exception_handler.php', $failure],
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
	 * @return  array
	 */
	public function provider_failures()
	{
		return [
			'exception' => ['exception', 'Kohana_Exception', 'Unittest exception failed'],
			'error'     => ['error', 'LogicException', 'Unittest error failed'],
			'warning'   => ['warning', 'ErrorException', 'Undefined variable'],
			'fatal'     => ['fatal', 'ErrorException', 'Maximum execution time of 1 second exceeded'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_failures
	 */
	public function test_failures_show_the_error_page($failure, $class, $message)
	{
		list($code, $output) = $this->_fail($failure);

		// PHP 7.4 exits with 255 after a fatal error, whatever the handler says
		$this->assertNotSame(0, $code);
		$this->assertStringContainsString('<div id="kohana_error">', $output);
		$this->assertStringContainsString('<span class="type">'.$class.' [', $output);
		$this->assertStringContainsString($message, $output);
	}

	/**
	 * @test
	 */
	public function test_error_page_that_fails_falls_back_to_text()
	{
		list($code, $output) = $this->_fail('broken_view');

		$this->assertSame(1, $code);
		$this->assertStringNotContainsString('<div id="kohana_error">', $output);
		$this->assertStringStartsWith('View_Exception [ 0 ]: The requested view unittest/no_such_view could not be found', $output);
	}
}
