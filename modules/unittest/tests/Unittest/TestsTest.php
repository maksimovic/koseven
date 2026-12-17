<?php
/**
 * Tests how Unittest_Tests builds the test suite
 *
 * @package    Kohana/Unittest
 * @group      kohana
 * @group      kohana.unittest
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Unittest_TestsTest extends Unittest_TestCase
{
	/**
	 * Returns the files a suite was told to measure the coverage of
	 *
	 * @param   Unittest_TestSuite  $suite
	 * @return  array
	 */
	protected function _whitelisted(Unittest_TestSuite $suite)
	{
		$calls = new ReflectionProperty('Kohana_Unittest_TestSuite', '_filter_calls');
		PHP_VERSION_ID < 80100 AND $calls->setAccessible(TRUE);

		return $calls->getValue($suite)['addFileToWhitelist'];
	}

	/**
	 * @return  array  the class files of the pagination module
	 */
	protected function _pagination_files()
	{
		return [
			realpath(MODPATH.'pagination/classes/Kohana/Pagination.php'),
			realpath(MODPATH.'pagination/classes/Pagination.php'),
		];
	}

	/**
	 * @test
	 */
	public function test_add_tests()
	{
		$ds = DIRECTORY_SEPARATOR;
		$dir = MODPATH.'unittest'.$ds.'tests'.$ds.'test_data'.$ds.'suite'.$ds;

		$suite = new Unittest_TestSuite;

		Unittest_Tests::addTests($suite, [
			'tests'.$ds.'test_data' => [
				'tests'.$ds.'test_data'.$ds.'Skipped.php' => $dir.'Skipped.php',
			],
			'tests'.$ds.'suite' => [
				'tests'.$ds.'suite'.$ds.'SampleFixtureTest.php'     => $dir.'SampleFixtureTest.php',
				'tests'.$ds.'suite'.$ds.'SampleFixtureTestCase.php' => $dir.'SampleFixtureTestCase.php',
				'tests'.$ds.'suite'.$ds.'readme.txt'                => $dir.'readme.txt',
			],
		]);

		$this->assertCount(1, $suite);
		$this->assertTrue(class_exists('Kohana_Unittest_SampleFixtureTestCase', FALSE));
		$this->assertFalse(class_exists('Kohana_Unittest_SkippedFixture', FALSE));

		$result = $suite->run();

		$this->assertSame(1, $result->count());
		$this->assertTrue($result->wasSuccessful());
	}

	/**
	 * @test
	 */
	public function test_whitelist_of_directories()
	{
		$suite = new Unittest_TestSuite;

		Unittest_Tests::whitelist([MODPATH.'pagination'], $suite);

		$this->assertEqualsCanonicalizing($this->_pagination_files(), $this->_whitelisted($suite));
	}

	/**
	 * @test
	 */
	public function test_whitelist_needs_a_suite()
	{
		$this->expectException(Kohana_Exception::class);
		$this->expectExceptionMessage('Unittest_Tests::whitelist() needs a Unittest_TestSuite to add the files to');

		Unittest_Tests::whitelist([MODPATH.'pagination']);
	}

	/**
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_suite_holds_the_tests()
	{
		$suite = Unittest_Tests::suite();

		$this->assertInstanceOf(Unittest_TestSuite::class, $suite);
		$this->assertGreaterThan(0, count($suite));
	}

	/**
	 * @test
	 */
	public function test_whitelist_from_the_configuration()
	{
		$suite = new Unittest_TestSuite;

		$this->setEnvironment(['unittest.whitelist' => ['app' => FALSE, 'modules' => ['pagination'], 'system' => FALSE]]);
		Unittest_Tests::whitelist(NULL, $suite);

		$this->assertEqualsCanonicalizing($this->_pagination_files(), $this->_whitelisted($suite));
	}

	/**
	 * @test
	 */
	public function test_whitelist_of_all_modules_and_the_system()
	{
		$suite = new Unittest_TestSuite;

		$this->setEnvironment(['unittest.whitelist' => ['app' => TRUE, 'modules' => ['pagination', TRUE], 'system' => TRUE]]);
		Unittest_Tests::whitelist(NULL, $suite);

		$files = $this->_whitelisted($suite);

		$this->assertContains(realpath(MODPATH.'cache/classes/Kohana/Cache.php'), $files);
		$this->assertContains(realpath(SYSPATH.'classes/Kohana/Arr.php'), $files);
	}

	/**
	 * @test
	 */
	public function test_whitelist_without_modules()
	{
		$suite = new Unittest_TestSuite;

		$this->setEnvironment(['unittest.whitelist' => ['app' => FALSE, 'modules' => [FALSE], 'system' => FALSE]]);
		Unittest_Tests::whitelist(NULL, $suite);

		$this->assertSame([], $this->_whitelisted($suite));
	}

	/**
	 * @test
	 */
	public function test_autoload_finds_classes_among_the_tests()
	{
		Unittest_Tests::autoload('Auth_DriverTestCase');
		Unittest_Tests::autoload('Unittest_No_Such_Class');

		$this->assertTrue(class_exists('Auth_DriverTestCase', FALSE));
		$this->assertFalse(class_exists('Unittest_No_Such_Class', FALSE));
	}

	/**
	 * @test
	 */
	public function test_configure_environment_removes_the_handlers()
	{
		$error_handler = function () { return FALSE; };
		$exception_handler = function () {};

		$previous_error_handler = set_error_handler($error_handler);
		$previous_exception_handler = set_exception_handler($exception_handler);

		Unittest_Tests::configure_environment();

		$this->assertSame($previous_error_handler, set_error_handler($error_handler));
		restore_error_handler();
		$this->assertSame($previous_exception_handler, set_exception_handler($exception_handler));
		restore_exception_handler();
	}

	/**
	 * @test
	 */
	public function test_suite_adds_its_files_to_the_coverage_filter()
	{
		$filter = new SebastianBergmann\CodeCoverage\Filter;
		$driver = $this->createMock(SebastianBergmann\CodeCoverage\Driver\Driver::class);

		$result = new PHPUnit\Framework\TestResult;
		$result->setCodeCoverage(new SebastianBergmann\CodeCoverage\CodeCoverage($driver, $filter));

		$suite = new Unittest_TestSuite;
		$suite->addFileToWhitelist(__FILE__);
		$suite->run($result);

		$this->assertSame([__FILE__], $filter->files());
	}

	/**
	 * @test
	 */
	public function test_mysql_config_without_a_mysql_host()
	{
		$host = getenv('KOSEVEN_TEST_MYSQL_HOST');
		putenv('KOSEVEN_TEST_MYSQL_HOST');

		try
		{
			$this->assertNull(Unittest_Helpers::mysql_config('PDO'));
		}
		finally
		{
			$host === FALSE OR putenv('KOSEVEN_TEST_MYSQL_HOST='.$host);
		}
	}
}
