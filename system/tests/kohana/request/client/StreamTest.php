<?php
include_once(Kohana::find_file('tests/kohana/request/client', 'ServerTestCase'));

/**
 * Tests Request_Client_Stream against PHP's built-in web server
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.request
 *
 * @package    Kohana
 * @category   Tests
 * @author     Koseven Team
 * @license    https://koseven.ga/LICENSE.md
 */
class Kohana_Request_Client_StreamTest extends Request_Client_ServerTestCase
{
	protected function _client()
	{
		return new Request_Client_Stream;
	}
}
