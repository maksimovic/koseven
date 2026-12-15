<?php
/**
 * Tests Kohana_ORM against MySQL through Database_PDO
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @group      kohana.database.mysql
 * @category   Test
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_ORMDatabase_PDOMySQLTest extends ORMDatabase_MySQLTestCase
{
	protected $_type = 'PDO';
}
