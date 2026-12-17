<?php
/**
 * Tests Kohana_ORM against MySQL through Database_MySQLi
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @group      kohana.database.mysql
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ORMDatabase_MySQLiTest extends ORMDatabase_MySQLTestCase
{
	protected $_type = 'MySQLi';

	/**
	 * A model without declared columns reads them from the database once,
	 * which only Database_MySQLi supports
	 *
	 * @test
	 */
	public function test_columns_are_read_from_the_database()
	{
		$tag = ORM::factory('ORMTest_Listed_Tag', 1);

		$this->assertSame(['id', 'name'], array_keys($tag->table_columns()));
		$this->assertSame('php', $tag->name);
		$this->assertSame('int', $tag->table_column_type('id'));
		$this->assertSame(array_keys($tag->table_columns()), array_keys($tag->reload_columns(TRUE)->table_columns()));
	}
}

/**
 * Tags whose columns come from the database
 */
class Model_ORMTest_Listed_Tag extends ORM_SQLite_Example
{
	protected $_table_name = 'ormtest_tags';
}
