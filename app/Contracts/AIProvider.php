<?php

namespace App\Contracts;

interface AIProvider
{
    /**
     * Stream a chat completion from the AI provider.
     *
     * @param array $messages Array of message objects with 'role' and 'content'
     * @param array $options  Provider-specific options (model, temperature, etc.)
     * @return \Generator Yields incremental text chunks
     */
    public function streamChat(array $messages, array $options): \Generator;
}
