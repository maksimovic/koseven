<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Tests Upload::image() with real uploads, through PHP's built-in web server,
 * as only files PHP received as uploads pass Upload::not_empty()
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.upload
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Upload_ImageTest extends Kohana_WebServerTestCase
{
	protected static function _router()
	{
		return SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'upload_server.php';
	}

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('curl') OR ! extension_loaded('gd'))
		{
			$this->markTestSkipped('The curl and gd extensions are needed.');
		}
	}

	/**
	 * Uploads a file and returns whether Upload::image() accepted it, which
	 * it must decide without raising warnings
	 *
	 * @param   string  $contents  file contents
	 * @param   array   $fields    max_width, max_height and exact
	 * @return  boolean
	 */
	protected function _upload($contents, array $fields = [])
	{
		$file = tempnam(sys_get_temp_dir(), 'koseven');
		file_put_contents($file, $contents);

		$curl = curl_init(static::$url);
		curl_setopt_array($curl, [
			CURLOPT_POST           => TRUE,
			CURLOPT_POSTFIELDS     => ['file' => new CURLFile($file, 'image/png', 'image.png'), 'image' => '1'] + $fields,
			CURLOPT_RETURNTRANSFER => TRUE,
		]);

		$body = curl_exec($curl);
		unset($curl);
		unlink($file);

		$this->assertIsString($body);

		$response = json_decode($body, TRUE);

		$this->assertSame([], $response['warnings']);

		return $response['valid'];
	}

	/**
	 * @return  string  a 20 by 10 PNG
	 */
	protected function _png()
	{
		$image = imagecreatetruecolor(20, 10);

		ob_start();
		imagepng($image);

		return ob_get_clean();
	}

	/**
	 * @return  array
	 */
	public function provider_image()
	{
		return [
			'no limits'        => [[], TRUE],
			'within limits'    => [['max_width' => 20, 'max_height' => 10], TRUE],
			'too wide'         => [['max_width' => 19], FALSE],
			'too tall'         => [['max_height' => 9], FALSE],
			'exact size'       => [['max_width' => 20, 'max_height' => 10, 'exact' => '1'], TRUE],
			'not exact'        => [['max_width' => 30, 'max_height' => 10, 'exact' => '1'], FALSE],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_image
	 */
	public function test_image($fields, $expected)
	{
		$this->assertSame($expected, $this->_upload($this->_png(), $fields));
	}

	/**
	 * @test
	 */
	public function test_file_that_is_not_an_image()
	{
		$this->assertFalse($this->_upload('not an image'));
	}

	/**
	 * @test
	 */
	public function test_file_that_was_not_uploaded()
	{
		$this->assertFalse(Upload::image(['name' => 'image.png', 'type' => 'image/png', 'tmp_name' => __FILE__, 'error' => UPLOAD_ERR_OK, 'size' => 1]));
	}
}
