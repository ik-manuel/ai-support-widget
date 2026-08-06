<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ConversationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\WidgetCredentialController;
use App\Http\Controllers\Admin\WidgetSettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Admin Panel & Auth
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

// Widget test page — visit /test to verify the widget loads correctly
Route::get('/test', function () {
    $widget = \App\Models\Widget::first();
    return view('widget-test', compact('widget'));
});

Route::prefix('admin')->name('admin.')->group(function () {
    // Guest Admin Auth Routes
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [LoginController::class, 'login']);
    });

    // Protected Admin Routes
    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        // Conversations
        Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
        Route::get('/conversations/{id}', [ConversationController::class, 'show'])->name('conversations.show');

        // Widget Settings
        Route::get('/widget/settings', [WidgetSettingsController::class, 'edit'])->name('widget.settings');
        Route::put('/widget/settings', [WidgetSettingsController::class, 'update'])->name('widget.settings.update');

        // Widget Credentials / API Keys
        Route::get('/widget/credentials', [WidgetCredentialController::class, 'index'])->name('widget.credentials');
        Route::post('/widget/credentials', [WidgetCredentialController::class, 'store'])->name('widget.credentials.store');
        Route::delete('/widget/credentials/{id}', [WidgetCredentialController::class, 'destroy'])->name('widget.credentials.destroy');

        // Analytics
        Route::get('/analytics', AnalyticsController::class)->name('analytics');
    });
});
