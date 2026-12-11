<?php

return [
    'enabled' => (bool) env('AI_ENABLED', false),

    'provider' => env('AI_PROVIDER', 'openai'),

    'timeout' => (int) env('AI_TIMEOUT_SECONDS', 90),

    'debug' => (bool) env('AI_DEBUG', false),

    'providers' => [
        'openai' => [
            'base_url' => env('AI_OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'api_key' => env('AI_OPENAI_API_KEY'),
            'model' => env('AI_OPENAI_MODEL', 'gpt-6-luna'),
        ],
        'deepinfra' => [
            'base_url' => env('AI_DEEPINFRA_BASE_URL', 'https://api.deepinfra.com/v1/openai'),
            'api_key' => env('AI_DEEPINFRA_API_KEY', env('DEEP_INFRA_API_KEY')),
            'model' => env('AI_DEEPINFRA_MODEL', 'meta-llama/Meta-Llama-3.1-70B-Instruct'),
        ],
        'deepseek' => [
            'base_url' => env('AI_DEEPSEEK_BASE_URL', 'https://api.deepseek.com/v1'),
            'api_key' => env('AI_DEEPSEEK_API_KEY', env('DEEP_SEEK_API_KEY')),
            'model' => env('AI_DEEPSEEK_MODEL', 'deepseek-chat'),
        ],
        'qwen' => [
            'base_url' => env('AI_QWEN_BASE_URL', 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1'),
            'api_key' => env('AI_QWEN_API_KEY', env('QWEN_API_KEY')),
            'model' => env('AI_QWEN_MODEL', 'qwen-plus'),
        ],
        'xai' => [
            'base_url' => env('AI_XAI_BASE_URL', 'https://api.x.ai/v1'),
            'api_key' => env('AI_XAI_API_KEY', env('GROK_API_KEY')),
            'model' => env('AI_XAI_MODEL', 'grok-2-latest'),
        ],
        'anthropic' => [
            'base_url' => env('AI_ANTHROPIC_BASE_URL', ''),
            'api_key' => env('AI_ANTHROPIC_API_KEY', env('CLAUDE_AI_API_KEY')),
            'model' => env('AI_ANTHROPIC_MODEL', 'claude-3-5-sonnet-latest'),
        ],
    ],

    /**
     * Seed / fallback khi API /models lỗi.
     * Format: provider:model — catalog live sẽ bổ sung model mới hơn (vd. gpt-6-luna).
     */
    'models' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env(
            'AI_AVAILABLE_MODELS',
            'openai:gpt-6-luna,openai:gpt-5.6-luna,openai:gpt-5.5,openai:gpt-5.4,openai:gpt-5.4-mini,deepseek:deepseek-chat,deepseek:deepseek-reasoner,qwen:qwen-turbo,qwen:qwen-plus,qwen:qwen-max,xai:grok-2-latest,deepinfra:meta-llama/Meta-Llama-3.1-70B-Instruct,anthropic:claude-3-5-sonnet-latest,anthropic:claude-3-7-sonnet-latest',
        )),
    ))),

    /**
     * openai:gpt-6-luna | auto (luôn lấy OpenAI mới nhất từ catalog).
     */
    'default_model' => env('AI_DEFAULT_MODEL', 'openai:gpt-6-luna'),

    /** Kéo danh sách model từ GET {base_url}/models khi provider có API key. */
    'live_catalog' => filter_var(env('AI_LIVE_CATALOG', true), FILTER_VALIDATE_BOOLEAN),

    /** TTL cache catalog (giây) — mặc định 6 giờ. */
    'catalog_ttl' => (int) env('AI_CATALOG_TTL', 21600),

    'catalog_timeout' => (int) env('AI_CATALOG_TIMEOUT', 20),
];
