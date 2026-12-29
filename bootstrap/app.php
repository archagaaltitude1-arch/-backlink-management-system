<?php

use App\Http\Middleware\EnsureLiveCatalogue;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\NegotiateSpaResponse;
use App\Http\Middleware\ServeReactFrontend;
use App\Models\User;
use App\Support\ErrorLogCollector;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->web(prepend: [
            NegotiateSpaResponse::class,
            ServeReactFrontend::class,
            EnsureLiveCatalogue::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => route($request->is('admin/*') ? 'login' : 'auth.login'));
        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();

            if ($user instanceof User) {
                return $user->dashboardUrl();
            }

            return route('auth.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->reportable(function (Throwable $exception): void {
            app(ErrorLogCollector::class)->capture($exception);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
