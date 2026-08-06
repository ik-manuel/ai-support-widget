<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\UsageLog;
use App\Models\Widget;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $widget = Widget::first();

        $today = Carbon::today()->toDateString();
        $todayUsage = $widget ? UsageLog::where('widget_id', $widget->id)->where('date', $today)->first() : null;

        $stats = [
            'total_conversations' => $widget ? Conversation::where('widget_id', $widget->id)->count() : 0,
            'messages_today'      => $todayUsage?->message_count ?? 0,
            'tokens_today'        => $todayUsage?->tokens_used ?? 0,
            'active_sessions'     => $widget ? Conversation::where('widget_id', $widget->id)->where('status', 'open')->count() : 0,
        ];

        return view('admin.dashboard', compact('widget', 'stats'));
    }
}
