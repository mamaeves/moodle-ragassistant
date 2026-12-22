<?php
// This file is part of Moodle - https://moodle.org/

// Indexer CLI.
// Usage: php local/ragassistant/cli/index.php [--site] [--moodle] [--full] [--all]
//   --site   index site pages via sitemap
//   --moodle index course summaries, mod_page, mod_label
//   --full   re-index everything, ignoring content hashes
//   --all    site + moodle + full

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

list($options, $unrecognized) = cli_get_params([
    'help'   => false,
    'site'   => false,
    'moodle' => false,
    'full'   => false,
    'all'    => false,
], ['h' => 'help']);

if ($unrecognized) {
    cli_error('Unknown option(s): ' . implode(' ', $unrecognized));
}
if ($options['help']) {
    cli_writeln('Usage: php local/ragassistant/cli/index.php [--site] [--moodle] [--full] [--all]');
    exit(0);
}
if ($options['all']) {
    $options['site'] = true;
    $options['moodle'] = true;
    $options['full'] = true;
}
if (!$options['site'] && !$options['moodle']) {
    $options['site'] = true;
    $options['moodle'] = true;
}

if ($options['site']) {
    cli_writeln('Indexing site pages (sitemap)...');
    $s = \local_ragassistant\indexer::index_site((bool)$options['full']);
    cli_writeln("added: {$s['added']}, updated: {$s['updated']}, skipped: {$s['skipped']}, errors: {$s['errors']}");
}

if ($options['moodle']) {
    cli_writeln('Indexing Moodle content (courses, pages, labels)...');
    $s = \local_ragassistant\indexer::index_moodle((bool)$options['full']);
    cli_writeln("added: {$s['added']}, updated: {$s['updated']}, skipped: {$s['skipped']}, errors: {$s['errors']}");
}

exit(0);
