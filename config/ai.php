<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    */

    'default_provider' => env('AI_PROVIDER', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | Master API Keys & Base URLs (fallback when no per-widget credential exists)
    |--------------------------------------------------------------------------
    */

    'keys' => [
        'openai' => env('OPENAI_API_KEY'),
        'gemini' => env('GEMINI_API_KEY'),
        'claude' => env('CLAUDE_API_KEY'),
        'groq'   => env('GROQ_API_KEY'),
        'ollama' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Personality Preset Strings
    |--------------------------------------------------------------------------
    | These are prepended to the widget's system_prompt to set the tone.
    */

    'personalities' => [
        'professional' => 'Respond in a professional, concise, businesslike tone. Avoid slang and emoji.',
        'friendly'     => 'Respond in a warm, approachable, helpful tone. Friendly but not overly casual.',
        'casual'       => 'Respond in a relaxed, conversational tone, like chatting with a friend. Light use of emoji is fine.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Available Models Per Provider (Default / Fallback presets)
    |--------------------------------------------------------------------------
    | Used to populate the settings page model select when API keys are not set.
    */

    'models' => [
        'openai' => [
            'gpt-4o-mini'  => 'GPT-4o Mini',
            'gpt-4o'       => 'GPT-4o',
            'gpt-4.1-nano' => 'GPT-4.1 Nano',
            'gpt-4.1-mini' => 'GPT-4.1 Mini',
            'gpt-4.1'      => 'GPT-4.1',
        ],
        'gemini' => [
            'gemini-2.0-flash'      => 'Gemini 2.0 Flash',
            'gemini-2.0-flash-lite' => 'Gemini 2.0 Flash Lite',
            'gemini-2.5-flash'      => 'Gemini 2.5 Flash',
            'gemini-2.5-pro'        => 'Gemini 2.5 Pro',
        ],
        'claude' => [
            'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet (Latest)',
            'claude-3-5-sonnet-20240620' => 'Claude 3.5 Sonnet (Previous)',
            'claude-3-5-haiku-20241022'  => 'Claude 3.5 Haiku',
            'claude-3-opus-20240229'     => 'Claude 3 Opus',
            'claude-sonnet-4-20250514'   => 'Claude Sonnet 4',
        ],
        'groq' => [
            'llama-3.3-70b-versatile'      => 'Llama 3.3 70B Versatile',
            'llama-3.1-8b-instant'         => 'Llama 3.1 8B Instant',
            'mixtral-8x7b-32768'           => 'Mixtral 8x7b',
            'deepseek-r1-distill-llama-70b' => 'DeepSeek R1 Distill Llama 70B',
        ],
        'ollama' => [
            'llama3.2' => 'Llama 3.2',
            'llama3.1' => 'Llama 3.1',
            'mistral'  => 'Mistral',
            'gemma2'   => 'Gemma 2',
            'phi3'     => 'Phi-3',
        ],
    ],

];
