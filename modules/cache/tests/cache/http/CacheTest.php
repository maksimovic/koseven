<?php
/**
 * Tests HTTP_Cache with caches that keep their entries in memory
 *
 * @package    Kohana/Cache
 * @group      kohana
 * @group      kohana.cache
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_HTTP_CacheTest extends Unittest_TestCase
{
	/**
	 * Returns a client that answers every request with this response
	 *
	 * @param   Response  $response
	 * @param   integer   $calls     how often the client is expected to be asked
	 * @return  Request_Client
	 */
	protected function _client(Response $response, $calls = 1)
	{
		$client = $this->createMock('Request_Client_Internal');
		$client->expects($this->exactly($calls))
			->method('execute_request')
			->willReturn($response);

		return $client;
	}

	/**
	 * @test
	 */
	public function test_factory_loads_a_cache_group()
	{
		$this->configureFileCache();

		$this->assertSame(Cache::instance('file'), HTTP_Cache::factory('file')->cache());
	}

	/**
	 * @test
	 */
	public function test_without_a_cache_requests_go_to_the_client()
	{
		$response = Response::factory()->body('fresh');

		$http_cache = new HTTP_Cache;

		$this->assertSame($response, $http_cache->execute($this->_client($response), Request::factory('page'), Response::factory()));
	}

	/**
	 * @test
	 */
	public function test_responses_are_cached_and_counted()
	{
		$cache = new Kohana_HTTP_CacheTest_Memory;
		$http_cache = HTTP_Cache::factory($cache);

		$response = Response::factory()->body('fresh')->headers('cache-control', 'max-age=60');
		$client = $this->_client($response);

		$first = $http_cache->execute($client, Request::factory('page'), Response::factory());

		$this->assertSame('fresh', $first->body());
		$this->assertSame(HTTP_Cache::CACHE_STATUS_MISS, $first->headers(HTTP_Cache::CACHE_STATUS_KEY));

		$key = $http_cache->create_cache_key(Request::factory('page'));
		$this->assertEqualsWithDelta(60, $cache->lifetimes[$key], 1);

		foreach ([1, 2] as $hits)
		{
			$cached = $http_cache->execute($client, Request::factory('page'), Response::factory());

			$this->assertSame('fresh', $cached->body());
			$this->assertSame(HTTP_Cache::CACHE_STATUS_HIT, $cached->headers(HTTP_Cache::CACHE_STATUS_KEY));
			$this->assertEquals($hits, $cached->headers(HTTP_Cache::CACHE_HIT_KEY));
		}
	}

	/**
	 * @test
	 */
	public function test_hits_are_counted_with_arithmetic_of_the_cache()
	{
		$cache = new Kohana_HTTP_CacheTest_Arithmetic;
		$http_cache = HTTP_Cache::factory($cache);

		$response = Response::factory()->body('fresh')->headers('cache-control', 'max-age=60');
		$client = $this->_client($response);

		$http_cache->execute($client, Request::factory('page'), Response::factory());
		$cached = $http_cache->execute($client, Request::factory('page'), Response::factory());

		$this->assertEquals(1, $cached->headers(HTTP_Cache::CACHE_HIT_KEY));
		$this->assertSame(1, $cache->increments);
	}

	/**
	 * @return  array
	 */
	public function provider_destructive_methods()
	{
		return [
			[HTTP_Request::POST],
			[HTTP_Request::PUT],
			[HTTP_Request::DELETE],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_destructive_methods
	 */
	public function test_destructive_requests_invalidate_the_cache($method)
	{
		$cache = new Kohana_HTTP_CacheTest_Memory;
		$http_cache = HTTP_Cache::factory($cache);

		$key = $http_cache->create_cache_key(Request::factory('page'));
		$cache->set($key, Response::factory()->body('stale'));

		$response = $http_cache->execute(
			$this->_client(Response::factory()->body('changed')),
			Request::factory('page')->method($method),
			Response::factory()
		);

		$this->assertSame('changed', $response->body());
		$this->assertSame('no-cache, must-revalidate', $response->headers('cache-control'));
		$this->assertNull($cache->get($key));
	}

	/**
	 * @test
	 */
	public function test_requests_for_no_cache_skip_the_cache()
	{
		$cache = new Kohana_HTTP_CacheTest_Memory;
		$http_cache = HTTP_Cache::factory($cache);

		$response = Response::factory()->headers('cache-control', 'max-age=60');

		foreach (['no-cache', ['no-cache', 'other']] as $pragma)
		{
			$request = Request::factory('page')->headers('pragma', $pragma);

			$this->assertFalse($http_cache->cache_response('key', $request));
			$this->assertFalse($http_cache->cache_response('key', $request, $response));
		}

		$this->assertSame([], $cache->entries);
	}

	/**
	 * @test
	 */
	public function test_cache_response_needs_a_cache()
	{
		$http_cache = new HTTP_Cache;

		$this->assertFalse($http_cache->cache_response('key', Request::factory('page')));
	}

	/**
	 * @test
	 */
	public function test_cache_and_private_cache_settings()
	{
		$cache = new Kohana_HTTP_CacheTest_Memory;
		$http_cache = new HTTP_Cache;

		$this->assertNull($http_cache->cache());
		$this->assertSame($http_cache, $http_cache->cache($cache));
		$this->assertSame($cache, $http_cache->cache());

		$this->assertFalse($http_cache->allow_private_cache());
		$this->assertSame($http_cache, $http_cache->allow_private_cache(1));
		$this->assertTrue($http_cache->allow_private_cache());
	}

	/**
	 * @test
	 */
	public function test_cache_key_callback()
	{
		$http_cache = new HTTP_Cache;

		$this->assertSame('HTTP_Cache::basic_cache_key_generator', $http_cache->cache_key_callback());

		$callback = function (Request $request)
		{
			return 'key of '.$request->uri();
		};

		$this->assertSame($http_cache, $http_cache->cache_key_callback($callback));
		$this->assertSame($callback, $http_cache->cache_key_callback());
		$this->assertSame('key of page', $http_cache->create_cache_key(Request::factory('page'), $callback));
		$this->assertSame(
			HTTP_Cache::basic_cache_key_generator(Request::factory('page')),
			$http_cache->create_cache_key(Request::factory('page'))
		);
	}

	/**
	 * @test
	 */
	public function test_cache_key_callback_must_be_callable()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('cache_key_callback must be callable!');

		(new HTTP_Cache)->cache_key_callback('no_such_function');
	}

	/**
	 * @return  array
	 */
	public function provider_cache_lifetime()
	{
		return [
			'max-age'                      => [['cache-control' => 'max-age=60'], 60],
			'max-age less age'             => [['cache-control' => 'max-age=60', 'age' => '30'], 30],
			'max-age and an earlier date'  => [['cache-control' => 'max-age=60', 'date' => -10], 50],
			'max-age older than its age'   => [['cache-control' => 'max-age=60', 'age' => '90'], FALSE],
			'max-age that is not a number' => [['cache-control' => 'max-age=abc'], FALSE],
			'expires'                      => [['expires' => 100], 100],
			'expires and date'             => [['expires' => 100, 'date' => 0], 100],
			'expires less age'             => [['expires' => 100, 'age' => '30'], 70],
			'expires and an earlier date'  => [['expires' => 100, 'date' => -10], 100],
			'expires older than its age'   => [['expires' => 100, 'age' => '150'], FALSE],
			'max-stale'                    => [['cache-control' => 'max-age=60, max-stale=30'], 30],
			'max-stale and age'            => [['cache-control' => 'max-stale=30', 'age' => '10'], 40],
			'must-revalidate'              => [['cache-control' => 'max-age=60, max-stale=30, must-revalidate'], 60],
			'max-age of zero'              => [['cache-control' => 'max-age=0'], FALSE],
			'nothing to go by'             => [['cache-control' => 'public'], FALSE],
			'no-store'                     => [['cache-control' => 'no-store, max-age=60'], FALSE],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_cache_lifetime
	 */
	public function test_cache_lifetime($headers, $expected)
	{
		foreach (['expires', 'date'] as $name)
		{
			if (isset($headers[$name]))
			{
				// Seconds from now
				$headers[$name] = gmdate('D, d M Y H:i:s \G\M\T', time() + $headers[$name]);
			}
		}

		$lifetime = (new HTTP_Cache)->cache_lifetime(Response::factory()->headers($headers));

		if ($expected === FALSE)
		{
			$this->assertFalse($lifetime);
		}
		else
		{
			$this->assertEqualsWithDelta($expected, $lifetime, 2);
		}
	}

	/**
	 * @test
	 */
	public function test_request_execution_time()
	{
		$http_cache = new HTTP_Cache;

		$this->assertFalse($http_cache->request_execution_time());

		$http_cache->execute(
			$this->_client(Response::factory()),
			Request::factory('page'),
			Response::factory()
		);

		$this->assertFalse($http_cache->request_execution_time());

		$http_cache->cache(new Kohana_HTTP_CacheTest_Memory);
		$http_cache->execute(
			$this->_client(Response::factory()),
			Request::factory('page'),
			Response::factory()
		);

		$this->assertIsInt($http_cache->request_execution_time());
		$this->assertEqualsWithDelta(0, $http_cache->request_execution_time(), 1);
	}

	/**
	 * @test
	 */
	public function test_private_responses_use_s_maxage_when_private_caching_is_allowed()
	{
		$http_cache = (new HTTP_Cache)->allow_private_cache(TRUE);
		$response = Response::factory()->headers('cache-control', 'private, max-age=60, s-maxage=30');

		$this->assertSame(30, $http_cache->cache_lifetime($response));
	}

	/**
	 * @return  array
	 */
	public function provider_expires_lifetime_of_executed_requests()
	{
		return [
			'expires'          => [['expires' => 100]],
			'expires and date' => [['expires' => 100, 'date' => 0]],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_expires_lifetime_of_executed_requests
	 */
	public function test_expires_lifetime_of_executed_requests($headers)
	{
		foreach ($headers as $name => $seconds)
		{
			$headers[$name] = gmdate('D, d M Y H:i:s \G\M\T', time() + $seconds);
		}

		$cache = new Kohana_HTTP_CacheTest_Memory;
		$http_cache = HTTP_Cache::factory($cache);

		$http_cache->execute(
			$this->_client(Response::factory()->headers($headers)),
			Request::factory('page'),
			Response::factory()
		);

		$key = $http_cache->create_cache_key(Request::factory('page'));
		$this->assertEqualsWithDelta(100, $cache->lifetimes[$key], 2);
	}
}

class Kohana_HTTP_CacheTest_Memory extends Cache
{
	/**
	 * @var  array  cached values by id
	 */
	public $entries = [];

	/**
	 * @var  array  lifetimes by id
	 */
	public $lifetimes = [];

	public function __construct(array $config = [])
	{
		parent::__construct($config);
	}

	public function get($id, $default = NULL)
	{
		return array_key_exists($id, $this->entries) ? $this->entries[$id] : $default;
	}

	public function set($id, $data, $lifetime = 3600)
	{
		$this->entries[$id] = $data;
		$this->lifetimes[$id] = $lifetime;

		return TRUE;
	}

	public function delete($id)
	{
		unset($this->entries[$id], $this->lifetimes[$id]);

		return TRUE;
	}

	public function delete_all()
	{
		$this->entries = $this->lifetimes = [];

		return TRUE;
	}
}

class Kohana_HTTP_CacheTest_Arithmetic extends Kohana_HTTP_CacheTest_Memory implements Cache_Arithmetic
{
	/**
	 * @var  integer  how often increment() was called
	 */
	public $increments = 0;

	public function increment($id, $step = 1)
	{
		$this->increments++;

		return $this->entries[$id] = $this->get($id, 0) + $step;
	}

	public function decrement($id, $step = 1)
	{
		return $this->entries[$id] = $this->get($id, 0) - $step;
	}
}
