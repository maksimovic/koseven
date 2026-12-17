<?php
include_once(Kohana::find_file('tests/Auth', 'DriverTestCase'));

/**
 * Tests the Bcrypt auth driver
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Kohana_Auth_BcryptTest extends Auth_DriverTestCase
{
	protected function _auth_config()
	{
		return ['driver' => 'Bcrypt'] + parent::_auth_config();
	}

	protected function _user_agent_hash($user_agent)
	{
		return hash('sha256', $user_agent);
	}

	/**
	 * @test
	 */
	public function test_hash_is_a_bcrypt_hash_of_the_configured_cost()
	{
		$this->assertInstanceOf('Auth_Bcrypt', $this->auth);

		$hash = $this->auth->hash('password');

		$this->assertTrue(password_verify('password', $hash));
		$this->assertSame(['cost' => 10], password_get_info($hash)['options']);
	}

	/**
	 * @return  array
	 */
	public function provider_cost_is_required()
	{
		return [
			'missing'     => [NULL],
			'not numeric' => ['ten'],
			'too low'     => [9],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_cost_is_required
	 */
	public function test_cost_is_required($cost)
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Kohana_Auth_Bcrypt cost parameter must be set and must be integer >= 10');

		new Auth_Bcrypt(['cost' => $cost] + $this->_auth_config());
	}

	/**
	 * @return  array
	 */
	public function provider_login_needs_strings()
	{
		return [
			'user object'  => ['user', 'password', FALSE],
			'remember int' => ['alice', 'password', 1],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_login_needs_strings
	 */
	public function test_login_needs_strings($username, $password, $remember)
	{
		if ($username === 'user')
		{
			$username = $this->_user('alice');
		}

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Username and password must be strings, remember must be bool');

		$this->auth->login($username, $password, $remember);
	}

	/**
	 * @test
	 */
	public function test_login_rehashes_a_password_of_another_cost()
	{
		DB::update('users')
			->set(['password' => password_hash('password', PASSWORD_BCRYPT, ['cost' => 11])])
			->where('username', '=', 'bob')
			->execute($this->db);

		$this->assertTrue($this->auth->login('bob', 'password'));

		$stored = $this->_user('bob')->password;
		$this->assertTrue(password_verify('password', $stored));
		$this->assertSame(['cost' => 10], password_get_info($stored)['options']);
	}
}
