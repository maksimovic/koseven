<?php

/**
 * Tests Kohana Exception Class
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.exception
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_ExceptionTest extends Unittest_TestCase
{
	/**
	 * Provides test data for test_constructor()
	 *
	 * @return array
	 */
	public function provider_constructor()
	{
		return [
			[[''], '', 0],
			[[':a'], ':a', 0],

			[[':a', NULL], ':a', 0],
			[[':a', []], ':a', 0],
			[[':a', [':a' => 'b']], 'b', 0],
			[[':a :b', [':a' => 'c', ':b' => 'd']], 'c d', 0],

			[[':a', NULL, 5], ':a', 5],
			// #3358
			[[':a', NULL, '3F000'], ':a', '3F000'],
			// #3404
			[[':a', NULL, '42S22'], ':a', '42S22'],
			// #3927
			[[':a', NULL, 'b'], ':a', 'b'],
			// #4039
			[[':a', NULL, '25P01'], ':a', '25P01'],
		];
	}

	/**
	 * Tests Kohana_Kohana_Exception::__construct()
	 *
	 * @test
	 * @dataProvider provider_constructor
	 * @covers Kohana_Kohana_Exception::__construct
	 * @param array             $arguments          Arguments
	 * @param string            $expected_message   Value from getMessage()
	 * @param integer|string    $expected_code      Value from getCode()
	 */
	public function test_constructor($arguments, $expected_message, $expected_code)
	{
		switch (count($arguments))
		{
			case 1:
				$exception = new Kohana_Exception(reset($arguments));
			break;
			case 2:
				$exception = new Kohana_Exception(reset($arguments), next($arguments));
			break;
			default:
				$exception = new Kohana_Exception(reset($arguments), next($arguments), next($arguments));
		}

		$this->assertSame($expected_code, $exception->getCode());
		$this->assertSame($expected_message, $exception->getMessage());
	}

	/**
	 * Provides test data for test_text()
	 *
	 * @return array
	 */
	public function provider_text()
	{
		return [
			[new Kohana_Exception('foobar'), $this->dirSeparator('Kohana_Exception [ 0 ]: foobar ~ SYSPATH/tests/kohana/ExceptionTest.php [ '.__LINE__.' ]')],
		];
	}

	/**
	 * Tests Kohana_Exception::text()
	 *
	 * @test
	 * @dataProvider provider_text
	 * @covers Kohana_Exception::text
	 * @param object $exception exception to test
	 * @param string $expected  expected output
	 */
	public function test_text($exception, $expected)
	{
		$this->assertEquals($expected, Kohana_Exception::text($exception));
	}

	/**
	 * @test
	 * @covers Kohana_Exception::__toString
	 */
	public function test_to_string_is_the_text()
	{
		$exception = new Kohana_Exception('foobar');

		$this->assertSame(Kohana_Exception::text($exception), (string) $exception);
	}

	/**
	 * text() and response() accept errors as well as exceptions
	 *
	 * @test
	 * @covers Kohana_Exception::text
	 * @covers Kohana_Exception::response
	 */
	public function test_errors_are_accepted()
	{
		$error = new TypeError('a type error');

		$this->assertStringStartsWith('TypeError [ 0 ]: a type error ~ ', Kohana_Exception::text($error));
		$this->assertSame(500, Kohana_Exception::response($error)->status());
	}

	/**
	 * Provides values that are neither exceptions nor errors
	 *
	 * @return array
	 */
	public function provider_not_throwable()
	{
		return [
			['text', 'a string', 'string'],
			['text', new stdClass, 'stdClass'],
			['response', NULL, 'NULL'],
			['response', new stdClass, 'stdClass'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_not_throwable
	 * @covers Kohana_Exception::text
	 * @covers Kohana_Exception::response
	 */
	public function test_not_throwable_is_rejected($method, $value, $type)
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Expected an exception or error, got '.$type);

		Kohana_Exception::$method($value);
	}

	/**
	 * @test
	 * @covers Kohana_Exception::response
	 */
	public function test_response_renders_the_error_view()
	{
		$response = Kohana_Exception::response(new Kohana_Exception('Something broke'));

		$this->assertSame(500, $response->status());
		$this->assertSame('text/html; charset='.Kohana::$charset, $response->headers('Content-Type'));
		$this->assertStringContainsString('<span class="type">Kohana_Exception [ 0 ]:</span> <span class="message">Something broke</span>', $response->body());
	}

	/**
	 * The status of an HTTP exception is the status of the response, and the
	 * view shows where factory() was called
	 *
	 * @test
	 * @covers Kohana_Exception::response
	 */
	public function test_response_of_http_exception_from_factory()
	{
		$exception = HTTP_Exception::factory(404, 'No such page');
		$line = __LINE__ - 1;

		$response = Kohana_Exception::response($exception);

		$this->assertSame(404, $response->status());
		$this->assertStringContainsString('[ 404 ]:</span> <span class="message">No such page</span>', $response->body());
		$this->assertStringContainsString('<p><span class="file">'.Debug::path(__FILE__).' [ '.$line.' ]</span></p>', $response->body());
	}

	/**
	 * PHP errors are shown with the name of their level, which
	 * Kohana::error_handler() passes as the exception code
	 *
	 * @test
	 * @covers Kohana_Exception::response
	 */
	public function test_response_names_php_error_levels()
	{
		$response = Kohana_Exception::response(new ErrorException('Careful', E_WARNING));

		$this->assertSame(500, $response->status());
		$this->assertStringContainsString('<span class="type">ErrorException [ Warning ]:</span>', $response->body());
	}

	/**
	 * When the error view cannot be rendered, the response is the text of the
	 * exception that happened then
	 *
	 * @test
	 * @covers Kohana_Exception::response
	 */
	public function test_response_falls_back_to_text()
	{
		$view = Kohana_Exception::$error_view;
		Kohana_Exception::$error_view = 'kohana/no_such_view';

		try
		{
			$response = Kohana_Exception::response(new Kohana_Exception('Something broke'));
		}
		finally
		{
			Kohana_Exception::$error_view = $view;
		}

		$this->assertSame(500, $response->status());
		$this->assertSame('text/plain', $response->headers('Content-Type'));
		$this->assertStringStartsWith('View_Exception [ 0 ]: The requested view kohana/no_such_view could not be found', $response->body());
	}

	/**
	 * @test
	 * @covers Kohana_Exception::log
	 * @covers Kohana_Exception::_handler
	 */
	public function test_handler_logs_and_returns_the_response()
	{
		$writer = new Kohana_ExceptionTest_Writer;
		$log = Kohana::$log;

		Kohana::$log = new Log;
		Kohana::$log->attach($writer);

		try
		{
			$exception = new Kohana_Exception('Logged');

			$response = Kohana_Exception::_handler($exception);
		}
		finally
		{
			Kohana::$log = $log;
		}

		$this->assertSame(500, $response->status());
		$this->assertCount(1, $writer->messages);
		$this->assertSame(Log::EMERGENCY, $writer->messages[0]['level']);
		$this->assertSame(Kohana_Exception::text($exception), $writer->messages[0]['body']);
		$this->assertSame($exception, $writer->messages[0]['additional']['exception']);
	}

	/**
	 * @test
	 * @covers Kohana_Exception::log
	 */
	public function test_log_without_a_log_does_nothing()
	{
		$log = Kohana::$log;
		Kohana::$log = NULL;

		try
		{
			Kohana_Exception::log(new Kohana_Exception('Not logged'));
		}
		finally
		{
			Kohana::$log = $log;
		}

		$this->addToAssertionCount(1);
	}
}

/**
 * Log writer that keeps the messages, for the tests above
 */
class Kohana_ExceptionTest_Writer extends Log_Writer
{
	public $messages = [];

	public function write(array $messages)
	{
		foreach ($messages as $message)
		{
			$this->messages[] = $message;
		}
	}
}
