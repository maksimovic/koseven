<?php
/**
 * Tests the SQL the query builders, expressions and quoting compile to.
 * Compiling needs a connection only to quote values, so an SQLite
 * database in memory stands in for one.
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Database_Query_BuilderTest extends Unittest_TestCase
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

		$this->db = Database::instance('unittest_builder', $this->_config());
	}

	public function tearDown(): void
	{
		foreach (['unittest_builder', 'unittest_builder_prefixed', 'unittest_builder_backticks'] as $name)
		{
			if (isset(Database::$instances[$name]))
			{
				Database::$instances[$name]->disconnect();
				unset(Database::$instances[$name]);
			}
		}

		parent::tearDown();
	}

	/**
	 * Returns the config of an SQLite database in memory
	 *
	 * @param   array  $config  settings to change
	 * @return  array
	 */
	protected function _config(array $config = [])
	{
		return $config + [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
				'options'    => [PDO::ATTR_STRINGIFY_FETCHES => TRUE],
			],
			'table_prefix' => '',
			'identifier'   => '"',
		];
	}

	/**
	 * @test
	 */
	public function test_select_with_having_groups()
	{
		$query = DB::select('name', [DB::expr('COUNT(*)'), 'total'])
			->from('people')
			->group_by('name')
			->having_open()
				->having('total', '>', 1)
				->or_having('name', '=', 'bob')
			->having_close();

		$this->assertSame(
			'SELECT "name", COUNT(*) AS "total" FROM "people" GROUP BY "name" HAVING ("total" > 1 OR "name" = \'bob\')',
			$query->compile($this->db)
		);
	}

	/**
	 * A table name is a query of the whole table, and only the second
	 * union here drops duplicates
	 *
	 * @test
	 */
	public function test_select_with_unions()
	{
		$query = DB::select('name')
			->from('people')
			->union('admins')
			->union(DB::select('name')->from('guests'), FALSE);

		$this->assertSame(
			'(SELECT "name" FROM "people") UNION ALL (SELECT * FROM "admins") UNION (SELECT "name" FROM "guests")',
			$query->compile($this->db)
		);
	}

	/**
	 * @test
	 */
	public function test_select_union_needs_a_table_or_select()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('first parameter must be a string or an instance of Database_Query_Builder_Select');

		DB::select()->from('people')->union(DB::delete('people'));
	}

	/**
	 * @test
	 */
	public function test_select_reset()
	{
		$query = DB::select('name')
			->distinct(TRUE)
			->from('people')
			->join('posts')->on('posts.person_id', '=', 'people.id')
			->where('age', '>', 18)
			->group_by('name')
			->having('name', '!=', 'bob')
			->order_by('name')
			->union('admins')
			->limit(10)
			->offset(20)
			->param(':unused', 1);

		$query->compile($this->db);

		$this->assertSame('SELECT * FROM "people"', $query->reset()->from('people')->compile($this->db));
	}

	/**
	 * Columns given with an alias are compiled as the column in conditions,
	 * and as the alias in GROUP BY and ORDER BY
	 *
	 * @test
	 */
	public function test_columns_with_aliases_and_null_values()
	{
		$query = DB::select('name')
			->from('people')
			->where(['people.age', 'years'], '>', 18)
			->where('email', '=', NULL)
			->group_by(['people.name', 'person'])
			->order_by(['people.age', 'years'], 'DESC');

		$this->assertSame(
			'SELECT "name" FROM "people" WHERE "people"."age" > 18 AND "email" IS NULL GROUP BY "person" ORDER BY "years" DESC',
			$query->compile($this->db)
		);
	}

	/**
	 * @test
	 */
	public function test_where_groups_close()
	{
		$query = DB::select()
			->from('people')
			->where_open()
				->where('age', '>', 18)
				->or_where('name', '=', 'bob')
			->where_close()
			->where_open()
				->where('age', '<', 65)
			->where_close_empty();

		$this->assertSame(
			'SELECT * FROM "people" WHERE ("age" > 18 OR "name" = \'bob\') AND ("age" < 65)',
			$query->compile($this->db)
		);
	}

	/**
	 * @test
	 */
	public function test_select_array()
	{
		$this->assertSame(
			'SELECT "name", "age" FROM "people"',
			DB::select_array(['name', 'age'])->from('people')->compile($this->db)
		);
	}

	/**
	 * @test
	 */
	public function test_delete()
	{
		$query = DB::delete('people')
			->table('persons')
			->where('age', '<', 18)
			->order_by('age')
			->limit(10);

		$this->assertSame('DELETE FROM "persons" WHERE "age" < 18 ORDER BY "age" LIMIT 10', $query->compile($this->db));
		$this->assertSame('DELETE FROM "people"', $query->reset()->table('people')->compile($this->db));
	}

	/**
	 * @test
	 */
	public function test_update()
	{
		$query = DB::update('people')
			->table('persons')
			->set(['name' => 'bob'])
			->value('age', 30)
			->where('id', '=', 1)
			->order_by('id')
			->limit(1);

		$this->assertSame(
			'UPDATE "persons" SET "name" = \'bob\', "age" = 30 WHERE "id" = 1 ORDER BY "id" LIMIT 1',
			$query->compile($this->db)
		);
		$this->assertSame('UPDATE "people" SET "age" = 31', $query->reset()->table('people')->value('age', 31)->compile($this->db));
	}

	/**
	 * The SELECT of an INSERT is quoted for the database the INSERT is
	 * compiled for, not for the default one
	 *
	 * @test
	 */
	public function test_insert_from_select()
	{
		Database::instance('unittest_builder_backticks', $this->_config(['identifier' => '`']));
		$this->setEnvironment(['Database::$default' => 'unittest_builder_backticks']);

		$query = DB::insert('people', ['name', 'age'])
			->select(DB::select('name', 'age')->from('archive'));

		$this->assertSame(
			'INSERT INTO "people" ("name", "age") SELECT "name", "age" FROM "archive"',
			$query->compile($this->db)
		);
	}

	/**
	 * @test
	 */
	public function test_insert_reset()
	{
		$query = DB::insert('people', ['name'])->values(['alice']);

		$query->reset()->table('people')->columns(['age'])->values([30]);

		$this->assertSame('INSERT INTO "people" ("age") VALUES (30)', $query->compile($this->db));
	}

	/**
	 * Provides calls an INSERT rejects
	 *
	 * @return  array
	 */
	public function provider_invalid_insert()
	{
		return [
			[
				function () { DB::insert(['people', 'p']); },
				'INSERT INTO syntax does not allow table aliasing',
			],
			[
				function () { DB::insert('people')->select(DB::select()->from('archive'))->values(['bob']); },
				'INSERT INTO ... SELECT statements cannot be combined with INSERT INTO ... VALUES',
			],
			[
				function () { DB::insert('people')->select(DB::delete('archive')); },
				'Only SELECT queries can be combined with INSERT queries',
			],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_invalid_insert
	 */
	public function test_invalid_insert($call, $message)
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage($message);

		$call();
	}

	/**
	 * @test
	 */
	public function test_join_using()
	{
		$this->assertSame(
			'SELECT * FROM "people" LEFT JOIN "posts" USING ("person_id", "site_id")',
			DB::select()->from('people')->join('posts', 'LEFT')->using('person_id', 'site_id')->compile($this->db)
		);
	}

	/**
	 * Provides joins that combine ON and USING
	 *
	 * @return  array
	 */
	public function provider_join_on_and_using()
	{
		return [
			[function ($join) { $join->on('a.id', '=', 'b.id')->using('id'); }],
			[function ($join) { $join->using('id')->on('a.id', '=', 'b.id'); }],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_join_on_and_using
	 */
	public function test_join_rejects_on_with_using($call)
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('JOIN ... ON ... cannot be combined with JOIN ... USING ...');

		$call(new Database_Query_Builder_Join('posts'));
	}

	/**
	 * @test
	 */
	public function test_join_reset()
	{
		$join = (new Database_Query_Builder_Join('posts'))->using('person_id');

		$join->reset();

		// ON is accepted again once USING is reset
		$this->assertSame($join, $join->on('posts.id', '=', 'people.post_id'));
	}

	/**
	 * Without a database, queries are compiled for the default one
	 *
	 * @test
	 */
	public function test_compile_for_the_default_database()
	{
		$this->setEnvironment(['Database::$default' => 'unittest_builder']);

		$this->assertSame('SELECT * FROM "people"', DB::select()->from('people')->compile());
		$this->assertSame('SELECT * FROM "people"', (string) DB::select()->from('people'));
		$this->assertSame('INSERT INTO "people" ("age") VALUES (1)', DB::insert('people', ['age'])->values([1])->compile());
		$this->assertSame('UPDATE "people" SET "age" = 1', DB::update('people')->value('age', 1)->compile());
		$this->assertSame('DELETE FROM "people"', DB::delete('people')->compile());
		$this->assertSame('JOIN "posts" USING ("id")', (new Database_Query_Builder_Join('posts'))->using('id')->compile());
		$this->assertSame('SELECT 1', DB::query(Database::SELECT, 'SELECT :one')->param(':one', 1)->compile());
		$this->assertSame('NOW()', DB::expr('NOW()')->compile());
		$this->assertSame('1', DB::query(Database::SELECT, 'SELECT 1 AS one')->execute()->get('one'));
	}

	/**
	 * A query that cannot be compiled turns into the text of the exception
	 *
	 * @test
	 */
	public function test_query_as_string_without_a_database()
	{
		$this->setEnvironment(['Database::$default' => 'unittest_builder_missing']);

		$this->assertStringContainsString(
			'Database type not defined in unittest_builder_missing configuration',
			(string) DB::select()->from('people')
		);
	}

	/**
	 * @test
	 */
	public function test_query_parameters()
	{
		$first = 1;

		$query = DB::query(Database::UPDATE, 'UPDATE people SET age = :first WHERE id = :second')
			->bind(':first', $first)
			->parameters([':second' => 2]);

		$first = 3;

		$this->assertSame(Database::UPDATE, $query->type());
		$this->assertSame('UPDATE people SET age = 3 WHERE id = 2', $query->compile($this->db));
	}

	/**
	 * @test
	 */
	public function test_cached_defaults_to_the_cache_lifetime()
	{
		$query = DB::select()->from('people')->cached();

		$this->assertSame(Kohana::$cache_life, $this->readAttribute($query, '_lifetime'));
	}

	/**
	 * @test
	 */
	public function test_expression_parameters()
	{
		$min = 10;

		$expression = DB::expr('age BETWEEN :min AND :max AND name = :name', [':name' => 'bob'])
			->bind(':min', $min)
			->param(':max', 65)
			->parameters([':name' => 'alice']);

		$min = 18;

		$this->assertSame('age BETWEEN 18 AND 65 AND name = \'alice\'', $expression->compile($this->db));
		$this->assertSame('age BETWEEN :min AND :max AND name = :name', (string) $expression);
	}

	/**
	 * Provides values and how quote_identifier() quotes them
	 *
	 * @return  array
	 */
	public function provider_quote_identifier()
	{
		return [
			['name', '"name"'],
			['people.name', '"people"."name"'],
			[['name', 'person'], '"name" AS "person"'],
			['we"ird', '"we""ird"'],
			[[DB::expr('COUNT(*)'), 'total'], 'COUNT(*) AS "total"'],
			[DB::select('id')->from('people'), '(SELECT "id" FROM "people")'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_quote_identifier
	 */
	public function test_quote_identifier($value, $expected)
	{
		$this->assertSame($expected, $this->db->quote_identifier($value));
	}

	/**
	 * Provides tables and how quote_table() quotes them, with and without
	 * a table prefix
	 *
	 * @return  array
	 */
	public function provider_quote_table()
	{
		return [
			['main.people', '', '"main"."people"'],
			['main.people', 'kp_', '"main"."kp_people"'],
			[['people', 'p'], 'kp_', '"kp_people" AS "kp_p"'],
			[[DB::select()->from('people'), 'p'], '', '(SELECT * FROM "people") AS "p"'],
			[DB::expr('people'), '', 'people'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_quote_table
	 */
	public function test_quote_table($table, $prefix, $expected)
	{
		$db = Database::instance('unittest_builder_prefixed', $this->_config(['table_prefix' => $prefix]));

		$this->assertSame($expected, $db->quote_table($table));
	}

	/**
	 * @test
	 */
	public function test_quote_column_and_value()
	{
		$this->assertSame('*', $this->db->quote_column('*'));
		$this->assertSame('(SELECT "id" FROM "people")', $this->db->quote_column(DB::select('id')->from('people')));
		$this->assertSame("'text'", $this->db->quote(new Kohana_Database_Query_BuilderTest_Stringable));
	}

	/**
	 * @test
	 */
	public function test_unknown_datatype()
	{
		$this->assertSame([], $this->db->datatype('no such type'));
	}
}

/**
 * An object that turns into text
 */
class Kohana_Database_Query_BuilderTest_Stringable
{
	public function __toString()
	{
		return 'text';
	}
}
