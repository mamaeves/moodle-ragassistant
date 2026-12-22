<?php
// This file is part of Moodle - https://moodle.org/

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ragassistant', get_string('pluginname', 'local_ragassistant'));
    $ADMIN->add('localplugins', $settings);

    $settings->add(new admin_setting_heading('local_ragassistant/h1',
        get_string('lm_section', 'local_ragassistant'), ''));

    $settings->add(new admin_setting_configtext('local_ragassistant/lm_url',
        get_string('lm_url', 'local_ragassistant'),
        get_string('lm_url_desc', 'local_ragassistant'),
        'http://127.0.0.1:1234/v1', PARAM_URL, 60));

    $settings->add(new admin_setting_configpasswordunmask('local_ragassistant/api_key',
        get_string('api_key', 'local_ragassistant'),
        get_string('api_key_desc', 'local_ragassistant'),
        ''));

    $settings->add(new admin_setting_configtext('local_ragassistant/embed_model',
        get_string('embed_model', 'local_ragassistant'),
        get_string('embed_model_desc', 'local_ragassistant'),
        'qwen3-embedding-0.6b', PARAM_TEXT, 40));

    $settings->add(new admin_setting_configtext('local_ragassistant/chat_model',
        get_string('chat_model', 'local_ragassistant'),
        get_string('chat_model_desc', 'local_ragassistant'),
        'local-model', PARAM_TEXT, 40));

    $settings->add(new admin_setting_heading('local_ragassistant/h2',
        get_string('rag_section', 'local_ragassistant'), ''));

    $settings->add(new admin_setting_configtext('local_ragassistant/topk',
        get_string('topk', 'local_ragassistant'),
        get_string('topk_desc', 'local_ragassistant'),
        '5', PARAM_INT, 5));

    $settings->add(new admin_setting_configtext('local_ragassistant/minscore',
        get_string('minscore', 'local_ragassistant'),
        get_string('minscore_desc', 'local_ragassistant'),
        '0.35', PARAM_FLOAT, 8));

    $settings->add(new admin_setting_configtext('local_ragassistant/chunk_size',
        get_string('chunk_size', 'local_ragassistant'),
        get_string('chunk_size_desc', 'local_ragassistant'),
        '1200', PARAM_INT, 6));

    $settings->add(new admin_setting_configtext('local_ragassistant/chunk_overlap',
        get_string('chunk_overlap', 'local_ragassistant'),
        get_string('chunk_overlap_desc', 'local_ragassistant'),
        '150', PARAM_INT, 6));

    $settings->add(new admin_setting_configtext('local_ragassistant/temperature',
        get_string('temperature', 'local_ragassistant'),
        get_string('temperature_desc', 'local_ragassistant'),
        '0.3', PARAM_FLOAT, 6));

    $settings->add(new admin_setting_configtext('local_ragassistant/max_tokens',
        get_string('max_tokens', 'local_ragassistant'),
        get_string('max_tokens_desc', 'local_ragassistant'),
        '700', PARAM_INT, 6));

    $settings->add(new admin_setting_heading('local_ragassistant/h3',
        get_string('site_section', 'local_ragassistant'), ''));

    $settings->add(new admin_setting_configtext('local_ragassistant/sitemap_url',
        get_string('sitemap_url', 'local_ragassistant'),
        get_string('sitemap_url_desc', 'local_ragassistant'),
        '', PARAM_TEXT, 60));

    $settings->add(new admin_setting_configtext('local_ragassistant/max_urls',
        get_string('max_urls', 'local_ragassistant'),
        get_string('max_urls_desc', 'local_ragassistant'),
        '200', PARAM_INT, 6));

    $settings->add(new admin_setting_heading('local_ragassistant/h4',
        get_string('faq_section', 'local_ragassistant'), ''));

    $settings->add(new admin_setting_configtext('local_ragassistant/faq_table',
        get_string('faq_table', 'local_ragassistant'),
        get_string('faq_table_desc', 'local_ragassistant'),
        '', PARAM_RAW_TRIMMED, 40));

    $settings->add(new admin_setting_configtext('local_ragassistant/faq_qcol',
        get_string('faq_qcol', 'local_ragassistant'),
        get_string('faq_qcol_desc', 'local_ragassistant'),
        '', PARAM_RAW_TRIMMED, 30));

    $settings->add(new admin_setting_configtext('local_ragassistant/faq_acol',
        get_string('faq_acol', 'local_ragassistant'),
        get_string('faq_acol_desc', 'local_ragassistant'),
        '', PARAM_RAW_TRIMMED, 30));
}
