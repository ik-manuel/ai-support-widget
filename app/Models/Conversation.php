<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'widget_id',
        'session_uuid',
        'visitor_name',
        'visitor_email',
        'page_url',
        'status',
    ];

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function close(): void
    {
        $this->update(['status' => 'closed']);
    }

    /**
     * Check if this conversation is identified (has visitor name or email).
     */
    public function isIdentified(): bool
    {
        return !empty($this->visitor_name) || !empty($this->visitor_email);
    }
}
