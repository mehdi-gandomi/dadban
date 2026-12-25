<?php

return [
    'ca' => env('LEGAL_CA_BUNDLE', true),
    'webui_model' => env('OPENWEBUI_MODEL', 'hoghooghi'),
    // USD per 1K tokens, set from provider pricing; zero = unpriced.
    'prices' => [],
    'woocommerce' => ['key' => env('WOOCOMMERCE_KEY'), 'secret' => env('WOOCOMMERCE_SECRET')],
    'channels' => [
        'telegram' => ['token' => env('TELEGRAM_BOT_TOKEN'), 'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET')],
        'bale' => ['token' => env('BALE_BOT_TOKEN'), 'webhook_secret' => env('BALE_WEBHOOK_SECRET')],
        'eitaa' => ['token' => env('EITAA_BOT_TOKEN'), 'webhook_secret' => env('EITAA_WEBHOOK_SECRET')],
        'rubika' => ['token' => env('RUBIKA_BOT_TOKEN'), 'webhook_secret' => env('RUBIKA_WEBHOOK_SECRET')],
        'whatsapp' => ['token' => env('WHATSAPP_TOKEN'), 'phone_id' => env('WHATSAPP_PHONE_ID'), 'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET')],
        'instagram' => ['token' => env('INSTAGRAM_TOKEN'), 'webhook_secret' => env('INSTAGRAM_WEBHOOK_SECRET')],
        'email' => ['token' => env('SUPPORT_EMAIL_TOKEN'), 'webhook_secret' => env('EMAIL_WEBHOOK_SECRET')],
    ],
    'voice_key' => env('VOICE_GATEWAY_KEY'),
    'providers' => [
        'openwebui' => ['url' => env('OPENWEBUI_URL'), 'key' => env('OPENWEBUI_API_KEY')],
        'dify' => ['url' => env('DIFY_URL'), 'key' => env('DIFY_API_KEY')],
        'avalai' => ['url' => 'https://api.avalai.ir/v1', 'key' => env('AVALAI_API_KEY')],
        'openai' => ['url' => 'https://api.openai.com/v1', 'key' => env('OPENAI_API_KEY')],
        'custom' => ['url' => env('LEGAL_LLM_URL'), 'key' => env('LEGAL_LLM_KEY')],
        'ollama' => ['url' => env('OLLAMA_URL', 'http://127.0.0.1:11434/v1'), 'key' => null],
    ],
];
