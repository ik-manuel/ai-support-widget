<?php

namespace App\Services\AI;

use App\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;

class GeminiProvider implements AIProvider
{
    public function __construct(
        protected string $apiKey,
    ) {}

    /**
     * Dynamically fetch available models directly from Google Gemini API.
     */
    public static function fetchModels(string $apiKey): array
    {
        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}";
            $response = Http::timeout(5)->get($url);

            if ($response->successful()) {
                $data = $response->json('models', []);
                $models = [];

                foreach ($data as $item) {
                    $name = $item['name'] ?? ''; // e.g. "models/gemini-2.0-flash"
                    $displayName = $item['displayName'] ?? $name;
                    $methods = $item['supportedGenerationMethods'] ?? [];

                    if (in_array('generateContent', $methods) && str_starts_with($name, 'models/gemini')) {
                        $id = str_replace('models/', '', $name);
                        $models[$id] = "{$displayName} ({$id})";
                    }
                }

                if (!empty($models)) {
                    ksort($models);
                    return $models;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return config('ai.models.gemini', []);
    }

    public function streamChat(array $messages, array $options): \Generator
    {
        $model = $options['model'] ?? 'gemini-2.0-flash';

        // Convert OpenAI-style messages to Gemini format
        $systemInstruction = null;
        $contents = [];

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $systemInstruction = $msg['content'];
                continue;
            }

            $contents[] = [
                'role'  => $msg['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $msg['content']]],
            ];
        }

        $payload = [
            'contents' => $contents,
        ];

        if ($systemInstruction) {
            $payload['system_instruction'] = [
                'parts' => [['text' => $systemInstruction]],
            ];
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:streamGenerateContent?alt=sse&key={$this->apiKey}";

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->withOptions([
            'stream' => true,
        ])->post($url, $payload);

        $body = $response->getBody();
        $buffer = '';
        $totalTokens = null;

        while (!$body->eof()) {
            $chunk = $body->read(1024);
            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                $line = trim($line);

                if ($line === '') {
                    continue;
                }

                if (!str_starts_with($line, 'data: ')) {
                    continue;
                }

                $json = json_decode(substr($line, 6), true);
                if (!$json) {
                    continue;
                }

                // Check for errors
                if (isset($json['error'])) {
                    throw new \RuntimeException('Gemini API error: ' . ($json['error']['message'] ?? 'Unknown error'));
                }

                // Extract usage metadata
                if (isset($json['usageMetadata']['totalTokenCount'])) {
                    $totalTokens = $json['usageMetadata']['totalTokenCount'];
                }

                $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                if ($text !== null && $text !== '') {
                    yield ['text' => $text, 'tokens' => $totalTokens];
                }
            }
        }

        if ($totalTokens !== null) {
            yield ['text' => '', 'tokens' => $totalTokens, 'done' => true];
        }
    }
}
