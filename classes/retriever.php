<?php
// This file is part of Moodle - https://moodle.org/

namespace local_ragassistant;

defined('MOODLE_INTERNAL') || die();

/**
 * Hybrid retrieval: cosine similarity over stored embeddings + MySQL FULLTEXT,
 * fused with reciprocal rank fusion. Optional exact-match FAQ layer on top.
 */
class retriever {

    /** @return array of objects: id, sourcetype, sourceid, url, title, content, rrf, vecscore */
    public static function search(string $query, int $topk = 0): array {
        global $DB;
        $topk = $topk ?: (int)(get_config('local_ragassistant', 'topk') ?: 5);

        $scores = [];   // id => RRF score
        $vecscored = []; // id => cosine

        // 1. Vector search (brute force over all chunks; fine up to ~20-30k chunks).
        $qvec = embedder::embed([$query])[0];
        $rows = $DB->get_records('local_rag_chunks', null, '',
            'id, sourcetype, sourceid, url, title, content, embedding');
        foreach ($rows as $r) {
            $v = json_decode($r->embedding ?? '', true);
            if (!is_array($v) || count($v) !== count($qvec)) {
                continue;
            }
            $vecscored[$r->id] = self::cosine($qvec, $v);
        }
        arsort($vecscored);
        $rank = 0;
        foreach (array_slice($vecscored, 0, 20, true) as $id => $score) {
            $scores[$id] = ($scores[$id] ?? 0) + 1 / (60 + $rank);
            $rank++;
        }

        // 2. MySQL FULLTEXT (exact term matching, good for abbreviations and drug names).
        try {
            $ft = $DB->get_records_sql(
                "SELECT id, MATCH(content) AGAINST (?) AS rel
                   FROM {local_rag_chunks}
                  WHERE MATCH(content) AGAINST (?)
                  ORDER BY rel DESC
                  LIMIT 20",
                [$query, $query]
            );
            $rank = 0;
            foreach ($ft as $r) {
                $scores[$r->id] = ($scores[$r->id] ?? 0) + 1 / (60 + $rank);
                $rank++;
            }
        } catch (\Exception $e) {
            debugging('local_ragassistant: FULLTEXT search unavailable: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        // 3. FAQ layer (exact-ish match in the question column).
        $result = [];
        foreach (self::faq_search($query) as $f) {
            $result[] = $f;
        }

        arsort($scores);
        $top = array_slice(array_keys($scores), 0, $topk);
        if ($top) {
            list($insql, $params) = $DB->get_in_or_equal($top, SQL_PARAMS_NAMED);
            $recs = $DB->get_records_select('local_rag_chunks', "id $insql", $params);
            foreach ($recs as $r) {
                $r->rrf = $scores[$r->id];
                $r->vecscore = $vecscored[$r->id] ?? 0;
            }
            usort($recs, function ($a, $b) {
                return $b->rrf <=> $a->rrf;
            });
            $result = array_merge($result, $recs);
        }

        return $result;
    }

    private static function cosine(array $a, array $b): float {
        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;
        foreach ($a as $i => $x) {
            $y = $b[$i];
            $dot += $x * $y;
            $na += $x * $x;
            $nb += $y * $y;
        }
        return ($na > 0 && $nb > 0) ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    /** Query the optional FAQ table with FULLTEXT on the question column. */
    private static function faq_search(string $query): array {
        global $DB;
        $table = (string)get_config('local_ragassistant', 'faq_table');
        $qcol = (string)get_config('local_ragassistant', 'faq_qcol');
        $acol = (string)get_config('local_ragassistant', 'faq_acol');
        if ($table === '' || $qcol === '' || $acol === '') {
            return [];
        }
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table . $qcol . $acol)) {
            return []; // Names must be safe identifiers.
        }
        $sql = "SELECT {$qcol} AS question, {$acol} AS answer,
                       MATCH({$qcol}) AGAINST (?) AS rel
                  FROM {$table}
                 WHERE MATCH({$qcol}) AGAINST (?)
                 ORDER BY rel DESC
                 LIMIT 3";
        try {
            $rows = $DB->get_records_sql($sql, [$query, $query]);
        } catch (\Exception $e) {
            debugging('local_ragassistant: FAQ search unavailable: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            if ((float)$r->rel <= 0) {
                continue;
            }
            $question = trim((string)$r->question);
            $answer = trim((string)$r->answer);
            if ($question === '' || $answer === '') {
                continue;
            }
            $out[] = (object)[
                'id' => 0,
                'sourcetype' => 'faq',
                'sourceid' => 0,
                'url' => '',
                'title' => mb_substr('Вопрос-ответ: ' . $question, 0, 120),
                'content' => 'Вопрос: ' . $question . "\nОтвет: " . $answer,
                'rrf' => 1.0,
                'vecscore' => 1.0,
            ];
        }
        return $out;
    }
}
