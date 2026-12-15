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

	// One character per step of PHP's UTF-8 decoder, the count
	// strlen(utf8_decode($str)) gives, without that function's deprecation
	// in PHP 8.2. A sequence, valid or not, ends at its full length, at the
	// end of the string, or before a byte that can begin a character.
	$length = strlen($str);
	$count = $pos = 0;

	while ($pos < $length)
	{
		$lead = ord($str[$pos]);

		if ($lead < 0xC2 OR $lead > 0xF4)
		{
			$size = 1;
		}
		else
		{
			$full = ($lead < 0xE0) ? 2 : (($lead < 0xF0) ? 3 : 4);

			for ($size = 1; $size < $full AND $pos + $size < $length; $size++)
			{
				$byte = ord($str[$pos + $size]);

				if ($byte < 0x80 OR ($byte >= 0xC2 AND $byte <= 0xF4))
					break;
			}
		}

		$pos += $size;
		$count++;
	}

	return $count;
}
