<?php
// Keeps what code writes to STDOUT or STDERR instead of printing it, for tests
// of code that writes to them
class Kohana_OutputCapture extends php_user_filter
{
	/**
	 * @var  string  what was written while capturing
	 */
	protected static $_written = '';

	/**
	 * Runs code and returns what it wrote to the stream
	 *
	 * @param   resource  $stream  STDOUT or STDERR
	 * @param   callable  $code
	 * @return  string
	 */
	public static function written_to($stream, callable $code)
	{
		if ( ! in_array('unittest.capture', stream_get_filters()))
		{
			stream_filter_register('unittest.capture', 'Kohana_OutputCapture');
		}

		Kohana_OutputCapture::$_written = '';

		$filter = stream_filter_append($stream, 'unittest.capture', STREAM_FILTER_WRITE);

		try
		{
			$code();
		}
		finally
		{
			stream_filter_remove($filter);
		}

		return Kohana_OutputCapture::$_written;
	}

	public function filter($in, $out, &$consumed, $closing): int
	{
		while ($bucket = stream_bucket_make_writeable($in))
		{
			Kohana_OutputCapture::$_written .= $bucket->data;
			$consumed += $bucket->datalen;
		}

		return PSFS_PASS_ON;
	}
}
