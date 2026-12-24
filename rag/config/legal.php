<?php

return [
    'ca' => env('LEGAL_CA_BUNDLE', true),
    'webui_model' => env('OPENWEBUI_MODEL', 'hoghooghi'),
    // USD per 1K tokens, set from provider pricing; zero = unpriced.
    'prices' => [],
    'woocommerce' => ['key' => env('WOOCOMMERCE_KEY'), 'secret' => env('WOOCOMMERCE_SECRET')],
    'providers' => [
        'openwebui' => ['url' => env('OPENWEBUI_URL'), 'key' => env('OPENWEBUI_API_KEY')],
        'dify' => ['url' => env('DIFY_URL'), 'key' => env('DIFY_API_KEY')],
        'avalai' => ['url' => 'https://api.avalai.ir/v1', 'key' => env('AVALAI_API_KEY')],
        'openai' => ['url' => 'https://api.openai.com/v1', 'key' => env('OPENAI_API_KEY')],
        'custom' => ['url' => env('LEGAL_LLM_URL'), 'key' => env('LEGAL_LLM_KEY')],
    ],
];
