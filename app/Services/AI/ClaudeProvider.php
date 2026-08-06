<?php

namespace App\Services\AI;

use App\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;

class ClaudeProvider implements AIProvider
{
    public function __construct(
        protected string $apiKey,
    ) {}

    /**
     * Dynamically fetch available models directly from Anthropic API.
     */
    public static function fetchModels(string $apiKey): array
    {
        try {
            $response = Http::withHeaders([
                'x-api-key'         => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->timeout(5)->get('https://api.anthropic.com/v1/models');

            if ($response->successful()) {
                $data = $response->json('data', []);
                $models = [];

                foreach ($data as $item) {
                    $id = $item['id'] ?? '';
                    $displayName = $item['display_name'] ?? $id;
                    if ($id) {
                        $models[$id] = "{$displayName} ({$id})";
                    }
                }

                if (!empty($models)) {
                    return $models;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return config('ai.models.claude', []);
    }

    public function streamChat(array $messages, array $options): \Generator
    {
        $model = $options['model'] ?? 'claude-sonnet-4-20250514';

        // Extract system message (Claude uses a separate 'system' field)
        $systemMessage = null;
        $chatMessages = [];

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $systemMessage = $msg['content'];
                continue;
            }
            $chatMessages[] = [
                'role'    => $msg['role'],
                'content' => $msg['content'],
            ];
        }

        $payload = [
            'model'      => $model,
            'max_tokens' => $options['max_tokens'] ?? 1024,
            'messages'   => $chatMessages,
            'stream'     => true,
        ];

        if ($systemMessage) {
            $payload['system'] = $systemMessage;
        }

        $response = Http::withHeaders([
            'x-api-key'         => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type'      => 'application/json',
        ])->withOptions([
            'stream' => true,
        ])->post('https://api.anthropic.com/v1/messages', $payload);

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
                    throw new \RuntimeException('Claude API error: ' . ($json['error']['message'] ?? 'Unknown error'));
                }

                $type = $json['type'] ?? '';

                // Content block delta — the streaming text
                if ($type === 'content_block_delta') {
                    $text = $json['delta']['text'] ?? '';
                    if ($text !== '') {
                        yield ['text' => $text, 'tokens' => null];
                    }
                }

                // Message delta — contains usage info
                if ($type === 'message_delta') {
                    $outputTokens = $json['usage']['output_tokens'] ?? null;
                    if ($outputTokens) {
                        $totalTokens = ($totalTokens ?? 0) + $outputTokens;
                    }
                }

                // Message start — contains input tokens
                if ($type === 'message_start') {
                    $inputTokens = $json['message']['usage']['input_tokens'] ?? null;
                    if ($inputTokens) {
                        $totalTokens = ($totalTokens ?? 0) + $inputTokens;
                    }
                }
            }
        }

        if ($totalTokens !== null) {
            yield ['text' => '', 'tokens' => $totalTokens, 'done' => true];
        }
    }
}
