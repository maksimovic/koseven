<?php
/**
 * Tests the encrypt module's configuration
 *
 * @package    Kohana/Encrypt
 * @group      kohana
 * @group      kohana.encrypt
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Encrypt_ConfigTest extends Unittest_TestCase
{
	/**
	 * The default configuration loads without the mcrypt extension: it uses
	 * openssl then, and names the mcrypt cipher and mode by value otherwise
	 *
	 * @test
	 */
	public function test_default_config_loads_with_or_without_mcrypt()
	{
		$config = Kohana::$config->load('encrypt')->get('default');

		if (extension_loaded('mcrypt'))
		{
			$this->assertSame('mcrypt', $config['type']);
			$this->assertSame(MCRYPT_RIJNDAEL_128, $config['cipher']);
			$this->assertSame(MCRYPT_MODE_NOFB, $config['mode']);
		}
		else
		{
			$this->assertSame(['type' => 'openssl'], $config);
		}
	}
}
