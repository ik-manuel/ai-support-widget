<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Widget;
use App\Services\AI\AIProviderFactory;

class ChatService
{
    /**
     * Find or create a conversation for the given session.
     */
    public function findOrCreateConversation(
        Widget $widget,
        string $sessionUuid,
        ?string $visitorName = null,
        ?string $visitorEmail = null,
        ?string $pageUrl = null,
    ): Conversation {
        $conversation = Conversation::where('widget_id', $widget->id)
            ->where('session_uuid', $sessionUuid)
            ->where('status', 'open')
            ->first();

        if ($conversation) {
            // Update visitor info if provided and not already set
            $updates = [];
            if ($visitorName && !$conversation->visitor_name) {
                $updates['visitor_name'] = $visitorName;
            }
            if ($visitorEmail && !$conversation->visitor_email) {
                $updates['visitor_email'] = $visitorEmail;
            }
            if ($pageUrl) {
                $updates['page_url'] = $pageUrl;
            }
            if (!empty($updates)) {
                $conversation->update($updates);
            }

            return $conversation;
        }

        return Conversation::create([
            'widget_id'     => $widget->id,
            'session_uuid'  => $sessionUuid,
            'visitor_name'  => $visitorName,
            'visitor_email' => $visitorEmail,
            'page_url'      => $pageUrl,
            'status'        => 'open',
        ]);
    }

    /**
     * Check if the conversation has reached its message limit.
     */
    public function isConversationFull(Conversation $conversation, Widget $widget): bool
    {
        return $conversation->messages()->count() >= $widget->max_messages_per_conversation;
    }

    /**
     * Store a user message.
     */
    public function storeUserMessage(Conversation $conversation, string $content): Message
    {
        return Message::create([
            'conversation_id' => $conversation->id,
            'role'            => 'user',
            'content'         => $content,
        ]);
    }

    /**
     * Build the messages array to send to the AI provider.
     * Includes the composed system message + recent conversation history.
     */
    public function buildAIMessages(Widget $widget, Conversation $conversation): array
    {
        $systemMessage = AIProviderFactory::composeSystemMessage($widget);

        $messages = [
            ['role' => 'system', 'content' => $systemMessage],
        ];

        // Load only the most recent N messages as context
        $recentMessages = $conversation->messages()
            ->orderBy('created_at', 'desc')
            ->limit($widget->context_window_messages)
            ->get()
            ->reverse()
            ->values();

        foreach ($recentMessages as $msg) {
            if ($msg->role === 'system') {
                continue; // Skip stored system messages
            }
            $messages[] = [
                'role'    => $msg->role,
                'content' => $msg->content,
            ];
        }

        return $messages;
    }

    /**
     * Stream the AI response, yielding chunks as SSE events.
     * Returns the full response text and token count.
     */
    public function streamResponse(Widget $widget, array $aiMessages): \Generator
    {
        $provider = AIProviderFactory::make($widget);

        $options = [
            'model' => $widget->ai_model,
        ];

        yield from $provider->streamChat($aiMessages, $options);
    }

    /**
     * Store the assistant's response message.
     */
    public function storeAssistantMessage(
        Conversation $conversation,
        string $content,
        ?int $tokensUsed = null,
    ): Message {
        return Message::create([
            'conversation_id' => $conversation->id,
            'role'            => 'assistant',
            'content'         => $content,
            'tokens_used'     => $tokensUsed,
        ]);
    }
}
