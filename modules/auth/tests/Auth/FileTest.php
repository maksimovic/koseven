<?php
/**
 * Tests the File auth driver
 *
 * @package    Kohana/Auth
 * @group      kohana
 * @group      kohana.auth
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Kohana_Auth_FileTest extends Unittest_TestCase
{
	/**
	 * @var  Auth_File
	 */
	protected $auth;

	/**
	 * @return  array
	 */
	protected function _config()
	{
		return [
			'driver'       => 'File',
			'hash_method'  => 'sha256',
			'hash_key'     => 'unittest hash key',
			'lifetime'     => 1209600,
			'session_type' => 'cookie',
			'session_key'  => 'auth_user',
			'users'        => [
				'alice' => hash_hmac('sha256', 'password', 'unittest hash key'),
			],
		];
	}

	public function setUp(): void
	{
		parent::setUp();

		$this->setEnvironment(['Cookie::$salt' => 'unittest salt']);

		$this->auth = new Auth_File($this->_config());
	}

	/**
	 * @test
	 */
	public function test_instance_defaults_to_the_file_driver()
	{
		$environment = ['Cookie::$salt' => 'unittest salt'];

		foreach (['driver' => NULL] + $this->_config() as $key => $value)
		{
			$environment['auth.'.$key] = $value;
		}

		$this->setEnvironment($environment);

		$this->assertInstanceOf('Auth_File', Auth::instance());
		$this->assertSame(Auth::instance(), Auth::instance());
	}

	/**
	 * @test
	 */
	public function test_login_and_logout()
	{
		$this->assertFalse($this->auth->logged_in());

		$this->assertTrue($this->auth->login('alice', 'password'));
		$this->assertTrue($this->auth->logged_in());
		$this->assertSame('alice', $this->auth->get_user());

		$this->assertTrue($this->auth->logout());
		$this->assertFalse($this->auth->logged_in());
		$this->assertSame('nobody', $this->auth->get_user('nobody'));
	}

	/**
	 * @test
	 */
	public function test_logout_can_destroy_the_session()
	{
		$this->auth->login('alice', 'password');

		$this->assertTrue($this->auth->logout(TRUE));
		$this->assertFalse($this->auth->logged_in());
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
	}

	/**
	 * @test
	 */
	public function test_login_does_not_remember()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('File based auth does not support remember');

		$this->auth->login('alice', 'password', TRUE);
	}

	/**
	 * @test
	 */
	public function test_force_login()
	{
		$this->assertTrue($this->auth->force_login('bob'));
		$this->assertSame('bob', $this->auth->get_user());
	}

	/**
	 * @test
	 */
	public function test_password_is_the_stored_hash()
	{
		$this->assertSame($this->auth->hash('password'), $this->auth->password('alice'));
		$this->assertFalse($this->auth->password('nobody'));
	}

	/**
	 * @test
	 */
	public function test_check_password_of_the_logged_in_user()
	{
		$this->assertFalse($this->auth->check_password('password'));

		$this->auth->login('alice', 'password');

		$this->assertTrue($this->auth->check_password('password'));
		$this->assertFalse($this->auth->check_password('wrong'));
		$this->assertFalse($this->auth->check_password($this->auth->password('alice')));
	}

}
