<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Tests Upload::save() with files uploaded to PHP's built-in web server,
 * since it only saves files that came with the request
 *
 * @group      kohana
 * @group      kohana.core
 * @group      kohana.core.upload
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Upload_SaveTest extends Kohana_WebServerTestCase
{
	/**
	 * @var  string  directory the test saves uploads to
	 */
	protected $directory;

	protected static function _router()
	{
		return SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'upload_server.php';
	}

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('curl'))
		{
			$this->markTestSkipped('The curl extension is not available.');
		}

		$this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven_upload_'.uniqid();
		mkdir($this->directory);
		$this->directory = realpath($this->directory);
	}

	public function tearDown(): void
	{
		if ($this->directory)
		{
			foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*') as $file)
			{
				unlink($file);
			}

			rmdir($this->directory);
		}

		parent::tearDown();
	}

	/**
	 * Uploads a file named "my file.txt" with these form fields, and returns
	 * what the server answered
	 *
	 * @param   array  $fields
	 * @return  array
	 */
	protected function _upload(array $fields)
	{
		$file = tempnam(sys_get_temp_dir(), 'koseven');
		file_put_contents($file, 'uploaded data');

		$curl = curl_init(static::$url);
		curl_setopt_array($curl, [
			CURLOPT_POST           => TRUE,
			CURLOPT_POSTFIELDS     => ['file' => new CURLFile($file, 'text/plain', 'my file.txt')] + $fields,
			CURLOPT_RETURNTRANSFER => TRUE,
		]);

		$body = curl_exec($curl);
		unset($curl);
		unlink($file);

		$this->assertIsString($body);

		return json_decode($body, TRUE);
	}

	/**
	 * @test
	 */
	public function test_save_with_a_name()
	{
		$result = $this->_upload(['filename' => 'saved.txt', 'directory' => $this->directory]);

		$file = $this->directory.DIRECTORY_SEPARATOR.'saved.txt';

		$this->assertSame(['saved' => $file], $result);
		$this->assertStringEqualsFile($file, 'uploaded data');

		if ( ! Kohana::$is_windows)
		{
			$this->assertSame(0644, fileperms($file) & 0777);
		}
	}

	/**
	 * @test
	 */
	public function test_save_with_the_uploaded_name()
	{
		$result = $this->_upload(['directory' => $this->directory]);

		$this->assertMatchesRegularExpression('/^[0-9a-f]{13}my_file\.txt$/', basename($result['saved']));
		$this->assertSame($this->directory, dirname($result['saved']));
	}

	/**
	 * @test
	 */
	public function test_save_keeping_spaces()
	{
		$result = $this->_upload(['directory' => $this->directory, 'remove_spaces' => '0']);

		$this->assertMatchesRegularExpression('/^[0-9a-f]{13}my file\.txt$/', basename($result['saved']));
	}

	/**
	 * @test
	 */
	public function test_save_with_permissions()
	{
		if (Kohana::$is_windows)
		{
			$this->markTestSkipped('Windows does not have these file permissions');
		}

		$result = $this->_upload(['filename' => 'private.txt', 'directory' => $this->directory, 'chmod' => '600']);

		$this->assertSame(0600, fileperms($result['saved']) & 0777);
	}

	/**
	 * @test
	 */
	public function test_save_to_the_default_directory()
	{
		$result = $this->_upload(['filename' => 'saved.txt', 'default_directory' => $this->directory]);

		$this->assertSame(['saved' => $this->directory.DIRECTORY_SEPARATOR.'saved.txt'], $result);
	}

	/**
	 * @test
	 */
	public function test_save_to_a_missing_directory()
	{
		$result = $this->_upload(['directory' => $this->directory.DIRECTORY_SEPARATOR.'missing']);

		$this->assertStringStartsWith('Directory ', $result['error']);
		$this->assertStringEndsWith(' must be writable', $result['error']);
	}

	/**
	 * @return  array
	 */
	public function provider_files_that_were_not_uploaded()
	{
		return [
			'no temporary file' => [['name' => 'file.txt']],
			'not uploaded'      => [['name' => 'file.txt', 'tmp_name' => __FILE__]],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_files_that_were_not_uploaded
	 */
	public function test_files_that_were_not_uploaded_are_not_saved($file)
	{
		$this->assertFalse(Upload::save($file, 'saved.txt', $this->directory));
		$this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'saved.txt');
	}
}
