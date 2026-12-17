<?php

/**
 * Tests Kohana Core
 *
 * @TODO Use a virtual filesystem (see phpunit doc on mocking fs) for find_file etc.
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.debug
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_DebugTest extends Unittest_TestCase
{

	/**
	 * Provides test data for test_debug()
	 *
	 * @return array
	 */
	public function provider_vars()
	{
		return [
			// $thing, $expected
			[['foobar'], "<pre class=\"debug\"><small>array</small><span>(1)</span> <span>(\n    0 => <small>string</small><span>(6)</span> \"foobar\"\n)</span></pre>"],
		];
	}

	/**
	 * Tests Debug::vars()
	 *
	 * @test
	 * @dataProvider provider_vars
	 * @param boolean $thing    The thing to debug
	 * @param boolean $expected Output for Debug::vars
	 */
	public function test_var($thing, $expected)
	{
		$this->assertEquals($expected, Debug::vars($thing));
	}

	/**
	 * Provides test data for testDebugPath()
	 *
	 * @return array
	 */
	public function provider_debug_path()
	{
		return [
			[
				SYSPATH.'classes'.DIRECTORY_SEPARATOR.'kohana'.EXT,
				'SYSPATH'.DIRECTORY_SEPARATOR.'classes'.DIRECTORY_SEPARATOR.'kohana.php'
			],
			[
				MODPATH.$this->dirSeparator('unittest/classes/kohana/unittest/runner').EXT,
				$this->dirSeparator('MODPATH/unittest/classes/kohana/unittest/runner').EXT
			],
		];
	}

	/**
	 * Tests Debug::path()
	 *
	 * @test
	 * @dataProvider provider_debug_path
	 * @param boolean $path     Input for Debug::path
	 * @param boolean $expected Output for Debug::path
	 */
	public function test_debug_path($path, $expected)
	{
		$this->assertEquals($expected, Debug::path($path));
	}

	/**
	 * Provides test data for test_dump()
	 *
	 * @return array
	 */
	public function provider_dump()
	{
		return [
			['foobar', 128, 10, '<small>string</small><span>(6)</span> "foobar"'],
			['foobar', 2, 10, '<small>string</small><span>(6)</span> "fo&nbsp;&hellip;"'],
			[NULL, 128, 10, '<small>NULL</small>'],
			[TRUE, 128, 10, '<small>bool</small> TRUE'],
			[['foobar'], 128, 10, "<small>array</small><span>(1)</span> <span>(\n    0 => <small>string</small><span>(6)</span> \"foobar\"\n)</span>"],
			[new StdClass, 128, 10, "<small>object</small> <span>stdClass(0)</span> <code>{\n}</code>"],
			["fo\x6F\xFF\x00bar\x8F\xC2\xB110", 128, 10, '<small>string</small><span>(10)</span> "foobar±10"'],
			[['level1' => ['level2' => ['level3' => ['level4' => ['value' => 'something']]]]], 128, 4,
'<small>array</small><span>(1)</span> <span>(
    "level1" => <small>array</small><span>(1)</span> <span>(
        "level2" => <small>array</small><span>(1)</span> <span>(
            "level3" => <small>array</small><span>(1)</span> <span>(
                "level4" => <small>array</small><span>(1)</span> (
                    ...
                )
            )</span>
        )</span>
    )</span>
)</span>'],
		];
	}

	/**
	 * Tests Debug::dump()
	 *
	 * @test
	 * @dataProvider provider_dump
	 * @param object $exception exception to test
	 * @param string $expected  expected output
	 */
	public function test_dump($input, $length, $limit, $expected)
	{
		$this->assertEquals($expected, Debug::dump($input, $length, $limit));
	}

	/**
	 * @test
	 */
	public function test_vars_of_nothing()
	{
		$this->assertNull(Debug::vars());
	}

	/**
	 * @test
	 */
	public function test_dump_resources()
	{
		$file = fopen(__FILE__, 'r');

		try
		{
			$this->assertSame('<small>resource</small><span>(stream)</span> '.Debug::path(__FILE__), Debug::dump($file));
		}
		finally
		{
			fclose($file);
		}

		$this->assertSame('<small>resource</small><span>(stream-context)</span>', Debug::dump(stream_context_create()));
	}

	/**
	 * @test
	 */
	public function test_dump_stops_at_recursion_and_depth()
	{
		$array = ['value'];
		$array['self'] = & $array;

		$this->assertStringContainsString('*RECURSION*', Debug::dump($array));

		$object = new stdClass;
		$object->child = new stdClass;
		$object->child->name = 'deep';

		$dump = Debug::dump($object, 128, 1);
		$this->assertStringContainsString('...', $dump);
		$this->assertStringNotContainsString('deep', $dump);
	}

	/**
	 * @test
	 */
	public function test_source_of_an_unreadable_file()
	{
		$this->assertFalse(Debug::source(__DIR__.'/missing.php', 1));
	}

	/**
	 * @test
	 */
	public function test_trace_of_the_current_call()
	{
		$trace = Debug::trace();

		$this->assertSame('Kohana_Debug::trace', $trace[0]['function']);
		$this->assertSame('Kohana_DebugTest->test_trace_of_the_current_call', $trace[1]['function']);
	}

	/**
	 * @test
	 */
	public function test_trace_names_the_arguments_it_can()
	{
		$trace = Debug::trace([
			['line' => 1],
			['file' => __FILE__, 'line' => 2, 'function' => 'include', 'args' => ['/app/file.php', 'extra']],
			['function' => 'require'],
			['function' => 'kohana_debugtest_function', 'args' => ['a', 'more']],
			['function' => 'count', 'class' => 'ArrayObject', 'type' => '->', 'args' => ['first']],
			['function' => 'strlen', 'class' => 'Kohana_DebugTest_Magic', 'type' => '::', 'args' => ['name', ['argument']]],
			['function' => '{closure}', 'args' => ['value']],
		]);

		$this->assertSame([
			['include', ['/app/file.php']],
			['require', []],
			['kohana_debugtest_function', ['first' => 'a', 1 => 'more']],
			['ArrayObject->count', ['first']],
			['Kohana_DebugTest_Magic::strlen', ['name' => 'name', 'arguments' => ['argument']]],
			['{closure}', ['value']],
		], array_map(function ($step) {
			return [$step['function'], $step['args']];
		}, $trace));

		$this->assertSame(__FILE__, $trace[0]['file']);
		$this->assertSame(2, $trace[0]['line']);
		$this->assertIsString($trace[0]['source']);
	}

	/**
	 * @test
	 */
	public function test_dump_shows_the_visibility_of_properties()
	{
		$dump = Debug::dump(new Kohana_DebugTest_Visibility);

		$this->assertStringContainsString('<small>public</small> shown', $dump);
		$this->assertStringContainsString('<small>protected</small> guarded', $dump);
		$this->assertStringContainsString('<small>private</small> hidden', $dump);
	}

	/**
	 * @test
	 */
	public function test_dump_of_an_object_that_holds_itself()
	{
		$object = new stdClass;
		$object->self = $object;

		$this->assertStringContainsString('*RECURSION*', Debug::dump($object));
	}
}

/**
 * A function with one named parameter
 */
function kohana_debugtest_function($first)
{
	return $first;
}

/**
 * Handles calls to methods it does not have
 */
class Kohana_DebugTest_Magic
{
	public function __call($name, $arguments)
	{
		return NULL;
	}
}

/**
 * Has properties of every visibility
 */
class Kohana_DebugTest_Visibility
{
	public $shown = 1;

	protected $guarded = 2;

	private $hidden = 3;
}
