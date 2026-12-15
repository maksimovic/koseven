<?php
/**
 * Tests which encryption engine Encrypt uses, and that both engines work
 * side by side
 *
 * @package    Kohana/Encrypt
 * @group      kohana
 * @group      kohana.encrypt
 * @category   Test
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Encrypt_EngineTest extends Unittest_TestCase
{
	/**
	 * Without a type, the engine is mcrypt where the extension is loaded,
	 * so data encrypted with it can be decrypted, and openssl otherwise
	 *
	 * @test
	 */
	public function test_default_engine_depends_on_mcrypt()
	{
		$encrypt = new Encrypt(['key' => str_repeat('k', 32)]);

		$expected = extension_loaded('mcrypt') ? 'Encrypt_Engine_Mcrypt' : 'Encrypt_Engine_Openssl';

		$this->assertInstanceOf($expected, $encrypt->_engine);
	}

	/**
	 * The default configuration group uses the default engine
	 *
	 * @test
	 */
	public function test_default_config_uses_the_default_engine()
	{
		$config = Kohana::$config->load('encrypt')->get('default') + ['key' => str_repeat('k', 32)];

		$encrypt = new Encrypt($config);

		$expected = extension_loaded('mcrypt') ? 'Encrypt_Engine_Mcrypt' : 'Encrypt_Engine_Openssl';

		$this->assertInstanceOf($expected, $encrypt->_engine);
		$this->assertSame('secret', $encrypt->decode($encrypt->encode('secret')));
	}

	/**
	 * A key string with mcrypt mode and cipher always means mcrypt
	 *
	 * @test
	 */
	public function test_key_string_uses_mcrypt()
	{
		if ( ! extension_loaded('mcrypt'))
		{
			$this->markTestSkipped('The mcrypt extension is not available.');
		}

		$encrypt = new Encrypt(str_repeat('k', 32), 'nofb', 'rijndael-128');

		$this->assertInstanceOf('Encrypt_Engine_Mcrypt', $encrypt->_engine);
		$this->assertSame('secret', $encrypt->decode($encrypt->encode('secret')));
	}

	/**
	 * Both engines work in one process through their own configurations,
	 * and neither decrypts what the other encrypted
	 *
	 * @test
	 */
	public function test_both_engines_side_by_side()
	{
		if ( ! extension_loaded('mcrypt'))
		{
			$this->markTestSkipped('The mcrypt extension is not available.');
		}

		$mcrypt = new Encrypt(['type' => 'mcrypt', 'key' => str_repeat('k', 32)]);
		$openssl = new Encrypt(['type' => 'openssl', 'key' => str_repeat('k', 32)]);

		$this->assertInstanceOf('Encrypt_Engine_Mcrypt', $mcrypt->_engine);
		$this->assertInstanceOf('Encrypt_Engine_Openssl', $openssl->_engine);

		$by_mcrypt = $mcrypt->encode('secret');
		$by_openssl = $openssl->encode('secret');

		$this->assertSame('secret', $mcrypt->decode($by_mcrypt));
		$this->assertSame('secret', $openssl->decode($by_openssl));
		$this->assertFalse($openssl->decode($by_mcrypt));
		$this->assertNotSame('secret', $mcrypt->decode($by_openssl));
	}

	/**
	 * The mcrypt engine raises no deprecation, although PHP deprecates
	 * every mcrypt function
	 *
	 * @test
	 */
	public function test_mcrypt_engine_raises_no_deprecation()
	{
		if ( ! extension_loaded('mcrypt'))
		{
			$this->markTestSkipped('The mcrypt extension is not available.');
		}

		// Deprecations are errors in this test suite
		$encrypt = new Encrypt(['type' => 'mcrypt', 'key' => 'short key']);

		$this->assertSame('secret', $encrypt->decode($encrypt->encode('secret')));
	}
}
