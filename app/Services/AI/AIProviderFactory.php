<?php

namespace App\Services\AI;

use App\Contracts\AIProvider;
use App\Models\Widget;
use App\Models\WidgetCredential;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class AIProviderFactory
{
    /**
     * Create an AIProvider instance for the given widget.
     *
     * Loads the matching per-widget credential; falls back to master .env key.
     */
    public static function make(Widget $widget): AIProvider
    {
        $provider = $widget->ai_provider;
        $apiKey = static::resolveApiKey($widget, $provider);

        return match ($provider) {
            'openai' => new OpenAIProvider($apiKey),
            'gemini' => new GeminiProvider($apiKey),
            'claude' => new ClaudeProvider($apiKey),
            'groq'   => new GroqProvider($apiKey),
            'ollama' => new OllamaProvider($apiKey),
            default  => throw new RuntimeException("Unsupported AI provider: {$provider}"),
        };
    }

    /**
     * Fetch available models for a provider dynamically from API.
     * Caches results per key for 1 hour with graceful fallback to config.
     */
    public static function getModelsForProvider(Widget $widget, string $provider): array
    {
        $apiKey = static::resolveApiKeySilent($widget, $provider);

        if (!$apiKey) {
            return config("ai.models.{$provider}", []);
        }

        $cacheKey = "ai_models:{$provider}:" . md5($apiKey);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($provider, $apiKey) {
            try {
                return match ($provider) {
                    'openai' => OpenAIProvider::fetchModels($apiKey),
                    'gemini' => GeminiProvider::fetchModels($apiKey),
                    'claude' => ClaudeProvider::fetchModels($apiKey),
                    'groq'   => GroqProvider::fetchModels($apiKey),
                    'ollama' => OllamaProvider::fetchModels($apiKey),
                    default  => config("ai.models.{$provider}", []),
                };
            } catch (\Throwable $e) {
                report($e);
                return config("ai.models.{$provider}", []);
            }
        });
    }

    /**
     * Compose the system message from personality preset + widget's system_prompt.
     */
    public static function composeSystemMessage(Widget $widget): string
    {
        $toneText = '';

        if ($widget->personality === 'custom') {
            $toneText = $widget->personality_custom ?? '';
        } else {
            $toneText = config("ai.personalities.{$widget->personality}", '');
        }

        $systemPrompt = $widget->system_prompt ?? '';

        if ($toneText && $systemPrompt) {
            return $toneText . "\n\n" . $systemPrompt;
        }

        return $toneText ?: $systemPrompt;
    }

    /**
     * Resolve the API key: per-widget credential first, then master .env fallback.
     */
    protected static function resolveApiKey(Widget $widget, string $provider): string
    {
        $apiKey = static::resolveApiKeySilent($widget, $provider);

        if ($apiKey) {
            return $apiKey;
        }

        throw new RuntimeException(
            "No API key configured for provider '{$provider}'. " .
            "Set a per-widget credential or add the master key to .env."
        );
    }

    /**
     * Resolve API key without throwing exception if missing.
     */
    protected static function resolveApiKeySilent(Widget $widget, string $provider): ?string
    {
        $credential = WidgetCredential::where('widget_id', $widget->id)
            ->where('provider', $provider)
            ->first();

        if ($credential) {
            return $credential->api_key;
        }

        return config("ai.keys.{$provider}");
    }
}
