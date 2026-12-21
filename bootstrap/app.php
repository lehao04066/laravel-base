<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\OwnerMiddleware;
use App\Http\Middleware\StaffMiddleware;
use App\Http\Middleware\StaffPermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ForceHttps;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
        if ($trustedProxies !== []) {
            $middleware->trustProxies(at: $trustedProxies);
        }

        $middleware->prependToGroup('web', [ForceHttps::class]);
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
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() === 419 && $request->isMethod('POST')
                && $request->is('login') && ! $request->expectsJson() && $request->hasSession()) {
                return redirect()->route('login', [], 303)->withErrors([
                    'email' => 'Phiên đăng nhập đã hết hạn. Vui lòng nhập lại thông tin để tiếp tục.',
                ]);
            }

            return $response;
        });
    })->create();
