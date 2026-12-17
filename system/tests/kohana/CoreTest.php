<?php

/**
 * Tests Kohana Core
 *
 * @TODO Use a virtual filesystem (see phpunit doc on mocking fs) for find_file etc.
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.core
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_CoreTest extends Unittest_TestCase
{
	protected $old_modules = [];

	/**
	 * Captures the module list as it was before this test
	 *
	 * @return null
	 */
	// @codingStandardsIgnoreStart
	public function setUp(): void
	// @codingStandardsIgnoreEnd
	{
		parent::setUp();
		$this->old_modules = Kohana::modules();
	}

	/**
	 * Restores the module list
	 *
	 * @return null
	 */
	// @codingStandardsIgnoreStart
	public function tearDown(): void
	// @codingStandardsIgnoreEnd
	{
		Kohana::modules($this->old_modules);
	}

	/**
	 * Provides test data for test_sanitize()
	 *
	 * @return array
	 */
	public function provider_sanitize()
	{
		return [
			// $value, $result
			['foo', 'foo'],
			["foo\r\nbar", "foo\nbar"],
			["foo\rbar", "foo\nbar"],
			[["a" => "foo\r\nbar", "b" => ["c" => "baz\r"]], ["a" => "foo\nbar", "b" => ["c" => "baz\n"]]],
			[123, 123],
			[NULL, NULL],
		];
	}

	/**
	 * Tests Kohana::santize()
	 *
	 * @test
	 * @dataProvider provider_sanitize
	 * @param boolean $value  Input for Kohana::sanitize
	 * @param boolean $result Output for Kohana::sanitize
	 */
	public function test_sanitize($value, $result)
	{
		$this->assertSame($result, Kohana::sanitize($value));
	}

	/**
	 * Passing FALSE for the file extension should prevent appending any extension.
	 * See issue #3214
	 *
	 * @test
	 */
	public function test_find_file_no_extension()
	{
		// EXT is manually appened to the _file name_, not passed as the extension
		$path = Kohana::find_file('classes', $file = 'Kohana/Core'.EXT, FALSE);

		$this->assertIsString($path);

		$this->assertStringEndsWith($file, $path);
	}

	/**
	 * If a file can't be found then find_file() should return FALSE if
	 * only a single file was requested, or an empty array if multiple files
	 * (i.e. configuration files) were requested
	 *
	 * @test
	 */
	public function test_find_file_returns_false_or_array_on_failure()
	{
		$this->assertFalse(Kohana::find_file('configy', 'zebra'));

		$this->assertSame([], Kohana::find_file('configy', 'zebra', NULL, TRUE));
	}

	/**
	 * @test
	 */
	public function test_find_file_does_not_find_a_name_with_a_nul_byte()
	{
		$this->assertFalse(Kohana::find_file('classes', "Kohana/Core\0"));
		$this->assertFalse(Kohana::find_file('classes', 'Kohana/Core', "php\0"));
		$this->assertSame([], Kohana::find_file('config', "url\0"));
		$this->assertSame([], Kohana::find_file('classes', "Kohana/Core\0", NULL, TRUE));
	}

	/**
	 * Kohana::list_files() should return an array on success and an empty array on failure
	 *
	 * @test
	 */
	public function test_list_files_returns_array_on_success_and_failure()
	{
		$files = Kohana::list_files('config');

		$this->assertIsArray($files);
		$this->assertGreaterThan(3, count($files));

		$this->assertSame([], Kohana::list_files('geshmuck'));
	}

	/**
	 * Provides test data for testCache()
	 *
	 * @return array
	 */
	public function provider_cache()
	{
		return [
			// $value, $result
			['foo', 'hello, world', 10],
			['bar', NULL, 10],
			['bar', NULL, -10],
		];
	}

	/**
	 * Tests Kohana::cache()
	 *
	 * @test
	 * @dataProvider provider_cache
	 * @param boolean $key      Key to cache/get for Kohana::cache
	 * @param boolean $value    Output from Kohana::cache
	 * @param boolean $lifetime Lifetime for Kohana::cache
	 */
	public function test_cache($key, $value, $lifetime)
	{
		$this->configureFileCache();

		Kohana::cache($key, $value, $lifetime);
		$this->assertEquals($value, Kohana::cache($key));
	}

	/**
	 * Tests Kohana::find_file() cache is saved on shutdown.
	 * 
	 * @test
	 */
	/*public function test_find_file_cache_saved()
	{
		$old_caching     = Kohana::$caching;
		$old_errors      = Kohana::$errors;
		Kohana::$caching = TRUE;
		Kohana::$errors  = FALSE;

		// trigger find_file() so Kohana::$_files_changed is set to TRUE
		Kohana::find_file('abc', 'def');

		// trigger shutdown so kohana write to file cache
		Kohana::shutdown_handler();

		$this->assertIsArray(Kohana::file_cache('Kohana::find_file()'));	    

		Kohana::$caching = $old_caching;
		Kohana::$errors  = $old_errors;
	}*/

	/**
	 * Provides test data for test_message()
	 *
	 * @return array
	 */
	public function provider_message()
	{
		return [
			['no_message_file', 'anything', 'default', 'default'],
			['no_message_file', NULL, 'anything', []],
			['kohana_core_message_tests', 'bottom_only', 'anything', 'inherited bottom message'],
			['kohana_core_message_tests', 'cfs_replaced', 'anything', 'overriding cfs_replaced message'],
			['kohana_core_message_tests', 'top_only', 'anything', 'top only message'],
			['kohana_core_message_tests', 'missing', 'default', 'default'],
			['kohana_core_message_tests', NULL, 'anything',
				[
					'bottom_only'  => 'inherited bottom message',
					'cfs_replaced' => 'overriding cfs_replaced message',
					'top_only'     => 'top only message'
				]
			],
		];
	}

	/**
	 * Tests Kohana::message()
	 *
	 * @test
	 * @dataProvider provider_message
	 * @param string $file     to pass to Kohana::message
	 * @param string $key      to pass to Kohana::message
	 * @param string $default  to pass to Kohana::message
	 * @param string $expected Output for Kohana::message
	 */
	public function test_message($file, $key, $default, $expected)
	{
		$test_path = realpath(dirname(__FILE__).'/../test_data/message_tests');
		Kohana::modules(['top' => "$test_path/top_module", 'bottom' => "$test_path/bottom_module"]);

		$this->assertEquals($expected, Kohana::message($file, $key, $default, $expected));
	}

	/**
	 * Provides test data for test_error_handler()
	 *
	 * @return array
	 */
	public function provider_error_handler()
	{
		return [
			[1, 'Foobar', 'foobar.php', __LINE__],
		];
	}

	/**
	 * Tests Kohana::error_handler()
	 *
	 * @test
	 * @dataProvider provider_error_handler
	 * @param boolean $code  Input for Kohana::sanitize
	 * @param boolean $error  Input for Kohana::sanitize
	 * @param boolean $file  Input for Kohana::sanitize
	 * @param boolean $line Output for Kohana::sanitize
	 */
	public function test_error_handler($code, $error, $file, $line)
	{
		$error_level = error_reporting();
		error_reporting(E_ALL);
		try
		{
			Kohana::error_handler($code, $error, $file, $line);
		}
		catch (Exception $e)
		{
			$this->assertEquals($code, $e->getCode());
			$this->assertEquals($error, $e->getMessage());
		}
		error_reporting($error_level);
	}

	/**
	 * Provides test data for test_modules_sets_and_returns_valid_modules()
	 *
	 * @return array
	 */
	public function provider_modules_detects_invalid_modules()
	{
		return [
			[['unittest' => MODPATH.'fo0bar']],
			[['unittest' => MODPATH.'unittest', 'fo0bar' => MODPATH.'fo0bar']],
		];
	}

	/**
	 * Tests Kohana::modules()
	 *
	 * @test
	 * @dataProvider provider_modules_detects_invalid_modules
	 * @param boolean $source   Input for Kohana::modules
	 *
	 */
	public function test_modules_detects_invalid_modules($source)
	{
		$this->expectException(Kohana_Exception::class);
		$modules = Kohana::modules();

		try
		{
			Kohana::modules($source);
		}
		catch(Exception $e)
		{
			// Restore modules
			Kohana::modules($modules);

			throw $e;
		}

		// Restore modules
		Kohana::modules($modules);
	}

	/**
	 * Provides test data for test_modules_sets_and_returns_valid_modules()
	 *
	 * @return array
	 */
	public function provider_modules_sets_and_returns_valid_modules()
	{
		return [
			[[], []],
			[['module' => __DIR__], ['module' => $this->dirSeparator(__DIR__.'/')]],
		];
	}

	/**
	 * Tests Kohana::modules()
	 *
	 * @test
	 * @dataProvider provider_modules_sets_and_returns_valid_modules
	 * @param boolean $source   Input for Kohana::modules
	 * @param boolean $expected Output for Kohana::modules
	 */
	public function test_modules_sets_and_returns_valid_modules($source, $expected)
	{
		$modules = Kohana::modules();

		try
		{
			$this->assertEquals($expected, Kohana::modules($source));
		}
		catch(Exception $e)
		{
			Kohana::modules($modules);

			throw $e;
		}

		Kohana::modules($modules);
	}

	/**
	 * To make the tests as portable as possible this just tests that
	 * you get an array of modules when you can Kohana::modules() and that
	 * said array contains unittest
	 *
	 * @test
	 */
	public function test_modules_returns_array_of_modules()
	{
		$modules = Kohana::modules();

		$this->assertIsArray($modules);

		$this->assertArrayHasKey('unittest', $modules);
	}

	/**
	 * Tests Kohana::include_paths()
	 *
	 * The include paths must contain the apppath and syspath
	 * @test
	 */
	public function test_include_paths()
	{
		$include_paths = Kohana::include_paths();
		$modules       = Kohana::modules();

		$this->assertIsArray($include_paths);

		// We must have at least 2 items in include paths (APP / SYS)
		$this->assertGreaterThan(2, count($include_paths));
		// Make sure said paths are in the include paths
		// And make sure they're in the correct positions
		$this->assertSame(APPPATH, reset($include_paths));
		$this->assertSame(SYSPATH, end($include_paths));

		foreach ($modules as $module)
		{
			$this->assertContains($module, $include_paths);
		}
	}

	/**
	 * @test
	 */
	public function test_sanitize_array_object()
	{
		$value = Kohana::sanitize(new ArrayObject(['a' => "foo\r\nbar"]));

		$this->assertSame(['a' => "foo\nbar"], $value->getArrayCopy());
	}

	/**
	 * @test
	 */
	public function test_auto_load_finds_namespaced_class()
	{
		$this->assertTrue(Kohana::auto_load('\\Koseven\\Fixture_Autoloaded', 'tests/test_data'));
		$this->assertTrue(class_exists('Koseven\\Fixture_Autoloaded', FALSE));
	}

	/**
	 * @test
	 */
	public function test_auto_load_returns_false_for_missing_class()
	{
		$this->assertFalse(Kohana::auto_load('Koseven_No_Such_Class'));
		$this->assertFalse(Kohana::auto_load_lowercase('Koseven_No_Such_Class'));
	}

	/**
	 * @test
	 */
	public function test_auto_load_lowercase()
	{
		$this->assertTrue(Kohana::auto_load_lowercase('Fixture_Lowercase', 'tests/test_data'));
		$this->assertTrue(class_exists('Fixture_Lowercase', FALSE));
	}

	/**
	 * A directory found in several include paths lists the files of all
	 *
	 * @test
	 */
	public function test_list_files_merges_directories_of_all_paths()
	{
		$files = Kohana::list_files('classes', [SYSPATH, MODPATH.'database'.DIRECTORY_SEPARATOR]);

		$kohana = 'classes'.DIRECTORY_SEPARATOR.'Kohana';

		$this->assertArrayHasKey($kohana.DIRECTORY_SEPARATOR.'Arr.php', $files[$kohana]);
		$this->assertArrayHasKey($kohana.DIRECTORY_SEPARATOR.'Database.php', $files[$kohana]);
	}

	/**
	 * Kohana::cache() with a lifetime of 0 deletes the entry
	 *
	 * @test
	 */
	public function test_cache_deletes_with_lifetime_zero()
	{
		$this->configureFileCache();

		Kohana::cache('kohana_core_test_delete', 'value', 60);
		Kohana::cache('kohana_core_test_delete', NULL, 0);

		$this->assertNull(Kohana::cache('kohana_core_test_delete'));
	}

	/**
	 * Returns the cache file Kohana::file_cache() uses for a name
	 *
	 * @param   string  $name
	 * @return  string
	 */
	protected function file_cache_path($name)
	{
		$file = sha1($name).'.txt';

		return Kohana::$cache_dir.DIRECTORY_SEPARATOR.$file[0].$file[1].DIRECTORY_SEPARATOR.$file;
	}

	/**
	 * @test
	 */
	public function test_file_cache_writes_and_reads()
	{
		$name = 'kohana_core_test_'.uniqid();
		$path = $this->file_cache_path($name);

		try
		{
			$this->assertNull(Kohana::file_cache($name));
			$this->assertTrue(Kohana::file_cache($name, ['some' => 'data']));
			$this->assertFileExists($path);
			$this->assertSame(['some' => 'data'], Kohana::file_cache($name));
			$this->assertSame(['some' => 'data'], Kohana::file_cache($name, NULL, 60));
		}
		finally
		{
			@unlink($path);
		}
	}

	/**
	 * @test
	 */
	public function test_file_cache_deletes_expired_entries()
	{
		$name = 'kohana_core_test_'.uniqid();
		$path = $this->file_cache_path($name);

		Kohana::file_cache($name, 'data');
		touch($path, time() - 120);

		$this->assertNull(Kohana::file_cache($name, NULL, 60));
		$this->assertFileDoesNotExist($path);
	}

	/**
	 * @test
	 */
	public function test_file_cache_ignores_corrupt_entries()
	{
		$name = 'kohana_core_test_'.uniqid();
		$path = $this->file_cache_path($name);

		Kohana::file_cache($name, 'data');
		file_put_contents($path, 'not serialized');

		try
		{
			$this->assertNull(Kohana::file_cache($name));
		}
		finally
		{
			@unlink($path);
		}
	}

	/**
	 * @test
	 */
	public function test_file_cache_returns_false_when_it_cannot_write()
	{
		$name = 'kohana_core_test_'.uniqid();
		$path = $this->file_cache_path($name);
		$dir = dirname($path);

		Kohana::file_cache($name, 'data');
		unlink($path);
		chmod($dir, 0555);

		try
		{
			if (is_writable($dir))
			{
				$this->markTestSkipped('The cache directory stays writable, as for root.');
			}

			$this->assertFalse(Kohana::file_cache($name, 'data'));
		}
		finally
		{
			chmod($dir, 0777);
		}
	}

	/**
	 * Errors that error_reporting leaves out are ignored
	 *
	 * @test
	 */
	public function test_error_handler_ignores_unreported_errors()
	{
		$reporting = error_reporting(E_ALL & ~E_USER_NOTICE);

		try
		{
			$this->assertTrue(Kohana::error_handler(E_USER_NOTICE, 'ignored', __FILE__, __LINE__));
		}
		finally
		{
			error_reporting($reporting);
		}
	}

	/**
	 * @test
	 */
	public function test_file_cache_returns_null_when_it_cannot_delete_an_expired_entry()
	{
		if (Kohana::$is_windows OR (function_exists('posix_geteuid') AND posix_geteuid() === 0))
		{
			$this->markTestSkipped('File permissions do not limit this user');
		}

		$name = 'kohana_core_test_'.uniqid();
		$path = $this->file_cache_path($name);

		Kohana::file_cache($name, 'data');
		touch($path, time() - 120);
		chmod(dirname($path), 0555);

		try
		{
			set_error_handler(['Kohana', 'error_handler']);

			$this->assertNull(Kohana::file_cache($name, NULL, 60));
			$this->assertFileExists($path);
		}
		finally
		{
			restore_error_handler();
			chmod(dirname($path), 0777);
			@unlink($path);
		}
	}
}
