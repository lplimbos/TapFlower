<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers for the admin and the sign-in pages: no framing by other sites (clickjacking), forms
 * may only post here, no MIME sniffing, no caching, and no Referer leaking a one-time link.
 * Same-origin framing stays allowed: Diseño shows the tap-page preview in an iframe.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next, string $referrer = 'same-origin'): Response
    {
        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Content-Security-Policy', "frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'");
        $h->set('X-Content-Type-Options', 'nosniff');
        if (! $h->has('Referrer-Policy')) {   // the innermost (route-specific) setting wins
            $h->set('Referrer-Policy', $referrer);
        }
        $h->set('Cache-Control', 'no-store, private');
        $h->set('X-Robots-Tag', 'noindex, nofollow');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
