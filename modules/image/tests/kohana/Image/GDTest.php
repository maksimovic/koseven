<?php
/**
 * Tests Image with the GD driver
 *
 * @package    Kohana/Image
 * @group      kohana
 * @group      kohana.image
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Image_GDTest extends Unittest_TestCase
{
	/**
	 * @var  string  directory for the images of a test
	 */
	protected $directory;

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('gd'))
		{
			$this->markTestSkipped('The GD extension is not available.');
		}

		$this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven_image_'.uniqid();
		mkdir($this->directory);
	}

	public function tearDown(): void
	{
		if ($this->directory AND is_dir($this->directory))
		{
			foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*') as $file)
			{
				chmod($file, 0666);
				unlink($file);
			}

			rmdir($this->directory);
		}

		parent::tearDown();
	}

	/**
	 * Saves a 100x50 PNG, red on the left half and blue on the right
	 *
	 * @param   string  $name  file name
	 * @return  string  path of the file
	 */
	protected function _png($name = 'source.png')
	{
		$image = imagecreatetruecolor(100, 50);
		imagefilledrectangle($image, 0, 0, 49, 49, imagecolorallocate($image, 255, 0, 0));
		imagefilledrectangle($image, 50, 0, 99, 49, imagecolorallocate($image, 0, 0, 255));

		$file = $this->directory.DIRECTORY_SEPARATOR.$name;
		imagepng($image, $file);

		return $file;
	}

	/**
	 * Returns the red, green and blue of a pixel of a rendered image
	 *
	 * @param   Image    $image
	 * @param   integer  $x
	 * @param   integer  $y
	 * @return  array
	 */
	protected function _rgb(Image $image, $x, $y)
	{
		$gd = imagecreatefromstring($image->render('png'));
		$color = imagecolorsforindex($gd, imagecolorat($gd, $x, $y));

		return [$color['red'], $color['green'], $color['blue']];
	}

	/**
	 * @test
	 */
	public function test_factory_uses_the_default_driver()
	{
		$this->setEnvironment(['image.default_driver' => NULL, 'Image::$default_driver' => 'GD']);
		$this->assertInstanceOf('Image_GD', Image::factory($this->_png()));

		$this->setEnvironment(['image.default_driver' => 'GD', 'Image::$default_driver' => 'Unknown']);
		$this->assertInstanceOf('Image_GD', Image::factory($this->_png()));
	}

	/**
	 * @test
	 */
	public function test_properties()
	{
		$file = $this->_png();
		$image = Image::factory($file, 'GD');

		$this->assertSame(realpath($file), $image->file);
		$this->assertSame(100, $image->width);
		$this->assertSame(50, $image->height);
		$this->assertSame(IMAGETYPE_PNG, $image->type);
		$this->assertSame('image/png', $image->mime);
		$this->assertTrue(Image_GD::check());
	}

	/**
	 * @return  array
	 */
	public function provider_files_that_are_not_images()
	{
		return [
			'missing'  => ['missing.png', NULL],
			'not an image' => ['text.png', 'just text'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_files_that_are_not_images
	 */
	public function test_files_that_are_not_images($name, $contents)
	{
		$file = $this->directory.DIRECTORY_SEPARATOR.$name;

		if ($contents !== NULL)
		{
			file_put_contents($file, $contents);
		}

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Not an image or invalid image: ');

		Image::factory($file, 'GD');
	}

	/**
	 * @test
	 */
	public function test_type_that_gd_does_not_read()
	{
		$file = $this->directory.DIRECTORY_SEPARATOR.'image.bmp';
		$bmp = "BM".pack('V', 58)."\0\0\0\0".pack('V', 54).pack('V', 40).pack('V', 1).pack('V', 1)
			.pack('v', 1).pack('v', 24).pack('V', 0).pack('V', 4).str_repeat(pack('V', 0), 4)."\0\0\xff\0";
		file_put_contents($file, $bmp);

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Installed GD does not support bmp images');

		Image::factory($file, 'GD');
	}

	/**
	 * @return  array
	 */
	public function provider_resize()
	{
		return [
			'width'             => [50, NULL, NULL, 50, 25],
			'height'            => [NULL, 25, NULL, 50, 25],
			'auto'              => [40, 40, NULL, 40, 20],
			'auto, larger'      => [300, 300, Image::AUTO, 300, 150],
			'inverse'           => [40, 40, Image::INVERSE, 80, 40],
			'none'              => [40, 40, Image::NONE, 40, 40],
			'none, no height'   => [40, NULL, Image::NONE, 40, 50],
			'none, no width'    => [NULL, 20, Image::NONE, 100, 20],
			'precise, taller'   => [40, 40, Image::PRECISE, 80, 40],
			'precise, wider'    => [300, 10, Image::PRECISE, 300, 150],
			'width master'      => [30, 10, Image::WIDTH, 30, 15],
			'height master'     => [30, 10, Image::HEIGHT, 20, 10],
			'at least a pixel'  => [1, NULL, NULL, 1, 1],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_resize
	 */
	public function test_resize($width, $height, $master, $expected_width, $expected_height)
	{
		$image = Image::factory($this->_png(), 'GD');

		$this->assertSame($image, $image->resize($width, $height, $master));
		$this->assertSame([$expected_width, $expected_height], [$image->width, $image->height]);

		$size = getimagesizefromstring($image->render());
		$this->assertSame([$expected_width, $expected_height], [$size[0], $size[1]]);
	}

	/**
	 * @test
	 */
	public function test_resize_to_less_than_half_keeps_the_colours()
	{
		$image = Image::factory($this->_png(), 'GD')->resize(20, 10);

		$this->assertSame([20, 10], [$image->width, $image->height]);
		$this->assertSame([255, 0, 0], $this->_rgb($image, 0, 0));
		$this->assertSame([0, 0, 255], $this->_rgb($image, 19, 9));
	}

	/**
	 * @test
	 */
	public function test_resize_averages_every_pixel_of_the_source()
	{
		$stripes = imagecreatetruecolor(100, 50);
		$white = imagecolorallocate($stripes, 255, 255, 255);

		for ($x = 1; $x < 100; $x += 2)
		{
			imageline($stripes, $x, 0, $x, 49, $white);
		}

		$file = $this->directory.DIRECTORY_SEPARATOR.'stripes.png';
		imagepng($stripes, $file);

		$image = Image::factory($file, 'GD')->resize(20, 10);

		// Five columns of the source make one of the result: black, white, black, white, black
		$this->assertEqualsWithDelta([102, 102, 102], $this->_rgb($image, 0, 0), 2);
		$this->assertEqualsWithDelta([153, 153, 153], $this->_rgb($image, 1, 5), 2);
		$this->assertEqualsWithDelta([102, 102, 102], $this->_rgb($image, 18, 9), 2);
	}

	/**
	 * @return  array
	 */
	public function provider_crop()
	{
		return [
			'centered'        => [40, 20, NULL, NULL, 40, 20, [255, 0, 0]],
			'larger'          => [200, 200, NULL, NULL, 100, 50, [255, 0, 0]],
			'right and down'  => [40, 20, TRUE, TRUE, 40, 20, [0, 0, 255]],
			'from the end'    => [40, 20, -10, -5, 40, 20, [0, 0, 255]],
			'past the edge'   => [40, 40, 80, 30, 20, 20, [0, 0, 255]],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_crop
	 */
	public function test_crop($width, $height, $offset_x, $offset_y, $expected_width, $expected_height, $first_pixel)
	{
		$image = Image::factory($this->_png(), 'GD');

		$this->assertSame($image, $image->crop($width, $height, $offset_x, $offset_y));
		$this->assertSame([$expected_width, $expected_height], [$image->width, $image->height]);
		$this->assertSame($first_pixel, $this->_rgb($image, 0, 0));
	}

	/**
	 * @return  array
	 */
	public function provider_rotate()
	{
		return [
			[90, 50, 100],
			[450, 50, 100],
			[-270, 50, 100],
			[-450, 50, 100],
			[180, 100, 50],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_rotate
	 */
	public function test_rotate($degrees, $width, $height)
	{
		$image = Image::factory($this->_png(), 'GD');

		$this->assertSame($image, $image->rotate($degrees));
		$this->assertSame([$width, $height], [$image->width, $image->height]);
	}

	/**
	 * @test
	 */
	public function test_rotate_by_an_angle_makes_room()
	{
		$image = Image::factory($this->_png(), 'GD')->rotate(45);

		$this->assertGreaterThan(100, $image->width);
		$this->assertGreaterThan(100, $image->height);
	}

	/**
	 * @test
	 */
	public function test_flip()
	{
		$horizontal = Image::factory($this->_png(), 'GD')->flip(Image::HORIZONTAL);

		$this->assertSame([0, 0, 255], $this->_rgb($horizontal, 0, 0));
		$this->assertSame([255, 0, 0], $this->_rgb($horizontal, 99, 0));

		$vertical = Image::factory($this->_png(), 'GD')->flip(Image::VERTICAL);

		$this->assertSame([255, 0, 0], $this->_rgb($vertical, 0, 49));
		$this->assertSame([100, 50], [$vertical->width, $vertical->height]);
	}

	/**
	 * @test
	 */
	public function test_sharpen()
	{
		foreach ([0, 20, 500] as $amount)
		{
			$image = Image::factory($this->_png(), 'GD');

			$this->assertSame($image, $image->sharpen($amount));
			$this->assertSame([100, 50], [$image->width, $image->height]);
		}
	}

	/**
	 * @return  array
	 */
	public function provider_reflection()
	{
		return [
			'full height'   => [NULL, 100, FALSE, 100],
			'taller'        => [80, 50, TRUE, 100],
			'part'          => [20, 50, FALSE, 70],
			'transparent'   => [20, 0, TRUE, 70],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_reflection
	 */
	public function test_reflection($height, $opacity, $fade_in, $expected_height)
	{
		$image = Image::factory($this->_png(), 'GD');

		$this->assertSame($image, $image->reflection($height, $opacity, $fade_in));
		$this->assertSame([100, $expected_height], [$image->width, $image->height]);
	}

	/**
	 * @return  array
	 */
	public function provider_watermark()
	{
		return [
			'centered'       => [NULL, NULL, 100, [45, 20]],
			'bottom right'   => [TRUE, TRUE, 100, [95, 45]],
			'from the end'   => [-10, -10, 100, [85, 35]],
			'top left'       => [0, 0, 100, [5, 5]],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_watermark
	 */
	public function test_watermark($offset_x, $offset_y, $opacity, $inside)
	{
		$mark = imagecreatetruecolor(10, 10);
		imagefilledrectangle($mark, 0, 0, 9, 9, imagecolorallocate($mark, 0, 255, 0));
		imagepng($mark, $this->directory.DIRECTORY_SEPARATOR.'mark.png');

		$image = Image::factory($this->_png(), 'GD');
		$watermark = Image::factory($this->directory.DIRECTORY_SEPARATOR.'mark.png', 'GD');

		$this->assertSame($image, $image->watermark($watermark, $offset_x, $offset_y, $opacity));
		$this->assertSame([0, 255, 0], $this->_rgb($image, $inside[0], $inside[1]));
	}

	/**
	 * @test
	 */
	public function test_watermark_that_is_partly_transparent()
	{
		$mark = imagecreatetruecolor(10, 10);
		imagepng($mark, $this->directory.DIRECTORY_SEPARATOR.'mark.png');

		$image = Image::factory($this->_png(), 'GD');
		$image->watermark(Image::factory($this->directory.DIRECTORY_SEPARATOR.'mark.png', 'GD'), 0, 0, 50);

		$this->assertNotSame([255, 0, 0], $this->_rgb($image, 5, 5));
		$this->assertSame([255, 0, 0], $this->_rgb($image, 20, 20));
	}

	/**
	 * @test
	 */
	public function test_background()
	{
		$transparent = imagecreatetruecolor(10, 10);
		imagesavealpha($transparent, TRUE);
		imagealphablending($transparent, FALSE);
		imagefilledrectangle($transparent, 0, 0, 9, 9, imagecolorallocatealpha($transparent, 0, 0, 0, 127));
		imagepng($transparent, $this->directory.DIRECTORY_SEPARATOR.'transparent.png');

		foreach (['#0f0' => [0, 255, 0], '00ff00' => [0, 255, 0], '#ff0000' => [255, 0, 0]] as $color => $rgb)
		{
			$image = Image::factory($this->directory.DIRECTORY_SEPARATOR.'transparent.png', 'GD');

			$this->assertSame($image, $image->background($color));
			$this->assertSame($rgb, $this->_rgb($image, 5, 5));
		}

		$this->assertSame([10, 10], [$image->width, $image->height]);
	}

	/**
	 * @return  array
	 */
	public function provider_save()
	{
		$types = [
			'png'  => ['saved.png', IMAGETYPE_PNG, 'image/png'],
			'jpg'  => ['saved.jpg', IMAGETYPE_JPEG, 'image/jpeg'],
			'jpeg' => ['saved.jpeg', IMAGETYPE_JPEG, 'image/jpeg'],
			'gif'  => ['saved.gif', IMAGETYPE_GIF, 'image/gif'],
			'none' => ['saved', IMAGETYPE_PNG, 'image/png'],
		];

		if (function_exists('imagewebp'))
		{
			$types['webp'] = ['saved.webp', IMAGETYPE_WEBP, 'image/webp'];
		}

		return $types;
	}

	/**
	 * @test
	 * @dataProvider provider_save
	 */
	public function test_save($name, $type, $mime)
	{
		$image = Image::factory($this->_png(), 'GD');
		$file = $this->directory.DIRECTORY_SEPARATOR.$name;

		$this->assertTrue($image->save($file, 80));
		$this->assertSame($type, $image->type);
		$this->assertSame($mime, $image->mime);

		$size = getimagesize($file);
		$this->assertSame($mime, $size['mime']);
		$this->assertSame([100, 50], [$size[0], $size[1]]);
	}

	/**
	 * @test
	 */
	public function test_webp_files_open_and_render()
	{
		if ( ! function_exists('imagewebp') OR ! function_exists('imagecreatefromwebp'))
		{
			$this->markTestSkipped('Installed GD does not support WebP images');
		}

		$file = $this->directory.DIRECTORY_SEPARATOR.'saved.webp';
		Image::factory($this->_png(), 'GD')->save($file);

		$image = Image::factory($file, 'GD');

		$this->assertSame(IMAGETYPE_WEBP, $image->type);
		$this->assertSame('image/webp', $image->mime);
		$this->assertSame([100, 50], [$image->width, $image->height]);

		$size = getimagesizefromstring($image->resize(50, 25)->render());
		$this->assertSame([50, 25, IMAGETYPE_WEBP], [$size[0], $size[1], $size[2]]);
	}

	/**
	 * @test
	 */
	public function test_save_over_the_file()
	{
		$file = $this->_png();

		$this->assertTrue(Image::factory($file, 'GD')->resize(10, 5)->save());

		$saved = Image::factory($file, 'GD');
		$this->assertSame([10, 5], [$saved->width, $saved->height]);
	}

	/**
	 * @test
	 */
	public function test_save_to_a_file_that_is_not_writable()
	{
		if (Kohana::$is_windows OR (function_exists('posix_geteuid') AND posix_geteuid() === 0))
		{
			$this->markTestSkipped('File permissions do not limit this user');
		}

		$file = $this->_png();
		chmod($file, 0444);

		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('File must be writable: ');

		Image::factory($file, 'GD')->save();
	}

	/**
	 * @test
	 */
	public function test_save_to_a_missing_directory()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Directory must be writable: ');

		Image::factory($this->_png(), 'GD')->save($this->directory.DIRECTORY_SEPARATOR.'missing'.DIRECTORY_SEPARATOR.'saved.png');
	}

	/**
	 * @test
	 */
	public function test_save_as_a_type_that_gd_does_not_write()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Installed GD does not support bmp images');

		Image::factory($this->_png(), 'GD')->save($this->directory.DIRECTORY_SEPARATOR.'saved.bmp');
	}

	/**
	 * @test
	 */
	public function test_render()
	{
		$image = Image::factory($this->_png(), 'GD');

		$this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($image->render())[2]);
		$this->assertSame(IMAGETYPE_GIF, getimagesizefromstring($image->render('gif'))[2]);
		$this->assertSame(IMAGETYPE_GIF, $image->type);
		$this->assertSame('image/gif', $image->mime);

		$this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($image->render('jpg', 10))[2]);
		$this->assertSame($image->render(), (string) $image);
	}

	/**
	 * @test
	 */
	public function test_to_string_of_an_image_that_cannot_be_rendered()
	{
		$image = Image::factory($this->_png(), 'GD');

		$type = new ReflectionProperty('Image', 'type');
		$type->setValue($image, IMAGETYPE_BMP);

		$this->assertSame('', (string) $image);
	}

	/**
	 * @return  array
	 */
	public function provider_missing_functions()
	{
		return [
			['imagerotate', 'rotate', [90]],
			['imageconvolution', 'sharpen', [20]],
			['imagefilter', 'reflection', []],
			['imagelayereffect', 'watermark', [NULL]],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_missing_functions
	 */
	public function test_operations_need_their_gd_functions($function, $method, $arguments)
	{
		$image = Image::factory($this->_png(), 'GD');

		if ($arguments === [NULL])
		{
			$arguments = [Image::factory($this->_png('mark.png'), 'GD')];
		}

		$available = new ReflectionProperty('Image_GD', '_available_functions');
		PHP_VERSION_ID < 80100 AND $available->setAccessible(TRUE);
		$functions = $available->getValue();

		$available->setValue(NULL, [$function => FALSE] + $functions);

		try
		{
			$this->expectException(Kohana_Exception::class);
			$this->expectExceptionMessage('This method requires '.$function.', which is only available in the bundled version of GD');

			call_user_func_array([$image, $method], $arguments);
		}
		finally
		{
			$available->setValue(NULL, $functions);
		}
	}

	/**
	 * @test
	 */
	public function test_jpeg_files_open()
	{
		$jpeg = imagecreatetruecolor(30, 20);
		imagefilledrectangle($jpeg, 0, 0, 29, 19, imagecolorallocate($jpeg, 255, 0, 0));
		imagejpeg($jpeg, $this->directory.DIRECTORY_SEPARATOR.'source.jpg');

		$image = Image::factory($this->directory.DIRECTORY_SEPARATOR.'source.jpg', 'GD');

		$this->assertSame(IMAGETYPE_JPEG, $image->type);
		$this->assertSame([15, 10], [$image->resize(15, 10)->width, $image->height]);
		$this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($image->render())[2]);
	}
}
