<?php
/**
 * Tests a database driver against a real database. Each driver test case
 * supplies its connection and the schema of the people table.
 *
 * Results are compared as strings: the connections stringify their values,
 * so results are the same on every PHP version.
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class Database_DriverTestCase extends Unittest_TestCase
{
	/**
	 * @var  Database  connection under test
	 */
	protected $db;

	/**
	 * Returns the configuration of the connection to test. Marks the test
	 * skipped when that database is not available.
	 *
	 * @return  array
	 */
	abstract protected function _config();

	/**
	 * Returns the statement creating the people table
	 *
	 * @return  string
	 */
	abstract protected function _create_people();

	public function setUp(): void
	{
		parent::setUp();

		$this->db = Database::instance('unittest_driver', $this->_config());

		$this->db->query(NULL, 'DROP TABLE IF EXISTS people');
		$this->db->query(NULL, $this->_create_people());
		$this->db->query(Database::INSERT, "INSERT INTO people (name, age) VALUES ('alice', 30), ('bob', 25), ('carol', 35)");
	}

	public function tearDown(): void
	{
		if ($this->db !== NULL)
		{
			// A test may have disconnected: clean up through the registered
			// instance, or a new one
			$db = Database::instance('unittest_driver', $this->_config());
			$db->query(NULL, 'DROP TABLE IF EXISTS people');
			$db->disconnect();
			$this->db = NULL;
		}

		unset(Database::$instances['unittest_driver']);

		parent::tearDown();
	}

	public function test_select_returns_matching_rows()
	{
		$rows = DB::select('name', 'age')
			->from('people')
			->where('age', '>=', 30)
			->order_by('age')
			->execute($this->db)
			->as_array();

		$this->assertSame([
			['name' => 'alice', 'age' => '30'],
			['name' => 'carol', 'age' => '35'],
		], $rows);
	}

	public function test_insert_returns_insert_id_and_affected_rows()
	{
		list($id, $affected) = DB::insert('people', ['name'])->values(['dave'])->execute($this->db);

		$this->assertEquals(4, $id);
		$this->assertSame(1, $affected);

		list(, $affected) = DB::insert('people', ['name'])->values(['erin'])->values(['frank'])->execute($this->db);

		$this->assertSame(2, $affected);
	}

	public function test_update_and_delete_return_affected_rows()
	{
		$this->assertSame(2, DB::update('people')->set(['age' => 50])->where('age', '<', 35)->execute($this->db));
		$this->assertSame(1, DB::delete('people')->where('name', '=', 'bob')->execute($this->db));
		$this->assertSame(0, DB::delete('people')->where('name', '=', 'bob')->execute($this->db));
		$this->assertSame('2', $this->db->count_records('people'));
	}

	public function test_values_round_trip()
	{
		$name = "o'neil \\ \"quoted\" ünïcödé";

		DB::insert('people', ['name', 'age'])->values([$name, NULL])->execute($this->db);

		$row = DB::select('name', 'age')->from('people')->where('name', '=', $name)->execute($this->db)->current();

		$this->assertSame(['name' => $name, 'age' => NULL], $row);
	}

	public function test_rollback_discards_changes()
	{
		$this->assertTrue($this->db->begin());

		DB::delete('people')->execute($this->db);

		$this->assertTrue($this->db->rollback());
		$this->assertSame('3', $this->db->count_records('people'));
	}

	public function test_commit_keeps_changes()
	{
		$this->assertTrue($this->db->begin());

		DB::insert('people', ['name'])->values(['dave'])->execute($this->db);

		$this->assertTrue($this->db->commit());
		$this->assertSame('4', $this->db->count_records('people'));
	}

	/**
	 * A failing query throws Database_Exception naming the query, also on
	 * PHP 8.1 and newer, where mysqli throws its own exceptions by default
	 */
	public function test_invalid_sql_throws_database_exception()
	{
		$this->expectException(Database_Exception::class);
		$this->expectExceptionMessage('[ SELECT * FROM missing_table ]');

		$this->db->query(Database::SELECT, 'SELECT * FROM missing_table');
	}

	public function test_as_object_returns_stdclass()
	{
		$row = DB::select('name')->from('people')->where('name', '=', 'bob')->as_object()->execute($this->db)->current();

		$this->assertInstanceOf('stdClass', $row);
		$this->assertSame('bob', $row->name);
	}

	/**
	 * Constructor parameters are passed in order, whatever their keys: PHP 8
	 * would pass string keys as named arguments
	 */
	public function test_as_object_passes_constructor_parameters_in_order()
	{
		$row = DB::select('name')
			->from('people')
			->where('name', '=', 'bob')
			->as_object('Database_DriverTestCase_Row', ['b' => 'first', 'a' => 'second'])
			->execute($this->db)
			->current();

		$this->assertInstanceOf('Database_DriverTestCase_Row', $row);
		$this->assertSame('bob', $row->name);
		$this->assertSame(['first', 'second'], [$row->a, $row->b]);
	}

	public function test_result_counts_seeks_and_iterates()
	{
		$result = DB::select('id', 'name', 'age')->from('people')->order_by('id')->execute($this->db);

		$this->assertCount(3, $result);
		$this->assertSame('alice', $result->get('name'));
		$this->assertSame('default', $result->get('missing', 'default'));

		$this->assertTrue($result->seek(2));
		$this->assertSame('carol', $result->current()['name']);
		$this->assertFalse($result->seek(5));

		$names = [];

		foreach ($result as $row)
		{
			$names[] = $row['name'];
		}

		$this->assertSame(['alice', 'bob', 'carol'], $names);
		$this->assertSame(['alice' => '30', 'bob' => '25', 'carol' => '35'], $result->as_array('name', 'age'));
		$this->assertSame(['alice', 'bob', 'carol'], $result->as_array(NULL, 'name'));
	}

	/**
	 * disconnect() closes the connection and removes the instance, so the
	 * next Database::instance() connects again
	 */
	public function test_disconnect_closes_the_connection()
	{
		$this->assertTrue($this->db->disconnect());
		$this->assertNull(self::readAttribute($this->db, '_connection'));
		$this->assertArrayNotHasKey('unittest_driver', Database::$instances);

		$db = Database::instance('unittest_driver', $this->_config());

		$this->assertNotSame($this->db, $db);
		$this->assertSame('1', $db->query(Database::SELECT, 'SELECT 1 AS one')->get('one'));
	}

	/**
	 * A cached query is answered from the cache until its lifetime is 0
	 *
	 * @test
	 */
	public function test_cached_query()
	{
		$this->configureFileCache();

		// A unique condition, so no cache entry of an earlier run answers it
		$marker = uniqid();

		$query = function ($lifetime) use ($marker)
		{
			return DB::select('age')
				->from('people')
				->where('name', '=', 'bob')
				->where('name', '!=', $marker)
				->cached($lifetime)
				->execute($this->db)
				->get('age');
		};

		$this->assertSame('25', $query(60));

		DB::update('people')->set(['age' => 26])->where('name', '=', 'bob')->execute($this->db);

		$this->assertSame('25', $query(60));
		$this->assertSame('26', $query(0));
		$this->assertSame('26', $query(60));
	}

	public function test_objects_by_column()
	{
		$rows = DB::select('name')
			->from('people')
			->order_by('id')
			->as_object('Database_DriverTestCase_Row')
			->execute($this->db)
			->as_array('name');

		$this->assertSame(['alice', 'bob', 'carol'], array_keys($rows));
		$this->assertInstanceOf('Database_DriverTestCase_Row', $rows['bob']);
		$this->assertSame('bob', $rows['bob']->name);
	}

	public function test_current_past_the_last_row()
	{
		$result = DB::select('name')->from('people')->order_by('id')->execute($this->db);

		$result->rewind();

		for ($i = 0; $i < 5; $i++)
		{
			$result->next();
		}

		$this->assertNull($result->current());
	}

	public function test_result_array_access_and_navigation()
	{
		$result = DB::select('name')->from('people')->order_by('id')->execute($this->db);

		$this->assertSame('bob', $result[1]['name']);
		$this->assertNull($result[5]);

		$result->rewind();
		$result->next();

		$this->assertSame(1, $result->key());
		$this->assertSame(0, $result->prev()->key());

		$cached = $result->cached();

		$this->assertInstanceOf('Database_Result_Cached', $cached);
		$this->assertSame($cached, $cached->cached());
		$this->assertSame(['alice', 'bob', 'carol'], $cached->as_array(NULL, 'name'));
	}

	/**
	 * Provides changes to a result, which are refused
	 *
	 * @return  array
	 */
	public function provider_result_changes()
	{
		return [
			[function ($result) { $result[0] = ['name' => 'dave']; }],
			[function ($result) { unset($result[0]); }],
		];
	}

	/**
	 * @dataProvider provider_result_changes
	 */
	public function test_results_are_read_only($change)
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Database results are read-only');

		$change(DB::select('name')->from('people')->execute($this->db));
	}

	public function test_insert_from_select()
	{
		DB::insert('people', ['name', 'age'])
			->select(DB::select('name', DB::expr('age + 100'))->from('people')->where('name', '=', 'alice'))
			->execute($this->db);

		$this->assertSame(['30', '130'], DB::select('age')
			->from('people')
			->where('name', '=', 'alice')
			->order_by('age')
			->execute($this->db)
			->as_array(NULL, 'age'));
	}

	/**
	 * Connecting again keeps the open connection
	 */
	public function test_connect_when_connected()
	{
		$connection = self::readAttribute($this->db, '_connection');

		$this->db->connect();

		$this->assertSame($connection, self::readAttribute($this->db, '_connection'));
	}

	public function test_empty_result()
	{
		$result = DB::select()->from('people')->where('age', '>', 100)->execute($this->db);

		$this->assertCount(0, $result);
		$this->assertNull($result->get('name'));
		$this->assertSame([], $result->as_array());
	}
}

/**
 * Result class with constructor parameters, used by the tests above
 */
class Database_DriverTestCase_Row
{
	public $name;
	public $a;
	public $b;

	public function __construct($a = NULL, $b = NULL)
	{
		$this->a = $a;
		$this->b = $b;
	}
}
