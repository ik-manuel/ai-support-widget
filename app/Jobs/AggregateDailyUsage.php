<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\UsageLog;
use App\Models\Widget;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AggregateDailyUsage implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected ?string $targetDate = null
    ) {}

    public function handle(): void
    {
        $date = $this->targetDate ?? Carbon::today()->toDateString();
        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $widgets = Widget::all();

        foreach ($widgets as $widget) {
            // Count total messages created on date for this widget
            $messageStats = DB::table('messages')
                ->join('conversations', 'messages.conversation_id', '=', 'conversations.id')
                ->where('conversations.widget_id', $widget->id)
                ->whereBetween('messages.created_at', [$startOfDay, $endOfDay])
                ->select(
                    DB::raw('COUNT(*) as total_messages'),
                    DB::raw('SUM(COALESCE(tokens_used, 0)) as total_tokens')
                )
                ->first();

            // Count unique sessions active on date for this widget
            $uniqueSessions = Conversation::where('widget_id', $widget->id)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->count();

            $messageCount = (int) ($messageStats->total_messages ?? 0);
            $tokensUsed = (int) ($messageStats->total_tokens ?? 0);

            if ($messageCount > 0 || $uniqueSessions > 0) {
                UsageLog::updateOrCreate(
                    [
                        'widget_id' => $widget->id,
                        'date'      => $date,
                    ],
                    [
                        'message_count'   => $messageCount,
                        'tokens_used'     => $tokensUsed,
                        'unique_sessions' => $uniqueSessions,
                    ]
                );
            }
        }
    }
}
