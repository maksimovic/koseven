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
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Database_Driver_PDOMySQLTest extends Database_Driver_MySQLTestCase
{
	protected $_type = 'PDO';
}
