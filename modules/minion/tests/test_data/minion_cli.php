<?php
// Makes the Minion_CLI and Minion_Exception calls named by the first argument,
// for the Minion tests
require __DIR__.'/../../../unittest/bootstrap.php';

class Minion_CLITest_Broken_Writer extends Log_Writer
{
	public function write(array $messages)
	{
		throw new Exception('Unittest log writer failed');
	}
}

switch ($argv[1])
{
	case 'write':
		Minion_CLI::write('line');
		Minion_CLI::write(['first', 'second']);
		Minion_CLI::write_replace('replaced');
		Minion_CLI::write_replace('ended', TRUE);
	break;
	case 'read':
		$name = Minion_CLI::read('Name');
		echo '[', $name, "]\n";
		$choice = Minion_CLI::read('Pick', ['a', 'b']);
		echo '[', $choice, "]\n";
	break;
	case 'wait':
		Minion_CLI::wait();
		Minion_CLI::wait(1, TRUE);
	break;
	case 'invalid_task':
		Minion_Exception::handler(new Minion_Exception_InvalidTask('Task unittest is not valid'));
	break;
	case 'error':
		Minion_Exception::handler(new RuntimeException('Unittest failed', 3));
	break;
	case 'error_without_code':
		Minion_Exception::handler(new RuntimeException('Unittest failed'));
	break;
	case 'broken_log':
		Kohana::$log->attach(new Minion_CLITest_Broken_Writer);
		Log::$write_on_add = TRUE;

		Minion_Exception::handler(new RuntimeException('Unittest failed'));
	break;
	case 'password':
		$password = Minion_CLI::password('Password');
		echo '[', $password, "]\n";
	break;
}
