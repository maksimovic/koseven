<?php
/**
 * Runs every benchmark of the codebench module once
 *
 * @package    Kohana/Codebench
 * @group      kohana
 * @group      kohana.codebench
 * @category   Test
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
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
}
