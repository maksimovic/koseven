<?php
/**
 * Runs every benchmark of the codebench module once
 *
 * @package    Kohana/Codebench
 * @group      kohana
 * @group      kohana.codebench
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Codebench_BenchmarksTest extends Unittest_TestCase
{
	/**
	 * Provides the benchmark classes of the module
	 *
	 * @return array
	 */
	public function provider_benchmarks()
	{
		$benchmarks = [];

		foreach (glob(MODPATH.'codebench/classes/Bench/*.php') as $file)
		{
			$benchmarks[] = ['Bench_'.basename($file, '.php')];
		}

		return $benchmarks;
	}

	/**
	 * Every method of a benchmark runs on every subject without an error
	 *
	 * @test
	 * @dataProvider provider_benchmarks
	 */
	public function test_benchmark_runs($class)
	{
		$benchmark = new $class;
		$benchmark->loops = 1;

		$results = $benchmark->run();

		$this->assertSame($class, $results['class']);
		$this->assertNotEmpty($results['benchmarks']);
	}

	/**
	 * @test
	 */
	public function test_benchmark_without_subjects_runs_once_on_null()
	{
		$benchmark = new Kohana_Codebench_BenchmarksTest_Echo;

		$results = $benchmark->run();

		$this->assertSame(['NULL' => NULL], $benchmark->subjects);
		$this->assertArrayHasKey('bench_echo', $results['benchmarks']);
	}

	/**
	 * @test
	 */
	public function test_date_span_outputs()
	{
		$an_hour_ago = time() - Date::HOUR;

		$this->assertFalse(Bench_DateSpan::bench_span_original($an_hour_ago, NULL, 'output'));
		$this->assertSame(1, Bench_DateSpan::bench_span_original($an_hour_ago, $an_hour_ago + Date::HOUR, 'hours'));
		$this->assertSame(1, Bench_DateSpan::bench_span_use_array($an_hour_ago, $an_hour_ago + Date::HOUR, 'hours'));
	}

	/**
	 * @test
	 */
	public function test_user_func_array_with_four_arguments()
	{
		$this->assertNull((new Bench_UserFuncArray)->bench_count_args([1, 2, 3, 4]));
	}

	/**
	 * @test
	 */
	public function test_valid_url_regex_rejects_a_hostname_that_is_too_long()
	{
		$this->assertFalse((new Bench_ValidURL)->bench_regex('http://'.str_repeat(str_repeat('a', 63).'.', 4).'com/'));
	}
}

class Kohana_Codebench_BenchmarksTest_Echo extends Codebench
{
	public $loops = 1;

	public function bench_echo($subject)
	{
		return $subject;
	}
}
