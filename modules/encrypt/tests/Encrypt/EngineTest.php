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
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Encrypt_EngineTest extends Unittest_TestCase
{
	public function setUp(): void
	{
		parent::setUp();

		if (extension_loaded('mcrypt'))
		{
			// PHP deprecates every mcrypt function
			$this->ignoreDeprecations('/^Function mcrypt_\w+\(\) is deprecated/');
		}
	}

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
	 * @test
	 */
	public function test_key_config_that_is_neither_a_string_nor_an_array()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('No encryption key is defined in the encryption configuration');

		new Encrypt_Engine_Openssl(NULL);
	}

	/**
	 * @test
	 */
	public function test_mcrypt_keeps_a_short_key_for_a_cipher_of_any_key_length()
	{
		if ( ! extension_loaded('mcrypt'))
		{
			$this->markTestSkipped('The mcrypt extension is not available.');
		}

		// Blowfish takes keys of any length up to 56 bytes
		$encrypt = new Encrypt('short key', 'cbc', 'blowfish');

		$key = new ReflectionProperty('Encrypt_Engine_Mcrypt', '_key');
		PHP_VERSION_ID < 80100 AND $key->setAccessible(TRUE);
		$this->assertSame('short key', $key->getValue($encrypt->_engine));

		$this->assertSame('secret', $encrypt->decode($encrypt->encode('secret')));
	}

	/**
	 * @test
	 */
	public function test_mcrypt_uses_urandom_unless_a_secure_source_is_chosen()
	{
		if ( ! extension_loaded('mcrypt'))
		{
			$this->markTestSkipped('The mcrypt extension is not available.');
		}

		$this->setEnvironment(['Encrypt_Engine_Mcrypt::$_rand' => MCRYPT_RAND]);

		new Encrypt_Engine_Mcrypt(str_repeat('k', 32));

		$rand = new ReflectionProperty('Encrypt_Engine_Mcrypt', '_rand');
		PHP_VERSION_ID < 80100 AND $rand->setAccessible(TRUE);
		$this->assertSame(MCRYPT_DEV_URANDOM, $rand->getValue());
	}
}
