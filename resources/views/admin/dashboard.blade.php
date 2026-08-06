<x-layouts.admin title="Dashboard">
    <div class="space-y-8">
        <!-- Stat Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <x-stat-card 
                title="Total Conversations" 
                :value="number_format($stats['total_conversations'])" 
                subtitle="All time conversations"
            >
                <x-slot:icon><x-icons.conversations /></x-slot:icon>
            </x-stat-card>

            <x-stat-card 
                title="Messages Today" 
                :value="number_format($stats['messages_today'])" 
                subtitle="User & AI response count"
            >
                <x-slot:icon><x-icons.dashboard /></x-slot:icon>
            </x-stat-card>

            <x-stat-card 
                title="Tokens Used Today" 
                :value="number_format($stats['tokens_today'])" 
                subtitle="LLM token consumption"
            >
                <x-slot:icon><x-icons.analytics /></x-slot:icon>
            </x-stat-card>

            <x-stat-card 
                title="Active Sessions" 
                :value="number_format($stats['active_sessions'])" 
                subtitle="Open conversations right now"
            >
                <x-slot:icon><x-icons.settings /></x-slot:icon>
            </x-stat-card>
        </div>

        <!-- Quick Embed Code Section -->
        @if($widget)
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Embed Code</h3>
                        <p class="text-xs text-gray-500 mt-1">Copy and paste this script tag before the closing &lt;/body&gt; tag of your website.</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $widget->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $widget->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                <div class="relative bg-gray-900 text-gray-100 p-4 rounded-xl font-mono text-xs overflow-x-auto" x-data="{ copied: false }">
                    <code>&lt;script<br>&nbsp;&nbsp;src="{{ url('/api/widget/' . $widget->public_key . '/embed.js') }}"<br>&nbsp;&nbsp;data-key="{{ $widget->public_key }}"<br>&nbsp;&nbsp;data-url="{{ url('/') }}"&gt;<br>&lt;/script&gt;</code>
                    <button 
                        @click="navigator.clipboard.writeText('<script\n  src=\'{{ url('/api/widget/' . $widget->public_key . '/embed.js') }}\'\n  data-key=\'{{ $widget->public_key }}\'\n  data-url=\'{{ url('/') }}\'>\n<\/script>'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="absolute top-3 right-3 px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white rounded-md text-xs font-sans transition"
                    >
                        <span x-show="!copied">Copy</span>
                        <span x-show="copied" class="text-emerald-400 font-semibold">Copied!</span>
                    </button>
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
