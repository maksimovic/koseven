<?php

/**
 * Tests Kohana Logging API
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.logging
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Matt Button <matthew@sigswitch.com>
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_LogTest extends Unittest_TestCase
{

	/**
	 * Tests that when a new logger is created the list of messages is initially
	 * empty
	 *
	 * @test
	 */
	public function test_messages_is_initially_empty()
	{
		$logger = new Log;

		$this->assertAttributeSame([], '_messages', $logger);
	}

	/**
	 * Tests that when a new logger is created the list of writers is initially
	 * empty
	 *
	 * @test
	 */
	public function test_writers_is_initially_empty()
	{
		$logger = new Log;

		$this->assertAttributeSame([], '_writers', $logger);
	}

	/**
	 * Test that attaching a log writer using an array of levels adds it to the array of log writers
	 *
	 * @TODO Is this test too specific?
	 *
	 * @test
	 */
	public function test_attach_attaches_log_writer_and_returns_this()
	{
		$logger = new Log;
		$writer = $this->getMockForAbstractClass('Log_Writer');

		$this->assertSame($logger, $logger->attach($writer));

		$this->assertAttributeSame(
			[(string) $writer => ['object' => $writer, 'levels' => []]],
			'_writers',
			$logger
		);
	}

	/**
	 * Test that attaching a log writer using a min/max level adds it to the array of log writers
	 *
	 * @TODO Is this test too specific?
	 *
	 * @test
	 */
	public function test_attach_attaches_log_writer_min_max_and_returns_this()
	{
		$logger = new Log;
		$writer = $this->getMockForAbstractClass('Log_Writer');

		$this->assertSame($logger, $logger->attach($writer, Log::NOTICE, Log::CRITICAL));

		$this->assertAttributeSame(
			[(string) $writer => ['object' => $writer, 'levels' => [Log::CRITICAL, Log::ERROR, Log::WARNING, Log::NOTICE]]],
			'_writers',
			$logger
		);
	}

	/**
	 * When we call detach() we expect the specified log writer to be removed
	 *
	 * @test
	 */
	public function test_detach_removes_log_writer_and_returns_this()
	{
		$logger = new Log;
		$writer = $this->getMockForAbstractClass('Log_Writer');

		$logger->attach($writer);

		$this->assertSame($logger, $logger->detach($writer));

		$this->assertAttributeSame([], '_writers', $logger);
	}

	/**
	 * @test
	 */
	public function test_instance_is_created_once()
	{
		$instance = new ReflectionProperty('Kohana_Log', '_instance');
		PHP_VERSION_ID < 80100 AND $instance->setAccessible(TRUE);
		$saved = $instance->getValue();

		try
		{
			$instance->setValue(NULL, NULL);

			$log = Log::instance();

			$this->assertInstanceOf('Log', $log);
			$this->assertNotSame($saved, $log);
			$this->assertSame($log, Log::instance());
		}
		finally
		{
			$instance->setValue(NULL, $saved);
		}
	}

	/**
	 * @test
	 */
	public function test_add_keeps_messages_until_written()
	{
		$logger = new Log;
		$writer = new Kohana_LogTest_Writer;
		$logger->attach($writer);

		$this->assertSame($logger, $logger->add(Log::NOTICE, 'Hello :name', [':name' => 'world'], ['extra' => 1]));
		$this->assertSame([], $writer->messages);

		$logger->write();

		$this->assertCount(1, $writer->messages);
		$message = $writer->messages[0];
		$this->assertSame(Log::NOTICE, $message['level']);
		$this->assertSame('Hello world', $message['body']);
		$this->assertSame(['extra' => 1], $message['additional']);
		$this->assertSame(__CLASS__, $message['class']);
		$this->assertSame(__FUNCTION__, $message['function']);
		$this->assertEqualsWithDelta(time(), $message['time'], 5);

		$logger->write();

		$this->assertCount(1, $writer->messages);
	}

	/**
	 * @test
	 */
	public function test_add_takes_the_trace_of_an_exception()
	{
		$logger = new Log;
		$writer = new Kohana_LogTest_Writer;
		$logger->attach($writer);

		$exception = new Exception('Broken');
		$logger->add(Log::ERROR, 'Broken', NULL, ['exception' => $exception])->write();

		$this->assertSame($exception->getTrace(), $writer->messages[0]['trace']);
	}

	/**
	 * @test
	 */
	public function test_writers_get_the_levels_they_were_attached_for()
	{
		$logger = new Log;
		$all = new Kohana_LogTest_Writer;
		$errors = new Kohana_LogTest_Writer;
		$logger->attach($all)->attach($errors, Log::ERROR);

		$logger->add(Log::DEBUG, 'debug')->add(Log::ERROR, 'error')->add(Log::EMERGENCY, 'emergency')->write();

		$this->assertSame(['debug', 'error', 'emergency'], array_column($all->messages, 'body'));
		$this->assertSame(['error', 'emergency'], array_column($errors->messages, 'body'));
	}

	/**
	 * @test
	 */
	public function test_write_on_add()
	{
		$this->setEnvironment(['Log::$write_on_add' => TRUE]);

		$logger = new Log;
		$writer = new Kohana_LogTest_Writer;
		$logger->attach($writer)->add(Log::INFO, 'now');

		$this->assertSame(['now'], array_column($writer->messages, 'body'));
	}
}

/**
 * Keeps the messages it is given
 */
class Kohana_LogTest_Writer extends Log_Writer
{
	public $messages = [];

	public function write(array $messages)
	{
		$this->messages = array_merge($this->messages, $messages);
	}
}
