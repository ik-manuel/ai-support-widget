<x-layouts.admin title="Widget Settings">
    <div class="max-w-4xl mx-auto space-y-6">
        <form method="POST" action="{{ route('admin.widget.settings.update') }}" enctype="multipart/form-data" 
              x-data='{
                  personality: @json(old('personality', $widget->personality)),
                  avatarType: @json(old('avatar_type', $widget->avatar_url ? 'url' : ($widget->avatar_path ? 'upload' : 'none'))),
                  domains: @json(array_values(old('allowed_domains', $widget->allowed_domains ?? ['localhost']))),
                  newDomain: "",
                  addDomain() {
                      let d = this.newDomain.trim();
                      // Strip protocol (http/https) and www. prefix if user accidentally pastes a full URL
                      d = d.replace(/^(https?:\/\/)?(www\.)?/i, "").split("/")[0];
                      if (d && !this.domains.includes(d)) {
                          this.domains.push(d);
                          this.newDomain = "";
                      }
                  },
                  removeDomain(index) {
                      this.domains.splice(index, 1);
                  }
              }'
              class="space-y-8 bg-white p-8 rounded-2xl border border-gray-100 shadow-sm"
        >
            @csrf
            @method('PUT')

            @if($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl space-y-1">
                    <p class="font-semibold">Please fix the following errors:</p>
                    <ul class="list-disc list-inside text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Section 1: General Info -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">General & Branding</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Widget Name</label>
                        <input type="text" name="name" value="{{ old('name', $widget->name) }}" required
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Brand Color</label>
                        <div class="flex items-center space-x-3">
                            <input type="color" name="brand_color" value="{{ old('brand_color', $widget->brand_color) }}"
                                class="h-10 w-16 p-1 rounded-lg border border-gray-200 cursor-pointer">
                            <input type="text" value="{{ old('brand_color', $widget->brand_color) }}" readonly
                                class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-sm bg-gray-50 font-mono">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Welcome Message</label>
                    <input type="text" name="welcome_message" value="{{ old('welcome_message', $widget->welcome_message) }}" required
                        class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                </div>

                <!-- Avatar Section -->
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-2">Avatar Icon</label>
                    <div class="flex items-center space-x-6 mb-3">
                        <label class="flex items-center space-x-2 text-sm text-gray-700 cursor-pointer">
                            <input type="radio" name="avatar_type" value="none" x-model="avatarType" @change="avatarType='none'" class="text-[#002147] focus:ring-[#002147]">
                            <span>Default Bot Icon</span>
                        </label>
                        <label class="flex items-center space-x-2 text-sm text-gray-700 cursor-pointer">
                            <input type="radio" name="avatar_type" value="upload" x-model="avatarType" @change="avatarType='upload'" class="text-[#002147] focus:ring-[#002147]">
                            <span>Upload Image</span>
                        </label>
                        <label class="flex items-center space-x-2 text-sm text-gray-700 cursor-pointer">
                            <input type="radio" name="avatar_type" value="url" x-model="avatarType" @change="avatarType='url'" class="text-[#002147] focus:ring-[#002147]">
                            <span>Image URL</span>
                        </label>
                    </div>

                    <div x-show="avatarType == 'upload'" style="display: none;" class="space-y-2">
                        <input type="file" name="avatar_file" accept="image/*" class="text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
                        @if($widget->avatar_path)
                            <div class="flex items-center space-x-3 mt-2">
                                <img src="{{ Storage::disk('public')->url($widget->avatar_path) }}" class="w-10 h-10 rounded-full object-cover border">
                                <span class="text-xs text-gray-500">Current uploaded avatar</span>
                            </div>
                        @endif
                    </div>

                    <div x-show="avatarType == 'url'" style="display: none;" class="space-y-2">
                        <input type="url" name="avatar_url" value="{{ old('avatar_url', $widget->avatar_url) }}" placeholder="https://example.com/logo.png"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Widget Position</label>
                        <select name="position" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                            <option value="right" {{ old('position', $widget->position) === 'right' ? 'selected' : '' }}>Bottom Right</option>
                            <option value="left" {{ old('position', $widget->position) === 'left' ? 'selected' : '' }}>Bottom Left</option>
                        </select>
                    </div>

                    <div class="flex items-center pt-6">
                        <label class="flex items-center space-x-3 cursor-pointer">
                            <input type="checkbox" name="show_pre_chat_form" value="1" {{ old('show_pre_chat_form', $widget->show_pre_chat_form) ? 'checked' : '' }}
                                class="w-5 h-5 rounded border-gray-300 text-[#002147] focus:ring-[#002147]">
                            <span class="text-sm font-semibold text-gray-700">Require Pre-chat Form (Name & Email)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Section 2: Domains -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Allowed Domains</h3>
                <p class="text-xs text-gray-500">Use <code class="bg-gray-100 px-1 py-0.5 rounded">*.xyz.com</code> to allow all subdomains, or list exact domains for tighter control.</p>

                <div class="flex items-center space-x-2">
                    <input type="text" x-model="newDomain" @keydown.enter.prevent="addDomain()" placeholder="e.g. app.example.com or *.example.com"
                        class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                    <button type="button" @click="addDomain()" class="px-4 py-2.5 text-sm font-semibold text-white rounded-xl" style="background-color: #002147;">
                        Add Domain
                    </button>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <template x-for="(domain, index) in domains" :key="index">
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700 space-x-2">
                            <span x-text="domain"></span>
                            <input type="hidden" name="allowed_domains[]" :value="domain">
                            <button type="button" @click="removeDomain(index)" class="text-gray-400 hover:text-rose-600 font-bold">&times;</button>
                        </span>
                    </template>
                </div>
            </div>

            <!-- Section 3: AI Configuration -->
            <div class="space-y-4" x-data="{ provider: '{{ old('ai_provider', $widget->ai_provider) }}', model: '{{ old('ai_model', $widget->ai_model) }}', personality: '{{ old('personality', $widget->personality) }}' }">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">AI & Personality</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">AI Provider</label>
                        <select name="ai_provider" x-model="provider" @change="model = ''" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                            <option value="openai">OpenAI</option>
                            <option value="gemini">Google Gemini</option>
                            <option value="claude">Anthropic Claude</option>
                            <option value="groq">Groq</option>
                            <option value="ollama">Ollama</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">AI Model</label>
                        <select name="ai_model" x-model="model" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                            <option value="" disabled>Select model</option>
                            @foreach($models as $prov => $provModels)
                                @foreach($provModels as $modelKey => $modelName)
                                    <option value="{{ $modelKey }}" x-show="provider === '{{ $prov }}'">
                                        {{ $modelName }} ({{ $modelKey }})
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Personality Tone</label>
                    <select name="personality" x-model="personality" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                        <option value="friendly">Friendly (Warm & Approachable)</option>
                        <option value="professional">Professional (Concise & Businesslike)</option>
                        <option value="casual">Casual (Relaxed & Conversational)</option>
                        <option value="custom">Custom Instructions</option>
                    </select>
                </div>

                <div x-show="personality === 'custom'" class="space-y-1">
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Custom Tone Instructions</label>
                    <textarea name="personality_custom" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">{{ old('personality_custom', $widget->personality_custom) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Business Knowledge Base (What should the AI know?)</label>
                    <p class="text-xs text-gray-500 mb-2">Provide your company policies, store hours, contact info, or any specific facts the AI needs to accurately answer visitor questions.</p>
                    <textarea name="system_prompt" rows="5" required class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">{{ old('system_prompt', $widget->system_prompt) }}</textarea>
                </div>
            </div>

            <!-- Section 4: Limits & Retention -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Limits & Retention</h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Rate Limit (req/min)</label>
                        <input type="number" name="rate_limit_per_min" value="{{ old('rate_limit_per_min', $widget->rate_limit_per_min) }}" required min="1" max="500"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Context Window (messages)</label>
                        <input type="number" name="context_window_messages" value="{{ old('context_window_messages', $widget->context_window_messages) }}" required min="1" max="100"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                        <p class="text-[10px] text-gray-400 mt-1">Messages replayed to AI as context</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Max Messages/Conversation</label>
                        <input type="number" name="max_messages_per_conversation" value="{{ old('max_messages_per_conversation', $widget->max_messages_per_conversation) }}" required min="1" max="500"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                        <p class="text-[10px] text-gray-400 mt-1">Conversation auto-closes after this limit</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Retention: Identified Visitors (Days)</label>
                        <input type="number" name="retention_days_identified" value="{{ old('retention_days_identified', $widget->retention_days_identified) }}" min="1" placeholder="Leave empty to keep forever"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                        <p class="text-[10px] text-gray-400 mt-1">Conversations with name or email (blank = keep forever)</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-gray-600 mb-1">Retention: Anonymous Visitors (Days)</label>
                        <input type="number" name="retention_days_anonymous" value="{{ old('retention_days_anonymous', $widget->retention_days_anonymous) }}" min="1" placeholder="Leave empty to keep forever"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#002147] text-sm">
                        <p class="text-[10px] text-gray-400 mt-1">Conversations without visitor info (blank = keep forever)</p>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-4 flex justify-end">
                <button type="submit" class="px-6 py-3 font-semibold text-white rounded-xl shadow-md transition hover:opacity-95" style="background-color: #002147;">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</x-layouts.admin>
