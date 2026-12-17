<?php
/**
 * Tests the helpers Unittest_TestCase gives tests
 *
 * @package    Kohana/Unittest
 * @group      kohana
 * @group      kohana.unittest
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Unittest_TestCaseTest extends Unittest_TestCase
{
	/**
	 * @test
	 */
	public function test_read_attribute_of_any_visibility()
	{
		$object = new Kohana_Unittest_TestCaseTest_Child;

		$this->assertSame('private of the parent', static::readAttribute($object, 'hidden'));
		$this->assertSame(['a', 'b'], static::readAttribute($object, 'list'));
		$this->assertSame('static', static::readAttribute('Kohana_Unittest_TestCaseTest_Child', 'shared'));
	}

	/**
	 * @test
	 */
	public function test_attribute_assertions()
	{
		$object = new Kohana_Unittest_TestCaseTest_Child;

		$this->assertAttributeSame('private of the parent', 'hidden', $object);
		$this->assertAttributeNotSame('other', 'hidden', $object);
		$this->assertAttributeContains('parent', 'hidden', $object);
		$this->assertAttributeContains('a', 'list', $object);
		$this->assertAttributeNotContains('child', 'hidden', $object);
		$this->assertAttributeNotContains('c', 'list', $object);
	}

	/**
	 * @test
	 */
	public function test_dir_separator()
	{
		$this->assertSame('a'.DIRECTORY_SEPARATOR.'b'.DIRECTORY_SEPARATOR.'c', $this->dirSeparator('a/b/c'));
	}
}

class Kohana_Unittest_TestCaseTest_Parent
{
	private $hidden = 'private of the parent';
}

class Kohana_Unittest_TestCaseTest_Child extends Kohana_Unittest_TestCaseTest_Parent
{
	protected $list = ['a', 'b'];

	protected static $shared = 'static';
}
