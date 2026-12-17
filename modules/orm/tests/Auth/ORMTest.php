<?php
include_once(Kohana::find_file('tests/Auth', 'DriverTestCase'));

/**
 * Tests the ORM auth driver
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
class Kohana_Auth_ORMTest extends Auth_DriverTestCase
{
	protected function _user_agent_hash($user_agent)
	{
		return sha1($user_agent);
	}

	/**
	 * @test
	 */
	public function test_instance_is_made_from_the_configured_driver()
	{
		$this->assertInstanceOf('Auth_ORM', $this->auth);
		$this->assertSame($this->auth, Auth::instance());
	}

	/**
	 * @test
	 */
	public function test_hash_is_an_hmac_of_the_configured_key()
	{
		$this->assertSame(hash_hmac('sha256', 'password', 'unittest hash key'), $this->auth->hash('password'));
		$this->assertSame($this->auth->hash('password'), $this->auth->hash_password('password'));
	}

	/**
	 * @test
	 */
	public function test_hash_needs_a_key()
	{
		$auth = new Auth_ORM(['hash_key' => NULL] + $this->_auth_config());

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('A valid hash key must be set in your auth config.');

		$auth->hash('password');
	}

	/**
	 * @test
	 */
	public function test_login_with_a_user_object()
	{
		$this->assertTrue($this->auth->login($this->_user('bob'), 'password'));
		$this->assertSame('bob', $this->auth->get_user()->username);
	}
}
