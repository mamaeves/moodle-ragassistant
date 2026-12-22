<?php
// This file is part of Moodle - https://moodle.org/

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'RAG-ассистент (LM Studio)';
$string['lm_section'] = 'LM Studio';
$string['lm_url'] = 'URL API LM Studio';
$string['lm_url_desc'] = 'Базовый адрес сервера LM Studio, например http://127.0.0.1:1234/v1';
$string['api_key'] = 'API-ключ (Bearer-токен)';
$string['api_key_desc'] = 'Необязательно. Токен из настроек сервера LM Studio (Authentication). Если в LM Studio ключ не задан — оставьте поле пустым.';
$string['embed_model'] = 'Модель эмбеддингов';
$string['embed_model_desc'] = 'Имя модели для /v1/embeddings (например, qwen3-embedding-0.6b). При смене модели запустите переиндексацию с --full.';
$string['chat_model'] = 'Модель генерации';
$string['chat_model_desc'] = 'Имя модели для /v1/chat/completions (любая загруженная в LM Studio модель).';
$string['rag_section'] = 'Поиск по базе знаний';
$string['topk'] = 'Чанков в запросе';
$string['topk_desc'] = 'Сколько лучших фрагментов добавлять в промпт.';
$string['minscore'] = 'Минимальный косинус';
$string['minscore_desc'] = 'Ниже этого порога ассистент ответит, что данных не нашлось (0 = проверка отключена).';
$string['chunk_size'] = 'Размер чанка, символов';
$string['chunk_size_desc'] = 'Примерный размер одного фрагмента текста.';
$string['chunk_overlap'] = 'Перекрытие чанков, символов';
$string['chunk_overlap_desc'] = 'Перекрытие между соседними фрагментами.';
$string['temperature'] = 'Температура';
$string['temperature_desc'] = 'Держите низкой (0.2-0.4), чтобы модель не фантазировала.';
$string['max_tokens'] = 'Максимум токенов ответа';
$string['max_tokens_desc'] = 'Ограничение длины сгенерированного ответа.';
$string['site_section'] = 'Индексация сайта';
$string['sitemap_url'] = 'URL sitemap';
$string['sitemap_url_desc'] = 'Например https://example.ru/sitemap.xml. Поддерживаются sitemap-индексы.';
$string['max_urls'] = 'Максимум страниц за обход';
$string['max_urls_desc'] = 'Предохранитель на один запуск индексации.';
$string['faq_section'] = 'Готовый FAQ (необязательно)';
$string['faq_table'] = 'Таблица FAQ';
$string['faq_table_desc'] = 'Необязательно. Существующая таблица с парами вопрос/ответ, без префикса Moodle.';
$string['faq_qcol'] = 'Столбец вопроса FAQ';
$string['faq_qcol_desc'] = 'Столбец с текстом вопроса (желательно с FULLTEXT-индексом).';
$string['faq_acol'] = 'Столбец ответа FAQ';
$string['faq_acol_desc'] = 'Столбец с текстом ответа.';
$string['noanswer'] = 'По этому вопросу в базе знаний ничего не нашлось. Попробуйте переформулировать запрос или обратитесь к контактам сайта.';
$string['emptyquestion'] = 'Пустой вопрос.';
$string['embed_failed'] = 'Запрос эмбеддингов к LM Studio не удался: {$a}';
$string['lm_error'] = 'Запрос к LM Studio не удался: {$a}';
