<?php

namespace App\Http\Controllers\Widget;

use App\Http\Controllers\Controller;
use App\Models\Widget;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EmbedController extends Controller
{
    /**
     * GET /api/widget/{widget}/config
     *
     * Returns public-safe display config for the widget.
     * Cached per widget for 10 minutes, invalidated on settings save.
     */
    public function config(Widget $widget): JsonResponse
    {
        $config = Cache::remember(
            "widget_config:{$widget->public_key}",
            now()->addMinutes(10),
            fn () => [
                'widget_name'        => $widget->name,
                'brand_color'        => $widget->brand_color,
                'welcome_message'    => $widget->welcome_message,
                'avatar_url'         => $widget->resolved_avatar_url,
                'position'           => $widget->position,
                'show_pre_chat_form' => $widget->show_pre_chat_form,
            ]
        );

        return response()->json($config)->withHeaders([
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * GET /api/widget/{widget}/embed.js
     *
     * Serves the compiled widget embed script with the widget's public_key
     * injected as fallback if data-key is not present on the script tag.
     */
    public function embedScript(string $publicKey): Response
    {
        $widget = Widget::where('public_key', $publicKey)->first();

        if ($widget instanceof Widget && $widget->is_active) {
            $scriptPath = public_path('build/widget.js');

            if (file_exists($scriptPath)) {
                $script = file_get_contents($scriptPath);

                return response($script, 200, [
                    'Content-Type'                => 'application/javascript; charset=utf-8',
                    'Cache-Control'               => 'public, max-age=3600',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }
        }

        return response("console.error('Widget: invalid key');", 200, [
            'Content-Type'                => 'application/javascript; charset=utf-8',
            'Cache-Control'               => 'no-store, max-age=0',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
