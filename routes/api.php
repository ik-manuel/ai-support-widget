<?php

use App\Http\Controllers\Widget\ChatController;
use App\Http\Controllers\Widget\EmbedController;
use App\Http\Middleware\VerifyWidgetOrigin;
use App\Http\Middleware\WidgetRateLimit;
use App\Models\Widget;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Widget Public API Routes
|--------------------------------------------------------------------------
|
| These routes are publicly accessible (no auth) but protected by
| origin verification and per-widget rate limiting.
|
*/

// Widget route model binding: resolve by public_key instead of id
Route::bind('widget', function (string $value) {
    return Widget::where('public_key', $value)->where('is_active', true)->firstOrFail();
});

Route::get('/widget/{publicKey}/embed.js', [EmbedController::class, 'embedScript']);

Route::prefix('widget/{widget}')->group(function () {
    // Config endpoint — lightweight, cached, fires on every pageview
    Route::get('/config', [EmbedController::class, 'config']);

    // Chat message endpoint — SSE streaming response
    Route::post('/messages', [ChatController::class, 'sendMessage'])
        ->middleware([VerifyWidgetOrigin::class, WidgetRateLimit::class])
        ->withoutMiddleware(HandleCors::class);

    Route::options('/messages', function () {
        return response('', 204);
    })->middleware(VerifyWidgetOrigin::class)->withoutMiddleware(HandleCors::class);
});
