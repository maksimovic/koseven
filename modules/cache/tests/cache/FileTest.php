<?php
include_once(Kohana::find_file('tests/cache', 'CacheBasicMethodsTest'));

/**
 * @package    Kohana/Cache
 * @group      kohana
 * @group      kohana.cache
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Cache_FileTest extends Kohana_CacheBasicMethodsTest {

	/**
	 * This method MUST be implemented by each driver to setup the `Cache`
	 * instance for each test.
	 * 
	 * This method should do the following tasks for each driver test:
	 * 
	 *  - Test the Cache instance driver is available, skip test otherwise
	 *  - Setup the Cache instance
	 *  - Call the parent setup method, `parent::setUp()`
	 *
	 * @return  void
	 */
	public function setUp(): void
	{
		parent::setUp();

		$this->configureFileCache();

		$this->cache(Cache::instance('file'));
	}

	/**
	 * Tests that ignored files are not removed from file cache
	 *
	 * @return  void
	 */
	public function test_ignore_delete_file()
	{
		$cache = $this->cache();
		$config = Kohana::$config->load('cache')->file;
		$file = $config['cache_dir'].'/file_we_want_to_keep.cache';

		// Lets pollute the cache folder
		file_put_contents($file, 'foobar');

		$this->assertTrue($cache->delete_all());
		$this->assertTrue(file_exists($file));
		$this->assertEquals('foobar', file_get_contents($file));

		unlink($file);
	}

	/**
	 * Provider for test_utf8
	 *
	 * @return  array
	 */
	public function provider_utf8()
	{
		return [
			[
				'This is â ütf-8 Ӝ☃ string',
				'This is â ütf-8 Ӝ☃ string'
			],
			[
				'㆓㆕㆙㆛',
				'㆓㆕㆙㆛'
			],
			[
				'அஆஇஈஊ',
				'அஆஇஈஊ'
			]
		];
	}

	/**
	 * Tests the file driver supports utf-8 strings
	 *
	 * @dataProvider provider_utf8
	 *
	 * @return  void
	 */
	public function test_utf8($input, $expected)
	{
		$cache = $this->cache();
		$cache->set('utf8', $input);

		$this->assertSame($expected, $cache->get('utf8'));
	}

	/**
	 * Tests garbage collection.
	 * Tests if non-expired cache files withstand garbage collection
	 *
	 * @test
	 */
	public function test_garbage_collection()
	{
		$cache = $this->cache();
		$cache->set('persistent', 'dummy persistent data', 3);
		$cache->set('volatile', 'dummy volatile data', 1);

		$this->assertTrue($this->is_file('persistent'));
		$this->assertTrue($this->is_file('volatile'));

		// sleep for more than a second
		sleep(2);

		$cache->garbage_collect();

		$this->assertTrue($this->is_file('persistent'));
		$this->assertFalse($this->is_file('volatile'));
	}

	/**
	 * helper method for test_garbage_collection.
	 * Tests if cache file exists given cache id.
	 *
	 * @param string $id cache id
	 * @return boolean TRUE if file exists FALSE otherwise
	 */
	/**
	 * Writing over an expired entry gives a fresh one. PHP 7.4 kept the old
	 * file time in its stat cache, so reading right after wrote a value
	 * that counted as expired.
	 *
	 * @test
	 */
	public function test_set_over_expired_entry()
	{
		$cache = $this->cache();
		$id = 'file_test_'.uniqid();

		$cache->set($id, 'old', 10);
		touch($this->path($id), time() - 3600);

		$this->assertTrue($cache->set($id, 'new', 10));
		$this->assertSame('new', $cache->get($id));
	}

	/**
	 * Returns the path of the file holding a cache entry
	 *
	 * @param   string  $id  cache id
	 * @return  string
	 */
	protected function path($id)
	{
		$cache = $this->cache();

		$method_sanitize_id = new ReflectionMethod($cache, '_sanitize_id');
		PHP_VERSION_ID < 80100 AND $method_sanitize_id->setAccessible(TRUE);
		$method_filename = new ReflectionMethod($cache, 'filename');
		PHP_VERSION_ID < 80100 AND $method_filename->setAccessible(TRUE);
		$method_resolve_directory = new ReflectionMethod($cache, '_resolve_directory');
		PHP_VERSION_ID < 80100 AND $method_resolve_directory->setAccessible(TRUE);

		$filename = $method_filename->invoke(NULL, $method_sanitize_id->invoke($cache, $id));

		return $method_resolve_directory->invoke($cache, $filename).$filename;
	}

	protected function is_file($id)
	{
		$cache = $this->cache();

		$method_sanitize_id = new ReflectionMethod($cache, '_sanitize_id');
		PHP_VERSION_ID < 80100 AND $method_sanitize_id->setAccessible(TRUE);
		$method_filename = new ReflectionMethod($cache, 'filename');
		PHP_VERSION_ID < 80100 AND $method_filename->setAccessible(TRUE);
		$method_resolve_directory = new ReflectionMethod($cache, '_resolve_directory');
		PHP_VERSION_ID < 80100 AND $method_resolve_directory->setAccessible(TRUE);

		$sanitized_id = $method_sanitize_id->invoke($cache, $id);
		// filename() is static: PHP 8.6 deprecates passing an object for it
		$filename = $method_filename->invoke(NULL, $sanitized_id);
		$directory = $method_resolve_directory->invoke($cache, $filename);

		$file = new SplFileInfo($directory.$filename);

		//var_dump($cache->_is_expired($file));
		return $file->isFile();
	}

	/**
	 * @var  array  directories the test made, removed after it
	 */
	protected $_directories = [];

	/**
	 * @var  boolean  whether the test set Kohana's error handler
	 */
	protected $_kohana_error_handler = FALSE;

	public function tearDown(): void
	{
		if ($this->_kohana_error_handler)
		{
			restore_error_handler();
		}

		foreach ($this->_directories as $directory)
		{
			$this->_remove($directory);
		}

		parent::tearDown();
	}

	/**
	 * Turns PHP errors into ErrorExceptions for this test, as Kohana does
	 * for applications: the test suite runs with PHPUnit's error handler
	 */
	protected function _use_kohana_error_handler()
	{
		set_error_handler(['Kohana', 'error_handler']);

		$this->_kohana_error_handler = TRUE;
	}

	/**
	 * Removes a file or a directory with everything in it
	 *
	 * @param  string  $path
	 */
	protected function _remove($path)
	{
		if (is_dir($path))
		{
			chmod($path, 0777);

			foreach (array_diff(scandir($path), ['.', '..']) as $name)
			{
				$this->_remove($path.DIRECTORY_SEPARATOR.$name);
			}

			rmdir($path);
		}
		elseif (file_exists($path))
		{
			unlink($path);
		}
	}

	/**
	 * @return  string  path of a new, empty directory
	 */
	protected function _temporary_directory()
	{
		$directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven_cache_'.uniqid();
		mkdir($directory);

		return $this->_directories[] = realpath($directory);
	}

	/**
	 * Returns a file cache of its own that keeps its entries in this directory
	 *
	 * @param   string  $directory
	 * @return  Cache_File
	 */
	protected function _file_cache($directory)
	{
		$group = 'unittest_file_'.uniqid();

		$this->setEnvironment([
			'Cache::$instances' => Cache::$instances,
			'cache.'.$group     => [
				'driver'           => 'file',
				'cache_dir'        => $directory,
				'ignore_on_delete' => ['kept.cache'],
			],
		]);

		return Cache::instance($group);
	}

	/**
	 * @return  string  path of the only entry in this cache directory
	 */
	protected function _entry_file($directory)
	{
		$files = glob($directory.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*');
		$this->assertCount(1, $files);

		return $files[0];
	}

	protected function _skip_without_permissions()
	{
		if (Kohana::$is_windows OR (function_exists('posix_geteuid') AND posix_geteuid() === 0))
		{
			$this->markTestSkipped('File permissions do not limit this user');
		}
	}

	/**
	 * @test
	 */
	public function test_cache_directory_that_is_a_file()
	{
		$file = $this->_temporary_directory().DIRECTORY_SEPARATOR.'file';
		touch($file);
		$this->_record_the_log();

		$this->assertSame('default', $this->_file_cache($file)->get('id', 'default'));

		$this->_assert_logged_once('Unable to create cache directory as a file already exists : '.$file);
	}

	/**
	 * @return  array
	 */
	public function provider_cache_directory_permissions()
	{
		return [
			'not readable' => [0300, 'Unable to read from the cache directory '],
			'not writable' => [0500, 'Unable to write to the cache directory '],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_cache_directory_permissions
	 */
	public function test_cache_directory_permissions($mode, $message)
	{
		$this->_skip_without_permissions();

		$directory = $this->_temporary_directory();
		chmod($directory, $mode);
		$this->_record_the_log();

		$this->assertSame('default', $this->_file_cache($directory)->get('id', 'default'));

		$this->_assert_logged_once($message.$directory);
	}

	/**
	 * @return  array
	 */
	public function provider_operations()
	{
		return [
			'get'             => ['get', ['id', 'default'], 'default'],
			'set'             => ['set', ['id', 'data'], FALSE],
			'delete'          => ['delete', ['id'], FALSE],
			'delete_all'      => ['delete_all', [], FALSE],
			'garbage_collect' => ['garbage_collect', [], NULL],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_operations
	 */
	public function test_cache_directory_that_cannot_be_used($method, $arguments, $expected)
	{
		$this->_skip_without_permissions();

		$directory = $this->_temporary_directory();
		chmod($directory, 0500);
		$this->_record_the_log();

		$this->assertSame($expected, call_user_func_array([$this->_file_cache($directory), $method], $arguments));

		$this->_assert_logged_once('Unable to write to the cache directory '.$directory);
	}

	/**
	 * @test
	 */
	public function test_failures_without_a_log()
	{
		$file = $this->_temporary_directory().DIRECTORY_SEPARATOR.'file';
		touch($file);
		$this->setEnvironment(['Kohana::$log' => NULL]);

		$cache = $this->_file_cache($file);

		$this->assertFalse($cache->set('id', 'data'));
		$this->assertNull($cache->get('id'));
	}

	/**
	 * @param  string  $message  text the only log entry has to contain
	 */
	protected function _assert_logged_once($message)
	{
		$this->assertCount(1, $this->logged);
		$this->assertSame(Log::ERROR, $this->logged[0]['level']);
		$this->assertStringContainsString($message, $this->logged[0]['body']);
	}

	/**
	 * @test
	 */
	public function test_entry_that_cannot_be_unserialized()
	{
		$this->_use_kohana_error_handler();
		$directory = $this->_temporary_directory();
		$cache = $this->_file_cache($directory);

		$cache->set('id', 'data');
		file_put_contents($this->_entry_file($directory), "3600\ngarbage");
		$this->_record_the_log();

		$this->assertSame('default', $cache->get('id', 'default'));

		$this->_assert_logged_once('unserialize(): Error at offset 0 of 7 bytes');
	}

	/**
	 * @test
	 */
	public function test_data_that_cannot_be_serialized()
	{
		$this->_use_kohana_error_handler();
		$cache = $this->_file_cache($this->_temporary_directory());

		$this->expectException(Cache_Exception::class);
		$this->expectExceptionMessage('Kohana_Cache_File::set failed to serialize data for caching with message : serialize(): "missing" returned as member variable from __sleep() but does not exist');

		$cache->set('id', new Kohana_Cache_FileTest_Unserializable);
	}

	/**
	 * @test
	 */
	public function test_data_that_cannot_be_serialized_leaves_the_entry_as_it_was()
	{
		$this->_use_kohana_error_handler();
		$cache = $this->_file_cache($this->_temporary_directory());
		$cache->set('id', 'data');

		try
		{
			$cache->set('id', new Kohana_Cache_FileTest_Unserializable);
			$this->fail('Data that cannot be serialized was stored');
		}
		catch (Cache_Exception $e)
		{
			$this->assertSame('data', $cache->get('id'));
		}
	}

	/**
	 * @test
	 */
	public function test_entry_without_data_is_corrupted()
	{
		$directory = $this->_temporary_directory();
		$cache = $this->_file_cache($directory);

		$cache->set('id', 'data');
		file_put_contents($this->_entry_file($directory), '3600');
		$this->_record_the_log();

		$this->assertSame('default', $cache->get('id', 'default'));

		$this->_assert_logged_once('Kohana_Cache_File::_is_expired corrupted cache file!');
	}

	/**
	 * A request that reads while another one writes finds the file empty
	 *
	 * @test
	 */
	public function test_entry_that_is_being_written()
	{
		$directory = $this->_temporary_directory();
		$cache = $this->_file_cache($directory);

		$cache->set('id', 'data');
		file_put_contents($this->_entry_file($directory), '');
		$this->_record_the_log();

		$this->assertSame('default', $cache->get('id', 'default'));
		$this->assertNull($cache->garbage_collect());

		$this->assertCount(2, $this->logged);
		$this->assertStringContainsString('corrupted cache file!', $this->logged[0]['body']);
		$this->assertStringContainsString('corrupted cache file!', $this->logged[1]['body']);
	}

	/**
	 * Cache_File's own methods keep every directory; a subclass can remove one
	 *
	 * @test
	 */
	public function test_delete_file_removes_a_directory()
	{
		$directory = $this->_temporary_directory();
		$cache = $this->_file_cache($directory);

		mkdir($directory.DIRECTORY_SEPARATOR.'sub');
		touch($directory.DIRECTORY_SEPARATOR.'sub'.DIRECTORY_SEPARATOR.'entry.cache');

		$this->assertTrue($this->_call_delete_file($cache, $directory.DIRECTORY_SEPARATOR.'sub'));
		$this->assertDirectoryDoesNotExist($directory.DIRECTORY_SEPARATOR.'sub');
	}

	/**
	 * @test
	 */
	public function test_directory_that_cannot_be_deleted()
	{
		$this->_use_kohana_error_handler();

		$directory = $this->_temporary_directory();
		$cache = $this->_file_cache($directory);

		$sub = $directory.DIRECTORY_SEPARATOR.'sub';
		mkdir($sub);
		touch($sub.DIRECTORY_SEPARATOR.'kept.cache');

		try
		{
			$this->_call_delete_file($cache, $sub);
			$this->fail('A directory that still holds a file was deleted');
		}
		catch (Cache_Exception $e)
		{
			$this->assertSame('Kohana_Cache_File::_delete_file failed to delete directory : '.$sub, $e->getMessage());
			$this->assertInstanceOf(ErrorException::class, $e->getPrevious());
		}
	}

	/**
	 * @param   Cache_File  $cache
	 * @param   string      $path
	 * @return  boolean
	 */
	protected function _call_delete_file(Cache_File $cache, $path)
	{
		$delete_file = new ReflectionMethod($cache, '_delete_file');
		PHP_VERSION_ID < 80100 AND $delete_file->setAccessible(TRUE);

		return $delete_file->invoke($cache, new SplFileInfo($path));
	}

	/**
	 * @test
	 */
	public function test_entry_that_cannot_be_deleted()
	{
		$this->_skip_without_permissions();
		$this->_use_kohana_error_handler();

		$directory = $this->_temporary_directory();
		$cache = $this->_file_cache($directory);

		$cache->set('id', 'data');
		$file = $this->_entry_file($directory);
		chmod(dirname($file), 0500);

		$this->_record_the_log();

		$this->assertFalse($cache->delete('id'));
		$this->assertSame([], $this->logged);

		$this->assertFalse($cache->delete_all());

		$this->_assert_logged_once('Kohana_Cache_File::_delete_file failed to delete file : '.$file);
	}

	/**
	 * @test
	 */
	public function test_missing_cache_directory_is_created()
	{
		$directory = $this->_temporary_directory().DIRECTORY_SEPARATOR.'missing'.DIRECTORY_SEPARATOR.'cache';
		$cache = $this->_file_cache($directory);

		$this->assertTrue($cache->set('id', 'data'));
		$this->assertDirectoryExists($directory);
		$this->assertSame('data', $cache->get('id'));
	}

	/**
	 * @test
	 */
	public function test_cache_directory_that_cannot_be_made()
	{
		$file = $this->_temporary_directory().DIRECTORY_SEPARATOR.'file';
		touch($file);

		$this->_record_the_log();

		$level = error_reporting(error_reporting() & ~E_WARNING);

		try
		{
			$this->assertSame('default', $this->_file_cache($file.DIRECTORY_SEPARATOR.'cache')->get('id', 'default'));
		}
		finally
		{
			error_reporting($level);
		}

		$this->_assert_logged_once('Failed to create the defined cache directory : '.$file.DIRECTORY_SEPARATOR.'cache');
	}

	/**
	 * @test
	 */
	public function test_make_directory_with_a_stream_context()
	{
		$cache = $this->_file_cache($this->_temporary_directory());
		$directory = $this->_temporary_directory().DIRECTORY_SEPARATOR.'with_context';

		$make = new ReflectionMethod('Cache_File', '_make_directory');
		PHP_VERSION_ID < 80100 AND $make->setAccessible(TRUE);

		$this->assertInstanceOf(SplFileInfo::class, $make->invoke($cache, $directory, 0755, FALSE, stream_context_create()));
		$this->assertDirectoryExists($directory);
	}

	/**
	 * @test
	 */
	public function test_other_errors_while_reading_are_not_cache_exceptions()
	{
		$this->_use_kohana_error_handler();
		$cache = $this->_file_cache($this->_temporary_directory());

		$cache->set('id', new Kohana_Cache_FileTest_Failing_Wakeup);

		$this->expectException(ErrorException::class);
		$this->expectExceptionMessage('Unittest wakeup failed');

		$cache->get('id');
	}

	/**
	 * @test
	 */
	public function test_other_errors_while_writing_are_not_cache_exceptions()
	{
		$this->_use_kohana_error_handler();
		$cache = $this->_file_cache($this->_temporary_directory());

		$this->expectException(ErrorException::class);
		$this->expectExceptionMessage('Unittest sleep failed');

		$cache->set('id', new Kohana_Cache_FileTest_Failing_Sleep);
	}
} // End Kohana_Cache_FileTest

class Kohana_Cache_FileTest_Unserializable
{
	public $value = 'value';

	public function __sleep()
	{
		return ['missing'];
	}
}

class Kohana_Cache_FileTest_Failing_Wakeup
{
	public function __wakeup()
	{
		trigger_error('Unittest wakeup failed', E_USER_WARNING);
	}
}

class Kohana_Cache_FileTest_Failing_Sleep
{
	public function __sleep()
	{
		trigger_error('Unittest sleep failed', E_USER_WARNING);

		return [];
	}
}
