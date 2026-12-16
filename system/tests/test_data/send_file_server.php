<?php
// Router for PHP's built-in web server: sends what the query describes with
// Response::send_file(), for Kohana_Response_SendFileTest
require __DIR__.'/../../../modules/unittest/bootstrap.php';

Request::$initial = Request::factory();

$response = Response::factory();

switch ($_GET['source'])
{
	case 'body':
		$response->body($_GET['body']);
		$file = TRUE;
	break;
	case 'stream':
		$file = fopen($_GET['path'], 'rb');
	break;
	default:
		$file = $_GET['path'];
	break;
}

$response->send_file($file, isset($_GET['download']) ? $_GET['download'] : NULL, isset($_GET['options']) ? $_GET['options'] : []);
