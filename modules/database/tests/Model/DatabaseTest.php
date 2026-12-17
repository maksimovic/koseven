<?php
/**
 * Tests how database models find their database.
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Model_DatabaseTest extends Unittest_TestCase
{
	/**
	 * @var  Database  never connected
	 */
	protected $db;

	public function setUp(): void
	{
		parent::setUp();

		$this->db = Database::instance('unittest_model', ['type' => 'PDO', 'connection' => ['dsn' => 'sqlite::memory:']]);
	}

	public function tearDown(): void
	{
		unset(Database::$instances['unittest_model']);

		parent::tearDown();
	}

	/**
	 * @test
	 */
	public function test_factory_passes_the_database()
	{
		$model = Model_Database::factory('UnittestDatabase', $this->db);

		$this->assertInstanceOf('Model_UnittestDatabase', $model);
		$this->assertSame($this->db, $model->db());
	}

	/**
	 * @test
	 */
	public function test_database_by_name()
	{
		$this->assertSame($this->db, (new Model_UnittestDatabase('unittest_model'))->db());
	}

	/**
	 * @test
	 */
	public function test_database_the_model_names()
	{
		$this->assertSame($this->db, (new Model_UnittestDatabase_Named)->db());
	}

	/**
	 * @test
	 */
	public function test_default_database()
	{
		$this->setEnvironment(['Database::$default' => 'unittest_model']);

		$this->assertSame($this->db, (new Model_UnittestDatabase)->db());
	}
}

/**
 * A database model that shows its database
 */
class Model_UnittestDatabase extends Model_Database
{
	public function db()
	{
		return $this->_db;
	}
}

/**
 * A database model that names its database
 */
class Model_UnittestDatabase_Named extends Model_UnittestDatabase
{
	protected $_db = 'unittest_model';
}
