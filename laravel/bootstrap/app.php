<?php

use App\Exceptions\Queue\QueueException;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // A local tunnel (cloudflared) forwards HTTPS traffic from 127.0.0.1; trust its X-Forwarded-* headers.
        // Behind Vercel's edge set TRUSTED_PROXIES=* so HTTPS and the client IP are detected.
        // Laravel Cloud is left alone: Laravel trusts its load balancer by itself when no proxies are set.
        if (! laravel_cloud()) {
            $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1'));
        }

        $middleware->web(append: [
            EnsureUserIsActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);

        // /cron/* is called by Vercel Cron or curl with a Bearer secret, not from a browser form.
        $middleware->validateCsrfTokens(except: ['cron/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Broken queue rules (wrong status, doctor paused, ...) go back to the page as a flash error.
        $exceptions->render(fn (QueueException $exception, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $exception->getMessage()], 422)
            : back()->with('error', $exception->getMessage()));
    })->create();
