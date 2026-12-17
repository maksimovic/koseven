<?php
/**
 * Tests sessions stored in a database, an SQLite database in memory.
 *
 * Writing a session sets its cookie, which PHP refuses once output has
 * started, so each test runs in its own process.
 *
 * @package    Kohana/Database
 * @group      kohana
 * @group      kohana.database
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Kohana_Session_DatabaseTest extends Unittest_TestCase
{
	/**
	 * @var  Database
	 */
	protected $db;

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('The pdo_sqlite extension is not available.');
		}

		$this->db = Database::instance('unittest_session', [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
				'options'    => [PDO::ATTR_STRINGIFY_FETCHES => TRUE],
			],
			'table_prefix' => '',
			'identifier'   => '"',
		]);

		$this->db->query(NULL, 'CREATE TABLE unittest_sessions (id TEXT PRIMARY KEY, active INTEGER, data TEXT)');

		Cookie::$salt = 'unittest salt';
	}

	/**
	 * Returns a session stored in the unittest_sessions table
	 *
	 * @param   string  $id      session id
	 * @param   array   $config  settings to change
	 * @return  Session_Database
	 */
	protected function _session($id = NULL, array $config = [])
	{
		return new Session_Database($config + [
			'group'   => 'unittest_session',
			'table'   => 'unittest_sessions',
			'columns' => [
				'session_id'  => 'id',
				'last_active' => 'active',
				'contents'    => 'data',
			],
			// Garbage collection runs when mt_rand(0, gc) returns gc
			'gc'      => PHP_INT_MAX,
		], $id);
	}

	/**
	 * Returns the ids of the stored sessions
	 *
	 * @return  array
	 */
	protected function _stored_ids()
	{
		return DB::select('id')->from('unittest_sessions')->order_by('id')->execute($this->db)->as_array(NULL, 'id');
	}

	/**
	 * @test
	 */
	public function test_write_and_read()
	{
		$session = $this->_session();
		$id = $session->id();

		$this->assertStringNotContainsString('.', $id);

		$session->set('user', 'alice');

		$this->assertTrue($session->write());
		$this->assertSame([$id], $this->_stored_ids());
		$this->assertSame('alice', $this->_session($id)->get('user'));
	}

	/**
	 * Without an id the session reads its cookie
	 *
	 * @test
	 */
	public function test_read_from_the_cookie()
	{
		$session = $this->_session();
		$session->set('user', 'alice');
		$session->write();

		$_COOKIE['session'] = Cookie::salt('session', $session->id()).'~'.$session->id();

		$this->assertSame('alice', $this->_session()->get('user'));
	}

	/**
	 * @test
	 */
	public function test_unknown_id_starts_a_new_session()
	{
		$session = $this->_session('unknown');

		$this->assertNotSame('unknown', $session->id());
		$this->assertSame([], $session->as_array());
	}

	/**
	 * Writing again updates the row, under the new id once regenerated
	 *
	 * @test
	 */
	public function test_update_and_regenerate()
	{
		$session = $this->_session();
		$session->set('count', 1);
		$session->write();

		$first = $session->id();

		$session->set('count', 2);
		$session->write();

		$this->assertSame(2, $this->_session($first)->get('count'));

		$second = $session->regenerate();
		$session->write();

		$this->assertNotSame($first, $second);
		$this->assertSame([$second], $this->_stored_ids());
		$this->assertSame(2, $this->_session($second)->get('count'));
	}

	/**
	 * @test
	 */
	public function test_destroy()
	{
		$this->assertTrue($this->_session()->destroy());

		$session = $this->_session();
		$session->set('user', 'alice');
		$session->write();

		$this->assertTrue($session->destroy());
		$this->assertSame([], $this->_stored_ids());
	}

	/**
	 * @test
	 */
	public function test_destroy_fails_when_the_row_cannot_be_deleted()
	{
		$session = $this->_session();
		$session->write();

		$this->db->query(NULL, 'DROP TABLE unittest_sessions');

		$this->assertFalse($session->destroy());
	}

	/**
	 * @test
	 */
	public function test_restart()
	{
		$session = $this->_session();
		$session->set('user', 'alice');
		$session->write();

		$id = $session->id();

		$this->assertTrue($session->restart());
		$this->assertNotSame($id, $session->id());
		$this->assertSame([], $session->as_array());
		$this->assertSame([], $this->_stored_ids());
	}

	/**
	 * Provides session lifetimes, and the age of the sessions garbage
	 * collection keeps and deletes
	 *
	 * @return  array
	 */
	public function provider_garbage_collection()
	{
		return [
			// Without a lifetime, sessions expire after a month
			[0, Date::MONTH - 60, Date::MONTH + 60],
			[3600, 3000, 4000],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_garbage_collection
	 */
	public function test_garbage_collection($lifetime, $kept_age, $deleted_age)
	{
		DB::insert('unittest_sessions', ['id', 'active', 'data'])
			->values(['kept', time() - $kept_age, ''], ['deleted', time() - $deleted_age, ''])
			->execute($this->db);

		// mt_rand(0, 0) always returns 0
		$this->_session(NULL, ['gc' => 0, 'lifetime' => $lifetime]);

		$this->assertSame(['kept'], $this->_stored_ids());
	}

	/**
	 * Without a group the session uses the default database
	 *
	 * @test
	 */
	public function test_default_database()
	{
		Database::$default = 'unittest_session';

		$session = new Session_Database(['table' => 'unittest_sessions', 'columns' => [
			'session_id'  => 'id',
			'last_active' => 'active',
			'contents'    => 'data',
		]]);

		$this->assertSame($this->db, $this->readAttribute($session, '_db'));
	}
}
