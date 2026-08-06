<x-layouts.admin title="Conversations">
    <div class="space-y-6">
        <!-- Filter Header -->
        <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
            <form method="GET" action="{{ route('admin.conversations.index') }}" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, URL..." 
                    class="px-4 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#002147] w-full sm:w-64">

                <select name="status" class="px-4 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#002147]">
                    <option value="">All Statuses</option>
                    <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                </select>

                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white rounded-lg transition" style="background-color: #002147;">
                    Filter
                </button>

                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.conversations.index') }}" class="text-xs text-gray-500 hover:text-gray-800 underline">Clear</a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <x-data-table :headers="['Visitor', 'Page URL', 'Messages', 'Started', 'Status', 'Actions']">
            @forelse($conversations as $conversation)
                <tr class="hover:bg-gray-50/80 transition cursor-pointer" onclick="window.location='{{ route('admin.conversations.show', $conversation->id) }}'">
                    <td class="px-6 py-4 font-medium text-gray-900">
                        @if($conversation->isIdentified())
                            <div>
                                <p class="font-semibold">{{ $conversation->visitor_name ?? 'Anonymous' }}</p>
                                <p class="text-xs text-gray-500">{{ $conversation->visitor_email }}</p>
                            </div>
                        @else
                            <span class="text-gray-400 italic text-xs">Anonymous ({{ Str::limit($conversation->session_uuid, 8, '') }})</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-xs text-gray-500 max-w-xs truncate" title="{{ $conversation->page_url }}">
                        {{ $conversation->page_url ? parse_url($conversation->page_url, PHP_URL_PATH) ?: '/' : '-' }}
                    </td>
                    <td class="px-6 py-4 text-sm">
                        {{ number_format($conversation->messages_count) }}
                    </td>
                    <td class="px-6 py-4 text-xs text-gray-500">
                        {{ $conversation->created_at->diffForHumans() }}
                    </td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $conversation->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                            {{ ucfirst($conversation->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right">
                        <a href="{{ route('admin.conversations.show', $conversation->id) }}" class="text-xs font-semibold text-[#002147] hover:underline" onclick="event.stopPropagation()">
                            View Transcript &rarr;
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-400 text-sm">
                        No conversations found.
                    </td>
                </tr>
            @endforelse

            <x-slot:pagination>
                {{ $conversations->links() }}
            </x-slot:pagination>
        </x-data-table>
    </div>
</x-layouts.admin>
