# Encryption

Kohana supports built-in encryption and decryption via the [Encrypt] class, which is part of the `encrypt` module. Enable the module in your `application/bootstrap.php`:

    Kohana::modules(array(
        ...
        'encrypt' => MODPATH.'encrypt',
        ...
    ));

Encrypt uses one of two engines:

openssl
:  Encrypts with the [OpenSSL extension](http://php.net/openssl), using AES-256-CBC with a 32-byte key by default, or AES-128-CBC with a 16-byte key. Every value gets a random initialization vector and is signed with an HMAC, so a value that was changed decodes as `FALSE`.

mcrypt
:  Encrypts with the [Mcrypt extension](http://php.net/mcrypt), which is no longer part of PHP and whose functions PHP deprecates. Use it only to read data that an older application encrypted with it.

A configuration group names its engine as `type`. Without a type, the engine is mcrypt where the mcrypt extension is loaded, so existing data can still be decrypted, and openssl elsewhere.

## Configuration

Copy the default config file from `MODPATH/encrypt/config/encrypt.php` to `APPPATH/config/encrypt.php` and add a key.

You may have multiple first-level keys other than 'default' if you need to.
In this respect, the config file is similar to having multiple databases defined in your config/database.php file.

The key must have exactly the length the cipher needs: 32 bytes for AES-256-CBC, or 16 for AES-128-CBC. This prints a random 32-character key:

    shell> php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
    3f9c1e7a5d2b8f40c6e1a97d3b5f2c08

## Complete Config Example

Here's a sample encryption configuration with three groups defined. **If you copy this example, please change your keys!**

    <?php
    // application/config/encrypt.php

    return array(

        'default' => array(
            'type'   => 'openssl',
            'key'    => '3f9c1e7a5d2b8f40c6e1a97d3b5f2c08',
        ),
        'aes128' => array(
            'type'   => 'openssl',
            'key'    => 'b41d7e09c2a85f36',
            'cipher' => 'AES-128-CBC',
        ),
        'legacy' => array(
            'type'   => 'mcrypt',
            'key'    => 'trwQwVXX96TIJoKxyBHB9AJkwAOHixuV1ENZmIWyanI0j1zNgSVvqywy044Agaj',
            'cipher' => 'rijndael-128',
            'mode'   => 'nofb',
        ),
    );

The mcrypt cipher and mode are the values of the `MCRYPT_*` constants, written as strings so the config file also loads without the extension.

## Basic Usage

### Create an instance

To use the Encryption class, obtain an instance of the Encrypt class by calling its *instance* method,
optionally passing the desired configuration group. If you do not pass a config group to the instance method,
the default group will be used.

    $encrypt = Encrypt::instance('aes128');

### Encoding Data

Next, encode some data using the *encode* method:

    $encrypt = Encrypt::instance();
    $encrypted_data = $encrypt->encode('Data to Encode');

[!!] Raw encrypted strings usually won't print in a browser, and may not store properly in a VARCHAR or TEXT field. For this reason, Kohana's Encrypt class automatically calls base64_encode on encode, and base64_decode on decode, to prevent this problem.

[!!] One word of caution. The length of the encoded data expands quite a bit, so be sure your database column is long enough to store the encrypted data. If even one character is truncated, the data will not be recoverable.

### Decoding Data

To decode some data, load it from the place you stored it (most likely your database) then pass it to the *decode* method:

    $encrypt = Encrypt::instance();
    $decoded_string = $encrypt->decode($encrypted_data);
    echo $decoded_string;
    // prints 'Data to Encode'

*decode* returns `FALSE` when the data can't be decrypted.

You can't know in advance what the encoded string will be, and it's not reproducible, either.
That is, you can encode the same value over and over, but you'll always obtain a different encoded version,
even without changing your key, cipher and mode.  This is because Kohana adds a random initialization vector before encoding your value.
This ensures an attacker cannot easily discover your key and cipher, even given a collection of encoded values.
