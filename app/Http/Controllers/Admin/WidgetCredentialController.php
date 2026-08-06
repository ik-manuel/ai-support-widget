<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWidgetCredentialRequest;
use App\Models\Widget;
use App\Models\WidgetCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WidgetCredentialController extends Controller
{
    public function index(): View
    {
        $widget = Widget::firstOrFail();
        $credentials = WidgetCredential::where('widget_id', $widget->id)->get();
        $providers = config('ai.models', []);

        return view('admin.widget.credentials', compact('widget', 'credentials', 'providers'));
    }

    public function store(StoreWidgetCredentialRequest $request): RedirectResponse
    {
        $widget = Widget::firstOrFail();

        $credential = WidgetCredential::updateOrCreate(
            [
                'widget_id' => $widget->id,
                'provider'  => $request->validated('provider'),
            ],
            [
                'api_key' => $request->validated('api_key'),
            ]
        );

        return redirect()->route('admin.widget.credentials')
            ->with('status', "API key for {$request->validated('provider')} saved successfully!");
    }

    public function destroy(int $id): RedirectResponse
    {
        $credential = WidgetCredential::findOrFail($id);
        $provider = $credential->provider;
        $credential->delete();

        return redirect()->route('admin.widget.credentials')
            ->with('status', "API key for {$provider} removed.");
    }
}
