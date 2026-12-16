<?php
/**
 * Merges the coverage that CI's jobs saved with --coverage-php, writes it as
 * Clover and text reports, and writes a Markdown summary: the totals and a
 * table per area (system and each module). Used by CI for the job summary,
 * the pull request comment and the coverage status.
 *
 *     php .github/coverage-summary.php build build/coverage-8.5.php build/coverage-7.4.php
 *
 * A line counts as covered when any of the jobs ran it. The directory gets
 * clover.xml, coverage.txt, coverage.md and coverage-total.txt, a one-line
 * total for the commit status.
 */
require __DIR__.'/../vendor/autoload.php';

$directory = $argv[1];
$runs = array_slice($argv, 2);

$coverage = include array_shift($runs);

foreach ($runs as $run)
{
	$coverage->merge(include $run);
}

(new SebastianBergmann\CodeCoverage\Report\Clover)->process($coverage, $directory.'/clover.xml');
file_put_contents($directory.'/coverage.txt', (new SebastianBergmann\CodeCoverage\Report\Text)->process($coverage));

$xml = simplexml_load_file($directory.'/clover.xml');

$areas = [];

foreach ($xml->xpath('//file') as $file)
{
	$path = (string) $file['name'];

	if ( ! preg_match('~/(system|application|modules/[^/]+)/~', $path, $match))
		continue;

	$area = $match[1];
	$metrics = $file->metrics;

	$areas += [$area => ['lines' => 0, 'covered' => 0, 'methods' => 0, 'covered_methods' => 0]];
	$areas[$area]['lines'] += (int) $metrics['statements'];
	$areas[$area]['covered'] += (int) $metrics['coveredstatements'];
	$areas[$area]['methods'] += (int) $metrics['methods'];
	$areas[$area]['covered_methods'] += (int) $metrics['coveredmethods'];
}

$percent = function ($covered, $all)
{
	return $all ? sprintf('%.1f%%', 100 * $covered / $all) : '–';
};

$project = $xml->project->metrics;
$lines = (int) $project['statements'];
$covered = (int) $project['coveredstatements'];
$methods = (int) $project['methods'];
$covered_methods = (int) $project['coveredmethods'];

uasort($areas, function ($a, $b)
{
	return $b['lines'] - $a['lines'];
});

$out = [
	'### Code coverage',
	'',
	sprintf('**Lines: %s** (%d of %d) · Methods: %s (%d of %d)',
		$percent($covered, $lines), $covered, $lines,
		$percent($covered_methods, $methods), $covered_methods, $methods),
	'',
	'| Area | Lines | Covered | Methods |',
	'|---|---:|---:|---:|',
];

foreach ($areas as $area => $a)
{
	$out[] = sprintf('| %s | %d | %s | %s |', $area, $a['lines'], $percent($a['covered'], $a['lines']), $percent($a['covered_methods'], $a['methods']));
}

file_put_contents($directory.'/coverage.md', implode("\n", $out)."\n");
file_put_contents($directory.'/coverage-total.txt', sprintf('Lines %s (%d/%d)', $percent($covered, $lines), $covered, $lines));
