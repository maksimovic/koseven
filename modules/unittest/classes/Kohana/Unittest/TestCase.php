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
	 * Evaluate an HTML or XML string and assert its structure and/or contents.
	 *
	 * NOTE:
	 * Overriding this method to remove the deprecation error
	 * when tested with PHPUnit 4.2.0+
	 *
	 * TODO:
	 * this should be removed when phpunit-dom-assertions gets released
	 * https://github.com/phpunit/phpunit-dom-assertions
	 *
	 * @param array $matcher
	 * @param string $actual
	 * @param string $message
	 * @param bool $isHtml
	 * @uses Unittest_TestCase::tag_match
	 */
	public static function assertTag($matcher, $actual, $message = '', $isHtml = true)
	{
		//trigger_error(__METHOD__ . ' is deprecated', E_USER_DEPRECATED);

		$matched = static::tag_match($matcher, $actual, $message, $isHtml);
		static::assertTrue($matched, $message);
	}

	/**
	 * This assertion is the exact opposite of assertTag
	 *
	 * Rather than asserting that $matcher results in a match, it asserts that
	 * $matcher does not match
	 *
	 * NOTE:
	 * Overriding this method to remove the deprecation error
	 * when tested with PHPUnit 4.2.0+
	 *
	 * TODO:
	 * this should be removed when phpunit-dom-assertions gets released
	 * https://github.com/phpunit/phpunit-dom-assertions
	 *
	 * @param array $matcher
	 * @param string $actual
	 * @param string $message
	 * @param bool $isHtml
	 * @uses Unittest_TestCase::tag_match
	 */
	public static function assertNotTag($matcher, $actual, $message = '', $isHtml = true)
	{

		//trigger_error(__METHOD__ . ' is deprecated', E_USER_DEPRECATED);
        
		$matched = static::tag_match($matcher, $actual, $message, $isHtml);
		static::assertTrue($matched, $message);
	}

	/**
	 * Helper function to match HTML string tags against certain criteria
	 *
	 * TODO:
	 * this should be removed when phpunit-dom-assertions gets released
	 * https://github.com/phpunit/phpunit-dom-assertions
	 *
	 * @param array $matcher
	 * @param string $actual
	 * @param string $message
	 * @param bool $isHtml
	 * @return bool TRUE if there is a match FALSE otherwise
	 */
	protected static function tag_match($matcher, $actual, $message = '', $isHtml = true)
	{
		$dom = (new PHPUnit\Util\Xml\Loader)->load($actual, $isHtml);
        $tags = $dom->getElementsByTagName($matcher['tag']);
        
		return count($tags) > 0 && $tags[0] instanceof DOMNode;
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
