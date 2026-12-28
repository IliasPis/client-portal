<?php

use Illuminate\Support\Facades\Vite;

test('a page may run only its own scripts and cannot be framed', function () {
    $response = $this->get(route('login'));

    $response->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("script-src 'self' 'nonce-".Vite::cspNonce()."'")
        ->toContain("frame-ancestors 'none'")
        ->not->toContain("script-src 'self' 'unsafe-inline'");
});
