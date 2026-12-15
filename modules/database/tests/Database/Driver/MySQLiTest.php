<?php
/**
 * Tests Database_MySQLi against MySQL
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @group      kohana.database.mysql
 * @category   Test
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Database_Driver_MySQLiTest extends Database_Driver_MySQLTestCase
{
	protected $_type = 'MySQLi';

	public function test_list_tables()
	{
		$this->assertContains('people', $this->db->list_tables());
		$this->assertSame(['people'], $this->db->list_tables('peop%'));
	}

	public function test_list_columns()
	{
		$columns = $this->db->list_columns('people');

		$this->assertSame(['id', 'name', 'age'], array_keys($columns));
		$this->assertSame('int', $columns['id']['type']);
		$this->assertSame('string', $columns['name']['type']);
		$this->assertSame('100', (string) $columns['name']['character_maximum_length']);
	}

	public function test_escape()
	{
		$this->assertSame("'o\\'neil'", $this->db->escape("o'neil"));
	}
}
