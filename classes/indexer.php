<?php
// This file is part of Moodle - https://moodle.org/

namespace local_ragassistant;

defined('MOODLE_INTERNAL') || die();

class indexer {

    /** Crawl the sitemap and index site pages. Incremental by default. */
    public static function index_site(bool $full = false): array {
        global $DB;
        $stats = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0];
        foreach (crawler::get_urls() as $url) {
            try {
                $page = crawler::fetch_page($url);
                if ($page === null) {
                    $stats['skipped']++;
                    continue;
                }
                $hash = md5($page['text']);
                $rec = $DB->get_record_select('local_rag_pages', 'url = ?', [$url], 'id, contenthash');
                if (!$full && $rec && $rec->contenthash === $hash) {
                    $stats['skipped']++;
                    continue;
                }
                $existed = !empty($rec);
                self::store_chunks('page', 0, $url, $page['title'], [$page['text']], $hash);
                $stats[$existed ? 'updated' : 'added']++;
            } catch (\Exception $e) {
                $stats['errors']++;
                debugging('local_ragassistant index_site: ' . $url . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        return $stats;
    }

    /** Index Moodle content: course summaries, mod_page and mod_label texts. */
    public static function index_moodle(bool $full = false): array {
        global $DB;
        $stats = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0];

        // Courses.
        $courses = $DB->get_records_select('course', 'id > 1', null, 'sortorder', 'id, fullname, summary');
        foreach ($courses as $c) {
            try {
                $text = trim($c->fullname . "\n" . html_to_text($c->summary ?? '', 0, false));
                if (mb_strlen($text) < 50) {
                    $stats['skipped']++;
                    continue;
                }
                self::index_by_hash('course', (int)$c->id, 'moodle://course/' . $c->id,
                    $c->fullname, [$text], $stats, $full);
            } catch (\Exception $e) {
                $stats['errors']++;
            }
        }

        // mod_page resources.
        $sql = "SELECT cm.id AS cmid, p.id AS pid, p.name, p.content
                  FROM {page} p
                  JOIN {course_modules} cm ON cm.instance = p.id
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = 'page'";
        try {
            $pages = $DB->get_records_sql($sql);
            foreach ($pages as $p) {
                try {
                    $text = trim(($p->name ?? '') . "\n" . html_to_text($p->content ?? '', 0, false));
                    if (mb_strlen($text) < 50) {
                        $stats['skipped']++;
                        continue;
                    }
                    $url = (string)new \moodle_url('/mod/page/view.php', ['id' => $p->cmid]);
                    self::index_by_hash('modpage', (int)$p->pid, $url, (string)($p->name ?? ''), [$text], $stats, $full);
                } catch (\Exception $e) {
                    $stats['errors']++;
                }
            }
        } catch (\Exception $e) {
            $stats['errors']++;
        }

        // mod_label texts.
        $sql = "SELECT l.id, l.content, cm.id AS cmid
                  FROM {label} l
                  JOIN {course_modules} cm ON cm.instance = l.id
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = 'label'";
        try {
            $labels = $DB->get_records_sql($sql);
            foreach ($labels as $l) {
                try {
                    $text = trim(html_to_text($l->content ?? '', 0, false));
                    if (mb_strlen($text) < 50) {
                        $stats['skipped']++;
                        continue;
                    }
                    $title = mb_substr(str_replace("\n", ' ', $text), 0, 60);
                    self::index_by_hash('modlabel', (int)$l->id, 'moodle://label/' . $l->id, $title, [$text], $stats, $full);
                } catch (\Exception $e) {
                    $stats['errors']++;
                }
            }
        } catch (\Exception $e) {
            $stats['errors']++;
        }

        return $stats;
    }

    /** Shared incremental check + store for Moodle sources. */
    private static function index_by_hash(string $type, int $sid, string $url, string $title,
                                          array $texts, array &$stats, bool $full): void {
        global $DB;
        $hash = md5(implode("\n", $texts));
        $rec = $DB->get_record_select('local_rag_pages', 'url = ?', [$url], 'id, contenthash');
        if (!$full && $rec && $rec->contenthash === $hash) {
            $stats['skipped']++;
            return;
        }
        $existed = !empty($rec);
        self::store_chunks($type, $sid, $url, $title, $texts, $hash);
        $stats[$existed ? 'updated' : 'added']++;
    }

    /** Replace all chunks of one source with freshly embedded ones. */
    public static function store_chunks(string $type, int $sid, string $url, string $title,
                                        array $texts, string $pagehash = ''): int {
        global $DB;
        $chunks = [];
        foreach ($texts as $t) {
            $chunks = array_merge($chunks, chunker::chunk((string)$t));
        }
        $chunks = array_values(array_filter(array_map('trim', $chunks)));
        if (!$chunks) {
            return 0;
        }
        $vectors = embedder::embed($chunks);
        $now = time();

        if ($url !== '') {
            $DB->delete_records_select('local_rag_chunks', 'sourcetype = ? AND url = ?', [$type, $url]);
        } else {
            $DB->delete_records_select('local_rag_chunks', 'sourcetype = ? AND sourceid = ?', [$type, $sid]);
        }

        foreach ($chunks as $i => $c) {
            $DB->insert_record('local_rag_chunks', (object)[
                'sourcetype'   => $type,
                'sourceid'     => $sid,
                'url'          => $url,
                'title'        => $title,
                'content'      => $c,
                'embedding'    => json_encode($vectors[$i]),
                'contenthash'  => md5($c),
                'dim'          => count($vectors[$i]),
                'timecreated'  => $now,
                'timemodified' => $now,
            ]);
        }

        if ($url !== '' && $pagehash !== '') {
            $rec = $DB->get_record('local_rag_pages', ['url' => $url], 'id');
            if ($rec) {
                $rec->title = $title;
                $rec->contenthash = $pagehash;
                $rec->timemodified = $now;
                $DB->update_record('local_rag_pages', $rec);
            } else {
                $DB->insert_record('local_rag_pages', (object)[
                    'url' => $url, 'title' => $title,
                    'contenthash' => $pagehash, 'timemodified' => $now,
                ]);
            }
        }
        return count($chunks);
    }
}
