<?php

namespace App\Services\AI;

use App\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;

class OpenAIProvider implements AIProvider
{
    public function __construct(
        protected string $apiKey,
    ) {}

    /**
     * Dynamically fetch available models directly from OpenAI API.
     */
    public static function fetchModels(string $apiKey): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
            ])->timeout(5)->get('https://api.openai.com/v1/models');

            if ($response->successful()) {
                $data = $response->json('data', []);
                $models = [];

                foreach ($data as $item) {
                    $id = $item['id'] ?? '';
                    // Filter for main text/chat completion models
                    if (preg_match('/^(gpt|o1|o3)/i', $id) && !str_contains($id, 'realtime') && !str_contains($id, 'audio') && !str_contains($id, 'instruct') && !str_contains($id, 'search')) {
                        $models[$id] = $id;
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

        return config('ai.models.openai', []);
    }

    public function streamChat(array $messages, array $options): \Generator
    {
        $model = $options['model'] ?? 'gpt-4o-mini';

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->withOptions([
            'stream' => true,
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model'    => $model,
            'messages' => $messages,
            'stream'   => true,
        ]);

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

                if ($line === '' || $line === 'data: [DONE]') {
                    continue;
                }

                if (!str_starts_with($line, 'data: ')) {
                    continue;
                }

                $json = json_decode(substr($line, 6), true);
                if (!$json) {
                    continue;
                }

                // Check for error responses
                if (isset($json['error'])) {
                    throw new \RuntimeException('OpenAI API error: ' . ($json['error']['message'] ?? 'Unknown error'));
                }

                // Extract usage info if present (final chunk)
                if (isset($json['usage']['total_tokens'])) {
                    $totalTokens = $json['usage']['total_tokens'];
                }

                $delta = $json['choices'][0]['delta']['content'] ?? null;
                if ($delta !== null && $delta !== '') {
                    yield ['text' => $delta, 'tokens' => $totalTokens];
                }
            }
        }

        // Yield final token count if we have it
        if ($totalTokens !== null) {
            yield ['text' => '', 'tokens' => $totalTokens, 'done' => true];
        }
    }
}
