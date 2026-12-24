<?php

return [
    'ca' => env('LEGAL_CA_BUNDLE', true),
    'webui_model' => env('OPENWEBUI_MODEL', 'hoghooghi'),
    'providers' => [
        'openwebui' => ['url' => env('OPENWEBUI_URL'), 'key' => env('OPENWEBUI_API_KEY')],
        'dify' => ['url' => env('DIFY_URL'), 'key' => env('DIFY_API_KEY')],
        'avalai' => ['url' => 'https://api.avalai.ir/v1', 'key' => env('AVALAI_API_KEY')],
        'openai' => ['url' => 'https://api.openai.com/v1', 'key' => env('OPENAI_API_KEY')],
        'custom' => ['url' => env('LEGAL_LLM_URL'), 'key' => env('LEGAL_LLM_KEY')],
    ],
];
