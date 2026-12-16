<?php
// Fails the way the first argument names, with Kohana's error handling in
// place, for Kohana_Exception_HandlerTest
require __DIR__.'/../../../modules/unittest/bootstrap.php';

switch ($argv[1])
{
	case 'exception':
		throw new Kohana_Exception('Unittest :thing failed', [':thing' => 'exception']);
	case 'error':
		throw new LogicException('Unittest error failed');
	case 'warning':
		echo $undefined_unittest_variable;
	break;
	case 'broken_view':
		Kohana_Exception::$error_view = 'unittest/no_such_view';

		throw new Kohana_Exception('Unittest broken view failed');
	case 'fatal':
		set_time_limit(1);

		for ($i = 0; TRUE; $i++)
		{
			$i %= 1000;
		}
}
