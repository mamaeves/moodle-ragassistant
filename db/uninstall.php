<?php
// This file is part of Moodle - https://moodle.org/

defined('MOODLE_INTERNAL') || die();

function xmldb_local_ragassistant_uninstall() {
    global $CFG, $DB;
    $DB->execute("DROP TABLE IF EXISTS {$CFG->prefix}local_rag_chunks");
    $DB->execute("DROP TABLE IF EXISTS {$CFG->prefix}local_rag_pages");
}
