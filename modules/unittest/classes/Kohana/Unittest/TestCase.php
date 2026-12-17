<?php

use PHPUnit\Framework\TestCase;

/**
 * A version of the stock PHPUnit testcase that includes some extra helpers
 * and default settings
 *
 * @package    Kohana/UnitTest
 * @author     Kohana Team
 * @copyright  (c) 2007-2012 Kohana Team
 * @copyright  (c) 2016-2018 Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class Kohana_Unittest_TestCase extends TestCase {
	
	/**
	 * Make sure PHPUnit backs up globals
	 * @var boolean
	 */
	protected $backupGlobals = FALSE;

	/**
	 * A set of unittest helpers that are shared between normal / database
	 * testcases
	 * @var Kohana_Unittest_Helpers
	 */
	protected $_helpers = NULL;

	/**
	 * A default set of environment to be applied before each test
	 * @var array
	 */
	protected $environmentDefault = [];

	/**
	 * Number of error handlers ignoreDeprecations() installed for this test
	 * @var integer
	 */
	protected $_deprecation_handlers = 0;

	/**
	 * Creates a predefined environment using the default environment
	 *
	 * Extending classes that have their own setUp() should call
	 * parent::setUp()
	 * 
	 * @codeCoverageIgnore
	 */
	public function setUp(): void
	{
		$this->_helpers = new Unittest_Helpers;

		$this->setEnvironment($this->environmentDefault);
	}

	/**
	 * Restores the original environment overriden with setEnvironment()
	 *
	 * Extending classes that have their own tearDown()
	 * should call parent::tearDown()
	 * 
	 * @codeCoverageIgnore
	 */
	public function tearDown(): void
	{
		$this->_helpers->restore_environment();

		while ($this->_deprecation_handlers > 0)
		{
			restore_error_handler();
			$this->_deprecation_handlers--;
		}
	}

	/**
	 * Ignores deprecation notices whose message matches a pattern, until the
	 * test ends. Every other error goes to the error handler that was active
	 * before.
	 *
	 *     $this->ignoreDeprecations('/^Function mcrypt_\w+\(\) is deprecated/');
	 *
	 * @param  string  $pattern  regular expression matching the messages to ignore
	 */
	public function ignoreDeprecations($pattern)
	{
		$previous = NULL;

		$previous = set_error_handler(function ($code, $message, $file = '', $line = 0) use ($pattern, & $previous) {
			if (($code === E_DEPRECATED OR $code === E_USER_DEPRECATED) AND preg_match($pattern, $message))
				return TRUE;

			return $previous ? call_user_func($previous, $code, $message, $file, $line) : FALSE;
		});

		$this->_deprecation_handlers++;
	}

	/**
	 * Configures the cache module's default group, file, unless it is set.
	 * Kohana::cache() and cached queries use it, and the cache module does
	 * not configure it.
	 */
	public function configureFileCache()
	{
		if ( ! Kohana::$config->load('cache.file'))
		{
			Kohana::$config->load('cache')->set('file', [
				'driver'           => 'file',
				'cache_dir'        => APPPATH.'cache',
				'default_expire'   => 3600,
				'ignore_on_delete' => [
					'file_we_want_to_keep.cache',
					'.gitignore',
					'.git',
					'.svn',
				],
			]);
		}
	}

	/**
	 * Removes all kohana related cache files in the cache directory
	 */
	public function cleanCacheDir()
	{
		return Unittest_Helpers::clean_cache_dir();
	}

	/**
	 * Helper function that replaces all occurences of '/' with
	 * the OS-specific directory separator
	 *
	 * @param string $path The path to act on
	 * @return string
	 */
	public function dirSeparator($path)
	{
		return Unittest_Helpers::dir_separator($path);
	}

	/**
	 * Allows easy setting & backing up of enviroment config
	 *
	 * Option types are checked in the following order:
	 *
	 * * Server Var
	 * * Static Variable
	 * * Config option
	 *
	 * @codeCoverageIgnore
	 * @param array $environment List of environment to set
	 */
	public function setEnvironment(array $environment)
	{
		return $this->_helpers->set_environment($environment);
	}

	/**
	 * Check for internet connectivity
	 *
	 * @return boolean Whether an internet connection is available
	 */
	public function hasInternet()
	{
		return Unittest_Helpers::has_internet();
	}

	/**
	 * Asserts that an HTML or XML string has an element matching $matcher.
	 *
	 * The matcher takes the keys of PHPUnit's former assertTag():
	 *
	 * Key                | Matches an element when
	 * -------------------|--------------------------------------------------
	 * `tag`              | it has this name
	 * `id`, `class`      | it has this id, or each of these classes
	 * `attributes`       | each attribute given has this value; for `class`, each class given is set
	 * `content`          | its text contains this string, or is empty when the string is empty
	 * `parent`           | its parent matches this matcher
	 * `child`            | one of its child elements matches this matcher
	 * `ancestor`         | one of its ancestors matches this matcher
	 * `descendant`       | one of its descendants matches this matcher
	 * `adjacent-sibling` | the next element matches this matcher
	 * `children`         | its child elements, or those matching the `only` matcher, number `count`, or fewer than `less_than` and more than `greater_than`
	 *
	 * An attribute or content value of the form `regexp:/pattern/` matches as
	 * a regular expression.
	 *
	 *     $this->assertTag(['tag' => 'input', 'attributes' => ['name' => 'email']], $html);
	 *
	 * @param array $matcher
	 * @param string $actual
	 * @param string $message
	 * @param bool $isHtml
	 * @uses Unittest_TestCase::tag_match
	 */
	public static function assertTag($matcher, $actual, $message = '', $isHtml = TRUE)
	{
		static::assertTrue(static::tag_match($matcher, $actual, $message, $isHtml), $message);
	}

	/**
	 * Asserts that an HTML or XML string has no element matching $matcher,
	 * which takes the keys [Unittest_TestCase::assertTag] takes.
	 *
	 * @param array $matcher
	 * @param string $actual
	 * @param string $message
	 * @param bool $isHtml
	 * @uses Unittest_TestCase::tag_match
	 */
	public static function assertNotTag($matcher, $actual, $message = '', $isHtml = TRUE)
	{
		static::assertFalse(static::tag_match($matcher, $actual, $message, $isHtml), $message);
	}

	/**
	 * @param array $matcher
	 * @param string $actual
	 * @param string $message
	 * @param bool $isHtml
	 * @return bool TRUE if an element matches
	 */
	protected static function tag_match($matcher, $actual, $message = '', $isHtml = TRUE)
	{
		$dom = (new PHPUnit\Util\Xml\Loader)->load($actual, $isHtml);

		return static::any_element_matches($dom->getElementsByTagName('*'), $matcher, $isHtml);
	}

	/**
	 * @param iterable $elements
	 * @param array $matcher
	 * @param bool $isHtml
	 * @return bool
	 */
	protected static function any_element_matches($elements, array $matcher, $isHtml)
	{
		foreach ($elements as $element)
		{
			if (static::element_matches($element, $matcher, $isHtml))
				return TRUE;
		}

		return FALSE;
	}

	/**
	 * @param DOMElement $element
	 * @param array $matcher
	 * @param bool $isHtml
	 * @return bool
	 * @throws InvalidArgumentException for a key the matcher does not take
	 */
	protected static function element_matches(DOMElement $element, array $matcher, $isHtml)
	{
		static::check_keys($matcher, ['tag', 'id', 'class', 'attributes', 'content', 'parent', 'child', 'ancestor', 'descendant', 'adjacent-sibling', 'children']);

		if (isset($matcher['tag']))
		{
			$same_name = $isHtml
				? strcasecmp($element->tagName, $matcher['tag']) === 0
				: $element->tagName === $matcher['tag'];

			if ( ! $same_name)
				return FALSE;
		}

		$attributes = isset($matcher['attributes']) ? $matcher['attributes'] : [];

		foreach (['id', 'class'] as $name)
		{
			if (isset($matcher[$name]))
			{
				$attributes[$name] = $matcher[$name];
			}
		}

		foreach ($attributes as $name => $expected)
		{
			$expected = (string) $expected;
			$actual = $element->getAttribute($name);

			if (preg_match('/^regexp\s*:\s*(.*)$/is', $expected, $matches))
			{
				$matched = (bool) preg_match($matches[1], $actual);
			}
			elseif ($name === 'class')
			{
				$matched = ! array_diff(preg_split('/\s+/', trim($expected)), preg_split('/\s+/', trim($actual)));
			}
			else
			{
				$matched = ($actual === $expected);
			}

			if ( ! $matched)
				return FALSE;
		}

		if (isset($matcher['content']))
		{
			$expected = (string) $matcher['content'];
			$text = static::element_text($element);

			if (preg_match('/^regexp\s*:\s*(.*)$/is', $expected, $matches))
			{
				$matched = (bool) preg_match($matches[1], $text);
			}
			else
			{
				$matched = ($expected === '') ? ($text === '') : (strpos($text, $expected) !== FALSE);
			}

			if ( ! $matched)
				return FALSE;
		}

		if (isset($matcher['parent']))
		{
			if ( ! $element->parentNode instanceof DOMElement OR ! static::element_matches($element->parentNode, $matcher['parent'], $isHtml))
				return FALSE;
		}

		if (isset($matcher['child']) AND ! static::any_element_matches(static::child_elements($element), $matcher['child'], $isHtml))
			return FALSE;

		if (isset($matcher['ancestor']))
		{
			$ancestors = [];

			for ($node = $element->parentNode; $node instanceof DOMElement; $node = $node->parentNode)
			{
				$ancestors[] = $node;
			}

			if ( ! static::any_element_matches($ancestors, $matcher['ancestor'], $isHtml))
				return FALSE;
		}

		if (isset($matcher['descendant']) AND ! static::any_element_matches($element->getElementsByTagName('*'), $matcher['descendant'], $isHtml))
			return FALSE;

		if (isset($matcher['adjacent-sibling']))
		{
			$sibling = $element->nextSibling;

			while ($sibling !== NULL AND ! $sibling instanceof DOMElement)
			{
				$sibling = $sibling->nextSibling;
			}

			if ($sibling === NULL OR ! static::element_matches($sibling, $matcher['adjacent-sibling'], $isHtml))
				return FALSE;
		}

		if (isset($matcher['children']))
		{
			$options = $matcher['children'];
			static::check_keys($options, ['count', 'less_than', 'greater_than', 'only']);

			$children = static::child_elements($element);

			if (isset($options['only']))
			{
				$children = array_filter($children, function (DOMElement $child) use ($options, $isHtml) {
					return static::element_matches($child, $options['only'], $isHtml);
				});
			}

			$count = count($children);

			if (isset($options['count']) AND $count !== (int) $options['count'])
				return FALSE;

			if (isset($options['less_than']) AND $count >= $options['less_than'])
				return FALSE;

			if (isset($options['greater_than']) AND $count <= $options['greater_than'])
				return FALSE;
		}

		return TRUE;
	}

	/**
	 * @param array $matcher
	 * @param array $keys
	 * @throws InvalidArgumentException
	 */
	protected static function check_keys(array $matcher, array $keys)
	{
		$unknown = array_diff(array_keys($matcher), $keys);

		if ($unknown)
			throw new InvalidArgumentException('Unknown matcher key(s): '.implode(', ', $unknown));
	}

	/**
	 * @param DOMElement $element
	 * @return array
	 */
	protected static function child_elements(DOMElement $element)
	{
		$children = [];

		foreach ($element->childNodes as $child)
		{
			if ($child instanceof DOMElement)
			{
				$children[] = $child;
			}
		}

		return $children;
	}

	/**
	 * Returns the text of an element and its descendants, each piece trimmed
	 * and joined by single spaces.
	 *
	 * @param DOMNode $node
	 * @return string
	 */
	protected static function element_text(DOMNode $node)
	{
		$pieces = [];

		foreach ($node->childNodes as $child)
		{
			if ($child instanceof DOMText)
			{
				$piece = trim($child->data);
			}
			elseif ($child instanceof DOMElement)
			{
				$piece = static::element_text($child);
			}
			else
			{
				continue;
			}

			if ($piece !== '')
			{
				$pieces[] = $piece;
			}
		}

		return implode(' ', $pieces);
	}

	/**
	 * Reads a property of any visibility, a static one when given a class name.
	 *
	 * PHPUnit 9 has no readAttribute() or assertAttribute*() methods. These
	 * provide them for the tests that use them.
	 *
	 * @param string|object $class_or_object
	 * @param string $attribute
	 * @return mixed
	 */
	public static function readAttribute($class_or_object, string $attribute)
	{
		$class = new ReflectionClass($class_or_object);

		// Private properties of a parent class are only visible on the parent
		while ( ! $class->hasProperty($attribute) AND $class->getParentClass())
		{
			$class = $class->getParentClass();
		}

		$property = $class->getProperty($attribute);

		if (PHP_VERSION_ID < 80100)
		{
			// Reflection reads any property since PHP 8.1, and 8.5 deprecates this call
			$property->setAccessible(TRUE);
		}

		return is_string($class_or_object) ? $property->getValue() : $property->getValue($class_or_object);
	}

	public static function assertAttributeSame($expected, string $attribute, $class_or_object, string $message = ''): void
	{
		static::assertSame($expected, static::readAttribute($class_or_object, $attribute), $message);
	}

	public static function assertAttributeNotSame($expected, string $attribute, $class_or_object, string $message = ''): void
	{
		static::assertNotSame($expected, static::readAttribute($class_or_object, $attribute), $message);
	}

	public static function assertAttributeContains($needle, string $attribute, $class_or_object, string $message = ''): void
	{
		$haystack = static::readAttribute($class_or_object, $attribute);

		if (is_string($haystack))
		{
			static::assertStringContainsString((string) $needle, $haystack, $message);
		}
		else
		{
			static::assertContains($needle, $haystack, $message);
		}
	}

	public static function assertAttributeNotContains($needle, string $attribute, $class_or_object, string $message = ''): void
	{
		$haystack = static::readAttribute($class_or_object, $attribute);

		if (is_string($haystack))
		{
			static::assertStringNotContainsString((string) $needle, $haystack, $message);
		}
		else
		{
			static::assertNotContains($needle, $haystack, $message);
		}
	}
}
