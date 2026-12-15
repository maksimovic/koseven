<?php
// Makes the Minion_CLI calls named by the first argument, for Kohana_Minion_CLITest
require __DIR__.'/../../../unittest/bootstrap.php';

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
	case 'password':
		$password = Minion_CLI::password('Password');
		echo '[', $password, "]\n";
	break;
}
