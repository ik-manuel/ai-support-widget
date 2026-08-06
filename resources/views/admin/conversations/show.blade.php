<x-layouts.admin title="Conversation Transcript">
    <div class="space-y-6">
        <!-- Back Link -->
        <a href="{{ route('admin.conversations.index') }}" class="inline-flex items-center text-xs font-semibold text-gray-500 hover:text-gray-800 space-x-1">
            <span>&larr; Back to Conversations</span>
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Transcript Bubbles Area -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 p-6 shadow-sm flex flex-col h-[650px]">
                <div class="border-b border-gray-100 pb-4 mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Transcript</h3>
                        <p class="text-xs text-gray-500">Session: {{ $conversation->session_uuid }}</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $conversation->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                        {{ ucfirst($conversation->status) }}
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto space-y-4 pr-2">
                    @forelse($conversation->messages as $msg)
                        <div class="flex flex-col {{ $msg->role === 'user' ? 'items-end' : 'items-start' }}">
                            <div class="max-w-lg rounded-2xl px-4 py-3 text-sm {{ $msg->role === 'user' ? 'text-white rounded-br-none' : 'bg-gray-100 text-gray-800 rounded-bl-none' }}"
                                 style="{{ $msg->role === 'user' ? 'background-color: #002147;' : '' }}">
                                <p class="whitespace-pre-wrap leading-relaxed">{{ $msg->content }}</p>
                            </div>
                            <div class="flex items-center space-x-2 text-[10px] text-gray-400 mt-1 px-1">
                                <span>{{ ucfirst($msg->role) }}</span>
                                <span>&bull;</span>
                                <span>{{ $msg->created_at?->format('M j, g:i a') }}</span>
                                @if($msg->tokens_used)
                                    <span>&bull;</span>
                                    <span>{{ $msg->tokens_used }} tokens</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex items-center justify-center text-gray-400 text-sm">
                            No messages recorded in this conversation.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Metadata Sidebar -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm space-y-6 h-fit">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Visitor Details</h3>

                <div class="space-y-4 text-sm">
                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-400">Name</p>
                        <p class="font-semibold text-gray-800 mt-0.5">{{ $conversation->visitor_name ?? 'Not provided' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-400">Email</p>
                        <p class="font-semibold text-gray-800 mt-0.5">{{ $conversation->visitor_email ?? 'Not provided' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-400">Origin Page URL</p>
                        <a href="{{ $conversation->page_url }}" target="_blank" class="text-xs text-blue-600 hover:underline break-all block mt-0.5">
                            {{ $conversation->page_url ?? 'Unknown' }}
                        </a>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-400">Started</p>
                        <p class="text-gray-800 mt-0.5">{{ $conversation->created_at->format('M j, Y — g:i A') }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase text-gray-400">Total Messages</p>
                        <p class="text-gray-800 mt-0.5">{{ $conversation->messages->count() }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
