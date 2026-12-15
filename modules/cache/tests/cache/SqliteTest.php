<?php
include_once(Kohana::find_file('tests/cache', 'CacheBasicMethodsTest'));

/**
 * @package    Kohana/Cache
 * @group      kohana
 * @group      kohana.cache
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://koseven.ga/LICENSE.md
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
	 * Returns a SQLite cache whose database prepares this statement for every query
	 *
	 * @param   PDOStatement  $statement
	 * @return  Cache_Sqlite
	 */
	protected function _cache_with_statement(PDOStatement $statement)
	{
		$db = $this->getMockBuilder(PDO::class)->disableOriginalConstructor()->getMock();
		$db->method('prepare')->willReturn($statement);

		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);

		$property = new ReflectionProperty('Kohana_Cache_Sqlite', '_db');
		PHP_VERSION_ID < 80100 AND $property->setAccessible(TRUE);
		$property->setValue($cache, $db);

		return $cache;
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
	 * @test
	 */
	public function test_schema_that_fails()
	{
		if (PHP_VERSION_ID < 80000)
		{
			$this->markTestSkipped('PDO reports errors with exceptions by default from PHP 8.0');
		}

		$this->expectException(Cache_Exception::class);
		$this->expectExceptionMessage('Failed to create new SQLite caches table with the following error : ');

		$this->_sqlite_cache(['database' => ':memory:', 'schema' => 'CREATE TABLE']);
	}

	/**
	 * @return  array
	 */
	public function provider_query_failures()
	{
		return [
			'get'             => ['get', ['id']],
			'set'             => ['set', ['id', 'data']],
			'delete'          => ['delete', ['id']],
			'delete_all'      => ['delete_all', []],
			'delete_tag'      => ['delete_tag', ['tag']],
			'find'            => ['find', ['tag']],
			'garbage_collect' => ['garbage_collect', []],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_query_failures
	 */
	public function test_query_failures_are_cache_exceptions($method, $arguments)
	{
		$statement = $this->getMockBuilder(PDOStatement::class)->getMock();
		$statement->method('execute')->willThrowException(new PDOException('synthetic failure'));

		$cache = $this->_cache_with_statement($statement);

		$this->expectException(Cache_Exception::class);
		$this->expectExceptionMessage('There was a problem querying the local SQLite3 cache. synthetic failure');

		call_user_func_array([$cache, $method], $arguments);
	}

	/**
	 * @test
	 */
	public function test_failure_to_store_is_a_cache_exception()
	{
		$statement = $this->getMockBuilder(PDOStatement::class)->getMock();
		$statement->method('fetchAll')->willReturn([]);
		$statement->method('execute')->will($this->onConsecutiveCalls(TRUE, $this->throwException(new PDOException('synthetic failure'))));

		$cache = $this->_cache_with_statement($statement);

		$this->expectException(Cache_Exception::class);
		$this->expectExceptionMessage('There was a problem querying the local SQLite3 cache. synthetic failure');

		$cache->set_with_tags('id', 'data', NULL, ['tag']);
	}

	/**
	 * @test
	 */
	public function test_find_when_the_query_fails_without_an_exception()
	{
		$statement = $this->getMockBuilder(PDOStatement::class)->getMock();
		$statement->method('execute')->willReturn(FALSE);

		$this->assertSame([], $this->_cache_with_statement($statement)->find('tag'));
	}


	/**
	 * @test
	 */
	public function test_entries_that_cannot_be_unserialized_are_false()
	{
		$cache = $this->_sqlite_cache(['database' => ':memory:', 'schema' => self::SCHEMA]);
		$cache->set_with_tags('id', 'data', NULL, ['unittest']);

		$db = new ReflectionProperty('Kohana_Cache_Sqlite', '_db');
		PHP_VERSION_ID < 80100 AND $db->setAccessible(TRUE);
		$db->getValue($cache)->exec("UPDATE caches SET cache = 'garbage'");

		$this->assertFalse($cache->get('id'));
		$this->assertSame([FALSE], array_values($cache->find('unittest')));
	}
} // End Kohana_SqliteTest
