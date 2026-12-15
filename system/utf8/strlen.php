<?php
/**
 * UTF8::strlen
 *
 * @package    Kohana
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @copyright  (c) 2005 Harry Fuecks
 * @license    http://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt
 */
function _strlen($str)
{
	if (UTF8::is_ascii($str))
		return strlen($str);

	// utf8_decode() is deprecated since PHP 8.2 and remains until PHP 9. It is
	// used with its notice silenced: nothing else without mbstring counts
	// characters the same way.
	return strlen(@utf8_decode($str));
}
