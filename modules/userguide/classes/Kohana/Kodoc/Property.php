<?php
/**
 * Class property documentation generator.
 *
 * @package    Kohana/Userguide
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Kodoc_Property extends Kodoc {

	/**
	 * @var  object  ReflectionProperty
	 */
	public $property;

	/**
	 * @var  string   modifiers: public, private, static, etc
	 */
	public $modifiers = 'public';

	/**
	 * @var  string  variable type, retrieved from the comment
	 */
	public $type;

	/**
	 * @var  string  value of the property
	 */
	public $value;

	/**
	 * @var  string  default value of the property
	 */
	public $default;

	/**
	 * @var  string  description of the property, from its comment
	 */
	public $description;

	public function __construct($class, $property, $default = NULL)
	{
		$property = new ReflectionProperty($class, $property);

		list($description, $tags) = Kodoc::parse($property->getDocComment());

		$this->description = $description;

		if ($modifiers = $property->getModifiers())
		{
			$this->modifiers = '<small>'.implode(' ', Reflection::getModifierNames($modifiers)).'</small> ';
		}

		if (isset($tags['var']))
		{
			if (preg_match('/^(\S*)(?:\s*(.+?))?$/s', $tags['var'][0], $matches))
			{
				$this->type = $matches[1];

				if (isset($matches[2]))
				{
					$this->description = Kodoc_Markdown::markdown($matches[2]);
				}
			}
		}

		$this->property = $property;

		// Show the value of static properties
		if ($property->isStatic())
		{
			if (PHP_VERSION_ID < 80100)
			{
				// Force the property to be accessible (always possible since
				// PHP 8.1, and 8.5 deprecates the call)
				$property->setAccessible(TRUE);
			}

			// A static property is read without an object: PHP 8 rejects a
			// class name there
			$value = $property->getValue();

			// Don't debug the entire object, just say what kind of object it is
			if (is_object($value))
			{
				$this->value = '<pre>object '.get_class($value).'()</pre>';
			}
			else
			{
				$this->value = Debug::vars($value);
			}
		}

		// Store the defult property
		$this->default = Debug::vars($default);
	}

} // End Kodoc_Property
