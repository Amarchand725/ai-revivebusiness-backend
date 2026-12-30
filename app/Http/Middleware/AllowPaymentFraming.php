<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The hosted invoice page is embedded by the brand websites, but the app-wide
 * `X-Frame-Options: SAMEORIGIN` (public/.htaccess) blocks that. X-Frame-Options
 * cannot allow a list of origins, so this replaces it with a CSP
 * `frame-ancestors` for the payment routes only.
 *
 * Allowed origins come from PAYMENT_FRAME_ANCESTORS (space separated).
 */
class AllowPaymentFraming
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $ancestors = trim((string) config('system.payment_frame_ancestors'));

        if ($ancestors === '') {
            return $response;
        }

        $response->headers->remove('X-Frame-Options');
        $response->headers->set(
            'Content-Security-Policy',
            "frame-ancestors 'self' {$ancestors}"
        );

        return $response;
    }
}
