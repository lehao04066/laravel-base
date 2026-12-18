<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\OwnerMiddleware;
use App\Http\Middleware\StaffMiddleware;
use App\Http\Middleware\StaffPermission;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', [
            'auth.session',
            EnsureActiveUser::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'staff' => StaffMiddleware::class,
            'owner' => OwnerMiddleware::class,
            'staff.permission' => StaffPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
