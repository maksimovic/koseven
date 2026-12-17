<?php
/**
 * Tests the openssl encryption engine
 *
 * @package    Kohana/Encrypt
 * @group      kohana
 * @group      kohana.encrypt
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Encrypt_Engine_OpensslTest extends Unittest_TestCase
{
	public function setUp(): void
	{
		parent::setUp();

		if ( ! extension_loaded('openssl'))
		{
			$this->markTestSkipped('The openssl extension is not available.');
		}
	}

	/**
	 * Returns an Encrypt instance using the openssl engine
	 *
	 * @param   string  $key
	 * @param   string  $cipher  NULL for the engine's default
	 * @return  Encrypt
	 */
	protected function encrypt($key, $cipher = NULL)
	{
		$config = ['type' => 'openssl', 'key' => $key];

		if ($cipher !== NULL)
		{
			$config['cipher'] = $cipher;
		}

		return new Encrypt($config);
	}

	/**
	 * Provides keys and ciphers that encrypt and decrypt
	 *
	 * @return array
	 */
	public function provider_round_trip()
	{
		return [
			[str_repeat('k', 32), NULL],
			[str_repeat('k', 32), 'AES-256-CBC'],
			[str_repeat('k', 16), 'AES-128-CBC'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_round_trip
	 */
	public function test_round_trip($key, $cipher)
	{
		$encrypt = $this->encrypt($key, $cipher);

		$this->assertInstanceOf('Encrypt_Engine_Openssl', $encrypt->_engine);

		foreach (['', 'secret', "binary \0 data \xff", str_repeat('long ', 1000)] as $data)
		{
			$encoded = $encrypt->encode($data);

			$this->assertIsString($encoded);
			$this->assertNotSame($data, $encoded);
			$this->assertSame($data, $encrypt->decode($encoded));
		}
	}

	/**
	 * Every encryption uses a new initialization vector
	 *
	 * @test
	 */
	public function test_same_data_encrypts_differently()
	{
		$encrypt = $this->encrypt(str_repeat('k', 32));

		$first = $encrypt->encode('secret');
		$second = $encrypt->encode('secret');

		$this->assertNotSame($first, $second);
		$this->assertSame('secret', $encrypt->decode($first));
		$this->assertSame('secret', $encrypt->decode($second));
	}

	/**
	 * @test
	 */
	public function test_other_key_does_not_decrypt()
	{
		$encoded = $this->encrypt(str_repeat('k', 32))->encode('secret');

		$this->assertFalse($this->encrypt(str_repeat('x', 32))->decode($encoded));
	}

	/**
	 * Provides data that is not a valid encrypted payload
	 *
	 * @return array
	 */
	public function provider_invalid_data()
	{
		return [
			[''],
			['not base64 at all'],
			[base64_encode('not json')],
			[base64_encode(json_encode(['iv' => 'x']))],
			[base64_encode(json_encode(['iv' => base64_encode('short'), 'value' => 'x', 'mac' => 'x']))],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_invalid_data
	 */
	public function test_invalid_data_does_not_decrypt($data)
	{
		$this->assertFalse($this->encrypt(str_repeat('k', 32))->decode($data));
	}

	/**
	 * A changed value or MAC fails the MAC check
	 *
	 * @test
	 */
	public function test_tampered_data_does_not_decrypt()
	{
		$encrypt = $this->encrypt(str_repeat('k', 32));
		$payload = json_decode(base64_decode($encrypt->encode('secret')), TRUE);

		$changed_value = $payload;
		$changed_value['value'] = base64_encode('other');

		$changed_mac = $payload;
		$changed_mac['mac'] = str_repeat('0', 64);

		$this->assertFalse($encrypt->decode(base64_encode(json_encode($changed_value))));
		$this->assertFalse($encrypt->decode(base64_encode(json_encode($changed_mac))));
	}

	/**
	 * Provides keys of the wrong length, and an unsupported cipher
	 *
	 * @return array
	 */
	public function provider_invalid_config()
	{
		return [
			[str_repeat('k', 16), 'AES-256-CBC', 'length should be 32'],
			[str_repeat('k', 32), 'AES-128-CBC', 'length should be 16'],
			[str_repeat('k', 16), NULL, 'length should be 32'],
			[str_repeat('k', 32), 'rijndael-128', 'No valid encryption cipher'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_invalid_config
	 */
	public function test_invalid_config_throws($key, $cipher, $message)
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage($message);

		$this->encrypt($key, $cipher);
	}

	/**
	 * @test
	 */
	public function test_missing_key_throws()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('No encryption key is defined');

		new Encrypt(['type' => 'openssl']);
	}

	/**
	 * A value with a valid MAC that the key does not decrypt
	 *
	 * @test
	 */
	public function test_value_that_does_not_decrypt()
	{
		$key = str_repeat('k', 32);
		$encrypt = $this->encrypt($key);
		$payload = json_decode(base64_decode($encrypt->encode('secret')), TRUE);

		$payload['value'] = base64_encode('not encrypted with the key');
		$payload['mac'] = hash_hmac('sha256', $payload['iv'].$payload['value'], $key);

		$this->assertFalse($encrypt->decode(base64_encode(json_encode($payload))));
	}

	/**
	 * A value with a valid MAC but no initialization vector
	 *
	 * @test
	 */
	public function test_value_without_an_iv_does_not_decrypt()
	{
		$key = str_repeat('k', 32);
		$encrypt = $this->encrypt($key);
		$payload = json_decode(base64_decode($encrypt->encode('secret')), TRUE);

		$payload['iv'] = '';
		$payload['mac'] = hash_hmac('sha256', $payload['iv'].$payload['value'], $key);

		$this->assertFalse($encrypt->decode(base64_encode(json_encode($payload))));
	}
}
