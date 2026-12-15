<?php
/**
 * Tests the encrypt module's configuration
 *
 * @package    Kohana/Encrypt
 * @group      kohana
 * @group      kohana.encrypt
 * @category   Test
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Encrypt_ConfigTest extends Unittest_TestCase
{
	/**
	 * The default configuration names the mcrypt cipher and mode by value,
	 * so it loads without the mcrypt extension
	 *
	 * @test
	 */
	public function test_default_config_loads_without_mcrypt()
	{
		$config = Kohana::$config->load('encrypt')->get('default');

		$this->assertSame('rijndael-128', $config['cipher']);
		$this->assertSame('nofb', $config['mode']);

		if (extension_loaded('mcrypt'))
		{
			$this->assertSame(MCRYPT_RIJNDAEL_128, $config['cipher']);
			$this->assertSame(MCRYPT_MODE_NOFB, $config['mode']);
		}
	}
}
