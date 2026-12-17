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
class Kohana_SqliteTest extends Kohana_CacheBasicMethodsTest {

	const SCHEMA = 'CREATE TABLE caches(id VARCHAR(127) PRIMARY KEY, tags VARCHAR(255), expiration INTEGER, cache TEXT)';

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

		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('SQLite PDO PHP Extension is not available');
		}

		if ( ! Kohana::$config->load('cache.sqlite'))
		{
			Kohana::$config->load('cache')
				->set(
					'sqlite',
					[
						'driver'             => 'sqlite',
						'default_expire'     => 3600,
						'database'           => 'memory',
						'schema'             => 'CREATE TABLE caches(id VARCHAR(127) PRIMARY KEY, tags VARCHAR(255), expiration INTEGER, cache TEXT)',
					]
				);
		}

		$this->cache(Cache::instance('sqlite'));
	}

	/**
	 * Returns a SQLite cache of its own
	 *
	 * @param   array  $config
	 * @return  Cache_Sqlite
	 */
	protected function _sqlite_cache(array $config)
	{
		$group = 'unittest_sqlite_'.uniqid();

		$this->setEnvironment([
			'Cache::$instances' => Cache::$instances,
			'cache.'.$group     => $config + ['driver' => 'sqlite'],
		]);

		return Cache::instance($group);
	}

	/**
	 * Returns the database a cache keeps its entries in
	 *
	 * @param   Cache_Sqlite  $cache
	 * @return  PDO|NULL
	 */
	protected function _database(Cache_Sqlite $cache)
	{
		$property = new ReflectionProperty('Kohana_Cache_Sqlite', '_db');
		PHP_VERSION_ID < 80100 AND $property->setAccessible(TRUE);

		return $property->getValue($cache);
	}

	/**
	 * @test
	 */
	public function test_find_and_delete_by_tag()
	{
		$cache = $this->cache();
		$cache->delete_all();

		$cache->set_with_tags('tagged once', 'one', NULL, ['unittest', 'other']);
		$cache->set_with_tags('tagged twice', ['two'], NULL, ['unittest']);
		$cache->set('untagged', 'three');

		$this->assertEquals(['one', ['two']], array_values($cache->find('unittest')));
		$this->assertSame([], $cache->find('missing'));

		$this->assertTrue($cache->delete_tag('unittest'));
		$this->assertFalse($cache->delete_tag('unittest'));
		$this->assertSame([], $cache->find('other'));
		$this->assertSame('three', $cache->get('untagged'));
	}

	/**
	 * @test
	 */
	public function test_garbage_collect_deletes_expired_entries()
	{
		$cache = $this->cache();
		$cache->delete_all();

		$cache->set_with_tags('expired', 'old', -10, ['unittest']);
		$cache->set_with_tags('fresh', 'new', 60, ['unittest']);

		$cache->garbage_collect();

		$this->assertSame(['new'], array_values($cache->find('unittest')));
	}

	/**
	 * @test
	 */
	public function test_creates_the_table_of_a_new_database()
	{
		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);

		$this->assertTrue($cache->set('id', 'data'));
		$this->assertSame('data', $cache->get('id'));
	}

	/**
	 * @return  array
	 */
	public function provider_configuration_errors()
	{
		return [
			'no database' => [[], 'Database path not available in Kohana Cache configuration'],
			'no schema'   => [['database' => ':memory:'], 'Database schema not found in Kohana Cache configuration'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_configuration_errors
	 */
	public function test_configuration_errors($config, $message)
	{
		$this->expectException(Cache_Exception::class);
		$this->expectExceptionMessage($message);

		$this->_sqlite_cache($config);
	}

	/**
	 * @return  array
	 */
	public function provider_operations()
	{
		return [
			'get'             => ['get', ['id', 'default'], 'default'],
			'set'             => ['set', ['id', 'data'], FALSE],
			'set_with_tags'   => ['set_with_tags', ['id', 'data', NULL, ['tag']], FALSE],
			'delete'          => ['delete', ['id'], FALSE],
			'delete_all'      => ['delete_all', [], FALSE],
			'delete_tag'      => ['delete_tag', ['tag'], FALSE],
			'find'            => ['find', ['tag'], []],
			'garbage_collect' => ['garbage_collect', [], NULL],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_operations
	 */
	public function test_queries_that_fail_are_logged_not_thrown($method, $arguments, $expected)
	{
		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);
		$this->_database($cache)->exec('DROP TABLE caches');
		$this->_record_the_log();

		$this->assertSame($expected, call_user_func_array([$cache, $method], $arguments));

		$this->assertNotEmpty($this->logged);

		foreach ($this->logged as $message)
		{
			$this->assertSame(Log::ERROR, $message['level']);
			$this->assertStringContainsString('PDOException', $message['body']);
			$this->assertStringContainsString('no such table: caches', $message['body']);
		}
	}

	/**
	 * @test
	 */
	public function test_write_that_fails_returns_false()
	{
		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);
		$this->_database($cache)->exec("CREATE TRIGGER refuse_inserts BEFORE INSERT ON caches BEGIN SELECT RAISE(ABORT, 'synthetic failure'); END");
		$this->_record_the_log();

		$this->assertFalse($cache->set('id', 'data'));
		$this->assertSame('default', $cache->get('id', 'default'));

		$this->assertCount(1, $this->logged);
		$this->assertSame(Log::ERROR, $this->logged[0]['level']);
		$this->assertStringContainsString('synthetic failure', $this->logged[0]['body']);
	}

	/**
	 * @test
	 * @dataProvider provider_operations
	 */
	public function test_database_that_cannot_be_opened($method, $arguments, $expected)
	{
		$this->_record_the_log();

		$cache = $this->_sqlite_cache([
			'database' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven-missing-'.uniqid().DIRECTORY_SEPARATOR.'cache.sql3',
			'schema'   => self::SCHEMA,
		]);

		$this->assertSame($expected, call_user_func_array([$cache, $method], $arguments));

		$this->assertCount(1, $this->logged);
		$this->assertSame(Log::ERROR, $this->logged[0]['level']);
		$this->assertStringContainsString('unable to open database file', $this->logged[0]['body']);
	}

	/**
	 * @test
	 */
	public function test_schema_that_fails()
	{
		$this->_record_the_log();

		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => 'CREATE TABLE']);

		$this->assertCount(1, $this->logged);
		$this->assertSame(Log::ERROR, $this->logged[0]['level']);
		$this->assertStringContainsString('PDOException', $this->logged[0]['body']);

		$this->assertFalse($cache->set('id', 'data'));
		$this->assertNull($cache->get('id'));
		$this->assertCount(1, $this->logged);
	}

	/**
	 * @test
	 */
	public function test_failures_without_a_log()
	{
		$this->setEnvironment(['Kohana::$log' => NULL]);

		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);
		$this->_database($cache)->exec('DROP TABLE caches');

		$this->assertFalse($cache->set('id', 'data'));
		$this->assertSame([], $cache->find('tag'));
	}

	/**
	 * @test
	 */
	public function test_entries_that_cannot_be_unserialized_are_false()
	{
		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);
		$cache->set_with_tags('id', 'data', NULL, ['unittest']);

		$this->_database($cache)->exec("UPDATE caches SET cache = 'garbage'");

		$this->assertFalse($cache->get('id'));
		$this->assertSame([FALSE], array_values($cache->find('unittest')));
	}
} // End Kohana_SqliteTest
