<?php
// This file is part of Moodle - https://moodle.org/

namespace local_ragassistant;

defined('MOODLE_INTERNAL') || die();

class chunker {

    /** Split text into overlapping chunks (character-based, cut on sentence boundary when possible). */
    public static function chunk(string $text, ?int $size = null, ?int $overlap = null): array {
        $size = $size ?: (int)(get_config('local_ragassistant', 'chunk_size') ?: 1200);
        $overlap = $overlap !== null ? $overlap : (int)(get_config('local_ragassistant', 'chunk_overlap') ?: 150);

        $text = trim(preg_replace('/\s+/u', ' ', $text));
        $len = mb_strlen($text);
        if ($len <= $size) {
            return $text !== '' ? [$text] : [];
        }

        $chunks = [];
        $start = 0;
        while ($start < $len) {
            $chunk = mb_substr($text, $start, $size);
            if ($start + $size < $len) {
                // Try to finish on a sentence end, not in the middle of a word.
                $pos = mb_strrpos($chunk, '. ');
                if ($pos !== false && $pos > $size * 0.6) {
                    $chunk = mb_substr($chunk, 0, $pos + 1);
                }
            }
            $chunk = trim($chunk);
            if ($chunk !== '') {
                $chunks[] = $chunk;
            }
            $start += max(1, mb_strlen($chunk) - $overlap);
            if (mb_strlen($chunk) <= $overlap) {
                break;
            }
        }
        return $chunks;
    }
}
