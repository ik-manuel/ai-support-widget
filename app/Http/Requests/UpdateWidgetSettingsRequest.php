<?php

namespace App\Http\Requests;

use App\Models\Widget;
use App\Services\AI\AIProviderFactory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWidgetSettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('allowed_domains') && is_array($this->allowed_domains)) {
            $cleaned = array_map(function ($domain) {
                // Remove protocols (http/https) and www. prefix (case-insensitive)
                $domain = preg_replace('#^(https?://)?(www\.)?#i', '', trim($domain));
                $domain = explode('/', $domain)[0];
                return $domain;
            }, $this->allowed_domains);

            $this->merge([
                'allowed_domains' => array_values(array_filter($cleaned)),
            ]);
        }
    }
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $providers = ['openai', 'gemini', 'claude', 'groq', 'ollama'];
        $selectedProvider = $this->input('ai_provider', 'openai');

        $widget = Widget::first();
        $validModels = $widget
            ? AIProviderFactory::getModelsForProvider($widget, $selectedProvider)
            : config("ai.models.{$selectedProvider}", []);

        // Avatar file is only required if avatar_type is "upload" AND there's no existing avatar
        $avatarFileRules = ['nullable'];
        if ($this->input('avatar_type') === 'upload' && !$widget->avatar_path) {
            $avatarFileRules[] = 'required';
        }
        $avatarFileRules = array_merge($avatarFileRules, ['image', 'max:2048']);

        return [
            'name'                          => ['required', 'string', 'max:120'],
            'allowed_domains'               => ['required', 'array', 'min:1'],
            'allowed_domains.*'             => ['required', 'string', 'max:190'],
            'brand_color'                   => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'welcome_message'               => ['required', 'string', 'max:500'],
            'system_prompt'                 => ['required', 'string'],
            'ai_provider'                   => ['required', Rule::in($providers)],
            'ai_model'                      => ['required', 'string'],
            'rate_limit_per_min'            => ['required', 'integer', 'min:1', 'max:500'],
            'show_pre_chat_form'            => ['nullable', 'boolean'],
            'personality'                   => ['required', Rule::in(['professional', 'friendly', 'casual', 'custom'])],
            'personality_custom'            => ['nullable', 'required_if:personality,custom', 'string'],
            'avatar_type'                   => ['required', Rule::in(['upload', 'url', 'none'])],
            'avatar_file'                   => $avatarFileRules,
            'avatar_url'                    => ['nullable', 'required_if:avatar_type,url', 'url', 'max:500'],
            'position'                      => ['required', Rule::in(['left', 'right'])],
            'retention_days_identified'     => ['nullable', 'integer', 'min:1', 'max:3650'],
            'retention_days_anonymous'      => ['nullable', 'integer', 'min:1', 'max:3650'],
            'context_window_messages'       => ['required', 'integer', 'min:1', 'max:100'],
            'max_messages_per_conversation' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }
}
