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

	/**
	 * @return array
	 */
	public function provider_tag_matchers()
	{
		$html = '<div id="main" class="box wide"><p class="intro">Hello <b>big</b> world</p>'
			.'<ul><li>one</li><li class="x">two</li><li>three</li></ul><span></span><em>after the span</em></div>';

		$xml = '<feed><Entry><title>First</title><summary><![CDATA[Fish & chips]]></summary></Entry></feed>';

		return [
			'tag'                         => [['tag' => 'p'], $html, TRUE],
			'tag in another case'         => [['tag' => 'P'], $html, TRUE],
			'missing tag'                 => [['tag' => 'table'], $html, FALSE],
			'id'                          => [['id' => 'main'], $html, TRUE],
			'other id'                    => [['id' => 'other'], $html, FALSE],
			'one class'                   => [['tag' => 'div', 'class' => 'wide'], $html, TRUE],
			'classes in any order'        => [['class' => 'wide box'], $html, TRUE],
			'missing class'               => [['class' => 'narrow'], $html, FALSE],
			'attribute'                   => [['tag' => 'p', 'attributes' => ['class' => 'intro']], $html, TRUE],
			'part of an attribute'        => [['tag' => 'div', 'attributes' => ['id' => 'mai']], $html, FALSE],
			'attribute regexp'            => [['tag' => 'div', 'attributes' => ['id' => 'regexp:/^ma/']], $html, TRUE],
			'attribute regexp, no match'  => [['tag' => 'div', 'attributes' => ['id' => 'regexp:/^x/']], $html, FALSE],
			'content across elements'     => [['tag' => 'p', 'content' => 'big world'], $html, TRUE],
			'other content'               => [['tag' => 'p', 'content' => 'goodbye'], $html, FALSE],
			'empty content'               => [['tag' => 'span', 'content' => ''], $html, TRUE],
			'empty content, not empty'    => [['tag' => 'p', 'content' => ''], $html, FALSE],
			'content regexp'              => [['tag' => 'li', 'content' => 'regexp:/^t/'], $html, TRUE],
			'content regexp, no match'    => [['tag' => 'li', 'content' => 'regexp:/^z/'], $html, FALSE],
			'parent'                      => [['tag' => 'li', 'parent' => ['tag' => 'ul']], $html, TRUE],
			'grandparent as parent'       => [['tag' => 'li', 'parent' => ['tag' => 'div']], $html, FALSE],
			'child'                       => [['tag' => 'ul', 'child' => ['tag' => 'li', 'class' => 'x']], $html, TRUE],
			'grandchild as child'         => [['tag' => 'div', 'child' => ['tag' => 'li']], $html, FALSE],
			'ancestor'                    => [['tag' => 'b', 'ancestor' => ['id' => 'main']], $html, TRUE],
			'other ancestor'              => [['tag' => 'b', 'ancestor' => ['tag' => 'ul']], $html, FALSE],
			'descendant'                  => [['tag' => 'div', 'descendant' => ['tag' => 'b']], $html, TRUE],
			'other descendant'            => [['tag' => 'ul', 'descendant' => ['tag' => 'b']], $html, FALSE],
			'adjacent sibling'            => [['tag' => 'span', 'adjacent-sibling' => ['tag' => 'em']], $html, TRUE],
			'later sibling'               => [['tag' => 'p', 'adjacent-sibling' => ['tag' => 'em']], $html, FALSE],
			'children count'              => [['tag' => 'ul', 'children' => ['count' => 3]], $html, TRUE],
			'other children count'        => [['tag' => 'ul', 'children' => ['count' => 2]], $html, FALSE],
			'children in range'           => [['tag' => 'ul', 'children' => ['less_than' => 4, 'greater_than' => 2]], $html, TRUE],
			'children out of range'       => [['tag' => 'ul', 'children' => ['less_than' => 3]], $html, FALSE],
			'matching children count'     => [['tag' => 'ul', 'children' => ['only' => ['class' => 'x'], 'count' => 1]], $html, TRUE],
			'other matching count'        => [['tag' => 'ul', 'children' => ['only' => ['class' => 'x'], 'count' => 2]], $html, FALSE],
			'XML tag'                     => [['tag' => 'Entry', 'child' => ['tag' => 'title', 'content' => 'First']], $xml, TRUE, FALSE],
			'XML tag in another case'     => [['tag' => 'entry'], $xml, FALSE, FALSE],
			'XML CDATA content'           => [['tag' => 'summary', 'content' => 'Fish & chips'], $xml, TRUE, FALSE],
		];
	}

	/**
	 * @dataProvider provider_tag_matchers
	 *
	 * @param array   $matcher
	 * @param string  $markup
	 * @param boolean $matches
	 * @param boolean $is_html
	 */
	public function test_tag_assertions(array $matcher, $markup, $matches, $is_html = TRUE)
	{
		$passing = $matches ? 'assertTag' : 'assertNotTag';
		$failing = $matches ? 'assertNotTag' : 'assertTag';

		static::$passing($matcher, $markup, '', $is_html);

		try
		{
			static::$failing($matcher, $markup, '', $is_html);
		}
		catch (PHPUnit\Framework\ExpectationFailedException $e)
		{
			return;
		}

		$this->fail($failing.'() passed as well');
	}

	/**
	 * @return array
	 */
	public function provider_unknown_matcher_keys()
	{
		return [
			'matcher'  => [['tag' => 'p', 'colour' => 'red'], 'colour'],
			'children' => [['tag' => 'p', 'children' => ['most' => 2]], 'most'],
		];
	}

	/**
	 * @dataProvider provider_unknown_matcher_keys
	 *
	 * @param array  $matcher
	 * @param string $key
	 */
	public function test_unknown_matcher_key_throws(array $matcher, $key)
	{
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage('Unknown matcher key(s): '.$key);

		static::assertTag($matcher, '<p>text</p>');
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
