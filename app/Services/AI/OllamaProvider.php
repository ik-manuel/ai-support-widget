<?php

namespace App\Services\AI;

use App\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;

class OllamaProvider implements AIProvider
{
    public function __construct(
        protected string $baseUrl,
    ) {
        $this->baseUrl = rtrim($baseUrl ?: 'http://localhost:11434', '/');
    }

    /**
     * Dynamically fetch locally/remotely pulled models from Ollama server.
     */
    public static function fetchModels(string $baseUrl): array
    {
        try {
            $url = rtrim($baseUrl ?: 'http://localhost:11434', '/') . '/api/tags';
            $response = Http::timeout(5)->get($url);

            if ($response->successful()) {
                $data = $response->json('models', []);
                $models = [];

                foreach ($data as $item) {
                    $name = $item['name'] ?? '';
                    if ($name) {
                        // Strip ':latest' tag for cleaner ID if present
                        $id = str_ends_with($name, ':latest') ? substr($name, 0, -7) : $name;
                        $models[$id] = $name;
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

        return config('ai.models.ollama', []);
    }

    public function streamChat(array $messages, array $options): \Generator
    {
        $model = $options['model'] ?? 'llama3.2';

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->withOptions([
            'stream' => true,
        ])->post("{$this->baseUrl}/api/chat", [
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

                if ($line === '') {
                    continue;
                }

                $json = json_decode($line, true);
                if (!$json) {
                    continue;
                }

                if (isset($json['error'])) {
                    throw new \RuntimeException('Ollama error: ' . $json['error']);
                }

                if (isset($json['eval_count'])) {
                    $totalTokens = ($json['prompt_eval_count'] ?? 0) + $json['eval_count'];
                }

                $delta = $json['message']['content'] ?? null;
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
