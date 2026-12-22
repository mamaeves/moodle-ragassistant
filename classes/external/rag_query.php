<?php
// This file is part of Moodle - https://moodle.org/

namespace local_ragassistant\external;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/externallib.php');

class rag_query extends \core_external\external_api {

    public static function execute_parameters() {
        return new \core_external\external_function_parameters([
            'question' => new \core_external\external_value(PARAM_TEXT, 'Вопрос пользователя', VALUE_REQUIRED),
        ]);
    }

    public static function execute(string $question): array {
        $params = self::validate_parameters(self::execute_parameters(), ['question' => $question]);
        self::validate_context(\context_system::instance());
        require_capability('local/ragassistant:use', \context_system::instance());

        $question = trim($params['question']);
        if ($question === '') {
            return ['answer' => get_string('emptyquestion', 'local_ragassistant'), 'sources' => []];
        }

        $chunks = \local_ragassistant\retriever::search($question);

        $best = 0.0;
        foreach ($chunks as $c) {
            $best = max($best, (float)($c->vecscore ?? 0));
        }
        $min = (float)(get_config('local_ragassistant', 'minscore') ?: 0);
        if (!$chunks || ($min > 0 && $best < $min)) {
            return ['answer' => get_string('noanswer', 'local_ragassistant'), 'sources' => []];
        }

        // Build the context with explicit source markers.
        $ctx = '';
        foreach ($chunks as $c) {
            $src = ($c->url !== '' && strpos($c->url, 'moodle://') !== 0) ? $c->url
                : 'moodle:' . $c->sourcetype . '#' . $c->sourceid;
            $ctx .= '[' . $src . ' | ' . $c->title . "]\n"
                  . mb_substr($c->content, 0, 1200) . "\n\n";
        }

        $sys = "Ты — ассистент сайта и учебной организации. Отвечай строго по приведённому ниже контексту. "
             . "Если ответа в контексте нет — прямо скажи, что данных не нашлось, и предложи обратиться к контактам сайта. "
             . "Не придумывай факты и цифры. В конце ответа перечисли использованные источники в квадратных скобках.\n\n"
             . "=== КОНТЕКСТ ===\n" . $ctx . "=== КОНЕЦ КОНТЕКСТА ===";

        try {
            $answer = \local_ragassistant\embedder::chat([
                ['role' => 'system', 'content' => $sys],
                ['role' => 'user', 'content' => $question],
            ]);
        } catch (\Exception $e) {
            return ['answer' => get_string('lm_error', 'local_ragassistant', $e->getMessage()), 'sources' => []];
        }

        $sources = [];
        foreach ($chunks as $c) {
            if ($c->url !== '' && strpos($c->url, 'moodle://') !== 0) {
                $sources[$c->url] = [
                    'title' => $c->title !== '' ? $c->title : $c->url,
                    'url' => $c->url,
                ];
            }
        }

        return [
            'answer' => $answer !== '' ? $answer : get_string('noanswer', 'local_ragassistant'),
            'sources' => array_values($sources),
        ];
    }

    public static function execute_returns() {
        return new \core_external\external_single_structure([
            'answer' => new \core_external\external_value(PARAM_TEXT, 'Ответ ассистента'),
            'sources' => new \core_external\external_multiple_structure(
                new \core_external\external_single_structure([
                    'title' => new \core_external\external_value(PARAM_TEXT, 'Заголовок источника'),
                    'url' => new \core_external\external_value(PARAM_URL, 'URL источника'),
                ])
            ),
        ]);
    }
}
