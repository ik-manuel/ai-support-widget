<x-layouts.admin title="API Key Credentials">
    <div class="max-w-4xl mx-auto space-y-8" x-data="{ deleteModalOpen: false, deleteUrl: '', providerName: '' }">
        <!-- Add/Update Key Form -->
        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-3">Add or Update API Key</h3>

            <form method="POST" action="{{ route('admin.widget.credentials.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @csrf

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Provider</label>
                    <select name="provider" required class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                        <option value="openai">OpenAI</option>
                        <option value="gemini">Google Gemini</option>
                        <option value="claude">Anthropic Claude</option>
                        <option value="groq">Groq</option>
                        <option value="ollama">Ollama</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">API Key</label>
                    <input type="password" name="api_key" placeholder="sk-..." required
                        class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm font-mono">
                </div>

                <div>
                    <button type="submit" class="w-full py-2.5 px-4 text-sm font-semibold text-white rounded-xl shadow-md transition" style="background-color: #002147;">
                        Save Key
                    </button>
                </div>
            </form>
        </div>

        <!-- Credentials Table -->
        <x-data-table :headers="['Provider', 'Masked Key', 'Last Updated', 'Actions']">
            @forelse($credentials as $credential)
                @php
                    $rawKey = $credential->api_key;
                    $maskedKey = strlen($rawKey) > 8 
                        ? substr($rawKey, 0, 4) . '...' . substr($rawKey, -4) 
                        : '••••••••';
                @endphp
                <tr>
                    <td class="px-6 py-4 font-semibold text-gray-900 capitalize">
                        {{ $credential->provider }}
                    </td>
                    <td class="px-6 py-4 font-mono text-xs text-gray-600">
                        {{ $maskedKey }}
                    </td>
                    <td class="px-6 py-4 text-xs text-gray-500">
                        {{ $credential->updated_at->diffForHumans() }}
                    </td>
                    <td class="px-6 py-4 text-right">
                        <button 
                            @click="deleteModalOpen = true; deleteUrl = '{{ route('admin.widget.credentials.destroy', $credential->id) }}'; providerName = '{{ ucfirst($credential->provider) }}'"
                            class="text-xs font-semibold text-rose-600 hover:text-rose-800 hover:underline">
                            Delete Key
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-6 py-10 text-center text-gray-400 text-sm">
                        No per-widget credentials added yet. System is using master keys from <code class="bg-gray-100 px-1 py-0.5 rounded">.env</code>.
                    </td>
                </tr>
            @endforelse
        </x-data-table>

        <!-- Alpine Confirm Delete Modal -->
        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
            <div @click.away="deleteModalOpen = false" class="bg-white rounded-2xl p-6 max-w-sm w-full space-y-4 shadow-2xl">
                <h4 class="text-lg font-bold text-gray-900">Confirm Key Deletion</h4>
                <p class="text-sm text-gray-600">Are you sure you want to remove the API key for <strong x-text="providerName"></strong>? The system will fall back to master keys in .env if available.</p>

                <div class="flex justify-end space-x-3 pt-2">
                    <button @click="deleteModalOpen = false" class="px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100 rounded-xl">
                        Cancel
                    </button>

                    <form :action="deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-md">
                            Confirm Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
