<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'widget_id',
        'date',
        'message_count',
        'tokens_used',
        'unique_sessions',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'message_count' => 'integer',
            'tokens_used' => 'integer',
            'unique_sessions' => 'integer',
        ];
    }

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }
}
