<?php
/**
 * Tests the pages of the user guide and the API browser
 *
 * @package    Kohana/Userguide
 * @group      kohana
 * @group      kohana.userguide
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Userguide_PagesTest extends Unittest_TestCase
{
	public function setUp(): void
	{
		parent::setUp();

		$this->setEnvironment([
			'Kohana::$base_url'          => '/',
			'Kohana::$index_file'        => FALSE,
			'Kodoc_Markdown::$base_url'  => Kodoc_Markdown::$base_url,
			'Kodoc_Markdown::$image_url' => Kodoc_Markdown::$image_url,
			'Kodoc_Markdown::$show_toc'  => Kodoc_Markdown::$show_toc,
		]);
	}

	public function tearDown(): void
	{
		// The API browser makes up classes for names it cannot find
		spl_autoload_unregister(['Kodoc_Missing', 'create_class']);

		parent::tearDown();
	}

	/**
	 * @param   string  $uri
	 * @return  Response
	 */
	protected function _get($uri)
	{
		$routes = [Route::get('docs/media'), Route::get('docs/api'), Route::get('docs/guide')];

		return (new Request($uri, [], TRUE, $routes))->execute();
	}

	/**
	 * @test
	 */
	public function test_index_lists_the_modules()
	{
		$response = $this->_get('guide');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('<title>Userguide', $response->body());
		$this->assertStringContainsString('href="/guide/userguide"', $response->body());
		$this->assertStringContainsString('/guide-media/css/kodoc.css', $response->body());
	}

	/**
	 * @test
	 */
	public function test_index_leaves_disabled_modules_out()
	{
		$modules = Kohana::$config->load('userguide.modules');
		$modules['userguide']['enabled'] = FALSE;
		$this->setEnvironment(['userguide.modules' => $modules]);

		$response = $this->_get('guide');

		$this->assertSame(200, $response->status());
		$this->assertStringNotContainsString('href="/guide/userguide"', $response->body());
	}

	/**
	 * @test
	 */
	public function test_index_of_a_module()
	{
		$response = $this->_get('guide/userguide');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('<title>Userguide', $response->body());
		$this->assertStringContainsString('&copy; 2008–2014 Kohana Team', $response->body());
	}

	/**
	 * @test
	 */
	public function test_page_of_a_module()
	{
		$response = $this->_get('guide/userguide/adding/');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('<title>Adding your module', $response->body());
		$this->assertStringContainsString('<div class="page-toc">', $response->body());
	}

	/**
	 * @return  array
	 */
	public function provider_pages_not_found()
	{
		return [
			'index page by name' => ['guide/userguide/index', 'Userguide page not found'],
			'missing page'       => ['guide/userguide/missing', 'Userguide page not found'],
			'unknown module'     => ['guide/unknown', 'That module doesn\'t exist, or has userguide pages disabled.'],
			'missing class'      => ['guide-api/Unittest_No_Such_Class', 'That class was not found.'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_pages_not_found
	 */
	public function test_pages_not_found($uri, $message)
	{
		$response = $this->_get($uri);

		$this->assertSame(404, $response->status());
		$this->assertStringContainsString($message, $response->body());
	}

	/**
	 * @test
	 */
	public function test_api_table_of_contents()
	{
		$response = $this->_get('guide-api');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('Table of Contents', $response->body());
		$this->assertStringContainsString('href="/guide-api/Arr"', $response->body());
	}

	/**
	 * @test
	 */
	public function test_api_page_of_a_class()
	{
		$response = $this->_get('guide-api/Kohana_Arr');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('<title>Kohana_Arr', $response->body());
		$this->assertStringContainsString('id="get"', $response->body());
		$this->assertStringContainsString('$delimiter', $response->body());
		$this->assertStringContainsString('<div class="method-source">', $response->body());
		$this->assertStringContainsString('<span class="php-keyword">public static function ', $response->body());
	}

	/**
	 * @test
	 */
	public function test_api_page_of_a_class_with_parents_and_constants()
	{
		$response = $this->_get('guide-api/Image_GD');

		$this->assertSame(200, $response->status());
		$this->assertStringContainsString('IMAGEROTATE', $response->body());
		$this->assertStringContainsString('Kohana_Image_GD', $response->body());
		$this->assertStringContainsString('id="resize"', $response->body());
	}

	/**
	 * @test
	 */
	public function test_api_redirects_to_the_name_of_the_class()
	{
		$this->setEnvironment([
			'Request::$initial' => new Request('guide'),
			'HTTP_HOST'         => 'docs.example.com',
			'url.trusted_hosts' => ['docs\\.example\\.com'],
		]);

		$response = $this->_get('guide-api/kohana_arr');

		$this->assertSame(302, $response->status());
		$this->assertSame('http://docs.example.com/guide-api/Kohana_Arr', $response->headers('location'));
	}

	/**
	 * @test
	 */
	public function test_api_hides_classes_of_hidden_packages()
	{
		$this->setEnvironment(['userguide.api_packages' => 'Unittest/Visible']);

		$response = $this->_get('guide-api/Kohana_Arr');

		$this->assertSame(404, $response->status());
		$this->assertStringContainsString('That class is in package that is hidden.', $response->body());
	}

	/**
	 * @test
	 */
	public function test_media()
	{
		$response = $this->_get('guide-media/css/kodoc.css');

		$this->assertSame(200, $response->status());
		$this->assertSame('text/css', $response->headers('content-type'));
		$this->assertSame(file_get_contents(Kohana::find_file('media/guide', 'css/kodoc', 'css')), $response->body());

		$this->assertSame(404, $this->_get('guide-media/css/missing.css')->status());
	}

	/**
	 * @return array
	 */
	public function provider_pages_with_media()
	{
		return [
			'guide page' => ['guide/userguide/adding'],
			'API page'   => ['guide-api/Kohana_Arr'],
		];
	}

	/**
	 * @dataProvider provider_pages_with_media
	 *
	 * @param string $uri
	 */
	public function test_every_script_and_stylesheet_a_page_loads_is_served($uri)
	{
		preg_match_all('#(?:src|href)="/(guide-media/[^"]+)"#', $this->_get($uri)->body(), $matches);

		$this->assertContains('guide-media/js/kodoc.js', $matches[1]);
		$this->assertContains('guide-media/css/kodoc.css', $matches[1]);

		foreach ($matches[1] as $media)
		{
			$this->assertSame(200, $this->_get($media)->status(), $media);
		}
	}

	/**
	 * @test
	 */
	public function test_pages_load_no_script_from_another_site()
	{
		$this->assertDoesNotMatchRegularExpression('#<script[^>]+src="(https?:)?//#', $this->_get('guide/userguide/adding')->body());
	}
}
