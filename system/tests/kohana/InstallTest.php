<?php
/**
 * @group kohana
 * @group kohana.core
 * @group kohana.core.install
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_InstallTest extends Unittest_TestCase
{
	/**
	 * @var  array  temporary directories to remove after the test
	 */
	protected $_directories = [];

	public function tearDown(): void
	{
		foreach ($this->_directories as $directory)
		{
			$this->remove_directory($directory);
		}

		parent::tearDown();
	}

	protected function remove_directory($directory)
	{
		foreach (scandir($directory) as $entry)
		{
			if ($entry === '.' OR $entry === '..')
				continue;

			$path = $directory.DIRECTORY_SEPARATOR.$entry;

			is_dir($path) ? $this->remove_directory($path) : unlink($path);
		}

		rmdir($directory);
	}

	/**
	 * Creates a temporary directory holding the given files, and the
	 * folders given with a trailing slash
	 *
	 * @param   array   $entries
	 * @return  string  path with a trailing directory separator
	 */
	protected function directory(array $entries = [])
	{
		$directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven-install-'.uniqid();
		mkdir($directory);
		$this->_directories[] = $directory;

		foreach ($entries as $entry)
		{
			$path = $directory.DIRECTORY_SEPARATOR.rtrim($entry, '/');

			(substr($entry, -1) === '/') ? mkdir($path) : touch($path);
		}

		return $directory.DIRECTORY_SEPARATOR;
	}

	protected function run_php(array $arguments, $working_directory)
	{
		$process = proc_open(
			array_merge([PHP_BINARY], $arguments),
			[['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
			$pipes,
			$working_directory
		);

		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);

		$this->assertSame(0, proc_close($process), $output.$errors);

		return $output;
	}

	protected function install_page($system, $application)
	{
		return $this->run_php([SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'install_page.php', $system, $application], DOCROOT);
	}

	protected function complete_application()
	{
		return $this->directory(['bootstrap.php', 'cache/', 'logs/']);
	}

	protected function assertCheck($result, $heading, $html)
	{
		$this->assertMatchesRegularExpression('#<th>'.preg_quote($heading, '#').'</th>\s*<td class="'.$result.'">#', $html);
	}

	public function test_index_php_shows_the_install_page_while_it_exists()
	{
		$html = $this->run_php(['index.php'], DOCROOT.'public');

		$this->assertStringContainsString('<h1>Environment Tests</h1>', $html);
		$this->assertStringEndsWith('</html>', trim($html));
	}

	public function test_complete_environment_passes()
	{
		$html = $this->install_page(SYSPATH, $this->complete_application());

		$this->assertMatchesRegularExpression('#<th>PHP Version</th>\s*<td class="pass">\s*'.preg_quote(PHP_VERSION, '#').'\s*</td>#', $html);
		$this->assertCheck('pass', 'System Directory', $html);
		$this->assertCheck('pass', 'Application Directory', $html);
		$this->assertCheck('pass', 'Cache Directory', $html);
		$this->assertCheck('pass', 'Logs Directory', $html);
		$this->assertStringContainsString('Your environment passed all requirements.', $html);
		$this->assertStringEndsWith('</html>', trim($html));
	}

	public function test_system_directory_without_the_framework_fails()
	{
		$html = $this->install_page($this->directory(), $this->complete_application());

		$this->assertCheck('fail', 'System Directory', $html);
		$this->assertStringContainsString('Koseven may not work correctly with your environment.', $html);
	}

	public function test_missing_application_directory_fails()
	{
		$application = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven-install-missing-'.uniqid().DIRECTORY_SEPARATOR;

		$html = $this->install_page(SYSPATH, $application);

		$this->assertCheck('pass', 'System Directory', $html);
		$this->assertCheck('fail', 'Application Directory', $html);
		$this->assertCheck('fail', 'Cache Directory', $html);
		$this->assertCheck('fail', 'Logs Directory', $html);
		$this->assertStringContainsString('Koseven may not work correctly with your environment.', $html);
	}

	public function test_missing_cache_and_logs_directories_fail()
	{
		$html = $this->install_page(SYSPATH, $this->directory(['bootstrap.php']));

		$this->assertCheck('pass', 'Application Directory', $html);
		$this->assertCheck('fail', 'Cache Directory', $html);
		$this->assertCheck('fail', 'Logs Directory', $html);
		$this->assertStringContainsString('Koseven may not work correctly with your environment.', $html);
	}

	/**
	 * @requires extension mbstring
	 */
	public function test_mbstring_check_passes()
	{
		$this->assertCheck('pass', 'Mbstring Extension Loaded', $this->install_page(SYSPATH, $this->complete_application()));
	}

	/**
	 * @requires PHP >= 8.0
	 */
	public function test_mbstring_overload_check_is_left_out_where_php_has_no_overloading()
	{
		$this->assertStringNotContainsString('Mbstring Not Overloaded', $this->install_page(SYSPATH, $this->complete_application()));
	}

	/**
	 * @requires PHP < 8.0
	 * @requires extension mbstring
	 */
	public function test_mbstring_overload_check_runs_where_php_has_overloading()
	{
		$this->assertCheck('pass', 'Mbstring Not Overloaded', $this->install_page(SYSPATH, $this->complete_application()));
	}
}
