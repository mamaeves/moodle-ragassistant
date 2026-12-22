<?php
// This file is part of Moodle - https://moodle.org/

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_ragassistant_query' => [
        'classname'   => 'local_ragassistant\external\rag_query',
        'methodname'  => 'execute',
        'description' => 'RAG answer: retrieval from local index + LM Studio generation',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities'=> 'local/ragassistant:use',
    ],
];

$services = [];
