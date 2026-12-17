<?php
/**
 * Gives ORM models a __serialize() method on PHP 8.1 and newer.
 *
 * PHP 8.1 deprecates implementing Serializable without __serialize() and
 * __unserialize(). PHP 7.4 and 8.0 also use __serialize() when a class has
 * one, so it is declared only where PHP needs it, and those versions write
 * the Serializable format. It uses ORM::serialize(), so models that
 * override that method are serialized by it.
 *
 * @package    Kohana/ORM
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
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
