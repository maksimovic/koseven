<?php
include_once(Kohana::find_file('tests/kohana', 'WebServerTestCase'));

/**
 * Tests Feed::parse() with the URL of a feed, served by PHP's built-in web server
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.feed
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Feed_ParseTest extends Kohana_WebServerTestCase
{
	protected static function _router()
	{
		return SYSPATH.'tests'.DIRECTORY_SEPARATOR.'test_data'.DIRECTORY_SEPARATOR.'feed_server.php';
	}

	/**
	 * @test
	 */
	public function test_parse_a_feed_by_url()
	{
		if ( ! extension_loaded('curl'))
		{
			$this->markTestSkipped('The curl extension is not available.');
		}

		$items = Feed::parse(static::$url.'feed.rss');

		$expected = Feed::parse(realpath(SYSPATH.'tests/test_data/feeds/example.rss20'));

		$this->assertNotEmpty($items);
		$this->assertSame($expected, $items);
	}
}
