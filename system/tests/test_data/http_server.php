<?php
// Router for PHP's built-in web server: describes the request it received.
if (isset($_GET['redirect']))
{
	header('Location: http://'.$_SERVER['HTTP_HOST'].'/redirected', TRUE, (int) $_GET['redirect']);
	exit;
}

if (isset($_GET['status']))
{
	http_response_code((int) $_GET['status']);
}

header('Content-Type: application/json');
header('X-Unittest: received');

echo json_encode([
	'method'  => $_SERVER['REQUEST_METHOD'],
	'path'    => parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
	'query'   => $_GET,
	'post'    => $_POST,
	'body'    => file_get_contents('php://input'),
	'cookies' => $_COOKIE,
	'headers' => array_change_key_case(getallheaders()),
]);
