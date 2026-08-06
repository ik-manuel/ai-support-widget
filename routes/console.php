<?php

use App\Jobs\AggregateDailyUsage;
use App\Jobs\PurgeExpiredConversations;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console & Scheduled Commands
|--------------------------------------------------------------------------
*/

// Roll up daily usage logs hourly
Schedule::job(new AggregateDailyUsage())->everyMinute();
// Schedule::job(new AggregateDailyUsage())->hourly();

// Purge expired conversations daily at midnight
Schedule::job(new PurgeExpiredConversations())->daily();
