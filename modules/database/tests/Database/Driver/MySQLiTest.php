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
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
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

	/**
	 * MySQLi results build rows from the class of an object
	 */
	public function test_as_object_of_an_objects_class()
	{
		$row = DB::select('name')
			->from('people')
			->where('name', '=', 'bob')
			->as_object(new Database_DriverTestCase_Row)
			->execute($this->db)
			->current();

		$this->assertInstanceOf('Database_DriverTestCase_Row', $row);
		$this->assertSame('bob', $row->name);
	}

	public function test_list_columns_of_each_kind()
	{
		$this->db->query(NULL, 'DROP TABLE IF EXISTS unittest_kinds');
		$this->db->query(NULL, "CREATE TABLE unittest_kinds (flag TINYINT(1), price DECIMAL(10,2), hash BINARY(16), code VARCHAR(20), notes TEXT, size ENUM('small','large'), tags SET('new','sale')) DEFAULT CHARSET=utf8mb4");

		try
		{
			$columns = $this->db->list_columns('unittest_kinds');

			$this->assertSame('1', $columns['flag']['display']);
			$this->assertSame(['10', '2'], [$columns['price']['numeric_precision'], $columns['price']['numeric_scale']]);
			$this->assertSame('16', $columns['hash']['character_maximum_length']);
			$this->assertSame('20', $columns['code']['character_maximum_length']);
			$this->assertStringStartsWith('utf8mb4', $columns['code']['collation_name']);
			$this->assertStringStartsWith('utf8mb4', $columns['notes']['collation_name']);
			$this->assertSame(['small', 'large'], $columns['size']['options']);
			$this->assertSame(['new', 'sale'], $columns['tags']['options']);

			$this->assertSame(['price'], array_keys($this->db->list_columns('unittest_kinds', 'pri%')));
		}
		finally
		{
			$this->db->query(NULL, 'DROP TABLE unittest_kinds');
		}
	}

	/**
	 * Types MySQL does not name come from the SQL standard
	 */
	public function test_standard_datatype()
	{
		$this->assertSame(['type' => 'string'], $this->db->datatype('interval'));
	}

	public function test_connection_variables()
	{
		$config = $this->_config();
		$config['connection']['variables'] = ['sql_mode' => 'ANSI_QUOTES'];

		$db = new Database_MySQLi('unittest_mysqli_variables', $config);

		try
		{
			$this->assertSame('ANSI_QUOTES', $db->query(Database::SELECT, 'SELECT @@SESSION.sql_mode AS mode')->get('mode'));
		}
		finally
		{
			$db->disconnect();
		}
	}

	public function test_ssl_connection()
	{
		// Servers without certificates, such as the mysql:5.6 image, report this
		if ($this->db->query(Database::SELECT, "SHOW VARIABLES LIKE 'have_ssl'")->get('Value') === 'DISABLED')
		{
			$this->markTestSkipped('The MySQL server has no SSL certificates.');
		}

		$config = $this->_config();
		$config['connection']['ssl'] = [];

		$db = new Database_MySQLi('unittest_mysqli_ssl', $config);

		try
		{
			$this->assertNotEmpty($db->query(Database::SELECT, "SHOW SESSION STATUS LIKE 'Ssl_cipher'")->get('Value'));
		}
		finally
		{
			$db->disconnect();
		}
	}

	public function test_failed_connection()
	{
		$config = $this->_config();
		$config['connection']['password'] .= 'wrong';

		$this->expectException(Database_Exception::class);
		$this->expectExceptionMessage('Access denied');

		(new Database_MySQLi('unittest_mysqli_denied', $config))->connect();
	}

	public function provider_failed_connection_with_reporting_off()
	{
		return [
			'plain' => [NULL],
			'ssl'   => [[]],
		];
	}

	/**
	 * @dataProvider provider_failed_connection_with_reporting_off
	 */
	public function test_failed_connection_with_reporting_off($ssl)
	{
		$config = $this->_config();
		$config['connection']['hostname'] = '127.0.0.1';
		$config['connection']['port'] = 1;
		$config['connection']['ssl'] = $ssl;

		$db = new Database_MySQLi('unittest_mysqli_refused', $config);

		$mode = (new mysqli_driver)->report_mode;
		$level = error_reporting();

		mysqli_report(MYSQLI_REPORT_OFF);
		error_reporting($level & ~E_WARNING);

		try
		{
			$db->connect();
			$this->fail('connect() returned without a connection');
		}
		catch (Database_Exception $e)
		{
			$this->assertSame(2002, $e->getCode());
		}
		finally
		{
			error_reporting($level);
			mysqli_report($mode);
		}

		$this->assertTrue($db->disconnect());
	}

	public function test_set_charset_rejects_unknown_charsets()
	{
		$this->expectException(Database_Exception::class);

		$this->db->set_charset('no_such_charset');
	}

	public function test_begin_rejects_unknown_isolation_levels()
	{
		$this->expectException(Database_Exception::class);

		$this->db->begin('NO SUCH LEVEL');
	}

	/**
	 * An application that chose its own report mode gets mysqli's exceptions
	 */
	public function test_errors_in_another_report_mode()
	{
		$mode = (new mysqli_driver)->report_mode;

		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT | MYSQLI_REPORT_INDEX);

		try
		{
			$this->expectException(mysqli_sql_exception::class);

			$this->db->query(Database::SELECT, 'SELECT * FROM missing_table');
		}
		finally
		{
			mysqli_report($mode);
		}
	}
}
