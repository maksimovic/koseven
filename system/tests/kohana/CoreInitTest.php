<?php
/**
 * Tests Kohana::init(), Kohana::deinit() and Kohana::shutdown_handler().
 * Each test runs in its own process, as they change the framework's
 * global state.
 *
 * @group kohana
 * @group kohana.core
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_CoreInitTest extends Unittest_TestCase
{
	/**
	 * @var  array  temporary directories to remove after the test
	 */
	protected $_directories = [];

	public function tearDown(): void
	{
		foreach (array_reverse($this->_directories) as $directory)
		{
			if (is_dir($directory))
			{
				chmod($directory, 0755);
				$this->remove_directory($directory);
			}
		}

		parent::tearDown();
	}

	/**
	 * Returns the path of a temporary directory, which is not created
	 *
	 * @return  string
	 */
	protected function temporary_directory()
	{
		$directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven-test-'.uniqid();

		$this->_directories[] = $directory;

		return $directory;
	}

	/**
	 * @param  string  $directory
	 */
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
	 * Initializes Kohana again with the given settings
	 *
	 * @param  array  $settings
	 */
	protected function reinit(array $settings)
	{
		Kohana::deinit();

		spl_autoload_register(['Kohana', 'auto_load']);

		try
		{
			Kohana::init($settings);
		}
		finally
		{
			// init() buffers all output
			while (ob_get_level() > 1)
			{
				ob_end_clean();
			}
		}
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::init
	 */
	public function test_init_applies_settings()
	{
		$cache_dir = $this->temporary_directory();
		$_GET = ['text' => "line\r\nline"];

		$this->reinit([
			'profile'    => FALSE,
			'errors'     => FALSE,
			'expose'     => TRUE,
			'cache_dir'  => $cache_dir,
			'cache_life' => 120,
			'charset'    => 'UTF-8',
			'base_url'   => '/base',
			'index_file' => '/index.php/',
		]);

		$this->assertFalse(Kohana::$profiling);
		$this->assertFalse(Kohana::$errors);
		$this->assertTrue(Kohana::$expose);
		$this->assertDirectoryExists($cache_dir);
		$this->assertSame(realpath($cache_dir), Kohana::$cache_dir);
		$this->assertSame(120, Kohana::$cache_life);
		$this->assertSame('utf-8', Kohana::$charset);
		$this->assertSame('/base/', Kohana::$base_url);
		$this->assertSame('index.php', Kohana::$index_file);
		$this->assertSame(['text' => "line\nline"], $_GET);
		$this->assertInstanceOf('Log', Kohana::$log);
		$this->assertInstanceOf('Config', Kohana::$config);
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::init
	 */
	public function test_init_runs_once()
	{
		$this->reinit(['base_url' => '/first/']);

		Kohana::init(['base_url' => '/second/']);

		$this->assertSame('/first/', Kohana::$base_url);
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::init
	 */
	public function test_init_sets_error_and_exception_handlers()
	{
		$this->reinit(['errors' => TRUE]);

		$exception_handler = set_exception_handler(NULL);

		$this->assertSame(['Kohana_Exception', 'handler'], $exception_handler);

		$this->expectException(ErrorException::class);
		$this->expectExceptionMessage('converted');

		trigger_error('converted', E_USER_WARNING);
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::init
	 */
	public function test_init_rejects_an_unwritable_cache_dir()
	{
		$cache_dir = $this->temporary_directory();
		mkdir($cache_dir, 0555);

		if (is_writable($cache_dir))
		{
			$this->markTestSkipped('The directory stays writable, as for root.');
		}

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('must be writable');

		$this->reinit(['cache_dir' => $cache_dir]);
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::init
	 */
	public function test_init_reports_a_cache_dir_it_cannot_create()
	{
		$parent = $this->temporary_directory();
		mkdir($parent, 0555);

		if (is_writable($parent))
		{
			$this->markTestSkipped('The directory stays writable, as for root.');
		}

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Could not create cache directory');

		// With errors on, the warning of mkdir() is an exception init() catches
		$this->reinit(['errors' => TRUE, 'cache_dir' => $parent.DIRECTORY_SEPARATOR.'cache']);
	}

	/**
	 * With caching on, init() reads the cached file paths, find_file() adds
	 * to them, and the shutdown handler writes them back
	 *
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::init
	 * @covers Kohana::find_file
	 * @covers Kohana::shutdown_handler
	 */
	public function test_caching_of_file_paths()
	{
		$cache_dir = $this->temporary_directory();
		mkdir($cache_dir);

		Kohana::$cache_dir = $cache_dir;
		Kohana::file_cache('Kohana::find_file()', ['cached' => 'paths']);

		$this->reinit(['cache_dir' => $cache_dir, 'caching' => TRUE]);

		$this->assertSame(['cached' => 'paths'], self::readAttribute('Kohana', '_files'));

		$path = Kohana::find_file('classes', 'Kohana/Arr');
		$key = 'classes'.DIRECTORY_SEPARATOR.'Kohana/Arr.php_path';

		$this->assertSame(SYSPATH.'classes'.DIRECTORY_SEPARATOR.'Kohana/Arr.php', $path);
		$this->assertSame($path, self::readAttribute('Kohana', '_files')[$key]);
		$this->assertTrue(self::readAttribute('Kohana', '_files_changed'));

		// A second lookup comes from the cache
		$this->assertSame($path, Kohana::find_file('classes', 'Kohana/Arr'));

		error_clear_last();
		Kohana::shutdown_handler();

		$this->assertSame($path, Kohana::file_cache('Kohana::find_file()')[$key]);
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::deinit
	 */
	public function test_deinit_resets_the_framework()
	{
		$this->reinit([]);

		Kohana::deinit();

		$this->assertNull(Kohana::$log);
		$this->assertNull(Kohana::$config);
		$this->assertSame([], Kohana::modules());
		$this->assertSame([APPPATH, SYSPATH], Kohana::include_paths());
		$this->assertNotContains(['Kohana', 'auto_load'], spl_autoload_functions());
		$this->assertFalse(self::readAttribute('Kohana', '_init'));

		// A second call does nothing
		Kohana::deinit();

		$this->assertFalse(self::readAttribute('Kohana', '_init'));
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @covers Kohana::shutdown_handler
	 */
	public function test_shutdown_handler_does_nothing_before_init()
	{
		$cache_dir = $this->temporary_directory();
		mkdir($cache_dir);

		Kohana::deinit();

		Kohana::$cache_dir = $cache_dir;
		Kohana::$caching = TRUE;

		Kohana::shutdown_handler();

		$this->assertNull(Kohana::file_cache('Kohana::find_file()'));
	}
}
