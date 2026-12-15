<?php
/**
 * Gives ORM models a __serialize() method on PHP 8.1 and newer.
 *
 * PHP 8.1 deprecates implementing Serializable without __serialize() and
 * __unserialize(). PHP 7.4 already prefers __serialize() when a class has
 * one, so declaring it there would change how models are serialized on
 * older versions too. It is declared only where PHP needs it, and it uses
 * ORM::serialize(), so models that override that method keep working.
 *
 * @package    Kohana/ORM
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://koseven.ga/LICENSE.md
 */
if (PHP_VERSION_ID >= 80100)
{
	trait Kohana_ORM_Serialize {

		/**
		 * Serializes the model the way ORM::serialize() does.
		 *
		 * @return  array
		 */
		public function __serialize()
		{
			return [$this->serialize()];
		}

	}
}
else
{
	trait Kohana_ORM_Serialize {}
}
