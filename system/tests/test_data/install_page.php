<?php
// Renders public/install.php for the system and application directories given as arguments
define('EXT', '.php');
define('SYSPATH', $argv[1]);
define('APPPATH', $argv[2]);

include dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'install.php';
