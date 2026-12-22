<?php
// This file is part of Moodle - https://moodle.org/

namespace local_ragassistant;

defined('MOODLE_INTERNAL') || die();

class crawler {

    /** Read the sitemap (supports sitemap index) and return a list of URLs. */
    public static function get_urls(): array {
        $sitemap = (string)get_config('local_ragassistant', 'sitemap_url');
        if ($sitemap === '') {
            return [];
        }
        $max = (int)(get_config('local_ragassistant', 'max_urls') ?: 200);
        $urls = [];
        $seen = [];
        self::parse_sitemap($sitemap, $urls, $seen, $max);
        return $urls;
    }

    private static function parse_sitemap(string $url, array &$urls, array &$seen, int $max): void {
        if (count($urls) >= $max) {
            return;
        }
        $xml = self::http_get($url);
        if ($xml === '') {
            return;
        }
        $doc = simplexml_load_string($xml);
        if ($doc === false) {
            return;
        }
        if (isset($doc->sitemap)) {
            foreach ($doc->sitemap as $s) {
                if (count($urls) >= $max) {
                    break;
                }
                $loc = trim((string)$s->loc);
                if ($loc !== '') {
                    self::parse_sitemap($loc, $urls, $seen, $max);
                }
            }
        }
        if (isset($doc->url)) {
            foreach ($doc->url as $u) {
                if (count($urls) >= $max) {
                    break;
                }
                $loc = trim((string)$u->loc);
                if ($loc !== '' && !isset($seen[$loc])) {
                    $seen[$loc] = true;
                    $urls[] = $loc;
                }
            }
        }
    }

    /** Fetch a page and extract title + plain text. Returns null if not usable. */
    public static function fetch_page(string $url): ?array {
        $html = self::http_get($url);
        if ($html === '') {
            return null;
        }
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();

        // Drop noise blocks.
        foreach (['script', 'style', 'noscript', 'nav', 'footer', 'header', 'aside'] as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            for ($i = $nodes->length - 1; $i >= 0; $i--) {
                $node = $nodes->item($i);
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        $title = '';
        $titles = $dom->getElementsByTagName('title');
        if ($titles->length) {
            $title = trim($titles->item(0)->textContent);
        }

        // Prefer main content containers when present.
        $root = null;
        foreach (['main', 'article'] as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            if ($nodes->length) {
                $root = $nodes->item(0);
                break;
            }
        }
        if ($root === null) {
            $bodies = $dom->getElementsByTagName('body');
            $root = $bodies->length ? $bodies->item(0) : $dom->documentElement;
        }
        if ($root === null) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', $root->textContent));
        if (mb_strlen($text) < 100) {
            return null;
        }
        return ['title' => $title ?: $url, 'text' => $text];
    }

    private static function http_get(string $url): string {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; MoodleRAGBot/1.0)',
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ($raw !== false && $code >= 200 && $code < 300) ? (string)$raw : '';
    }
}
