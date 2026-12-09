<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Attach security headers to all HTTP responses.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $scriptSrc = ["'self'", "'unsafe-inline'", "'unsafe-eval'"];
        $styleSrc = ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'];
        $connectSrc = ["'self'"];

        if (app()->environment('local')) {
            [$viteHttpOrigins, $viteWsOrigins] = $this->resolveLocalViteOrigins();
            $scriptSrc = array_merge($scriptSrc, $viteHttpOrigins);
            $styleSrc = array_merge($styleSrc, $viteHttpOrigins);
            $connectSrc = array_merge($connectSrc, $viteHttpOrigins, $viteWsOrigins);
        }

        $contentSecurityPolicy = implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', array_unique($scriptSrc)),
            'style-src '.implode(' ', array_unique($styleSrc)),
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src 'self' data: blob:",
            "media-src 'self' blob:",
            'connect-src '.implode(' ', array_unique($connectSrc)),
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', $contentSecurityPolicy);

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->remove('X-Powered-By');

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        return $response;
    }

    /**
     * Resolve local Vite dev server HTTP and WebSocket origins for CSP in local environment only.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function resolveLocalViteOrigins(): array
    {
        $ports = [5173, 5174];
        $httpOrigins = [];
        $wsOrigins = [];

        $hotPath = public_path('hot');
        if (is_file($hotPath)) {
            $hotUrl = trim((string) @file_get_contents($hotPath));
            $parsed = parse_url($hotUrl);

            if (is_array($parsed) && isset($parsed['scheme'], $parsed['host'])) {
                $scheme = strtolower($parsed['scheme']);
                $host = $parsed['host'];
                $port = isset($parsed['port']) ? (int) $parsed['port'] : null;

                // Skip bracketed IPv6 literals (e.g. [::1]) because Chromium rejects them as invalid CSP3 host-sources.
                if (in_array($scheme, ['http', 'https'], true) && ! str_contains($host, ':')) {
                    $authority = $port !== null ? "{$host}:{$port}" : $host;
                    $wsScheme = $scheme === 'https' ? 'wss' : 'ws';
                    $httpOrigins[] = "{$scheme}://{$authority}";
                    $wsOrigins[] = "{$wsScheme}://{$authority}";
                }

                if ($port !== null && ! in_array($port, $ports, true)) {
                    $ports[] = $port;
                }
            }
        }

        foreach ($ports as $port) {
            foreach (['localhost', '127.0.0.1'] as $host) {
                $httpOrigins[] = "http://{$host}:{$port}";
                $wsOrigins[] = "ws://{$host}:{$port}";
            }
        }

        return [array_values(array_unique($httpOrigins)), array_values(array_unique($wsOrigins))];
    }
}
