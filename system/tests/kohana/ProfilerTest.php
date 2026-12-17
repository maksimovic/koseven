<?php
/**
 * Tests Profiler
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.profiler
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ProfilerTest extends Unittest_TestCase
{
	/**
	 * @var  ReflectionProperty
	 */
	protected $marks;

	/**
	 * @var  array  the marks before the test
	 */
	protected $saved_marks;

	public function setUp(): void
	{
		parent::setUp();

		$this->marks = new ReflectionProperty('Kohana_Profiler', '_marks');
		PHP_VERSION_ID < 80100 AND $this->marks->setAccessible(TRUE);
		$this->saved_marks = $this->marks->getValue();

		$this->configureFileCache();
		Kohana::cache('profiler_application_stats', NULL, 0);
	}

	public function tearDown(): void
	{
		$this->marks->setValue(NULL, $this->saved_marks);

		Kohana::cache('profiler_application_stats', NULL, 0);

		parent::tearDown();
	}

	/**
	 * Adds stopped marks of the unittest group, with these times and memory
	 *
	 * @param   array  $marks  [name, time, memory] for each mark, keyed by token
	 */
	protected function _marks(array $marks)
	{
		$all = $this->marks->getValue();

		foreach ($marks as $token => list($name, $time, $memory))
		{
			$all[$token] = [
				'group'        => 'unittest',
				'name'         => $name,
				'start_time'   => 100.0,
				'start_memory' => 1000,
				'stop_time'    => 100.0 + $time,
				'stop_memory'  => 1000 + $memory,
			];
		}

		$this->marks->setValue(NULL, $all);
	}

	/**
	 * @test
	 */
	public function test_marks_are_grouped_by_group_and_name()
	{
		$first = Profiler::start('Unittest', 'query');
		$second = Profiler::start('Unittest', 'query');
		$third = Profiler::start('Unittest', 42);
		Profiler::stop($first);

		$this->assertSame(['query' => [$first, $second], '42' => [$third]], Profiler::groups()['unittest']);

		Profiler::delete($second);
		Profiler::delete($third);

		$this->assertSame(['query' => [$first]], Profiler::groups()['unittest']);
	}

	/**
	 * @test
	 */
	public function test_total_of_a_running_or_stopped_mark()
	{
		$token = Profiler::start('unittest', 'mark');

		list($running) = Profiler::total($token);
		$this->assertGreaterThanOrEqual(0, $running);

		Profiler::stop($token);
		list($stopped, $memory) = Profiler::total($token);

		$this->assertGreaterThanOrEqual($running, $stopped);
		$this->assertSame([$stopped, $memory], Profiler::total($token));
		$this->assertIsInt($memory);
	}

	/**
	 * @test
	 */
	public function test_stats()
	{
		$this->_marks([
			'unittest/1' => ['query', 0.5, 300],
			'unittest/2' => ['query', 1.5, 100],
			'unittest/3' => ['query', 1.0, 200],
		]);

		$this->assertEquals([
			'min'     => ['time' => 0.5, 'memory' => 100],
			'max'     => ['time' => 1.5, 'memory' => 300],
			'total'   => ['time' => 3.0, 'memory' => 600],
			'average' => ['time' => 1.0, 'memory' => 200],
		], Profiler::stats(['unittest/1', 'unittest/2', 'unittest/3']));
	}

	/**
	 * @test
	 */
	public function test_group_stats()
	{
		$this->_marks([
			'unittest/1' => ['select', 0.5, 300],
			'unittest/2' => ['select', 1.5, 100],
			'unittest/3' => ['insert', 1.0, 600],
		]);

		$expected = [
			'unittest' => [
				'min'     => ['time' => 1.0, 'memory' => 400],
				'max'     => ['time' => 2.0, 'memory' => 600],
				'total'   => ['time' => 3.0, 'memory' => 1000],
				'average' => ['time' => 1.5, 'memory' => 500],
			],
		];

		$this->assertEquals($expected, Profiler::group_stats('unittest'));
		$this->assertEquals($expected, Profiler::group_stats(['unittest', 'missing']));
		$this->assertEquals($expected['unittest'], Profiler::group_stats()['unittest']);
	}

	/**
	 * @test
	 */
	public function test_application_stats_add_up_until_the_rollover()
	{
		$first = Profiler::application();

		$this->assertSame(1, $first['count']);
		$this->assertSame($first['current'], $first['min']);
		$this->assertSame($first['current'], $first['max']);
		$this->assertSame($first['current'], $first['average']);

		$second = Profiler::application();

		$this->assertSame(2, $second['count']);
		$this->assertEquals($first['current']['time'] + $second['current']['time'], $second['total']['time']);
		$this->assertSame($first['current']['time'], $second['min']['time']);
		$this->assertSame($second['current']['time'], $second['max']['time']);

		$this->setEnvironment(['Profiler::$rollover' => 1]);

		$this->assertSame(1, Profiler::application()['count']);
	}
}
