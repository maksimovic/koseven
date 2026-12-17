<?php
include_once(Kohana::find_file('tests', 'AuthTestCase'));

/**
 * Tests what the ORM and Bcrypt auth drivers have in common
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class Auth_DriverTestCase extends AuthTestCase
{
	/**
	 * Returns the hash a driver stores for the user agent of an autologin token
	 *
	 * @param   string  $user_agent
	 * @return  string
	 */
	abstract protected function _user_agent_hash($user_agent);

	/**
	 * @test
	 */
	public function test_login_by_username_or_email()
	{
		$this->assertFalse($this->auth->logged_in());

		$this->assertTrue($this->auth->login('alice', 'password'));
		$this->assertTrue($this->auth->logged_in());
		$this->assertSame('alice', $this->auth->get_user()->username);

		$alice = $this->_user('alice');
		$this->assertEquals(1, $alice->logins);
		$this->assertGreaterThanOrEqual(time() - 5, $alice->last_login);

		$this->assertTrue($this->auth->login('bob@example.com', 'password'));
		$this->assertSame('bob', $this->auth->get_user()->username);
	}

	/**
	 * @return  array
	 */
	public function provider_login_fails()
	{
		return [
			'wrong password' => ['alice', 'wrong'],
			'empty password' => ['alice', ''],
			'unknown user'   => ['nobody', 'password'],
			'no login role'  => ['carol', 'password'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_login_fails
	 */
	public function test_login_fails($username, $password)
	{
		$this->assertFalse($this->auth->login($username, $password));
		$this->assertFalse($this->auth->logged_in());
		$this->assertNull($this->auth->get_user());
		$this->assertSame([], $this->_tokens());
	}

	/**
	 * @test
	 */
	public function test_login_remembered_stores_a_token()
	{
		$this->assertTrue($this->auth->login('alice', 'password', TRUE));

		$tokens = $this->_tokens();
		$this->assertCount(1, $tokens);
		$this->assertEquals(1, $tokens[0]['user_id']);
		$this->assertSame($this->_user_agent_hash('Unittest Agent'), $tokens[0]['user_agent']);
		$this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $tokens[0]['token']);
		$this->assertEqualsWithDelta(time() + 1209600, $tokens[0]['expires'], 5);
	}

	/**
	 * @test
	 */
	public function test_auto_login_from_the_cookie()
	{
		$this->_remembered('bob', $this->_user_agent_hash('Unittest Agent'));

		$user = $this->auth->auto_login();

		$this->assertInstanceOf('Model_User', $user);
		$this->assertSame('bob', $user->username);
		$this->assertSame('bob', $this->auth->get_user()->username);
	}

	/**
	 * @test
	 */
	public function test_get_user_logs_in_from_the_cookie()
	{
		$this->_remembered('bob', $this->_user_agent_hash('Unittest Agent'));

		$this->assertSame('bob', $this->auth->get_user()->username);
	}

	/**
	 * @test
	 */
	public function test_auto_login_deletes_the_token_of_another_user_agent()
	{
		$this->_remembered('bob', $this->_user_agent_hash('Another Agent'));

		$this->assertFalse($this->auth->auto_login());
		$this->assertSame('fallback', $this->auth->get_user('fallback'));
		$this->assertSame([], $this->_tokens());
	}

	/**
	 * @test
	 */
	public function test_auto_login_needs_a_stored_token()
	{
		$this->assertFalse($this->auth->auto_login());

		$this->_remembered('bob', $this->_user_agent_hash('Unittest Agent'), time() - 60);

		$this->assertFalse($this->auth->auto_login());
		$this->assertSame([], $this->_tokens());
	}

	/**
	 * @test
	 */
	public function test_logout()
	{
		$this->auth->login('alice', 'password');

		$this->assertTrue($this->auth->logout());
		$this->assertFalse($this->auth->logged_in());
	}

	/**
	 * @test
	 */
	public function test_logout_destroys_the_session()
	{
		$this->auth->login('alice', 'password');

		$this->assertTrue($this->auth->logout(TRUE));
		$this->assertNull(Session::instance('cookie')->get('auth_user'));
	}

	/**
	 * @test
	 */
	public function test_logout_deletes_the_token_of_the_cookie()
	{
		$this->_remembered('alice', $this->_user_agent_hash('Elsewhere'));
		$this->_remembered('alice', $this->_user_agent_hash('Unittest Agent'));
		$this->auth->auto_login();

		$this->assertTrue($this->auth->logout());
		$this->assertArrayNotHasKey('authautologin', $_COOKIE);
		$this->assertCount(1, $this->_tokens());
	}

	/**
	 * @test
	 */
	public function test_logout_all_deletes_every_token_of_the_user()
	{
		$this->_remembered('bob', $this->_user_agent_hash('Elsewhere'));
		$this->_remembered('alice', $this->_user_agent_hash('Elsewhere'));
		$this->_remembered('alice', $this->_user_agent_hash('Unittest Agent'));
		$this->auth->auto_login();

		$this->assertTrue($this->auth->logout(FALSE, TRUE));
		$this->assertEquals([2], array_column($this->_tokens(), 'user_id'));
	}

	/**
	 * @test
	 */
	public function test_force_login()
	{
		$this->auth->force_login('carol');

		$this->assertSame('carol', $this->auth->get_user()->username);
		$this->assertNull(Session::instance('cookie')->get('auth_forced'));

		$this->auth->force_login($this->_user('bob'), TRUE);

		$this->assertSame('bob', $this->auth->get_user()->username);
		$this->assertTrue(Session::instance('cookie')->get('auth_forced'));

		$this->auth->logout();

		$this->assertNull(Session::instance('cookie')->get('auth_forced'));
	}

	/**
	 * @test
	 */
	public function test_password()
	{
		$stored = DB::select('password')->from('users')->where('username', '=', 'alice')->execute($this->db)->get('password');

		$this->assertSame($stored, $this->auth->password('alice'));
		$this->assertSame($stored, $this->auth->password($this->_user('alice')));
	}

	/**
	 * @test
	 */
	public function test_check_password()
	{
		$this->assertFalse($this->auth->check_password('password'));

		$this->auth->login('alice', 'password');

		$this->assertTrue($this->auth->check_password('password'));
		$this->assertFalse($this->auth->check_password('wrong'));
	}

	/**
	 * @return  array
	 */
	public function provider_logged_in_with_roles()
	{
		return [
			'role name'               => ['admin', TRUE, FALSE],
			'unknown role name'       => ['owner', FALSE, FALSE],
			'role names'              => [['login', 'admin'], TRUE, FALSE],
			'one unknown role name'   => [['login', 'owner'], FALSE, FALSE],
			'role names held by both' => [['login'], TRUE, TRUE],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_logged_in_with_roles
	 */
	public function test_logged_in_with_roles($role, $alice, $bob)
	{
		$this->assertFalse($this->auth->logged_in($role));

		$this->auth->force_login('alice');
		$this->assertSame($alice, $this->auth->logged_in($role));

		$this->auth->force_login('bob');
		$this->assertSame($bob, $this->auth->logged_in($role));
	}

	/**
	 * @test
	 */
	public function test_logged_in_with_a_role_object()
	{
		$admin = ORM::factory('Role', ['name' => 'admin']);

		$this->auth->force_login('alice');
		$this->assertTrue($this->auth->logged_in($admin));

		$this->auth->force_login('bob');
		$this->assertFalse($this->auth->logged_in($admin));
	}
}
