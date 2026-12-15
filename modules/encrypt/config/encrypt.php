<?php

return [

	/**
	 * The following options must be set:
	 *
	 * string   key     secret passphrase: 32 bytes for openssl's default
	 *                  cipher, AES-256-CBC, or 16 for AES-128-CBC
	 * string   type    engine: openssl, or mcrypt (needs the mcrypt
	 *                  extension, which PHP deprecates)
	 * string   cipher  encryption cipher (optional, see the engine)
	 * string   mode    encryption mode (mcrypt only, optional)
	 *
	 * The default engine is mcrypt where the mcrypt extension is loaded, as
	 * before, so data it encrypted still decrypts. Elsewhere it is openssl.
	 * The mcrypt cipher and mode are written as the values of
	 * MCRYPT_RIJNDAEL_128 and MCRYPT_MODE_NOFB: the constants only exist with
	 * the extension, and every encrypt config file in the cascade is loaded.
	 */
	'default' => extension_loaded('mcrypt')
		? [
			'type' => 'mcrypt',
			'cipher' => 'rijndael-128',
			'mode' => 'nofb',
		]
		: [
			'type' => 'openssl',
		],

];
