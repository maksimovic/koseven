<?php
/**
 * Tests the userguide's API browser classes: Kodoc, Kodoc_Class, Kodoc_Method,
 * Kodoc_Method_Param, Kodoc_Property and Kodoc_Missing
 *
 * @package    Kohana/Userguide
 * @group      kohana
 * @group      kohana.userguide
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Userguide_ApiTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_properties_are_sorted_by_visibility_then_name()
	{
		$names = array_map(function ($property)
		{
			return $property->property->name;
		}, Kodoc_Class::factory('Userguide_ApiTest_Child')->properties());

		$this->assertSame(['alpha', 'instance', 'beta', 'epsilon', 'delta', 'gamma'], $names);
	}

	/**
	 * @test
	 */
	public function test_methods_are_sorted_by_visibility_then_declaring_class_then_name()
	{
		$names = array_map(function ($method)
		{
			return $method->method->name;
		}, Kodoc_Class::factory('Userguide_ApiTest_Child')->methods());

		$this->assertSame(['documented', 'own', 'inherited', 'eta', 'theta', 'iota', 'zeta'], $names);
	}

	/**
	 * usort() picks the order of each comparison, so both orders are tested
	 *
	 * @test
	 */
	public function test_method_sort_puts_the_classs_own_method_first_in_either_order()
	{
		$class = Kodoc_Class::factory('Userguide_ApiTest_Child');
		$own = new ReflectionMethod('Userguide_ApiTest_Child', 'own');
		$inherited = new ReflectionMethod('Userguide_ApiTest_Child', 'inherited');

		$sort = new ReflectionMethod('Kodoc_Class', '_method_sort');
		PHP_VERSION_ID < 80100 AND $sort->setAccessible(TRUE);

		$this->assertSame(-1, $sort->invoke($class, $own, $inherited));
		$this->assertSame(1, $sort->invoke($class, $inherited, $own));
	}

	/**
	 * @test
	 */
	public function test_method_without_a_comment_uses_the_comment_of_its_parent()
	{
		$this->assertSame('<p>Documented in the parent only</p>', trim((new Kodoc_Method('Userguide_ApiTest_Child', 'documented'))->description));
	}

	/**
	 * @test
	 */
	public function test_param_without_a_description()
	{
		$this->assertSame('$value', trim((string) new Kodoc_Method_Param(['Userguide_ApiTest_Child', 'own'], 0)));
	}

	/**
	 * @test
	 */
	public function test_static_property_holding_an_object()
	{
		$this->setEnvironment(['Userguide_ApiTest_Child::$instance' => new ArrayObject]);

		$this->assertSame('<pre>object ArrayObject()</pre>', (new Kodoc_Property('Userguide_ApiTest_Child', 'instance'))->value);
	}

	/**
	 * @test
	 */
	public function test_missing_namespaced_class_is_made_up_and_flagged()
	{
		Kodoc_Missing::create_class('Unittest\Userguide\Missing');

		$this->assertTrue(is_subclass_of('Unittest\Userguide\Missing', 'Kodoc_Missing'));
		$this->assertStringContainsString('This class, or a class parent, could not be', Kodoc_Class::factory('Unittest\Userguide\Missing')->description());
	}

	/**
	 * @test
	 */
	public function test_links_to_constants()
	{
		$this->assertStringContainsString('#constant:VERSION', Kodoc::link_class_member([1 => 'Kohana::VERSION', 2 => 'Kohana', 3 => 'VERSION']));
	}

	/**
	 * @test
	 */
	public function test_classes_of_listed_packages_are_shown()
	{
		$this->setEnvironment(['userguide.api_packages' => 'Unittest/Other,Kohana']);

		$this->assertTrue(Kodoc::show_class(Kodoc_Class::factory('Kohana_Arr')));
	}

	/**
	 * A module of its own, with a guide menu that has sections and a class
	 * without a package, in a process of its own as the module stays loaded
	 *
	 * @test
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_module_guide_titles_and_classes_without_a_package()
	{
		$directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'koseven_guide_'.uniqid();

		mkdir($directory.'/guide/unittestguide', 0777, TRUE);
		mkdir($directory.'/classes/Unittest', 0777, TRUE);
		file_put_contents($directory.'/guide/unittestguide/menu.md', "- **Section**\n   - [Page Title](page)\n");
		file_put_contents($directory.'/classes/Unittest/Nopackage.php', "<?php\nclass Unittest_Nopackage {}\n");

		try
		{
			Kohana::modules(Kohana::modules() + ['unittestguide' => $directory.DIRECTORY_SEPARATOR]);

			$request = new Request('guide/unittestguide/page');

			$params = new ReflectionProperty('Request', '_params');
			PHP_VERSION_ID < 80100 AND $params->setAccessible(TRUE);
			$params->setValue($request, ['module' => 'unittestguide', 'page' => 'page']);

			$controller = new Controller_Userguide($request, new Response);

			$this->assertSame('Section', $controller->section('page'));
			$this->assertSame('missing', $controller->section('missing'));
			$this->assertSame('Page Title', $controller->title('page'));
			$this->assertSame('missing', $controller->title('missing'));

			$this->assertStringContainsString('[Unknown]', Kodoc::menu()->render());
		}
		finally
		{
			unlink($directory.'/guide/unittestguide/menu.md');
			unlink($directory.'/classes/Unittest/Nopackage.php');
			rmdir($directory.'/guide/unittestguide');
			rmdir($directory.'/guide');
			rmdir($directory.'/classes/Unittest');
			rmdir($directory.'/classes');
			rmdir($directory);
		}
	}
}

class Userguide_ApiTest_Parent
{
	public function inherited()
	{
	}

	/**
	 * Documented in the parent only
	 */
	public function documented()
	{
	}
}

class Userguide_ApiTest_Child extends Userguide_ApiTest_Parent
{
	public static $instance;

	private $gamma;

	protected $beta;

	public $alpha;

	private $delta;

	protected $epsilon;

	private function zeta()
	{
	}

	protected function eta()
	{
	}

	public function own($value)
	{
	}

	public function documented()
	{
	}

	protected function theta()
	{
	}

	private function iota()
	{
	}
}
