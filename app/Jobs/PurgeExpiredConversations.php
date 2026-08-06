<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\Widget;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class PurgeExpiredConversations implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $widgets = Widget::all();

        foreach ($widgets as $widget) {
            // 1. Purge identified conversations (has visitor_name or visitor_email)
            if ($widget->retention_days_identified !== null) {
                $cutoffIdentified = Carbon::now()->subDays($widget->retention_days_identified);

                Conversation::where('widget_id', $widget->id)
                    ->where(function ($query) {
                        $query->whereNotNull('visitor_name')
                              ->orWhereNotNull('visitor_email');
                    })
                    ->where('updated_at', '<', $cutoffIdentified)
                    ->delete(); // Cascades delete to messages via FK
            }

            // 2. Purge anonymous conversations (neither visitor_name nor visitor_email)
            if ($widget->retention_days_anonymous !== null) {
                $cutoffAnonymous = Carbon::now()->subDays($widget->retention_days_anonymous);

                Conversation::where('widget_id', $widget->id)
                    ->whereNull('visitor_name')
                    ->whereNull('visitor_email')
                    ->where('updated_at', '<', $cutoffAnonymous)
                    ->delete(); // Cascades delete to messages via FK
            }
        }
    }
}
