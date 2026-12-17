<?php
/**
 * Tests Session_Native. Starting a session sends its cookie, which PHP
 * refuses once output has started, so each test runs in its own process.
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.session
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Kohana_Session_NativeTest extends Unittest_TestCase
{
	/**
	 * @var  string  directory the sessions are saved in
	 */
	protected $directory;

	public function setUp(): void
	{
		parent::setUp();

		$this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven-sessions-'.uniqid();
		mkdir($this->directory);
		session_save_path($this->directory);
	}

	public function tearDown(): void
	{
		if (session_status() === PHP_SESSION_ACTIVE)
		{
			session_destroy();
		}

		array_map('unlink', glob($this->directory.DIRECTORY_SEPARATOR.'*'));
		rmdir($this->directory);

		parent::tearDown();
	}

	/**
	 * @test
	 */
	public function test_session_is_started_with_its_name()
	{
		$session = new Session_Native(['name' => 'unittest_session']);

		$this->assertNotEmpty($session->id());
		$this->assertSame(session_id(), $session->id());
		$this->assertSame('unittest_session', session_name());
		$this->assertSame(PHP_SESSION_ACTIVE, session_status());
	}

	/**
	 * @test
	 */
	public function test_written_data_is_read_back_by_id()
	{
		$session = new Session_Native(['name' => 'unittest_session']);
		$id = $session->id();
		$session->set('name', 'value');

		$this->assertTrue($session->write());
		$this->assertSame(PHP_SESSION_NONE, session_status());

		$again = new Session_Native(['name' => 'unittest_session'], $id);

		$this->assertSame($id, $again->id());
		$this->assertSame('value', $again->get('name'));
	}

	/**
	 * @test
	 */
	public function test_regenerate_changes_the_id()
	{
		$session = new Session_Native(['name' => 'unittest_session']);
		$old = $session->id();

		$id = $session->regenerate();

		$this->assertNotSame($old, $id);
		$this->assertSame($id, $session->id());
	}

	/**
	 * @test
	 */
	public function test_destroy_and_restart()
	{
		$session = new Session_Native(['name' => 'unittest_session']);
		$session->set('name', 'value');

		$this->assertTrue($session->destroy());
		$this->assertSame('', session_id());

		$this->assertTrue($session->restart());
		$this->assertSame(PHP_SESSION_ACTIVE, session_status());
		$this->assertNull($session->get('name'));
	}

	/**
	 * @test
	 */
	public function test_session_cookie_uses_the_cookie_domain()
	{
		$this->setEnvironment(['Cookie::$domain' => 'unittest.example.com']);

		new Session_Native(['name' => 'unittest_session']);

		$this->assertSame('unittest.example.com', session_get_cookie_params()['domain']);
	}

	/**
	 * @test
	 */
	public function test_session_cookie_uses_the_samesite_setting()
	{
		$this->setEnvironment(['Cookie::$samesite' => 'Strict']);

		new Session_Native(['name' => 'unittest_session']);

		$this->assertSame('Strict', session_get_cookie_params()['samesite']);
	}

	/**
	 * @test
	 */
	public function test_session_cookie_keeps_php_samesite_setting_without_one()
	{
		ini_set('session.cookie_samesite', 'Lax');

		new Session_Native(['name' => 'unittest_session']);

		$this->assertSame('Lax', session_get_cookie_params()['samesite']);
	}

	/**
	 * @test
	 */
	public function test_session_data_that_cannot_be_read_starts_a_new_session()
	{
		$id = 'unittestcorrupt'.uniqid();
		file_put_contents($this->directory.DIRECTORY_SEPARATOR.'sess_'.$id, 'garbage|that cannot be decoded');

		set_error_handler(['Kohana', 'error_handler']);

		try
		{
			$session = new Session_Native(['name' => 'unittest_session'], $id);
		}
		finally
		{
			restore_error_handler();
		}

		$this->assertSame(PHP_SESSION_ACTIVE, session_status());
		$this->assertNull($session->get('name'));
	}

	/**
	 * @test
	 */
	public function test_session_that_starts_with_a_notice_keeps_its_data()
	{
		if (function_exists('posix_geteuid') AND posix_geteuid() === 0)
		{
			$this->markTestSkipped('root can list a directory without the permission to');
		}

		$session = new Session_Native(['name' => 'unittest_session']);
		$id = $session->id();
		$session->set('name', 'value');
		$session->write();

		// Session files can still be opened, but garbage collection cannot list them
		chmod($this->directory, 0333);
		ini_set('session.gc_probability', '1');
		ini_set('session.gc_divisor', '1');

		$notices = [];
		set_error_handler(function ($code, $error, $file = NULL, $line = NULL) use ( & $notices)
		{
			$notices[] = $error;

			return Kohana::error_handler($code, $error, $file, $line);
		});

		try
		{
			$again = new Session_Native(['name' => 'unittest_session'], $id);
		}
		finally
		{
			restore_error_handler();
			chmod($this->directory, 0700);
		}

		$this->assertCount(1, $notices);
		$this->assertStringContainsString('ps_files_cleanup_dir', $notices[0]);
		$this->assertSame($id, $again->id());
		$this->assertSame('value', $again->get('name'));
	}
}
