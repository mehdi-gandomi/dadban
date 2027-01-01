<?php

return [
    'ca' => env('LEGAL_CA_BUNDLE', true),
    'webui_model' => env('OPENWEBUI_MODEL', 'hoghooghi'),
    // USD per 1K tokens, set from provider pricing; zero = unpriced.
    'prices' => [],
    'stores' => json_decode((string) env('DADBAN_STORES_JSON', '{}'), true, 512, JSON_THROW_ON_ERROR),
    'woocommerce' => ['key' => env('WOOCOMMERCE_KEY'), 'secret' => env('WOOCOMMERCE_SECRET')],
    'bot_channels' => json_decode((string) env('DADBAN_CHANNELS_JSON', '{}'), true, 512, JSON_THROW_ON_ERROR),
    'channels' => [
        'telegram' => ['token' => env('TELEGRAM_BOT_TOKEN'), 'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET')],
        'bale' => ['token' => env('BALE_BOT_TOKEN'), 'webhook_secret' => env('BALE_WEBHOOK_SECRET')],
        'eitaa' => ['token' => env('EITAA_BOT_TOKEN'), 'webhook_secret' => env('EITAA_WEBHOOK_SECRET')],
        'rubika' => ['token' => env('RUBIKA_BOT_TOKEN'), 'webhook_secret' => env('RUBIKA_WEBHOOK_SECRET')],
        'whatsapp' => ['token' => env('WHATSAPP_TOKEN'), 'phone_id' => env('WHATSAPP_PHONE_ID'), 'app_secret' => env('META_APP_SECRET'), 'verify_token' => env('WHATSAPP_VERIFY_TOKEN'), 'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET')],
        // QR-linked WhatsApp via the separate Go core (not Meta official).
        'whatsapp_qr' => ['token' => env('WHATSAPP_QR_SECRET'), 'gateway_url' => env('WHATSAPP_QR_GATEWAY_URL'), 'system_token' => env('WHATSAPP_QR_SYSTEM_TOKEN'), 'wsid' => env('WHATSAPP_QR_WSID', 1), 'unique' => env('WHATSAPP_QR_UNIQUE'), 'proxy' => env('WHATSAPP_QR_PROXY'), 'tunnel_url' => env('WHATSAPP_QR_TUNNEL_URL'), 'webhook_secret' => env('WHATSAPP_QR_WEBHOOK_SECRET')],
        'instagram' => ['token' => env('INSTAGRAM_TOKEN'), 'app_secret' => env('META_APP_SECRET'), 'verify_token' => env('INSTAGRAM_VERIFY_TOKEN'), 'webhook_secret' => env('INSTAGRAM_WEBHOOK_SECRET')],
        'email' => ['token' => env('SUPPORT_EMAIL_TOKEN'), 'webhook_secret' => env('EMAIL_WEBHOOK_SECRET')],
    ],
    'voice_key' => env('VOICE_GATEWAY_KEY'),
    // Embedding calls can be slow on the provider side; 10s was too short
    // and caused cURL error 28 timeouts. Panel setting
    // (app_settings.embedding_timeout_seconds) overrides the timeout.
    'embedding' => [
        'timeout' => (int) env('EMBEDDING_TIMEOUT_S', 60),
        'connect_timeout' => (int) env('EMBEDDING_CONNECT_TIMEOUT_S', 10),
        'retries' => (int) env('EMBEDDING_RETRIES', 2),
        'retry_backoff_ms' => (int) env('EMBEDDING_RETRY_BACKOFF_MS', 1000),
        // Optional fixed vector size sent to OpenAI-compatible providers
        // that support it (0 = provider/model default dimension).
        'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 0),
    ],
    // Indexing job: a large law PDF can hold thousands of chunks and each
    // provider batch takes seconds, so one attempt may run up to an hour.
    // The queue worker timeout (rag/docker/entrypoint.sh) must stay above
    // this; chunks are saved per batch, so a timeout resumes, not restarts.
    'indexing' => [
        'timeout' => (int) env('INDEX_JOB_TIMEOUT_S', 3600),
        'batch' => (int) env('INDEX_EMBED_BATCH', 32),
        // Parallel embedding requests; provider latency is the bottleneck,
        // not local CPU, so concurrency (not a Python worker) is the lever.
        'concurrency' => (int) env('INDEX_EMBED_CONCURRENCY', 4),
        // Chunking engine: 'laravel' (default, native) or 'python'
        // (optional indexer worker, compose profile "indexer"). The
        // panel setting overrides this. Fallback keeps indexing alive
        // (with an error-log entry) if the worker is down.
        'engine' => env('INDEXER_ENGINE', 'laravel'),
        'indexer_url' => env('INDEXER_URL', 'http://indexer:8091'),
        'indexer_fallback' => filter_var(env('INDEXER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        // Engine defaults (docs/engine-spec-fa.md); panel overrides per
        // organization and per bot, effective on the next request.
        'engines' => [
            'processing' => env('ENGINE_PROCESSING', 'auto'),
            'embedding' => env('ENGINE_EMBEDDING', 'python-provider'),
            'search' => env('ENGINE_SEARCH', 'python'),
            'mineru_enabled' => filter_var(env('MINERU_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'mineru_tier' => env('MINERU_TIER', 'basic'),
        ],
        // Fair queue: max simultaneous indexing jobs per organization
        // (plan limit index_concurrency overrides). Higher plans use
        // the index-high queue; workers should listen to both.
        'org_concurrency' => (int) env('INDEX_ORG_CONCURRENCY', 2),
        // Seconds per embedding batch, for the pre-index estimate.
        'batch_seconds' => (int) env('INDEX_BATCH_SECONDS', 2),
        // Approximate (HNSW) index only above this many chunks per bot.
        'approx_threshold' => (int) env('INDEX_APPROX_THRESHOLD', 50000),
    ],
    // MCP bearer tokens, server-side only; panel shows configured/not only.
    'mcp' => [
        'mcpfarsi_key' => env('MCP_FARSI_API_KEY'),
        'chistara_token' => env('CHISTARA_MCP_TOKEN'),
    ],
    // Widget voice messages: TinyASR local stays the default provider;
    // VajLabs is selectable with STT_PROVIDER=vajlabs and its key is read
    // only from the server-side VAJLABS_API_KEY env.
    'stt' => [
        'provider' => env('STT_PROVIDER', 'tinyasr'),
        'tinyasr_url' => env('TINYASR_URL', 'http://127.0.0.1:9093/transcribe'),
        'tinyasr_dir' => env('TINYASR_DIR', '/voice/tinyasr'),
        'tinyasr_model' => env('TINYASR_MODEL', 'en-fa'),
        'vajlabs_key' => env('VAJLABS_API_KEY'),
        'vajlabs_mode' => env('VAJLABS_MODE', 'sync'),
        'vajlabs_model' => env('VAJLABS_MODEL'),
        'vajlabs_base_url' => env('VAJLABS_BASE_URL', 'https://api.vajlabs.ir/v1'),
        'vajlabs_context' => env('VAJLABS_CONTEXT'),
        'vajlabs_timeout' => env('VAJLABS_TIMEOUT_S', 60),
        'vajlabs_poll_interval' => env('VAJLABS_POLL_INTERVAL_S', 2),
        'vajlabs_poll_timeout' => env('VAJLABS_POLL_TIMEOUT_S', 180),
    ],
    // Image/video knowledge. Cheap first: OCR + manual text is free,
    // vision presets are approximate AvalAI prices (USD per 1M input/output
    // tokens, Dec 2026 docs) and may change; the panel labels them so.
    'media' => [
        'image_max_mb' => (int) env('MEDIA_IMAGE_MAX_MB', 10),
        'image_max_count' => (int) env('MEDIA_IMAGE_MAX_COUNT', 30),
        'video_max_mb' => (int) env('MEDIA_VIDEO_MAX_MB', 200),
        'video_max_seconds' => (int) env('MEDIA_VIDEO_MAX_SECONDS', 1800),
        'segment_seconds' => (int) env('MEDIA_SEGMENT_SECONDS', 20),
        'max_frames' => (int) env('MEDIA_MAX_FRAMES', 30),
        'min_score' => (float) env('MEDIA_MIN_SCORE', 0.55),
        'ffmpeg' => env('FFMPEG_PATH', 'ffmpeg'),
        'ffprobe' => env('FFPROBE_PATH', 'ffprobe'),
        'vision_presets' => [
            'gemma-4-26b-a4b-it' => ['in' => 0.13, 'out' => 0.40],
            'qwen3.8-flash' => ['in' => 0.15, 'out' => 0.47],
            'moonshot-v1-8k-vision-preview' => ['in' => 0.20, 'out' => 2.00],
            'cf.moondream3.1-9b-a2b' => ['in' => 0.30, 'out' => 1.00],
            'gemini-3.5-flash-lite' => ['in' => 0.30, 'out' => 2.50],
        ],
        'embedding_cheap' => [
            'text-embedding-3-small', 'nvidia_nim.bge-m3',
            'tongyi-embedding-vision-flash', 'tongyi-embedding-vision-plus', 'bge-m3',
        ],
    ],
    'providers' => [
        'openwebui' => ['url' => env('OPENWEBUI_URL') ?: 'http://host.docker.internal:3090/api', 'key' => env('OPENWEBUI_API_KEY'), 'knowledge_collection_id' => env('OPENWEBUI_KNOWLEDGE_ID')],
        'dify' => ['url' => env('DIFY_URL'), 'key' => env('DIFY_API_KEY')],
        'avalai' => ['url' => 'https://api.avalai.ir/v1', 'key' => env('AVALAI_API_KEY')],
        'openai' => ['url' => 'https://api.openai.com/v1', 'key' => env('OPENAI_API_KEY')],
        'custom' => ['url' => env('LEGAL_LLM_URL'), 'key' => env('LEGAL_LLM_KEY')],
        'ollama' => ['url' => env('OLLAMA_URL', 'http://127.0.0.1:11434/v1'), 'key' => null],
        'hormouz' => ['url' => env('HORMOUZ_URL', 'https://api.hormouz.net/v1'), 'key' => env('HORMOUZ_API_KEY')],
    ],
];
