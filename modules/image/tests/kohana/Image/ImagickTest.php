<?php
/**
 * Tests Image with the Imagick driver
 *
 * @package    Kohana/Image
 * @group      kohana
 * @group      kohana.image
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Image_ImagickTest extends Unittest_TestCase
{
	/**
	 * @var  string  directory for the images of a test
	 */
	protected $directory;

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('imagick'))
		{
			$this->markTestSkipped('The Imagick extension is not available.');
		}

		$this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven_imagick_'.uniqid();
		mkdir($this->directory);
	}

	public function tearDown(): void
	{
		if ($this->directory AND is_dir($this->directory))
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
	 * Saves a PNG, red on the left half and blue on the right
	 *
	 * @param   string   $name    file name
	 * @param   integer  $width
	 * @param   integer  $height
	 * @return  string   path of the file
	 */
	protected function _png($name = 'source.png', $width = 100, $height = 50)
	{
		$image = new Imagick;
		$image->newImage($width, $height, new ImagickPixel('blue'));

		$left = new ImagickDraw;
		$left->setFillColor(new ImagickPixel('red'));
		$left->rectangle(0, 0, $width / 2 - 1, $height - 1);
		$image->drawImage($left);

		$file = $this->directory.DIRECTORY_SEPARATOR.$name;
		$image->writeImage('png:'.$file);

		return $file;
	}

	/**
	 * Saves a PNG of one color
	 *
	 * @param   string   $name   file name
	 * @param   string   $color  ImageMagick color
	 * @param   integer  $size   width and height
	 * @return  string   path of the file
	 */
	protected function _plain($name, $color, $size = 10)
	{
		$image = new Imagick;
		$image->newImage($size, $size, new ImagickPixel($color));

		$file = $this->directory.DIRECTORY_SEPARATOR.$name;
		$image->writeImage('png:'.$file);

		return $file;
	}

	/**
	 * Returns the red, green, blue and alpha (0 to 1) of a pixel of a rendered image
	 *
	 * @param   Image    $image
	 * @param   integer  $x
	 * @param   integer  $y
	 * @return  array
	 */
	protected function _rgba(Image $image, $x, $y)
	{
		$rendered = new Imagick;
		$rendered->readImageBlob($image->render('png'));
		$color = $rendered->getImagePixelColor($x, $y)->getColor(1);

		return [
			(int) round($color['r'] * 255),
			(int) round($color['g'] * 255),
			(int) round($color['b'] * 255),
			round($color['a'], 2),
		];
	}

	/**
	 * @test
	 */
	public function test_check()
	{
		$this->assertTrue(Image_Imagick::check());
	}

	/**
	 * @test
	 */
	public function test_first_image_runs_the_install_check()
	{
		$this->setEnvironment(['Image_Imagick::$_checked' => FALSE]);

		Image::factory($this->_png(), 'Imagick');

		$checked = new ReflectionProperty('Image_Imagick', '_checked');
		PHP_VERSION_ID < 80100 AND $checked->setAccessible(TRUE);
		$this->assertTrue($checked->getValue());
	}

	/**
	 * @test
	 */
	public function test_properties()
	{
		$file = $this->_png();
		$image = Image::factory($file, 'Imagick');

		$this->assertInstanceOf('Image_Imagick', $image);
		$this->assertSame(realpath($file), $image->file);
		$this->assertSame([100, 50], [$image->width, $image->height]);
		$this->assertSame(IMAGETYPE_PNG, $image->type);
		$this->assertSame('image/png', $image->mime);
	}

	/**
	 * @return  array
	 */
	public function provider_resize()
	{
		return [
			'auto'    => [50, 50, NULL, 50, 25],
			'width'   => [40, NULL, Image::WIDTH, 40, 20],
			'height'  => [NULL, 10, Image::HEIGHT, 20, 10],
			'none'    => [30, 30, Image::NONE, 30, 30],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_resize
	 */
	public function test_resize($width, $height, $master, $expected_width, $expected_height)
	{
		$image = Image::factory($this->_png(), 'Imagick');

		$this->assertSame($image, $image->resize($width, $height, $master));
		$this->assertSame([$expected_width, $expected_height], [$image->width, $image->height]);
	}

	/**
	 * @test
	 */
	public function test_crop()
	{
		$image = Image::factory($this->_png(), 'Imagick');

		$this->assertSame($image, $image->crop(40, 20, 60, 0));
		$this->assertSame([40, 20], [$image->width, $image->height]);
		$this->assertSame([0, 0, 255, 1.0], $this->_rgba($image, 0, 0));
	}

	/**
	 * @return  array
	 */
	public function provider_rotate()
	{
		return [
			'quarter turn' => [90, 50, 100],
			'half turn'    => [180, 100, 50],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_rotate
	 */
	public function test_rotate($degrees, $width, $height)
	{
		$image = Image::factory($this->_png(), 'Imagick');

		$this->assertSame($image, $image->rotate($degrees));
		$this->assertSame([$width, $height], [$image->width, $image->height]);
	}

	/**
	 * @test
	 */
	public function test_rotate_by_an_angle_makes_room()
	{
		$image = Image::factory($this->_png(), 'Imagick')->rotate(45);

		$this->assertGreaterThan(100, $image->width);
		$this->assertGreaterThan(50, $image->height);
		$this->assertSame(0.0, $this->_rgba($image, 0, 0)[3]);
	}

	/**
	 * @test
	 */
	public function test_flip()
	{
		$horizontal = Image::factory($this->_png(), 'Imagick')->flip(Image::HORIZONTAL);

		$this->assertSame([0, 0, 255, 1.0], $this->_rgba($horizontal, 0, 0));
		$this->assertSame([255, 0, 0, 1.0], $this->_rgba($horizontal, 99, 0));

		$top_red = new Imagick;
		$top_red->newImage(10, 10, new ImagickPixel('blue'));
		$draw = new ImagickDraw;
		$draw->setFillColor(new ImagickPixel('red'));
		$draw->rectangle(0, 0, 9, 4);
		$top_red->drawImage($draw);
		$top_red->writeImage('png:'.$this->directory.DIRECTORY_SEPARATOR.'top.png');

		$vertical = Image::factory($this->directory.DIRECTORY_SEPARATOR.'top.png', 'Imagick')->flip(Image::VERTICAL);

		$this->assertSame([0, 0, 255, 1.0], $this->_rgba($vertical, 0, 0));
		$this->assertSame([255, 0, 0, 1.0], $this->_rgba($vertical, 0, 9));
	}

	/**
	 * @test
	 */
	public function test_sharpen()
	{
		foreach ([1, 20, 100] as $amount)
		{
			$image = Image::factory($this->_png(), 'Imagick');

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
			'fade in'       => [20, 50, TRUE, 70],
			'transparent'   => [20, 0, FALSE, 70],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_reflection
	 */
	public function test_reflection($height, $opacity, $fade_in, $expected_height)
	{
		$image = Image::factory($this->_png(), 'Imagick');

		$this->assertSame($image, $image->reflection($height, $opacity, $fade_in));
		$this->assertSame([100, $expected_height], [$image->width, $image->height]);
		$this->assertSame([255, 0, 0, 1.0], $this->_rgba($image, 0, 0));
	}

	/**
	 * @test
	 */
	public function test_watermark()
	{
		$image = Image::factory($this->_png(), 'Imagick');
		$mark = Image::factory($this->_plain('mark.png', 'lime'), 'Imagick');

		$this->assertSame($image, $image->watermark($mark, 0, 0));
		$this->assertSame([0, 255, 0, 1.0], $this->_rgba($image, 5, 5));
		$this->assertSame([255, 0, 0, 1.0], $this->_rgba($image, 20, 20));
	}

	/**
	 * @test
	 */
	public function test_watermark_that_is_partly_transparent()
	{
		$image = Image::factory($this->_png(), 'Imagick');
		$mark = Image::factory($this->_plain('mark.png', 'lime'), 'Imagick');

		$image->watermark($mark, 0, 0, 50);

		$this->assertNotSame([0, 255, 0, 1.0], $this->_rgba($image, 5, 5));
		$this->assertNotSame([255, 0, 0, 1.0], $this->_rgba($image, 5, 5));
	}

	/**
	 * @test
	 */
	public function test_background()
	{
		$image = Image::factory($this->_plain('transparent.png', 'transparent'), 'Imagick');

		$this->assertSame($image, $image->background('#00ff00'));
		$this->assertSame([0, 255, 0, 1.0], $this->_rgba($image, 5, 5));
	}

	/**
	 * @return  array
	 */
	public function provider_save()
	{
		return [
			'png'  => ['saved.png', IMAGETYPE_PNG, 'image/png'],
			'jpg'  => ['saved.jpg', IMAGETYPE_JPEG, 'image/jpeg'],
			'jpe'  => ['saved.jpe', IMAGETYPE_JPEG, 'image/jpeg'],
			'gif'  => ['saved.gif', IMAGETYPE_GIF, 'image/gif'],
			'webp' => ['saved.webp', IMAGETYPE_WEBP, 'image/webp'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_save
	 */
	public function test_save($name, $type, $mime)
	{
		$image = Image::factory($this->_png(), 'Imagick');
		$file = $this->directory.DIRECTORY_SEPARATOR.$name;

		$this->assertTrue($image->save($file, 80));
		$this->assertSame($type, $image->type);
		$this->assertSame($mime, $image->mime);

		$size = getimagesize($file);
		$this->assertSame([100, 50, $type], [$size[0], $size[1], $size[2]]);
	}

	/**
	 * @test
	 */
	public function test_save_as_a_type_imagemagick_does_not_write()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Installed ImageMagick does not support bmp images');

		Image::factory($this->_png(), 'Imagick')->save($this->directory.DIRECTORY_SEPARATOR.'saved.bmp');
	}

	/**
	 * @test
	 */
	public function test_render()
	{
		$image = Image::factory($this->_png(), 'Imagick');

		$this->assertSame(IMAGETYPE_PNG, getimagesizefromstring($image->render())[2]);
		$this->assertSame(IMAGETYPE_GIF, getimagesizefromstring($image->render('gif'))[2]);
		$this->assertSame(IMAGETYPE_GIF, $image->type);
		$this->assertSame('image/gif', $image->mime);
		$this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($image->render('jpg', 10))[2]);
	}

	/**
	 * @test
	 */
	public function test_images_without_an_alpha_channel_get_one()
	{
		$jpeg = new Imagick;
		$jpeg->newImage(10, 10, new ImagickPixel('red'));
		$jpeg->writeImage('jpg:'.$this->directory.DIRECTORY_SEPARATOR.'opaque.jpg');

		$image = Image::factory($this->directory.DIRECTORY_SEPARATOR.'opaque.jpg', 'Imagick');

		$this->assertSame(IMAGETYPE_JPEG, $image->type);
		$this->assertSame(1.0, $this->_rgba($image, 5, 5)[3]);
	}
}
