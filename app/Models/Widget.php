<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Widget extends Model
{
    protected $fillable = [
        'public_key',
        'name',
        'allowed_domains',
        'brand_color',
        'welcome_message',
        'system_prompt',
        'ai_provider',
        'ai_model',
        'is_active',
        'rate_limit_per_min',
        'show_pre_chat_form',
        'personality',
        'personality_custom',
        'avatar_path',
        'avatar_url',
        'position',
        'retention_days_identified',
        'retention_days_anonymous',
        'context_window_messages',
        'max_messages_per_conversation',
    ];

    protected function casts(): array
    {
        return [
            'allowed_domains' => 'array',
            'is_active' => 'boolean',
            'show_pre_chat_form' => 'boolean',
            'rate_limit_per_min' => 'integer',
            'retention_days_identified' => 'integer',
            'retention_days_anonymous' => 'integer',
            'context_window_messages' => 'integer',
            'max_messages_per_conversation' => 'integer',
        ];
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(WidgetCredential::class);
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(UsageLog::class);
    }

    /**
     * Resolve the avatar URL for the widget.
     * Priority: avatar_url (external) > avatar_path (uploaded, resolved via Storage) > null
     */
    public function getResolvedAvatarUrlAttribute(): ?string
    {
        if ($this->avatar_url) {
            return $this->avatar_url;
        }

        if ($this->avatar_path) {
            return Storage::disk('public')->url($this->avatar_path);
        }

        return null;
    }
}
