<?php
// This file is part of Moodle - https://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Creates two tables:
 *  - {local_rag_chunks}: chunked texts + embeddings (stored as JSON of floats)
 *  - {local_rag_pages}:  per-source content hash for incremental indexing
 */
function xmldb_local_ragassistant_install() {
    global $DB, $CFG;

    $sql = "CREATE TABLE IF NOT EXISTS {$CFG->prefix}local_rag_chunks (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        sourcetype VARCHAR(20) NOT NULL DEFAULT 'page',
        sourceid BIGINT NOT NULL DEFAULT 0,
        url VARCHAR(500) NOT NULL DEFAULT '',
        title VARCHAR(500) NOT NULL DEFAULT '',
        content LONGTEXT NULL,
        embedding LONGTEXT NULL,
        contenthash CHAR(32) NOT NULL DEFAULT '',
        dim INT NOT NULL DEFAULT 1024,
        timecreated BIGINT NOT NULL DEFAULT 0,
        timemodified BIGINT NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        KEY idx_source (sourcetype, sourceid),
        KEY idx_hash (contenthash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $DB->execute($sql);

    // FULLTEXT index for hybrid (BM25-like) search. InnoDB FULLTEXT: MySQL >= 5.6.
    $indexes = $DB->get_indexes('local_rag_chunks');
    if (empty($indexes['ft_content'])) {
        try {
            $DB->execute("ALTER TABLE {$CFG->prefix}local_rag_chunks ADD FULLTEXT INDEX ft_content (content)");
        } catch (Exception $e) {
            debugging('local_ragassistant: FULLTEXT index not created: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    $sql = "CREATE TABLE IF NOT EXISTS {$CFG->prefix}local_rag_pages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        url VARCHAR(500) NOT NULL,
        title VARCHAR(500) NOT NULL DEFAULT '',
        contenthash CHAR(32) NOT NULL DEFAULT '',
        timemodified BIGINT NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY idx_url (url(191))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $DB->execute($sql);
}
