<?php
/**
 * Tests Fragment, against a cache kept in memory
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.fragment
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_FragmentTest extends Unittest_TestCase
{
	/**
	 * @var  Kohana_FragmentTest_Cache
	 */
	protected $cache;

	public function setUp(): void
	{
		parent::setUp();

		$this->cache = new Kohana_FragmentTest_Cache;

		$this->setEnvironment([
			'Cache::$instances' => [Cache::$default => $this->cache] + Cache::$instances,
			'I18n::$lang'       => 'en-us',
		]);
	}

	/**
	 * @test
	 */
	public function test_fragment_is_cached_for_its_lifetime()
	{
		$this->expectOutputString('rendered');

		$this->assertFalse(Fragment::load('sidebar', 120));
		echo 'rendered';
		Fragment::save();

		$this->assertSame([['Fragment::cache(+sidebar)', 'rendered', 120]], $this->cache->sets);
	}

	/**
	 * @test
	 */
	public function test_fragment_is_cached_for_the_default_lifetime()
	{
		$this->setEnvironment(['Fragment::$lifetime' => 45]);
		$this->expectOutputString('rendered');

		Fragment::load('sidebar');
		echo 'rendered';
		Fragment::save();

		$this->assertSame(45, $this->cache->sets[0][2]);
	}

	/**
	 * @test
	 */
	public function test_cached_fragment_is_shown()
	{
		$this->cache->data['Fragment::cache(+sidebar)'] = 'cached';
		$this->expectOutputString('cached');

		$this->assertTrue(Fragment::load('sidebar'));
	}

	/**
	 * @test
	 */
	public function test_fragment_per_language()
	{
		$this->cache->data['Fragment::cache(en-us+sidebar)'] = 'english';
		$this->expectOutputString('english');

		$this->assertTrue(Fragment::load('sidebar', NULL, TRUE));
	}

	/**
	 * @test
	 */
	public function test_delete()
	{
		$this->cache->data['Fragment::cache(+sidebar)'] = 'cached';
		$this->cache->data['Fragment::cache(en-us+sidebar)'] = 'english';

		Fragment::delete('sidebar');
		Fragment::delete('sidebar', TRUE);

		$this->assertSame([], $this->cache->data);
	}

	/**
	 * @test
	 */
	public function test_save_without_load_does_nothing()
	{
		Fragment::save();

		$this->assertSame([], $this->cache->sets);
	}
}

/**
 * Keeps entries in memory, and the arguments of every set()
 */
class Kohana_FragmentTest_Cache extends Cache
{
	public $data = [];

	public $sets = [];

	public function __construct()
	{
	}

	public function get($id, $default = NULL)
	{
		return $this->data[$id] ?? $default;
	}

	public function set($id, $data, $lifetime = 3600)
	{
		$this->sets[] = [$id, $data, $lifetime];
		$this->data[$id] = $data;

		return TRUE;
	}

	public function delete($id)
	{
		unset($this->data[$id]);

		return TRUE;
	}

	public function delete_all()
	{
		$this->data = [];

		return TRUE;
	}
}
