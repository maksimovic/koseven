<?php
/**
 * Tests Database_PDO against an in-memory SQLite database
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Database_Driver_SQLiteTest extends Database_DriverTestCase
{
	protected function _config()
	{
		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('The pdo_sqlite extension is not available.');
		}

		// No charset: Database_PDO sends SET NAMES, which SQLite does not support
		return [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
				'options'    => [PDO::ATTR_STRINGIFY_FETCHES => TRUE],
			],
			'table_prefix' => '',
			'identifier'   => '"',
			'caching'      => FALSE,
		];
	}

	protected function _create_people()
	{
		return 'CREATE TABLE people (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, age INTEGER)';
	}

	/**
	 * Provides the methods Database_PDO cannot implement for every database
	 *
	 * @return  array
	 */
	public function provider_unsupported_methods()
	{
		return [
			['list_tables', []],
			['list_columns', ['people']],
		];
	}

	/**
	 * @dataProvider provider_unsupported_methods
	 */
	public function test_unsupported_methods($method, $args)
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Database method '.$method.' is not supported by Kohana_Database_PDO');

		$this->db->$method(...$args);
	}
}
