<?php
/**
 * Tests ORM behaviors against an SQLite database in memory. The Slug and
 * Guid behaviors query the default database, so the tests make it default.
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ORM_BehaviorTest extends Unittest_TestCase
{
	/**
	 * @var  Database
	 */
	protected $db;

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('The pdo_sqlite extension is not available.');
		}

		$this->db = Database::instance('unittest_behavior', [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
				'options'    => [PDO::ATTR_STRINGIFY_FETCHES => TRUE],
			],
			'table_prefix' => '',
			'identifier'   => '"',
		]);

		$this->setEnvironment(['Database::$default' => 'unittest_behavior']);

		$this->db->query(NULL, 'CREATE TABLE ormtest_pages (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, title TEXT, slug TEXT, path TEXT)');
		$this->db->query(NULL, 'CREATE TABLE ormtest_items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, guid TEXT, uid TEXT)');

		Model_ORMTest_Watched::$events = [];
		Model_ORMTest_Watched::$load = TRUE;
		ORM_Behavior_Unittest::$created = 0;
	}

	public function tearDown(): void
	{
		$this->db->disconnect();

		unset(Database::$instances['unittest_behavior']);

		parent::tearDown();
	}

	/**
	 * Creates a model from these values
	 *
	 * @param   string  $model
	 * @param   array   $values
	 * @return  ORM
	 */
	protected function _create($model, array $values)
	{
		return ORM::factory($model)->values($values)->create();
	}

	/**
	 * @test
	 */
	public function test_slug_is_made_from_the_name_and_numbered_when_taken()
	{
		$slugs = [];

		foreach (['Hello World', 'Hello World', 'Hello World'] as $name)
		{
			$slugs[] = $this->_create('ORMTest_Slugged', ['name' => $name])->slug;
		}

		$this->assertSame(['hello-world', 'hello-world-0', 'hello-world-1'], $slugs);
	}

	/**
	 * @test
	 */
	public function test_slug_follows_the_name_on_update()
	{
		$first = $this->_create('ORMTest_Slugged', ['name' => 'Hello']);
		$second = $this->_create('ORMTest_Slugged', ['name' => 'Hello']);

		$second->title = 'Changed';
		$second->save();
		$this->assertSame('hello-0', ORM::factory('ORMTest_Slugged', $second->pk())->slug);

		$first->name = 'Goodbye';
		$first->save();
		$this->assertSame('goodbye', ORM::factory('ORMTest_Slugged', $first->pk())->slug);
	}

	/**
	 * @test
	 */
	public function test_slug_of_configured_columns()
	{
		$page = $this->_create('ORMTest_Titled', ['name' => 'Name', 'title' => 'The Title']);

		$this->assertSame('the-title', $page->path);
		$this->assertNull($page->slug);
	}

	/**
	 * @test
	 */
	public function test_slug_without_a_source_is_made_from_the_object_name()
	{
		$this->assertSame('ormtest-slugged', $this->_create('ORMTest_Slugged', ['name' => ''])->slug);
	}

	/**
	 * @return  array
	 */
	public function provider_slug_replaces_accents()
	{
		return [
			'UTF-8'             => ['Ça va déjà, Größe 10.5', 'ca-va-deja-grose-105'],
			'UTF-8 signs'       => ['€ 5 £', 'e-5'],
			'ISO-8859-1'        => ["Caf\xE9 cr\xE8me", 'cafe-creme'],
			'ISO-8859-1 ligature' => ["\xC6sop", 'aesop'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_slug_replaces_accents
	 */
	public function test_slug_replaces_accents($name, $slug)
	{
		$this->assertSame($slug, $this->_create('ORMTest_Slugged', ['name' => $name])->slug);
	}

	/**
	 * A byte with no replacement leaves text that is neither UTF-8 nor
	 * ISO-8859-1 the slug can be made from
	 *
	 * @test
	 */
	public function test_slug_of_text_with_a_byte_it_cannot_replace_is_empty()
	{
		$this->assertSame('', $this->_create('ORMTest_Slugged', ['name' => "\xA9 Caf\xE9"])->slug);
	}

	/**
	 * @test
	 */
	public function test_find_by_slug_or_primary_key()
	{
		$page = $this->_create('ORMTest_Slugged', ['name' => 'Hello World']);

		$this->assertSame($page->pk(), ORM::factory('ORMTest_Slugged', 'hello-world')->pk());
		$this->assertFalse(ORM::factory('ORMTest_Slugged', 'missing')->loaded());
		$this->assertSame('Hello World', ORM::factory('ORMTest_Slugged', (int) $page->pk())->name);
		$this->assertSame('Hello World', ORM::factory('ORMTest_Slugged', (string) $page->pk())->name);
	}

	/**
	 * @test
	 */
	public function test_guid_is_made_on_create()
	{
		$guid = $this->_create('ORMTest_Guided', ['name' => 'One'])->guid;

		$this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $guid);
		$this->assertNotSame($guid, $this->_create('ORMTest_Guided', ['name' => 'Two'])->guid);
	}

	/**
	 * @test
	 */
	public function test_guid_is_made_on_update_when_missing()
	{
		DB::insert('ormtest_items', ['name'])->values(['Old'])->execute($this->db);

		$item = ORM::factory('ORMTest_Guided', 1);
		$item->name = 'Renamed';
		$item->save();

		$guid = ORM::factory('ORMTest_Guided', 1)->guid;
		$this->assertNotEmpty($guid);

		$item->name = 'Renamed again';
		$item->save();

		$this->assertSame($guid, ORM::factory('ORMTest_Guided', 1)->guid);
	}

	/**
	 * @test
	 */
	public function test_find_by_guid_or_primary_key()
	{
		$item = $this->_create('ORMTest_Guided', ['name' => 'One']);

		$this->assertSame('One', ORM::factory('ORMTest_Guided', $item->guid)->name);
		$this->assertFalse(ORM::factory('ORMTest_Guided', '00000000-0000-4000-8000-000000000000')->loaded());
		$this->assertFalse(ORM::factory('ORMTest_Guided', 'not a guid')->loaded());
		$this->assertSame('One', ORM::factory('ORMTest_Guided', $item->pk())->name);
	}

	/**
	 * @test
	 */
	public function test_guid_of_a_configured_column()
	{
		$item = $this->_create('ORMTest_Uided', ['name' => 'One']);

		$this->assertNull($item->guid);
		$this->assertSame('One', ORM::factory('ORMTest_Uided', $item->uid)->name);
	}

	/**
	 * @test
	 */
	public function test_guid_is_made_again_when_taken()
	{
		try
		{
			mt_srand(1);
			$first = $this->_create('ORMTest_Guided', ['name' => 'One'])->guid;

			mt_srand(1);
			$second = $this->_create('ORMTest_Guided', ['name' => 'Two'])->guid;
		}
		finally
		{
			mt_srand();
		}

		$this->assertNotSame($first, $second);
	}

	/**
	 * @test
	 */
	public function test_callbacks_are_told_what_happens()
	{
		$watched = ORM::factory('ORMTest_Watched');
		$watched->name = 'One';
		$watched->save();
		$watched->name = 'Two';
		$watched->save();

		$this->assertSame([
			['construct', NULL], 'closure construct',
			['create', NULL], 'closure create',
			['update', NULL], 'closure update',
		], Model_ORMTest_Watched::$events);
	}

	/**
	 * @test
	 */
	public function test_callback_can_stop_loading()
	{
		$this->_create('ORMTest_Watched', ['name' => 'One']);

		$this->assertTrue(ORM::factory('ORMTest_Watched', 1)->loaded());

		Model_ORMTest_Watched::$load = FALSE;

		$this->assertFalse(ORM::factory('ORMTest_Watched', 1)->loaded());
	}

	/**
	 * @test
	 */
	public function test_callback_must_be_callable()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Behavior cannot be created: function does not exists');

		ORM_Behavior::factory(0, ['Model_ORMTest_Watched', 'missing']);
	}

	/**
	 * @test
	 */
	public function test_behavior_class_named_by_the_model()
	{
		$item = $this->_create('ORMTest_Counted', ['name' => 'One']);
		$item->name = 'Two';
		$item->save();

		$this->assertSame('Two', ORM::factory('ORMTest_Counted', 1)->name);
		$this->assertSame(1, ORM_Behavior_Unittest::$created);
	}
}

/**
 * Base for models stored in the unittest_behavior database, which is a
 * new connection in each test
 */
abstract class ORM_Behavior_Example extends ORM
{
	protected $_db_group = 'unittest_behavior';

	protected function _initialize()
	{
		$this->_db = Database::instance($this->_db_group);

		parent::_initialize();
	}
}

class Model_ORMTest_Slugged extends ORM_Behavior_Example
{
	protected $_table_name = 'ormtest_pages';

	protected $_table_columns = [
		'id'    => ['type' => 'int'],
		'name'  => ['type' => 'string'],
		'title' => ['type' => 'string'],
		'slug'  => ['type' => 'string'],
		'path'  => ['type' => 'string'],
	];

	public function behaviors()
	{
		return ['slug' => []];
	}
}

class Model_ORMTest_Titled extends Model_ORMTest_Slugged
{
	public function behaviors()
	{
		return ['slug' => ['source' => 'title', 'column' => 'path']];
	}
}

class Model_ORMTest_Guided extends ORM_Behavior_Example
{
	protected $_table_name = 'ormtest_items';

	protected $_table_columns = [
		'id'   => ['type' => 'int'],
		'name' => ['type' => 'string'],
		'guid' => ['type' => 'string'],
		'uid'  => ['type' => 'string'],
	];

	public function behaviors()
	{
		return ['guid' => []];
	}
}

class Model_ORMTest_Uided extends Model_ORMTest_Guided
{
	public function behaviors()
	{
		return ['guid' => ['column' => 'uid']];
	}
}

/**
 * Records what its callbacks are told
 */
class Model_ORMTest_Watched extends Model_ORMTest_Guided
{
	public static $events = [];

	/**
	 * What the callback returns when a model is constructed
	 */
	public static $load = TRUE;

	public function behaviors()
	{
		return [
			['Model_ORMTest_Watched', 'record'],
			function ($event) {
				Model_ORMTest_Watched::$events[] = 'closure '.$event;
			},
		];
	}

	public static function record($event, $id = NULL)
	{
		static::$events[] = [$event, $id];

		return ($event === 'construct') ? static::$load : NULL;
	}
}

class Model_ORMTest_Counted extends Model_ORMTest_Guided
{
	public function behaviors()
	{
		return ['unittest' => NULL];
	}
}

/**
 * Counts the models it creates, and keeps the other events of ORM_Behavior
 */
class ORM_Behavior_Unittest extends ORM_Behavior
{
	public static $created = 0;

	public function on_create($model)
	{
		static::$created++;
	}
}
