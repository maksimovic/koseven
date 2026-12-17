<?php
/**
 * Tests Controller_Codebench through requests to its route
 *
 * @package    Kohana/Codebench
 * @group      kohana
 * @group      kohana.codebench
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Codebench_ControllerTest extends Unittest_TestCase
{
	/**
	 * @param   string  $uri
	 * @return  Response
	 */
	protected function _request($uri)
	{
		return (new Request($uri, [], TRUE, [Route::get('codebench')]))->execute();
	}

	/**
	 * @test
	 */
	public function test_runs_the_benchmark_it_is_given()
	{
		$response = $this->_request('codebench/Bench_Transliterate');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('Bench_Transliterate', $response->body());
		$this->assertStringContainsString('bench_utf8', $response->body());
		$this->assertStringNotContainsString('<script src=', $response->body());
	}

	/**
	 * @test
	 */
	public function test_page_without_a_class_shows_the_form()
	{
		$response = $this->_request('codebench');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('<form', $response->body());
	}

	/**
	 * @test
	 */
	public function test_class_that_is_not_a_benchmark_shows_the_form_only()
	{
		$response = $this->_request('codebench/Bench_Unittest_Missing');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('Bench_Unittest_Missing', $response->body());
		$this->assertStringNotContainsString('bench_utf8', $response->body());
	}

	/**
	 * @test
	 */
	public function test_posted_class_redirects_to_its_page()
	{
		$this->setEnvironment([
			'_POST'               => ['class' => ' Bench_Transliterate '],
			'Request::$initial'   => new Request('codebench'),
			'Kohana::$base_url'   => '/',
			'Kohana::$index_file' => FALSE,
			'HTTP_HOST'           => 'bench.example.com',
			'url.trusted_hosts'   => ['bench\\.example\\.com'],
		]);

		$response = $this->_request('codebench');

		$this->assertSame(302, $response->status());
		$this->assertSame('http://bench.example.com/codebench/Bench_Transliterate', $response->headers('location'));
	}
}
