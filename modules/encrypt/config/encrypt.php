<?php

return [

	'default' => [
		'type' => 'mcrypt',
		/**
		 * The following options must be set:
		 *
		 * string   key     secret passphrase
		 * integer  mode    encryption mode, one of MCRYPT_MODE_*
		 * integer  cipher  encryption cipher, one of the Mcrpyt cipher constants
		 */
		// The values of MCRYPT_RIJNDAEL_128 and MCRYPT_MODE_NOFB: the constants
		// only exist with the mcrypt extension, PHP 8 stops on undefined ones,
		// and every encrypt config file in the cascade is loaded
		'cipher' => 'rijndael-128',
		'mode' => 'nofb',
	],

];
