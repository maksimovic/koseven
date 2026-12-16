<?php
// Router for PHP's built-in web server: answers every request with the RSS
// feed in tests/test_data/feeds, for Kohana_Feed_ParseTest
header('Content-Type: application/rss+xml');

readfile(__DIR__.'/feeds/example.rss20');
