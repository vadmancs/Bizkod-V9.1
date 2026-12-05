<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser-side defence in depth. The Content-Security-Policy allows scripts
 * and styles only from our own origin: no inline scripts, no eval, no CDNs.
 * Even if an attacker managed to inject HTML, the browser would not run it.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        header_remove('X-Powered-By');   // do not tell visitors which PHP version runs here
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Laravel's debug error page needs inline scripts; it is never shown when APP_DEBUG=false.
        if (! (config('app.debug') && $response->getStatusCode() >= 500)) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $script = ["'self'"];
        $style = ["'self'"];
        $connect = ["'self'"];

        // `npm run dev` serves assets from the Vite dev server (local development only).
        if (app()->isLocal() && is_file(public_path('hot'))) {
            $vite = trim((string) file_get_contents(public_path('hot')));
            $script[] = $vite;
            $style[] = $vite;
            $style[] = "'unsafe-inline'";
            $connect[] = $vite;
            $connect[] = str_replace('http', 'ws', $vite);
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $script),
            'style-src '.implode(' ', $style),
            // Map tiles come from OpenStreetMap.
            "img-src 'self' data: https://tile.openstreetmap.org",
            "font-src 'self'",
            'connect-src '.implode(' ', $connect),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
