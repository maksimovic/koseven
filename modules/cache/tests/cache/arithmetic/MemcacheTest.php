<?php
include_once(Kohana::find_file('tests/cache/arithmetic', 'CacheArithmeticMethods'));

/**
 * @package    Kohana/Cache/Memcache
 * @group      kohana
 * @group      kohana.cache
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_CacheArithmeticMemcacheTest extends Kohana_CacheArithmeticMethodsTest {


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

		if ( ! extension_loaded('memcache'))
		{
			$this->markTestSkipped('Memcache PHP Extension is not available');
		}
		if ( ! $config = Kohana::$config->load('cache.memcache'))
		{
			Kohana::$config->load('cache')
				->set(
					'memcache',
					[
						'driver'             => 'memcache',
						'default_expire'     => 3600,
						'compression'        => FALSE,              // Use Zlib compression (can cause issues with integers)
						'servers'            => [
							'local' => [
								'host'             => 'localhost',  // Memcache Server
								'port'             => 11211,        // Memcache port number
								'persistent'       => FALSE,        // Persistent connection
								'weight'           => 1,
								'timeout'          => 1,
								'retry_interval'   => 15,
								'status'           => TRUE,
							],
						],
						'instant_death'      => TRUE,
					]
				);
			$config = Kohana::$config->load('cache.memcache');
		}

		$memcache = new Memcache;
		if ( ! $memcache->connect($config['servers']['local']['host'], 
			$config['servers']['local']['port']))
		{
			$this->markTestSkipped('Unable to connect to memcache server @ '.
				$config['servers']['local']['host'].':'.
				$config['servers']['local']['port']);
		}

		if ($memcache->getVersion() === FALSE)
		{
			$this->markTestSkipped('Memcache server @ '.
				$config['servers']['local']['host'].':'.
				$config['servers']['local']['port'].
				' not responding!');
		}

		unset($memcache);

		$this->cache(Cache::instance('memcache'));
	}

	/**
	 * Tests that multiple values set with Memcache do not cause unexpected
	 * results. For accurate results, this should be run with a memcache
	 * configuration that includes multiple servers.
	 * 
	 * This is to test #4110
	 *
	 * @link    http://dev.kohanaframework.org/issues/4110
	 * @return  void
	 */
	public function test_multiple_set()
	{
		$cache = $this->cache();
		$id_set = 'set_id';
		$ttl = 300;

		$data = [
			'foobar',
			0,
			1.0,
			new stdClass,
			['foo', 'bar' => 1],
			TRUE,
			NULL,
			FALSE
		];

		$previous_set = $cache->get($id_set, NULL);

		foreach ($data as $value)
		{
			// Use Equals over Sames as Objects will not be equal
			$this->assertEquals($previous_set, $cache->get($id_set, NULL));
			$cache->set($id_set, $value, $ttl);

			$previous_set = $value;
		}
	}

	/**
	 * Returns a Memcache cache of its own
	 *
	 * @param   array  $config
	 * @return  Cache_Memcache
	 */
	protected function _memcache_cache(array $config)
	{
		$group = 'unittest_memcache_'.uniqid();

		$this->setEnvironment([
			'Cache::$instances' => Cache::$instances,
			'cache.'.$group     => $config + ['driver' => 'memcache', 'instant_death' => TRUE],
		]);

		return Cache::instance($group);
	}

	/**
	 * @test
	 */
	public function test_configuration_without_servers()
	{
		$this->expectException(Cache_Exception::class);
		$this->expectExceptionMessage('No Memcache servers defined in configuration');

		$this->_memcache_cache(['servers' => []]);
	}

	/**
	 * @test
	 */
	public function test_server_memcache_does_not_accept()
	{
		$level = error_reporting(error_reporting() & ~E_WARNING);

		try
		{
			$this->expectException(Cache_Exception::class);
			$this->expectExceptionMessage("Memcache could not connect to host 'localhost' using port '11211'");

			$this->_memcache_cache(['servers' => [['host' => 'localhost', 'port' => 11211, 'weight' => 0]]]);
		}
		finally
		{
			error_reporting($level);
		}
	}

	/**
	 * @test
	 */
	public function test_lifetime_longer_than_thirty_days()
	{
		$cache = $this->cache();

		$this->assertTrue($cache->set('unittest_long', 'value', Cache_Memcache::CACHE_CEILING + 1));
		$this->assertSame('value', $cache->get('unittest_long'));
	}

	/**
	 * @test
	 */
	public function test_failed_request_takes_the_server_offline()
	{
		$server = ['host' => 'localhost', 'port' => 11211];

		$this->assertTrue($this->_memcache_cache(['servers' => [$server]])->_failed_request('localhost', 11211));
		$this->assertNull($this->_memcache_cache(['servers' => [$server]])->_failed_request('elsewhere', 11211));
		$this->assertNull($this->_memcache_cache(['servers' => [$server], 'instant_death' => FALSE])->_failed_request('localhost', 11211));
	}
} // End Kohana_CacheArithmeticMemcacheTest
