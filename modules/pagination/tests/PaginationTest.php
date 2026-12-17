<?php
/**
 * Tests Pagination
 *
 * @package    Kohana/Pagination
 * @group      kohana
 * @group      kohana.pagination
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_PaginationTest extends Unittest_TestCase
{
	public function setUp(): void
	{
		parent::setUp();

		$this->setEnvironment([
			'Kohana::$base_url'   => '/',
			'Kohana::$index_file' => FALSE,
		]);
	}

	/**
	 * Executes a request for this URI and returns the pagination its
	 * controller made from it
	 *
	 * @param   string  $uri
	 * @param   array   $config
	 * @return  Pagination
	 */
	protected function _pagination($uri, array $config)
	{
		$route = new Route('items(/<page>)', ['page' => '\d+']);
		$route->defaults(['controller' => 'Unittest_Pagination', 'action' => 'index']);

		Controller_Unittest_Pagination::$config = $config;
		(new Request($uri, [], TRUE, [$route]))->execute();

		return Controller_Unittest_Pagination::$pagination;
	}

	/**
	 * @test
	 */
	public function test_pages_from_the_query_string()
	{
		$pagination = $this->_pagination('items?page=3', ['total_items' => 95]);

		$this->assertSame(3, $pagination->current_page);
		$this->assertSame(95, $pagination->total_items);
		$this->assertSame(10, $pagination->items_per_page);
		$this->assertSame(10, $pagination->total_pages);
		$this->assertSame(21, $pagination->current_first_item);
		$this->assertSame(30, $pagination->current_last_item);
		$this->assertSame(2, $pagination->previous_page);
		$this->assertSame(4, $pagination->next_page);
		$this->assertSame(1, $pagination->first_page);
		$this->assertSame(10, $pagination->last_page);
		$this->assertSame(20, $pagination->offset);
		$this->assertNull($pagination->no_such_property);

		$this->assertSame('/items', $pagination->url(1));
		$this->assertSame('/items?page=4', $pagination->url(4));
		$this->assertSame('/items', $pagination->url(-5));
	}

	/**
	 * @test
	 */
	public function test_first_and_last_page()
	{
		$first = $this->_pagination('items', ['total_items' => 25]);

		$this->assertSame(1, $first->current_page);
		$this->assertFalse($first->previous_page);
		$this->assertFalse($first->first_page);
		$this->assertSame(2, $first->next_page);

		$last = $this->_pagination('items?page=99', ['total_items' => 25]);

		$this->assertSame(3, $last->current_page);
		$this->assertSame(21, $last->current_first_item);
		$this->assertSame(25, $last->current_last_item);
		$this->assertFalse($last->next_page);
		$this->assertFalse($last->last_page);
	}

	/**
	 * @test
	 */
	public function test_no_items()
	{
		$pagination = $this->_pagination('items?page=2', ['total_items' => -3, 'items_per_page' => 0]);

		$this->assertSame(1, $pagination->current_page);
		$this->assertSame(0, $pagination->total_items);
		$this->assertSame(1, $pagination->items_per_page);
		$this->assertSame(0, $pagination->total_pages);
		$this->assertSame(0, $pagination->current_first_item);
		$this->assertSame('', $pagination->render());
		$this->assertSame('', (string) $pagination);
	}

	/**
	 * @test
	 */
	public function test_pages_from_the_route()
	{
		$pagination = $this->_pagination('items/2?sort=name', [
			'current_page' => ['source' => 'route', 'key' => 'page'],
			'total_items'  => 50,
		]);

		$this->assertSame(2, $pagination->current_page);
		$this->assertSame('/items?sort=name', $pagination->url(1));
		$this->assertSame('/items/3?sort=name', $pagination->url(3));
	}

	/**
	 * @test
	 */
	public function test_page_given_in_the_configuration()
	{
		$pagination = $this->_pagination('items?page=2', [
			'current_page' => ['source' => 'query_string', 'key' => 'page', 'page' => 4],
			'total_items'  => 50,
		]);

		$this->assertSame(4, $pagination->current_page);
	}

	/**
	 * @test
	 */
	public function test_first_page_in_url()
	{
		$pagination = $this->_pagination('items', ['total_items' => 50, 'first_page_in_url' => TRUE]);

		$this->assertSame('/items?page=1', $pagination->url(1));
	}

	/**
	 * @test
	 */
	public function test_url_of_an_unknown_source()
	{
		$pagination = $this->_pagination('items', [
			'current_page' => ['source' => 'unknown', 'key' => 'page'],
			'total_items'  => 50,
		]);

		$this->assertSame(1, $pagination->current_page);
		$this->assertSame('#', $pagination->url(2));
	}

	/**
	 * @return  array
	 */
	public function provider_valid_page()
	{
		return [
			['1', TRUE],
			[5, TRUE],
			['5', TRUE],
			['6', FALSE],
			['0', FALSE],
			['-1', FALSE],
			['two', FALSE],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_valid_page
	 */
	public function test_valid_page($page, $expected)
	{
		$pagination = $this->_pagination('items', ['total_items' => 50]);

		$this->assertSame($expected, $pagination->valid_page($page));
	}

	/**
	 * @test
	 */
	public function test_setting_a_property_sets_the_pagination_up_again()
	{
		$pagination = $this->_pagination('items?page=3', ['total_items' => 95]);

		$pagination->items_per_page = 20;

		$this->assertSame(5, $pagination->total_pages);
		$this->assertSame(3, $pagination->current_page);
		$this->assertSame(40, $pagination->offset);

		$pagination->setup(['view' => 'pagination/floating']);

		$this->assertSame(5, $pagination->total_pages);
	}

	/**
	 * @test
	 */
	public function test_render_basic()
	{
		$html = $this->_pagination('items?page=3', ['total_items' => 95])->render();

		$this->assertStringContainsString('<strong>3</strong>', $html);
		$this->assertStringContainsString('<a href="/items" rel="first">First</a>', $html);
		$this->assertStringContainsString('<a href="/items?page=2" rel="prev">Previous</a>', $html);
		$this->assertStringContainsString('<a href="/items?page=4" rel="next">Next</a>', $html);
		$this->assertStringContainsString('<a href="/items?page=10" rel="last">Last</a>', $html);
		$this->assertStringContainsString('<a href="/items?page=9">9</a>', $html);
	}

	/**
	 * @test
	 */
	public function test_render_floating()
	{
		$pagination = $this->_pagination('items?page=25', ['total_items' => 500]);

		$html = $pagination->render('pagination/floating');

		$this->assertStringContainsString('<strong>25</strong>', $html);
		$this->assertStringContainsString('<a href="/items?page=20">20</a>', $html);
		$this->assertStringContainsString('<a href="/items?page=50">50</a>', $html);
		$this->assertStringNotContainsString('<a href="/items?page=10">10</a>', $html);
		$this->assertStringContainsString('&hellip;', $html);

		$this->assertSame($html, $pagination->render(View::factory('pagination/floating')));
	}

	/**
	 * @test
	 */
	public function test_request_route_and_parameters()
	{
		$pagination = $this->_pagination('items/2', ['total_items' => 50]);
		$request = $pagination->request();

		$this->assertInstanceOf('Request', $request);
		$this->assertSame($request->route(), $pagination->route());
		$this->assertSame(['page' => '2', 'controller' => 'Unittest_Pagination', 'action' => 'index', 'directory' => ''], $pagination->route_params());

		$other = new Request('items?page=4');
		$route = new Route('list');

		$this->assertSame($pagination, $pagination->request($other));
		$this->assertSame($pagination, $pagination->route($route));
		$this->assertSame($pagination, $pagination->route_params([]));

		$this->assertSame($other, $pagination->request());
		$this->assertSame($route, $pagination->route());
		$this->assertSame([], $pagination->route_params());
		$this->assertSame('/list?page=2', $pagination->url(2));
	}

	/**
	 * @test
	 */
	public function test_query()
	{
		$pagination = $this->_pagination('items?sort=name', ['total_items' => 50]);

		$this->assertSame('?sort=name', $pagination->query());
		$this->assertSame('?sort=name&page=2', $pagination->query(['page' => 2]));
		$this->assertSame('?sort=name', $pagination->query(['page' => NULL]));

		$pagination->request(new Request('items'));

		$this->assertSame('', $pagination->query());
		$this->assertSame('', $pagination->query(['page' => NULL]));
	}

	/**
	 * @test
	 */
	public function test_current_request_and_configuration_groups()
	{
		$this->setEnvironment([
			'Request::$current'  => new Request('items'),
			'pagination.compact' => ['group' => 'default', 'items_per_page' => 5],
		]);

		$pagination = Pagination::factory(['group' => 'compact', 'total_items' => 50]);

		$this->assertSame(Request::$current, $pagination->request());
		$this->assertSame(5, $pagination->items_per_page);
		$this->assertSame(10, $pagination->total_pages);
		$this->assertSame(['items_per_page' => 5] + Kohana::$config->load('pagination.default'), $pagination->config_group('compact'));
	}

	/**
	 * @test
	 */
	public function test_converting_to_a_string_shows_the_error_page_when_rendering_fails()
	{
		$process = proc_open(
			[PHP_BINARY, MODPATH.'pagination/tests/test_data/pagination_render.php'],
			[['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
			$pipes,
			DOCROOT
		);

		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
		fclose($pipes[1]);
		fclose($pipes[2]);

		$this->assertSame(1, proc_close($process));
		$this->assertStringContainsString('<span class="type">View_Exception [', $output);
		$this->assertStringContainsString('The requested view unittest/no_such_view could not be found', $output);
	}
}

class Controller_Unittest_Pagination extends Controller
{
	/**
	 * @var  array  configuration of the pagination the next request makes
	 */
	public static $config = [];

	/**
	 * @var  Pagination  the pagination the last request made
	 */
	public static $pagination;

	public function action_index()
	{
		static::$pagination = Pagination::factory(static::$config, $this->request);
	}

}
