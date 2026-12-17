<?php
/**
 * Tests Database_PDO against MySQL
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @group      kohana.database.mysql
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Database_Driver_PDOMySQLTest extends Database_Driver_MySQLTestCase
{
	protected $_type = 'PDO';

	/**
	 * Only SQLite connections use the driver's own class on PHP 8.4
	 */
	public function test_connection_is_plain_pdo()
	{
		$this->assertSame('PDO', get_class(self::readAttribute($this->db, '_connection')));
	}
}
