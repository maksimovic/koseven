<?php
include_once(Kohana::find_file('tests', 'AuthTestCase'));

/**
 * Tests the user, role and user token models of the auth drivers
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
class Kohana_Model_AuthTest extends AuthTestCase
{
	/**
	 * Returns the rules that failed when a callback saved a model, by field
	 *
	 * @param   callable  $save
	 * @return  array
	 */
	protected function _failed_rules(callable $save)
	{
		try
		{
			$save();
		}
		catch (ORM_Validation_Exception $e)
		{
			return $this->_rules($e->errors());
		}

		$this->fail('The model was saved');
	}

	/**
	 * @param   array  $errors  raw validation errors
	 * @return  array
	 */
	protected function _rules(array $errors)
	{
		return array_map(function ($error) {
			return is_string($error[0] ?? NULL) ? $error[0] : $this->_rules($error);
		}, $errors);
	}

	/**
	 * @test
	 */
	public function test_create_user_hashes_the_password()
	{
		$user = ORM::factory('User')->create_user([
			'username'         => 'dave',
			'email'            => 'dave@example.com',
			'password'         => 'long enough',
			'password_confirm' => 'long enough',
			'logins'           => 99,
		], ['username', 'email', 'password']);

		$this->assertTrue($user->saved());
		$this->assertSame($this->auth->hash('long enough'), $this->_user('dave')->password);
		$this->assertEquals(0, $this->_user('dave')->logins);
	}

	/**
	 * @return  array
	 */
	public function provider_create_user_validates()
	{
		return [
			'password too short' => [
				['username' => 'dave', 'email' => 'dave@example.com', 'password' => 'short', 'password_confirm' => 'short'],
				['_external' => ['password' => 'min_length']],
			],
			'passwords differ' => [
				['username' => 'dave', 'email' => 'dave@example.com', 'password' => 'long enough', 'password_confirm' => 'different'],
				['_external' => ['password_confirm' => 'matches']],
			],
			'username and email taken' => [
				['username' => 'alice', 'email' => 'alice@example.com', 'password' => 'long enough', 'password_confirm' => 'long enough'],
				['username' => 'unique', 'email' => 'unique'],
			],
			'invalid email' => [
				['username' => 'dave', 'email' => 'not an email', 'password' => 'long enough', 'password_confirm' => 'long enough'],
				['email' => 'email'],
			],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_create_user_validates
	 */
	public function test_create_user_validates(array $values, array $rules)
	{
		$this->assertEquals($rules, $this->_failed_rules(function () use ($values) {
			ORM::factory('User')->create_user($values, ['username', 'email', 'password']);
		}));
	}

	/**
	 * @test
	 */
	public function test_update_user_changes_the_password_only_when_given()
	{
		$alice = $this->_user('alice');
		$password = $alice->password;

		$alice->update_user(['email' => 'alice@example.org', 'password' => '', 'password_confirm' => ''], ['email', 'password']);

		$this->assertSame('alice@example.org', $this->_user('alice')->email);
		$this->assertSame($password, $this->_user('alice')->password);

		$alice->update_user(['password' => 'long enough', 'password_confirm' => 'long enough'], ['password']);

		$this->assertSame($this->auth->hash('long enough'), $this->_user('alice')->password);
	}

	/**
	 * @test
	 */
	public function test_unique_key_is_the_email_or_the_username()
	{
		$user = ORM::factory('User');

		$this->assertSame('email', $user->unique_key('alice@example.com'));
		$this->assertSame('username', $user->unique_key('alice'));
	}

	/**
	 * @test
	 */
	public function test_unique_key_exists_for_other_users()
	{
		$this->assertTrue(ORM::factory('User')->unique_key_exists('alice'));
		$this->assertTrue(ORM::factory('User')->unique_key_exists('alice@example.com'));
		$this->assertFalse(ORM::factory('User')->unique_key_exists('dave'));
		$this->assertFalse($this->_user('alice')->unique_key_exists('alice'));
		$this->assertTrue($this->_user('bob')->unique_key_exists('alice', 'username'));
	}

	/**
	 * @test
	 */
	public function test_complete_login_counts_logins_of_stored_users()
	{
		$user = ORM::factory('User');
		$user->complete_login();
		$this->assertFalse($user->saved());

		$this->_user('bob')->complete_login();
		$this->_user('bob')->complete_login();

		$this->assertEquals(2, $this->_user('bob')->logins);
	}

	/**
	 * @test
	 */
	public function test_roles_and_users()
	{
		$this->assertSame(['login', 'admin'], $this->_user('alice')->roles->order_by('id')->find_all()->as_array(NULL, 'name'));
		$this->assertSame(['alice', 'bob'], ORM::factory('Role', 1)->users->order_by('id')->find_all()->as_array(NULL, 'username'));
	}

	/**
	 * @test
	 */
	public function test_role_validates_its_name()
	{
		$this->assertSame(['name' => 'min_length'], $this->_failed_rules(function () {
			ORM::factory('Role')->values(['name' => 'abc', 'description' => 'Too short'])->create();
		}));
	}

	/**
	 * @test
	 */
	public function test_token_is_created_with_a_unique_token()
	{
		$first = $this->_remembered('alice', 'agent');
		$second = $this->_remembered('alice', 'agent');

		$this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $first->token);
		$this->assertNotSame($first->token, $second->token);
		$this->assertEqualsWithDelta(time(), $first->created, 5);
		$this->assertSame('alice', $first->user->username);
	}

	/**
	 * @test
	 */
	public function test_delete_expired_tokens()
	{
		DB::insert('user_tokens', ['user_id', 'user_agent', 'token', 'created', 'expires'])
			->values([1, 'agent', 'expired', 0, time() - 60])
			->values([1, 'agent', 'valid', 0, time() + 60])
			->execute($this->db);

		ORM::factory('User_Token')->delete_expired();

		$this->assertSame(['valid'], array_column($this->_tokens(), 'token'));
	}

	/**
	 * @test
	 */
	public function test_loading_an_expired_token_deletes_it()
	{
		$token = $this->_remembered('alice', 'agent', time() - 60);

		$this->assertFalse(ORM::factory('User_Token', $token->pk())->loaded());
		$this->assertSame([], $this->_tokens());
	}

	/**
	 * @test
	 */
	public function test_constructing_a_token_deletes_expired_tokens_now_and_then()
	{
		DB::insert('user_tokens', ['user_id', 'user_agent', 'token', 'created', 'expires'])
			->values([1, 'agent', 'expired', 0, time() - 60])
			->execute($this->db);

		// A token deletes the expired ones when mt_rand(1, 100) returns 1
		$seed = 0;
		do
		{
			mt_srand(++$seed);
		}
		while (mt_rand(1, 100) !== 1);

		mt_srand($seed);

		ORM::factory('User_Token');

		$this->assertSame([], $this->_tokens());
	}
}
