<?php
/**
 * Tests Controller and Controller_Template
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.controller
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ControllerTest extends Unittest_TestCase
{
	protected static $old_modules = [];

	public static function setUpBeforeClass(): void
	{
		self::$old_modules = Kohana::modules();

		Kohana::modules(self::$old_modules + ['test_views' => realpath(__DIR__.'/../test_data/')]);
	}

	public static function tearDownAfterClass(): void
	{
		Kohana::modules(self::$old_modules);
	}

	/**
	 * @test
	 */
	public function test_redirect()
	{
		try
		{
			Controller::redirect('http://example.com/next', 301);
			$this->fail('HTTP_Exception_301 not thrown');
		}
		catch (HTTP_Exception_301 $e)
		{
			$this->assertSame('http://example.com/next', $e->location());
		}
	}

	/**
	 * @test
	 */
	public function test_check_cache()
	{
		$controller = new Controller_Unittest_Template(Request::factory('/')->headers('if-none-match', '"etag"'), Response::factory());

		$this->expectException(HTTP_Exception_304::class);

		$controller->cache('"etag"');
	}

	/**
	 * @test
	 */
	public function test_template_is_rendered_into_the_response()
	{
		$response = Response::factory();
		$controller = new Controller_Unittest_Template(Request::factory('/'), $response);

		$controller->before();
		$this->assertInstanceOf('View', $controller->template);

		$controller->template->set(['greeting' => 'Hello', 'name' => 'template']);
		$controller->after();

		$this->assertSame('Hello, template', trim($response->body()));
	}

	/**
	 * @test
	 */
	public function test_template_is_left_alone_without_auto_render()
	{
		$response = Response::factory()->body('unchanged');
		$controller = new Controller_Unittest_Template(Request::factory('/'), $response);
		$controller->auto_render = FALSE;

		$controller->before();
		$controller->after();

		$this->assertSame('unittest/greeting', $controller->template);
		$this->assertSame('unchanged', $response->body());
	}
}

/**
 * Renders the greeting view, and hands out the cache check
 */
class Controller_Unittest_Template extends Controller_Template
{
	public $template = 'unittest/greeting';

	public function cache($etag)
	{
		return $this->check_cache($etag);
	}
}
