<?php

namespace App\Http\Controllers\Widget;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Models\Widget;
use App\Services\ChatService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(
        protected ChatService $chatService,
    ) {}

    /**
     * POST /api/widget/{widget}/messages
     *
     * Accept a user message, stream an AI response back via SSE.
     */
    public function sendMessage(SendMessageRequest $request, Widget $widget): StreamedResponse
    {
        // Widget must be active
        if (!$widget->is_active) {
            return $this->sseError('This widget is currently inactive.');
        }

        // Find or create conversation
        $conversation = $this->chatService->findOrCreateConversation(
            widget: $widget,
            sessionUuid: $request->validated('session_id'),
            visitorName: $request->validated('visitor_name'),
            visitorEmail: $request->validated('visitor_email'),
            pageUrl: $request->validated('page_url'),
        );

        // Check if conversation is closed
        if (!$conversation->isOpen()) {
            return $this->sseError('This conversation has been closed. Please start a new one.');
        }

        // Check if conversation has hit the message limit
        if ($this->chatService->isConversationFull($conversation, $widget)) {
            $conversation->close();
            return $this->sseError('This conversation has reached its message limit. Please start a new conversation.');
        }

        // Store the user message
        $this->chatService->storeUserMessage($conversation, $request->validated('message'));

        // Build AI messages (system + recent history)
        $aiMessages = $this->chatService->buildAIMessages($widget, $conversation);

        // Stream the AI response via SSE
        return new StreamedResponse(function () use ($widget, $conversation, $aiMessages) {
            $fullResponse = '';
            $totalTokens = null;

            try {
                foreach ($this->chatService->streamResponse($widget, $aiMessages) as $chunk) {
                    $text = $chunk['text'] ?? '';
                    $tokens = $chunk['tokens'] ?? null;

                    if ($tokens !== null) {
                        $totalTokens = $tokens;
                    }

                    if ($text !== '') {
                        $fullResponse .= $text;
                        echo "data: " . json_encode(['text' => $text]) . "\n\n";
                        if (ob_get_level()) {
                            ob_flush();
                        }
                        flush();
                    }
                }

                // Stream complete — send done event
                echo "data: " . json_encode(['done' => true]) . "\n\n";
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();

                // Persist the full assistant reply
                if ($fullResponse !== '') {
                    $this->chatService->storeAssistantMessage(
                        $conversation,
                        $fullResponse,
                        $totalTokens,
                    );
                }
            } catch (\Throwable $e) {
                // Graceful error over SSE — never a raw 500 to the widget
                $errorMessage = app()->environment('local')
                    ? $e->getMessage()
                    : 'Sorry, I encountered an error processing your request. Please try again.';

                echo "data: " . json_encode(['error' => $errorMessage]) . "\n\n";
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();

                report($e);
            }
        }, 200, [
            'Content-Type'                => 'text/event-stream',
            'Cache-Control'               => 'no-cache',
            'Connection'                  => 'keep-alive',
            'X-Accel-Buffering'           => 'no',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * Return a friendly SSE error response.
     */
    protected function sseError(string $message): StreamedResponse
    {
        return new StreamedResponse(function () use ($message) {
            echo "data: " . json_encode(['error' => $message]) . "\n\n";
            echo "data: " . json_encode(['done' => true]) . "\n\n";
            if (ob_get_level()) {
                ob_flush();
            }
            flush();
        }, 200, [
            'Content-Type'                => 'text/event-stream',
            'Cache-Control'               => 'no-cache',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
