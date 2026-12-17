<?php
// Router for PHP's built-in web server: sets or deletes a cookie with Cookie
// as the query says, for Kohana_Cookie_HeaderTest
require __DIR__.'/../../../modules/unittest/bootstrap.php';

Cookie::$salt = 'unittest-salt';

if (isset($_GET['samesite']))
{
	Cookie::$samesite = $_GET['samesite'];
}

if (isset($_GET['delete']))
{
	Cookie::delete('unittest');
}
else
{
	Cookie::set('unittest', 'value');
}
