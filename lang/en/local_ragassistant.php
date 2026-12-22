<?php
// This file is part of Moodle - https://moodle.org/

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'RAG Assistant (LM Studio)';
$string['lm_section'] = 'LM Studio';
$string['lm_url'] = 'LM Studio API URL';
$string['lm_url_desc'] = 'Base URL of the LM Studio server, for example http://127.0.0.1:1234/v1';
$string['api_key'] = 'API key (Bearer token)';
$string['api_key_desc'] = 'Optional. The token configured in LM Studio server settings (Authentication). Leave empty if no key is set in LM Studio.';
$string['embed_model'] = 'Embedding model';
$string['embed_model_desc'] = 'Model id for /v1/embeddings (e.g. qwen3-embedding-0.6b). If you change it, re-run indexing with --full.';
$string['chat_model'] = 'Chat model';
$string['chat_model_desc'] = 'Model id for /v1/chat/completions (any model loaded in LM Studio).';
$string['rag_section'] = 'Retrieval';
$string['topk'] = 'Chunks per query';
$string['topk_desc'] = 'How many top-ranked chunks are added to the prompt.';
$string['minscore'] = 'Minimum cosine score';
$string['minscore_desc'] = 'Below this score the assistant reports that no data was found (0 = check disabled).';
$string['chunk_size'] = 'Chunk size, characters';
$string['chunk_size_desc'] = 'Approximate size of one text chunk.';
$string['chunk_overlap'] = 'Chunk overlap, characters';
$string['chunk_overlap_desc'] = 'Overlap between neighbouring chunks.';
$string['temperature'] = 'Temperature';
$string['temperature_desc'] = 'Keep low (0.2-0.4) so the model does not invent facts.';
$string['max_tokens'] = 'Max tokens of answer';
$string['max_tokens_desc'] = 'Limit for the generated answer.';
$string['site_section'] = 'Site indexing';
$string['sitemap_url'] = 'Sitemap URL';
$string['sitemap_url_desc'] = 'For example https://example.ru/sitemap.xml. Supports sitemap indexes.';
$string['max_urls'] = 'Max pages per crawl';
$string['max_urls_desc'] = 'Safety limit for one indexing run.';
$string['faq_section'] = 'Ready-made FAQ (optional)';
$string['faq_table'] = 'FAQ table name';
$string['faq_table_desc'] = 'Optional. Existing table with question/answer pairs, without the Moodle prefix.';
$string['faq_qcol'] = 'FAQ question column';
$string['faq_qcol_desc'] = 'Column with the question text (FULLTEXT index on it is a plus).';
$string['faq_acol'] = 'FAQ answer column';
$string['faq_acol_desc'] = 'Column with the answer text.';
$string['noanswer'] = 'По этому вопросу в базе знаний ничего не нашлось. Попробуйте переформулировать запрос или обратитесь к контактам сайта.';
$string['emptyquestion'] = 'Пустой вопрос.';
$string['embed_failed'] = 'LM Studio embeddings request failed: {$a}';
$string['lm_error'] = 'LM Studio request failed: {$a}';
