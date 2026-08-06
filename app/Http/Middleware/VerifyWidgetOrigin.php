<?php

namespace App\Http\Middleware;

use App\Models\Widget;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWidgetOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $widget = $request->route('widget');
        $origin = $request->header('Origin');

        if (!$widget instanceof Widget) {
            return $next($request);
        }

        if (!$origin) {
            // Allow requests without an Origin header (same-origin or server-to-server).
            return $next($request);
        }

        $originHost = $this->normalizeOriginHost($origin);

        if ($this->isAllowed($originHost, $widget->allowed_domains ?? [])) {
            if ($request->getMethod() === 'OPTIONS') {
                return response('', 204)->withHeaders($this->corsHeaders($origin));
            }

            return $this->addCorsHeaders($next($request), $origin);
        }

        abort(403, 'Origin not allowed');
    }

    protected function addCorsHeaders(Response $response, string $origin): Response
    {
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'POST, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With');
        $response->headers->set('Vary', 'Origin');

        return $response;
    }

    protected function corsHeaders(string $origin): array
    {
        return [
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Methods' => 'POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, X-Requested-With',
            'Vary' => 'Origin',
        ];
    }

    protected function normalizeOriginHost(string $origin): string
    {
        $parsedOrigin = parse_url($origin);
        $originHost = $parsedOrigin['host'] ?? $origin;

        // parse_url already strips scheme + port into separate keys, so $originHost
        // here is already just the bare host (e.g. "localhost", "127.0.0.1") —
        // no further stripping needed. Kept as a defensive fallback only:
        return strtolower(trim(preg_replace('#^(https?://)?(www\.)?#i', '', $originHost) ?? '', '/'));
    }

    protected function isAllowed(string $origin, array $allowedDomains): bool
    {
        foreach ($allowedDomains as $allowed) {
            if (str_starts_with($allowed, '*.')) {
                $base = substr($allowed, 2);
                if ($origin === $base || str_ends_with($origin, '.' . $base)) {
                    return true;
                }
            } elseif ($origin === $allowed) {
                return true;
            }
        }

        return false;
    }
}
