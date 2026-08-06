<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWidgetSettingsRequest;
use App\Models\Widget;
use App\Services\AI\AIProviderFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WidgetSettingsController extends Controller
{
    public function edit(): View
    {
        $widget = Widget::firstOrFail();

        // Dynamically fetch models per provider (from API if key available, cached 1h, fallback to config)
        $models = [
            'openai' => AIProviderFactory::getModelsForProvider($widget, 'openai'),
            'gemini' => AIProviderFactory::getModelsForProvider($widget, 'gemini'),
            'claude' => AIProviderFactory::getModelsForProvider($widget, 'claude'),
            'groq'   => AIProviderFactory::getModelsForProvider($widget, 'groq'),
            'ollama' => AIProviderFactory::getModelsForProvider($widget, 'ollama'),
        ];

        $personalities = config('ai.personalities', []);

        return view('admin.widget.settings', compact('widget', 'models', 'personalities'));
    }

    public function update(UpdateWidgetSettingsRequest $request): RedirectResponse
    {
        $widget = Widget::firstOrFail();
        $data = $request->validated();

        // Handle Avatar logic: upload vs URL vs none
        $avatarType = $request->input('avatar_type', 'none');
        if ($avatarType === 'upload' && $request->hasFile('avatar_file')) {
            if ($widget->avatar_path) {
                Storage::disk('public')->delete($widget->avatar_path);
            }
            $path = $request->file('avatar_file')->store('avatars', 'public');
            $data['avatar_path'] = $path;
            $data['avatar_url'] = null;
        } elseif ($avatarType === 'url') {
            if ($widget->avatar_path) {
                Storage::disk('public')->delete($widget->avatar_path);
            }
            $data['avatar_path'] = null;
            $data['avatar_url'] = $request->input('avatar_url');
        } elseif ($avatarType === 'none') {
            if ($widget->avatar_path) {
                Storage::disk('public')->delete($widget->avatar_path);
            }
            $data['avatar_path'] = null;
            $data['avatar_url'] = null;
        }

        // Handle boolean toggles
        $data['show_pre_chat_form'] = $request->boolean('show_pre_chat_form');

        // Filter out temporary form keys
        unset($data['avatar_type'], $data['avatar_file']);

        $widget->update($data);

        // Invalidate public config cache so changes take immediate effect
        Cache::forget("widget_config:{$widget->public_key}");

        return redirect()->route('admin.widget.settings')
            ->with('status', 'Widget settings updated successfully!');
    }
}
