<?php
/**
 * Tests Log_Syslog, on CI only, as it writes to the system log of the machine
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
class Kohana_Log_SyslogTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_writes_messages_and_exception_traces()
	{
		if ( ! getenv('GITHUB_ACTIONS'))
		{
			$this->markTestSkipped('Writes to the system log, so it runs on CI only');
		}

		$this->expectNotToPerformAssertions();

		$writer = new Log_Syslog('KosevenUnittest', LOG_USER);
		$writer->write([
			['level' => LOG_INFO, 'body' => 'Koseven unit test message'],
			['level' => LOG_ERR, 'body' => 'Koseven unit test error', 'additional' => ['exception' => new Exception('Koseven unit test')]],
		]);

		unset($writer);
	}
}
