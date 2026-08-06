<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\UsageLog;
use App\Models\Widget;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __invoke(): View
    {
        $widget = Widget::first();

        $startDate = Carbon::today()->subDays(29);
        $endDate = Carbon::today();

        $logs = $widget
            ? UsageLog::where('widget_id', $widget->id)
                ->where('date', '>=', $startDate->toDateString())
                ->where('date', '<=', $endDate->toDateString())
                ->orderBy('date', 'asc')
                ->get()
                ->keyBy(fn ($log) => $log->date->format('Y-m-d'))
            : collect();

        // Fill missing dates in 30-day range
        $dates = [];
        $messagesData = [];
        $tokensData = [];
        $totalSessions = 0;

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $formattedDate = $date->format('Y-m-d');
            $dates[] = $date->format('M j');

            $log = $logs->get($formattedDate);
            $messagesData[] = $log ? $log->message_count : 0;
            $tokensData[] = $log ? $log->tokens_used : 0;
            $totalSessions += $log ? $log->unique_sessions : 0;
        }

        $totalConversations30Days = $widget
            ? Conversation::where('widget_id', $widget->id)
                ->where('created_at', '>=', $startDate->startOfDay())
                ->count()
            : 0;

        return view('admin.analytics', compact(
            'widget',
            'dates',
            'messagesData',
            'tokensData',
            'totalSessions',
            'totalConversations30Days'
        ));
    }
}
