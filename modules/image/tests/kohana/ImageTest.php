<?php
/**
 * @package    Kohana/Image
 * @group      kohana
 * @group      kohana.image
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_ImageTest extends Unittest_TestCase {

	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('gd'))
		{
			$this->markTestSkipped('The GD extension is not available.');
		}
	}

	/**
	 * Tests the Image::save() method for files that don't have extensions
	 *
	 * @return  void
	 */
	public function test_save_without_extension()
	{
		$image = Image::factory(MODPATH.'image/tests/test_data/test_image');
		$this->assertTrue($image->save(Kohana::$cache_dir.'/test_image'));

		unlink(Kohana::$cache_dir.'/test_image');
	}

	/**
	 * Each operation must work on the result of the one before. PHP 8 made
	 * GD images objects, and a check for a resource made every operation
	 * start again from the original file.
	 *
	 * @test
	 */
	public function test_gd_operations_work_on_the_previous_result()
	{
		// 100x100, red on the left half and blue on the right
		$source = imagecreatetruecolor(100, 100);
		imagefilledrectangle($source, 0, 0, 49, 99, imagecolorallocate($source, 255, 0, 0));
		imagefilledrectangle($source, 50, 0, 99, 99, imagecolorallocate($source, 0, 0, 255));

		$file = Kohana::$cache_dir.'/test_image_chain.png';
		$result = Kohana::$cache_dir.'/test_image_chain_result.png';
		imagepng($source, $file);

		try
		{
			// After halving the size, x 40 to 49 is the blue right half
			Image::factory($file, 'GD')->resize(50, 50)->crop(10, 10, 40, 0)->save($result);

			$saved = imagecreatefrompng($result);
			$color = imagecolorsforindex($saved, imagecolorat($saved, 5, 5));

			$this->assertSame([0, 0, 255], [$color['red'], $color['green'], $color['blue']]);
		}
		finally
		{
			@unlink($file);
			@unlink($result);
		}
	}

}
