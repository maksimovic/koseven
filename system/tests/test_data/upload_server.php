<?php
// Router for PHP's built-in web server: checks the uploaded file with
// Upload::image() or saves it with Upload::save() as the form fields say, for
// Kohana_Upload_ImageTest and Kohana_Upload_SaveTest
require __DIR__.'/../../../modules/unittest/bootstrap.php';

if (isset($_POST['image']))
{
	// Keep warnings instead of turning them into exceptions, as without Kohana's error handler
	$warnings = [];
	set_error_handler(function ($code, $message) use ( & $warnings)
	{
		$warnings[] = $message;

		return TRUE;
	});

	$valid = Upload::image(
		$_FILES['file'],
		isset($_POST['max_width']) ? (int) $_POST['max_width'] : NULL,
		isset($_POST['max_height']) ? (int) $_POST['max_height'] : NULL,
		! empty($_POST['exact'])
	);

	echo json_encode(['valid' => $valid, 'warnings' => $warnings]);

	return;
}

if (isset($_POST['default_directory']))
{
	Upload::$default_directory = $_POST['default_directory'];
}

if (isset($_POST['remove_spaces']))
{
	Upload::$remove_spaces = (bool) $_POST['remove_spaces'];
}

try
{
	$saved = Upload::save(
		$_FILES['file'],
		isset($_POST['filename']) ? $_POST['filename'] : NULL,
		isset($_POST['directory']) ? $_POST['directory'] : NULL,
		isset($_POST['chmod']) ? octdec($_POST['chmod']) : 0644
	);

	echo json_encode(['saved' => $saved]);
}
catch (Kohana_Exception $e)
{
	echo json_encode(['error' => $e->getMessage()]);
}
