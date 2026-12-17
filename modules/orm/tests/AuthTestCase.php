<?php
/**
 * Base for tests of the auth drivers and models, against the tables of
 * auth-schema-mysql.sql in an SQLite database in memory.
 *
 * Logging in and out sets cookies, which PHP refuses once output has
 * started, so the concrete tests run in separate processes.
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class AuthTestCase extends Unittest_TestCase
{
	/**
	 * Columns of the auth tables, keyed by model object name. Database_PDO
	 * cannot list the columns of a table, so ORM reads them from its cache.
	 *
	 * @var  array
	 */
	protected static $_columns = [
		'user' => [
			'id'         => ['type' => 'int'],
			'email'      => ['type' => 'string'],
			'username'   => ['type' => 'string'],
			'password'   => ['type' => 'string'],
			'logins'     => ['type' => 'int'],
			'last_login' => ['type' => 'int'],
		],
		'role' => [
			'id'          => ['type' => 'int'],
			'name'        => ['type' => 'string'],
			'description' => ['type' => 'string'],
		],
		'user_token' => [
			'id'         => ['type' => 'int'],
			'user_id'    => ['type' => 'int'],
			'user_agent' => ['type' => 'string'],
			'token'      => ['type' => 'string'],
			'created'    => ['type' => 'int'],
			'expires'    => ['type' => 'int'],
		],
	];

	/**
	 * @var  Database
	 */
	protected $db;

	/**
	 * @var  Auth
	 */
	protected $auth;

	/**
	 * Returns the auth configuration to test
	 *
	 * @return  array
	 */
	protected function _auth_config()
	{
		return [
			'driver'       => 'ORM',
			'hash_method'  => 'sha256',
			'hash_key'     => 'unittest hash key',
			'lifetime'     => 1209600,
			'session_type' => 'cookie',
			'session_key'  => 'auth_user',
			'cost'         => 10,
		];
	}

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('The pdo_sqlite extension is not available.');
		}

		$this->db = Database::instance('unittest_auth', [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
				'options'    => [PDO::ATTR_STRINGIFY_FETCHES => TRUE],
			],
			'table_prefix' => '',
			'identifier'   => '"',
		]);

		$environment = [
			'Database::$default'  => 'unittest_auth',
			'Cookie::$salt'       => 'unittest salt',
			'Request::$user_agent' => 'Unittest Agent',
		];

		foreach ($this->_auth_config() as $key => $value)
		{
			$environment['auth.'.$key] = $value;
		}

		$this->setEnvironment($environment);

		$cache = new ReflectionProperty('Kohana_ORM', '_column_cache');
		PHP_VERSION_ID < 80100 AND $cache->setAccessible(TRUE);
		$cache->setValue(NULL, static::$_columns + $cache->getValue());

		foreach ([
			"CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE, username TEXT NOT NULL DEFAULT '' UNIQUE, password TEXT NOT NULL, logins INTEGER NOT NULL DEFAULT 0, last_login INTEGER)",
			'CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, description TEXT NOT NULL)',
			'CREATE TABLE roles_users (user_id INTEGER NOT NULL, role_id INTEGER NOT NULL, PRIMARY KEY (user_id, role_id))',
			'CREATE TABLE user_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, user_agent TEXT NOT NULL, token TEXT NOT NULL UNIQUE, created INTEGER NOT NULL, expires INTEGER NOT NULL)',
			"INSERT INTO roles (name, description) VALUES ('login', 'Login privileges'), ('admin', 'Administrative user')",
		] as $sql)
		{
			$this->db->query(NULL, $sql);
		}

		$this->auth = Auth::instance();

		$password = $this->auth->hash('password');

		foreach (['alice', 'bob', 'carol'] as $username)
		{
			DB::insert('users', ['email', 'username', 'password'])
				->values([$username.'@example.com', $username, $password])
				->execute($this->db);
		}

		// alice may log in and administer, bob may log in, carol may not log in
		DB::insert('roles_users', ['user_id', 'role_id'])
			->values([1, 1])
			->values([1, 2])
			->values([2, 1])
			->execute($this->db);
	}

	/**
	 * Returns the stored user with this username
	 *
	 * @param   string  $username
	 * @return  Model_User
	 */
	protected function _user($username)
	{
		return ORM::factory('User', ['username' => $username]);
	}

	/**
	 * Returns the stored autologin tokens, ordered by id
	 *
	 * @return  array
	 */
	protected function _tokens()
	{
		return DB::select()->from('user_tokens')->order_by('id')->execute($this->db)->as_array();
	}

	/**
	 * Stores an autologin token for a user and sends it as the autologin
	 * cookie of the request
	 *
	 * @param   string   $username
	 * @param   string   $user_agent  hash of the user agent the token is for
	 * @param   integer  $expires     timestamp
	 * @return  Model_User_Token
	 */
	protected function _remembered($username, $user_agent, $expires = NULL)
	{
		$token = ORM::factory('User_Token')
			->values([
				'user_id'    => $this->_user($username)->pk(),
				'user_agent' => $user_agent,
				'expires'    => $expires ?? time() + 3600,
			])
			->create();

		$_COOKIE['authautologin'] = Cookie::salt('authautologin', $token->token).'~'.$token->token;

		return $token;
	}
}
