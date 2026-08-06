<?php

namespace App\Http\Middleware;

use App\Models\Widget;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WidgetRateLimit
{
    public function __construct(
        protected RateLimiter $limiter,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $widget = $request->route('widget');

        if (!$widget instanceof Widget) {
            abort(404, 'Widget not found');
        }

        $key = 'widget:' . $widget->public_key . ':' . $request->ip();
        $maxAttempts = $widget->rate_limit_per_min;

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->limiter->availableIn($key);

            return response()->json([
                'error' => 'Too many requests. Please try again later.',
                'retry_after' => $retryAfter,
            ], 429)->withHeaders([
                'Retry-After' => $retryAfter,
                'X-RateLimit-Limit' => $maxAttempts,
                'X-RateLimit-Remaining' => 0,
            ]);
        }

        $this->limiter->hit($key, 60);

        $response = $next($request);

        // StreamedResponse doesn't support ->withHeaders(), so set headers directly
        $remaining = $this->limiter->remaining($key, $maxAttempts);
        $response->headers->set('X-RateLimit-Limit', $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', $remaining);

        return $response;
    }
}
