<?php
// This file is part of Moodle - https://moodle.org/

namespace local_ragassistant;

defined('MOODLE_INTERNAL') || die();

/**
 * Thin client for the OpenAI-compatible LM Studio API.
 */
class embedder {

    /** Embed a list of texts. Returns array of float[] vectors in input order. */
    public static function embed(array $texts): array {
        $texts = array_values($texts);
        if (!$texts) {
            return [];
        }
        $url = rtrim(get_config('local_ragassistant', 'lm_url'), '/') . '/embeddings';
        $model = get_config('local_ragassistant', 'embed_model') ?: 'qwen3-embedding-0.6b';

        $result = [];
        $offset = 0;
        foreach (array_chunk($texts, 16) as $batch) {
            $payload = json_encode(['input' => $batch, 'model' => $model], JSON_UNESCAPED_UNICODE);
            $resp = self::post($url, $payload);
            if (empty($resp['data']) || !is_array($resp['data'])) {
                throw new \moodle_exception('embed_failed', 'local_ragassistant', '',
                    json_encode($resp, JSON_UNESCAPED_UNICODE));
            }
            foreach ($resp['data'] as $item) {
                if (empty($item['embedding']) || !is_array($item['embedding'])) {
                    throw new \moodle_exception('embed_failed', 'local_ragassistant', '', 'missing embedding');
                }
                $result[$offset + (int)($item['index'] ?? 0)] = $item['embedding'];
            }
            $offset += count($batch);
        }
        ksort($result);
        return array_values($result);
    }

    /** Chat completion (non-streaming). Returns the answer text. */
    public static function chat(array $messages): string {
        $url = rtrim(get_config('local_ragassistant', 'lm_url'), '/') . '/chat/completions';
        $payload = json_encode([
            'model'       => get_config('local_ragassistant', 'chat_model') ?: 'local-model',
            'messages'    => $messages,
            'temperature' => (float)(get_config('local_ragassistant', 'temperature') ?: 0.3),
            'max_tokens'  => (int)(get_config('local_ragassistant', 'max_tokens') ?: 700),
            'stream'      => false,
        ], JSON_UNESCAPED_UNICODE);
        $resp = self::post($url, $payload);
        return trim((string)($resp['choices'][0]['message']['content'] ?? ''));
    }

    private static function post(string $url, string $body): array {
        $headers = ['Content-Type: application/json'];
        // LM Studio accepts any API key set in its server settings; when one
        // is configured there, every request must carry the Bearer header.
        $apikey = trim((string)get_config('local_ragassistant', 'api_key'));
        if ($apikey !== '') {
            $headers[] = 'Authorization: Bearer ' . $apikey;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 180,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($raw === false || $code >= 400) {
            throw new \moodle_exception('lm_error', 'local_ragassistant', '', $err ?: ('HTTP ' . $code));
        }
        $data = json_decode((string)$raw, true);
        if (!is_array($data)) {
            throw new \moodle_exception('lm_error', 'local_ragassistant', '', 'non-JSON response');
        }
        return $data;
    }
}
