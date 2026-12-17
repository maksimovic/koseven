<?php
/**
 * Tests Unittest_TestCase::ignoreDeprecations()
 *
 * @package    Kohana/UnitTest
 * @group      kohana
 * @group      kohana.unittest
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Unittest_DeprecationsTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_matching_deprecations_are_ignored()
	{
		$this->ignoreDeprecations('/^Function ignored_\w+\(\) is deprecated/');

		trigger_error('Function ignored_call() is deprecated', E_USER_DEPRECATED);

		$this->addToAssertionCount(1);
	}

	/**
	 * @test
	 */
	public function test_other_deprecations_still_fail()
	{
		$this->ignoreDeprecations('/^Function ignored_\w+\(\) is deprecated/');

		try
		{
			trigger_error('Function other_call() is deprecated', E_USER_DEPRECATED);

			$this->fail('The deprecation was ignored');
		}
		catch (PHPUnit\Framework\Error\Deprecated $e)
		{
			$this->assertSame('Function other_call() is deprecated', $e->getMessage());
		}
	}

	/**
	 * @test
	 */
	public function test_other_errors_still_fail()
	{
		$this->ignoreDeprecations('/.*/');

		try
		{
			trigger_error('A warning', E_USER_WARNING);

			$this->fail('The warning was ignored');
		}
		catch (PHPUnit\Framework\Error\Warning $e)
		{
			$this->assertSame('A warning', $e->getMessage());
		}
	}

	/**
	 * The handler ends with the test that installed it
	 *
	 * @test
	 * @depends test_matching_deprecations_are_ignored
	 */
	public function test_handler_ends_with_its_test()
	{
		try
		{
			trigger_error('Function ignored_call() is deprecated', E_USER_DEPRECATED);

			$this->fail('The deprecation was ignored after its test');
		}
		catch (PHPUnit\Framework\Error\Deprecated $e)
		{
			$this->assertSame('Function ignored_call() is deprecated', $e->getMessage());
		}
	}
}
