<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'subscription.organization' => \App\Http\Middleware\EnsureOrganizationSubscriptionActive::class,
            'partner.token' => \App\Http\Middleware\AuthenticatePartnerToken::class,
            'partner.subscription' => \App\Http\Middleware\EnsurePartnerOrganizationSubscriptionActive::class,
            'partner.ability' => \App\Http\Middleware\EnsurePartnerTokenAbilities::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
