<?php
// Prints the address it listens on, then answers one connection with the
// response given as the first argument
$server = stream_socket_server('tcp://127.0.0.1:0');
echo stream_socket_get_name($server, FALSE), "\n";

$client = stream_socket_accept($server, 10);
fread($client, 8192);
fwrite($client, $argv[1]);
fclose($client);
