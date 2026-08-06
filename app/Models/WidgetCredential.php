<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class WidgetCredential extends Model
{
    protected $fillable = [
        'widget_id',
        'provider',
        'api_key',
        'api_key_enc',
    ];

    protected $hidden = [
        'api_key_enc',
    ];

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }

    /**
     * Decrypt the API key when accessing.
     */
    public function getApiKeyAttribute(): string
    {
        return Crypt::decryptString($this->attributes['api_key_enc']);
    }

    /**
     * Encrypt the API key when setting.
     */
    public function setApiKeyAttribute(string $value): void
    {
        $this->attributes['api_key_enc'] = Crypt::encryptString($value);
    }
}
