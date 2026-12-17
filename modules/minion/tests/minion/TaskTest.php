<?php

/**
 * Test case for Minion_Util
 *
 * @package    Kohana/Minion
 * @group      kohana
 * @group      kohana.minion
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */

class Minion_TaskTest extends Kohana_Unittest_TestCase
{
	/**
	 * Provides test data for test_convert_task_to_class_name()
	 *
	 * @return array
	 */
	public function provider_convert_task_to_class_name()
	{
		return [
			['Task_Db_Migrate', 'db:migrate'],
			['Task_Db_Status',  'db:status'],
			['', ''],
		];
	}

	/**
	 * Tests that a task can be converted to a class name
	 *
	 * @test
	 * @dataProvider provider_convert_task_to_class_name
	 * @param string Expected class name
	 * @param string Input task name
	 */
	public function test_convert_task_to_class_name($expected, $task_name)
	{
		$this->assertSame($expected, Minion_Task::convert_task_to_class_name($task_name));
	}

	/**
	 * Provides test data for test_convert_class_to_task()
	 *
	 * @return array
	 */
	public function provider_convert_class_to_task()
	{
		return [
			['db:migrate', 'Task_Db_Migrate'],
		];
	}

	/**
	 * Tests that the task name can be found from a class name / object
	 *
	 * @test
	 * @dataProvider provider_convert_class_to_task
	 * @param string Expected task name
	 * @param mixed  Input class
	 */
	public function test_convert_class_to_task($expected, $class)
	{
		$this->assertSame($expected, Minion_Task::convert_class_to_task($class));
	}

	/**
	 * Runs a task and returns what it printed
	 *
	 * @param   Minion_Task  $task
	 * @return  string
	 */
	protected function _output(Minion_Task $task)
	{
		ob_start();
		$task->execute();

		return ob_get_clean();
	}

	/**
	 * @return  array
	 */
	public function provider_factory()
	{
		return [
			'named task'      => [['task' => 'unittest:greet', 'name' => 'you'], 'Task_Unittest_Greet', ['name' => 'you']],
			'positional task' => [[0 => 'unittest:greet'], 'Task_Unittest_Greet', ['name' => 'world']],
			'no task'         => [[], 'Task_Help', []],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_factory
	 */
	public function test_factory($options, $class, $task_options)
	{
		$task = Minion_Task::factory($options);

		$this->assertInstanceOf($class, $task);
		$this->assertSame($task_options, $task->get_options());
	}

	/**
	 * @test
	 */
	public function test_each_task_is_named_after_its_own_class()
	{
		$this->assertSame('unittest:greet', (string) Minion_Task::factory(['task' => 'unittest:greet']));
		$this->assertSame('help', (string) Minion_Task::factory(['task' => 'help']));
	}

	/**
	 * @test
	 */
	public function test_factory_of_an_unknown_task()
	{
		$this->expectException(Minion_Exception_InvalidTask::class);
		$this->expectExceptionMessage("Task 'Task_Unittest_Missing' is not a valid minion task");

		Minion_Task::factory(['task' => 'unittest:missing']);
	}

	/**
	 * @test
	 */
	public function test_factory_of_a_class_that_is_not_a_task()
	{
		$this->expectException(Minion_Exception_InvalidTask::class);
		$this->expectExceptionMessage("Task 'Task_Unittest_Plain' is not a valid minion task");

		Minion_Task::factory(['task' => 'unittest:plain']);
	}

	/**
	 * @test
	 */
	public function test_options()
	{
		$task = Minion_Task::factory(['task' => 'unittest:greet']);

		$this->assertSame(['name'], $task->get_accepted_options());
		$this->assertSame($task, $task->set_options(['name' => 'you', 'loud' => TRUE]));
		$this->assertSame(['name' => 'you', 'loud' => TRUE], $task->get_options());
		$this->assertSame('validation', $task->get_errors_file());
	}

	/**
	 * @test
	 */
	public function test_execute()
	{
		$this->assertSame('Hello you', $this->_output(Minion_Task::factory(['task' => 'unittest:greet', 'name' => 'you'])));
	}

	/**
	 * @test
	 */
	public function test_execute_with_an_unknown_option()
	{
		$output = $this->_output(Minion_Task::factory(['task' => 'unittest:greet', 'colour' => 'red']));

		$this->assertStringContainsString('Parameter Errors:', $output);
		$this->assertStringContainsString('colour - colour is not a valid option for this task!', $output);
		$this->assertStringContainsString('php index.php --task=unittest:greet --help', $output);
		$this->assertStringNotContainsString('Hello', $output);
	}

	/**
	 * @test
	 */
	public function test_help_of_a_task()
	{
		$output = $this->_output(Minion_Task::factory(['task' => 'unittest:greet', 'help' => NULL]));

		$this->assertStringContainsString('php minion.php --task=unittest:greet [--option1=value1]', $output);
		$this->assertStringContainsString('Param: name  who to greet', $output);
		$this->assertStringContainsString("Description\n===========\nGreets someone\nby name", $output);
	}

	/**
	 * @test
	 */
	public function test_help_task_lists_the_tasks()
	{
		$output = $this->_output(Minion_Task::factory([]));

		$this->assertStringContainsString('Minion is a cli tool for performing tasks', $output);
		$this->assertStringContainsString('  * help', $output);
	}

	/**
	 * @test
	 */
	public function test_compile_task_list()
	{
		$compile = new ReflectionMethod('Minion_Task', '_compile_task_list');
		PHP_VERSION_ID < 80100 AND $compile->setAccessible(TRUE);

		$ds = DIRECTORY_SEPARATOR;

		$files = [
			"classes{$ds}Task{$ds}Db" => [
				"classes{$ds}Task{$ds}Db{$ds}Migrate.php" => 'Migrate.php',
				"classes{$ds}Task{$ds}Db{$ds}Status.php"  => 'Status.php',
			],
			"classes{$ds}Task{$ds}Help.php" => 'Help.php',
		];

		$this->assertSame(['db:migrate', 'db:status', 'help'], $compile->invoke(Minion_Task::factory([]), $files));
	}

	/**
	 * @test
	 */
	public function test_exceptions_for_the_command_line()
	{
		$invalid = new Minion_Exception_InvalidTask('No such task');
		$this->assertSame('ERROR: No such task'.PHP_EOL, $invalid->format_for_cli());

		$exception = new Minion_Exception('Something failed');
		$this->assertSame(Kohana_Exception::text($exception), $exception->format_for_cli());
	}
}

/**
 * Greets someone
 * by name
 *
 * @param  name  who to greet
 */
class Task_Unittest_Greet extends Minion_Task
{
	protected $_options = ['name' => 'world'];

	protected function _execute(array $params)
	{
		return 'Hello '.$params['name'];
	}
}

class Task_Unittest_Plain
{
}
