<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Widget Test Page</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 60px auto; padding: 20px; color: #333; }
        h1 { font-size: 24px; margin-bottom: 8px; }
        p { color: #666; margin-bottom: 24px; }
        .info { background: #f0f7ff; border: 1px solid #bcd; border-radius: 8px; padding: 16px; font-family: monospace; font-size: 13px; line-height: 1.8; }
        .info span { color: #0055aa; font-weight: bold; }
        .status { display: inline-block; margin-top: 16px; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600;
            background: {{ $widget->is_active ? '#d1fae5' : '#fee2e2' }};
            color: {{ $widget->is_active ? '#065f46' : '#991b1b' }}; }
    </style>
</head>
<body>
    <h1>🧪 Widget Test Page</h1>
    <p>If everything is working, you should see a chat bubble in the bottom-{{ $widget->position ?? 'right' }} corner of this page.</p>

    <div class="info">
        <div>Widget Name: <span>{{ $widget->name }}</span></div>
        <div>Public Key: <span>{{ $widget->public_key }}</span></div>
        <div>Provider: <span>{{ $widget->ai_provider }} / {{ $widget->ai_model }}</span></div>
        <div>Position: <span>{{ $widget->position }}</span></div>
        <div>Script URL: <span>{{ url('/api/widget/' . $widget->public_key . '/embed.js') }}</span></div>
    </div>

    <div class="status">{{ $widget->is_active ? '✅ Widget is Active' : '❌ Widget is Inactive' }}</div>

    <script
        src="{{ url('/api/widget/' . $widget->public_key . '/embed.js') }}"
        data-key="{{ $widget->public_key }}"
        data-url="{{ url('/') }}">
    </script>
</body>
</html>
