<?php

/**
 * Tests the View class
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.view
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ViewTest extends Unittest_TestCase
{
	protected static $old_modules = [];

	/**
	 * Setups the filesystem for test view files
	 *
	 * @return null
	 */
	// @codingStandardsIgnoreStart
	public static function setupBeforeClass(): void
	// @codingStandardsIgnoreEnd
	{
		self::$old_modules = Kohana::modules();

		$new_modules = self::$old_modules+[
			'test_views' => realpath(dirname(__FILE__).'/../test_data/')
		];
		Kohana::modules($new_modules);
	}

	/**
	 * Restores the module list
	 *
	 * @return null
	 */
	// @codingStandardsIgnoreStart
	public static function teardownAfterClass(): void
	// @codingStandardsIgnoreEnd
	{
		Kohana::modules(self::$old_modules);
	}

	/**
	 * Provider for test_instaniate
	 *
	 * @return array
	 */
	public function provider_instantiate()
	{
		return [
			['kohana/error', FALSE],
			['test.css', FALSE],
			['doesnt_exist', TRUE],
		];
	}

	/**
	 * Provider to test_set
	 *
	 * @return array
	 */
	public function provider_set()
	{
		return [
			['foo', 'bar', 'foo', 'bar'],
			[['foo' => 'bar'], NULL, 'foo', 'bar'],
			[new ArrayIterator(['foo' => 'bar']), NULL, 'foo', 'bar'],
		];
	}

	/**
	 * Tests that we can instantiate a view file
	 *
	 * @test
	 * @dataProvider provider_instantiate
	 *
	 * @return null
	 */
	public function test_instantiate($path, $expects_exception)
	{
		try
		{
			$view = new View($path);
			$this->assertSame(FALSE, $expects_exception);
		}
		catch(View_Exception $e)
		{
			$this->assertSame(TRUE, $expects_exception);
		}
	}

	/**
	 * Tests that we can set using string, array or Traversable object
	 *
	 * @test
	 * @dataProvider provider_set
	 *
	 * @return null
	 */
	public function test_set($data_key, $value, $test_key, $expected)
	{
		$view = View::factory()->set($data_key, $value);
		$this->assertSame($expected, $view->$test_key);
	}

	/**
	 * Tests that we can set global using string, array or Traversable object
	 *
	 * @test
	 * @dataProvider provider_set
	 *
	 * @return null
	 */
	public function test_set_global($data_key, $value, $test_key, $expected)
	{
		$view = View::factory();
		$view::set_global($data_key, $value);
		$this->assertSame($expected, $view->$test_key);
	}

	/**
	 * @test
	 */
	public function test_render_a_file_with_local_and_global_data()
	{
		$global = new ReflectionProperty('Kohana_View', '_global_data');
		PHP_VERSION_ID < 80100 AND $global->setAccessible(TRUE);
		$saved = $global->getValue();

		try
		{
			$greeting = 'Hello';
			View::bind_global('greeting', $greeting);

			$view = new View;
			$view->name = 'world';

			$this->assertTrue(isset($view->name));
			$this->assertTrue(isset($view->greeting));
			$this->assertFalse(isset($view->missing));
			$this->assertSame('Hello, world', trim($view->render('unittest/greeting')));

			$greeting = 'Goodbye';
			$this->assertSame('Goodbye', $view->greeting);
			$this->assertSame('Goodbye, world', trim($view));

			unset($view->greeting);
			$this->assertFalse(isset($view->greeting));
		}
		finally
		{
			$global->setValue(NULL, $saved);
		}
	}

	/**
	 * @test
	 */
	public function test_bind_keeps_a_reference()
	{
		$name = 'world';
		$view = View::factory('unittest/greeting', ['greeting' => 'Hi'])->bind('name', $name);
		$name = 'there';

		$this->assertSame('Hi, there', trim($view->render()));
	}

	/**
	 * @test
	 */
	public function test_missing_variable_throws()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('View variable is not set: missing');

		(new View)->missing;
	}

	/**
	 * @test
	 */
	public function test_render_needs_a_file()
	{
		$this->expectException(View_Exception::class);
		$this->expectExceptionMessage('You must set the file to use within your view before rendering');

		(new View)->render();
	}

	/**
	 * @return  array
	 */
	public function provider_failing_view_discards_its_output()
	{
		return [
			'exception' => ['unittest/exception', 'Exception'],
			'error'     => ['unittest/error', 'Error'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_failing_view_discards_its_output
	 */
	public function test_failing_view_discards_its_output($file, $class)
	{
		$level = ob_get_level();

		try
		{
			View::factory($file)->render();
			$this->fail('The view did not throw');
		}
		catch (Throwable $e)
		{
			$this->assertInstanceOf($class, $e);
			$this->assertSame('Broken view', $e->getMessage());
		}

		$this->assertSame($level, ob_get_level());
	}

	/**
	 * @test
	 */
	public function test_failing_view_as_a_string_is_the_error_page()
	{
		$this->assertStringContainsString('Broken view', (string) View::factory('unittest/exception'));
	}
}
