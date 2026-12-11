<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // TLS stops at Cloudflare and IIS only has an http binding, so without this the
        // request looks insecure and asset() hands the browser http:// URLs it then blocks.
        $middleware->trustProxies(at: '*');

        // Server-to-server from the Mobility X CMS; EventImageController checks the HMAC signature instead.
        $middleware->validateCsrfTokens(except: ['media/events']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
