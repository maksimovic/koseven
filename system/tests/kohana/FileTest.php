<?php

/**
 * Tests Kohana File helper
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.file
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_FileTest extends Unittest_TestCase
{
	/**
	 * Provides test data for test_sanitize()
	 *
	 * @return array
	 */
	public function provider_mime()
	{
		return [
			// $value, $result
			[Kohana::find_file('tests', 'test_data/github', 'png'), 'image/png'],
		];
	}

	/**
	 * Tests File::mime()
	 *
	 * @test
	 * @dataProvider provider_mime
	 * @param boolean $input  Input for File::mime
	 * @param boolean $expected Output for File::mime
	 */
	public function test_mime($input, $expected)
	{
		//@todo: File::mime coverage needs significant improvement or to be dropped for a composer package - it's a "horribly unreliable" method with very little testing
		$this->assertSame($expected, File::mime($input));
	}

	/**
	 * Provides test data for test_split_join()
	 *
	 * @return array
	 */
	public function provider_split_join()
	{
		return [
			// $value, $result
			[Kohana::find_file('tests', 'test_data/github', 'png'), .01, 1],
		];
	}

	/**
	 * Tests File::mime()
	 *
	 * @test
	 * @dataProvider provider_split_join
	 * @param boolean $input    Input for File::split
	 * @param boolean $peices   Input for File::split
	 * @param boolean $expected Output for File::splut
	 */
	public function test_split_join($input, $peices, $expected)
	{
		$this->assertSame($expected, File::split($input, $peices));
		$this->assertSame($expected, File::join($input));

		foreach (glob(Kohana::find_file('tests', 'test_data/github', 'png').'.*') as $file)
		{
			unlink($file);
		}
	}

	/**
	 * @test
	 */
	public function test_mime_of_a_file_that_is_not_an_image()
	{
		$file = tempnam(sys_get_temp_dir(), 'koseven').'.pdf';
		file_put_contents($file, "%PDF-1.4\n%unittest\n");

		try
		{
			$this->assertSame('application/pdf', File::mime($file));
		}
		finally
		{
			unlink($file);
		}
	}

	/**
	 * @test
	 */
	public function test_mimes_and_extensions()
	{
		$this->assertSame(['image/png', 'image/x-png'], File::mimes_by_ext('png'));
		$this->assertSame([], File::mimes_by_ext('unittest'));
		$this->assertContains('jpg', File::exts_by_mime('image/jpeg'));
		$this->assertSame('png', File::ext_by_mime('image/png'));
		$this->assertFalse(File::exts_by_mime('application/x-unittest'));
		$this->assertFalse(File::ext_by_mime('application/x-unittest'));
	}
}
