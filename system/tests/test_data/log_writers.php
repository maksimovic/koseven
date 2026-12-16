<?php
// Writes a message with Log_StdOut and another with Log_StdErr, for Kohana_Log_StdTest
require __DIR__.'/../../../modules/unittest/bootstrap.php';

Log_Writer::$timestamp = 'Y-m-d';
Log_Writer::$timezone = 'UTC';

(new Log_StdOut)->write([['time' => 0, 'level' => Log::INFO, 'body' => 'to stdout', 'file' => 'unittest.php', 'line' => 1]]);
(new Log_StdErr)->write([['time' => 0, 'level' => Log::ERROR, 'body' => 'to stderr', 'file' => 'unittest.php', 'line' => 2]]);
