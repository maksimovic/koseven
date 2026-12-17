<?php
/**
 * Tests a MySQL driver against the server named by the KOSEVEN_TEST_MYSQL_*
 * environment variables. Skipped when KOSEVEN_TEST_MYSQL_HOST is not set,
 * and failing when it is set but the server cannot be reached.
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @group      kohana.database.mysql
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class Database_Driver_MySQLTestCase extends Database_DriverTestCase
{
	/**
	 * @var  string  driver to test, PDO or MySQLi
	 */
	protected $_type;

	protected function _config()
	{
		$config = Unittest_Helpers::mysql_config($this->_type);

		if ($config === NULL)
		{
			$this->markTestSkipped('Set KOSEVEN_TEST_MYSQL_HOST to test against MySQL.');
		}

		return $config;
	}

	protected function _create_people()
	{
		return 'CREATE TABLE people (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100), age INT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
	}

	/**
	 * SQLite has no parentheses around the queries of a UNION
	 */
	public function test_union()
	{
		$names = DB::select('name')
			->from('people')
			->where('name', '=', 'alice')
			->union(DB::select('name')->from('people')->where('age', '<', 31))
			->execute($this->db)
			->as_array(NULL, 'name');

		sort($names);

		$this->assertSame(['alice', 'alice', 'bob'], $names);
	}

	public function test_set_charset()
	{
		$this->db->set_charset('utf8mb4');

		$this->assertSame('utf8mb4', $this->db->query(Database::SELECT, 'SELECT @@character_set_client AS charset')->get('charset'));
	}
}
