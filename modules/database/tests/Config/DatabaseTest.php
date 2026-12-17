<?php
/**
 * Tests reading and writing config groups in a database, an SQLite
 * database in memory.
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Config_DatabaseTest extends Unittest_TestCase
{
	/**
	 * @var  Database
	 */
	protected $db;

	/**
	 * @var  array  where the reader and writer find the config
	 */
	protected $_config = ['instance' => 'unittest_config', 'table_name' => 'unittest_config'];

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('The pdo_sqlite extension is not available.');
		}

		$this->db = Database::instance('unittest_config', [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
			],
			'table_prefix' => '',
			'identifier'   => '"',
		]);

		$this->db->query(NULL, 'CREATE TABLE unittest_config (group_name TEXT, config_key TEXT, config_value TEXT, PRIMARY KEY (group_name, config_key))');

		DB::insert('unittest_config', ['group_name', 'config_key', 'config_value'])
			->values(['site', 'name', serialize('Koseven')], ['site', 'pages', serialize(10)])
			->execute($this->db);
	}

	public function tearDown(): void
	{
		$this->db->disconnect();

		parent::tearDown();
	}

	/**
	 * @test
	 */
	public function test_reader_loads_groups()
	{
		$reader = new Config_Database_Reader($this->_config);

		$this->assertSame(['name' => 'Koseven', 'pages' => 10], $reader->load('site'));
		$this->assertFalse($reader->load('missing'));
	}

	/**
	 * The database config cannot come from the database it configures
	 *
	 * @test
	 */
	public function test_reader_skips_the_database_group()
	{
		DB::insert('unittest_config', ['group_name', 'config_key', 'config_value'])
			->values(['database', 'default', serialize([])])
			->execute($this->db);

		$this->assertFalse((new Config_Database_Reader($this->_config))->load('database'));
	}

	/**
	 * @test
	 */
	public function test_reader_defaults()
	{
		$this->setEnvironment(['Database::$default' => 'unittest_config']);

		$reader = new Config_Database_Reader;

		$this->assertSame('unittest_config', $this->readAttribute($reader, '_db_instance'));
		$this->assertSame('config', $this->readAttribute($reader, '_table_name'));
	}

	/**
	 * Keys the writer loaded are updated, others inserted, and a key that
	 * exists without being loaded is updated once the insert fails
	 *
	 * @test
	 */
	public function test_writer()
	{
		$writer = new Config_Database_Writer($this->_config);

		$this->assertSame(['name' => 'Koseven', 'pages' => 10], $writer->load('site'));
		$this->assertFalse($writer->load('missing'));

		$this->assertTrue($writer->write('site', 'name', 'Kohana'));
		$this->assertTrue($writer->write('site', 'theme', ['dark']));
		$this->assertTrue((new Config_Database_Writer($this->_config))->write('site', 'pages', 20));

		$config = (new Config_Database_Reader($this->_config))->load('site');
		ksort($config);

		$this->assertSame(['name' => 'Kohana', 'pages' => 20, 'theme' => ['dark']], $config);
	}
}
