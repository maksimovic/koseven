<?php
include_once(Kohana::find_file('tests/cache', 'CacheBasicMethodsTest'));

/**
 * Tests the Memcached driver against a server at localhost:11211
 *
 * @package    Kohana/Cache/Memcached
 * @group      kohana
 * @group      kohana.cache
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_MemcachedTest extends Kohana_CacheBasicMethodsTest {

	const SERVER = ['host' => 'localhost', 'port' => 11211];

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('memcached'))
		{
			$this->markTestSkipped('Memcached PHP Extension is not available');
		}

		$memcached = new Memcached;
		$memcached->addServer(self::SERVER['host'], self::SERVER['port']);

		if ( ! $memcached->set('koseven_unittest', 1, 1))
		{
			$this->markTestSkipped('No Memcached server answers at '.self::SERVER['host'].':'.self::SERVER['port']);
		}

		$this->cache($this->_memcached_cache(['servers' => [self::SERVER]]));
	}

	/**
	 * Returns a Memcached cache of its own
	 *
	 * @param   array  $config
	 * @return  Cache_Memcached
	 */
	protected function _memcached_cache(array $config)
	{
		$group = 'unittest_memcached_'.uniqid();

		$this->setEnvironment([
			'Cache::$instances' => Cache::$instances,
			'cache.'.$group     => $config + ['driver' => 'memcached'],
		]);

		return Cache::instance($group);
	}

	/**
	 * @test
	 */
	public function test_options_are_set_on_the_connection()
	{
		$plain = $this->cache();
		$plain->delete('id');

		$prefixed = $this->_memcached_cache([
			'servers' => [self::SERVER],
			'options' => [Memcached::OPT_PREFIX_KEY => 'unittest_prefix_'],
		]);

		$prefixed->set('id', 'value');

		$this->assertSame('value', $prefixed->get('id'));
		$this->assertSame('default', $plain->get('id', 'default'));
	}

	/**
	 * @test
	 */
	public function test_servers_marked_offline_are_not_used()
	{
		$cache = $this->_memcached_cache(['servers' => [self::SERVER + ['status' => FALSE]]]);

		$this->assertFalse($cache->set('id', 'value'));
		$this->assertSame('default', $cache->get('id', 'default'));
	}

	/**
	 * @return  array
	 */
	public function provider_configuration_errors()
	{
		return [
			'no servers'          => [[], 'no Memcached servers in config/cache.php'],
			'server without host' => [['servers' => [['port' => 11211]]], 'no host defined for server[0] in config/cache.php'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_configuration_errors
	 */
	public function test_configuration_errors($config, $message)
	{
		$this->expectException(Kohana_Cache_Exception::class);
		$this->expectExceptionMessage($message);

		$this->_memcached_cache($config);
	}

	/**
	 * @test
	 */
	public function test_serializers_the_extension_lacks()
	{
		if (Memcached::HAVE_IGBINARY AND Memcached::HAVE_JSON)
		{
			$this->markTestSkipped('This Memcached extension supports every serializer');
		}

		$serializer = Memcached::HAVE_IGBINARY ? Memcached::SERIALIZER_JSON : Memcached::SERIALIZER_IGBINARY;

		$this->expectException(Kohana_Cache_Exception::class);
		$this->expectExceptionMessage('not supported, please fix config/cache.php');

		$this->_memcached_cache([
			'servers' => [self::SERVER],
			'options' => [Memcached::OPT_SERIALIZER => $serializer],
		]);
	}

} // End Kohana_MemcachedTest
