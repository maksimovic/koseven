<?php
/**
 * Tests Minion_CLI
 *
 * @package    Kohana/Minion
 * @group      kohana
 * @group      kohana.minion
 * @category   Test
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Minion_CLITest extends Unittest_TestCase
{
	/**
	 * Makes Minion_CLI calls in a PHP process of their own, which reads
	 * this input, and returns what it printed
	 *
	 * @param   string  $calls  which calls, see tests/test_data/minion_cli.php
	 * @param   string  $input
	 * @return  string
	 */
	protected function _run($calls, $input = '')
	{
		$process = proc_open(
			[PHP_BINARY, MODPATH.'minion/tests/test_data/minion_cli.php', $calls],
			[['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
			$pipes,
			DOCROOT
		);

		fwrite($pipes[0], $input);
		fclose($pipes[0]);

		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);

		$this->assertSame(0, proc_close($process), $errors);
		$this->assertSame('', $errors);

		return $output;
	}

	/**
	 * @test
	 */
	public function test_options()
	{
		$this->setEnvironment([
			'argv' => ['minion', 'db:migrate', '--version=3', '--dry-run', 'extra'],
			'argc' => 5,
		]);

		$this->assertSame([0 => 'db:migrate', 'version' => '3', 'dry-run' => NULL, 1 => 'extra'], Minion_CLI::options());
	}

	/**
	 * @test
	 */
	public function test_options_by_name()
	{
		$this->setEnvironment([
			'argv' => ['minion', '--version=3', '--dry-run', '--name=a=b'],
			'argc' => 6,
		]);

		$this->assertSame(['version' => '3', 'name' => 'a=b'], Minion_CLI::options('version', 'name'));
		$this->assertSame('3', Minion_CLI::options('version'));
		$this->assertNull(Minion_CLI::options('missing'));
	}

	/**
	 * @test
	 */
	public function test_options_by_name_leave_positional_arguments_out()
	{
		$this->setEnvironment([
			'argv' => ['minion', '--version=3', 'extra'],
			'argc' => 3,
		]);

		$this->assertSame('3', Minion_CLI::options('version'));
		$this->assertSame(['version' => '3'], Minion_CLI::options('version', 'name'));
	}

	/**
	 * @test
	 */
	public function test_color()
	{
		if (Kohana::$is_windows)
		{
			$this->markTestSkipped('Minion_CLI does not color text on Windows');
		}

		$this->assertSame("\033[0;31mtext\033[0m", Minion_CLI::color('text', 'red'));
		$this->assertSame("\033[1;33m\033[44mtext\033[0m", Minion_CLI::color('text', 'yellow', 'blue'));
	}

	/**
	 * @test
	 */
	public function test_color_leaves_text_plain_on_windows()
	{
		$this->setEnvironment(['Kohana::$is_windows' => TRUE]);

		$this->assertSame('text', Minion_CLI::color('text', 'red'));
	}

	/**
	 * @return  array
	 */
	public function provider_invalid_colors()
	{
		return [
			['pink', NULL, 'Invalid CLI foreground color: pink'],
			['red', 'pink', 'Invalid CLI background color: pink'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_invalid_colors
	 */
	public function test_invalid_colors($foreground, $background, $message)
	{
		if (Kohana::$is_windows)
		{
			$this->markTestSkipped('Minion_CLI does not color text on Windows');
		}

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage($message);

		Minion_CLI::color('text', $foreground, $background);
	}

	/**
	 * @test
	 */
	public function test_write()
	{
		$this->assertSame("line\nfirst\nsecond\n\r\033[Kreplaced\r\033[Kended\n", $this->_run('write'));
	}

	/**
	 * @test
	 */
	public function test_read()
	{
		$this->assertSame(
			"Name: [Alice]\nPick [ a, b ]: This is not a valid option. Please try again.\nPick [ a, b ]: [b]\n",
			$this->_run('read', "Alice\nc\nb\n")
		);
	}

	/**
	 * @test
	 */
	public function test_wait()
	{
		$this->assertSame("Press any key to continue...\n: 1... \n", $this->_run('wait', "\n"));
	}

	/**
	 * @test
	 */
	public function test_wait_for_seconds_sleeps()
	{
		$start = microtime(TRUE);

		Minion_CLI::wait(1);

		$this->assertGreaterThanOrEqual(1, microtime(TRUE) - $start);
	}

	/**
	 * @test
	 */
	public function test_password()
	{
		if (Kohana::$is_windows)
		{
			$this->markTestSkipped('Minion_CLI asks for passwords in a dialog on Windows');
		}

		$this->assertSame("\n[secret]\n", $this->_run('password', "secret\n"));
	}
}
