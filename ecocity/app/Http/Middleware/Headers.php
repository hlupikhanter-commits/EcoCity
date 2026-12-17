<?php

namespace App\Http\Middleware;

class Headers
{
    public function handle($r, $next)
    {
        $response = $next($r);
        $response->headers->add(['X-Frame-Options' => 'DENY', 'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'strict-origin-when-cross-origin', 'Content-Security-Policy' => "default-src 'self'; script-src 'none'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'"]);

        return $response;
    }
}
