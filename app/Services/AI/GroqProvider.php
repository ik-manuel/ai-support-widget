<?php

namespace App\Services\AI;

use App\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;

class GroqProvider implements AIProvider
{
    public function __construct(
        protected string $apiKey,
    ) {}

    /**
     * Dynamically fetch available models directly from Groq API.
     */
    public static function fetchModels(string $apiKey): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
            ])->timeout(5)->get('https://api.groq.com/openai/v1/models');

            if ($response->successful()) {
                $data = $response->json('data', []);
                $models = [];

                foreach ($data as $item) {
                    $id = $item['id'] ?? '';
                    if ($id && ($item['active'] ?? true)) {
                        $models[$id] = "{$id}";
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

        return config('ai.models.groq', []);
    }

    public function streamChat(array $messages, array $options): \Generator
    {
        $model = $options['model'] ?? 'llama-3.3-70b-versatile';

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type'  => 'application/json',
        ])->withOptions([
            'stream' => true,
        ])->post('https://api.groq.com/openai/v1/chat/completions', [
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

                if (isset($json['error'])) {
                    throw new \RuntimeException('Groq API error: ' . ($json['error']['message'] ?? 'Unknown error'));
                }

                if (isset($json['usage']['total_tokens'])) {
                    $totalTokens = $json['usage']['total_tokens'];
                }

                $delta = $json['choices'][0]['delta']['content'] ?? null;
                if ($delta !== null && $delta !== '') {
                    yield ['text' => $delta, 'tokens' => $totalTokens];
                }
            }
        }

        if ($totalTokens !== null) {
            yield ['text' => '', 'tokens' => $totalTokens, 'done' => true];
        }
    }
}
