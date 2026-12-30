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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\RequireStaffOtp::class]);
        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Http\Middleware\RequireStaffOtp::class,
        );
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $request) => route(
            match (true) {
                $request->routeIs('judge.*') => 'judge.login',
                $request->routeIs('portal.*') => 'portal.login',
                default => 'login',
            }
        ));
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'judge' => \App\Http\Middleware\JudgeMiddleware::class,
        ]);
        $middleware->validateCsrfTokens(except: ['payos/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function ($response, \Throwable $exception, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() !== 419 || !$request->routeIs(
                'submissions.store', 'submissions.upload', 'submissions.check-officer'
            )) {
                return $response;
            }

            $message = 'Phiên nộp bài đã hết hạn. Vui lòng tải lại trang và thử lại.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            $competition = $request->route('competition');
            return response()->view('submissions.session-expired', [
                'message' => $message,
                'reloadUrl' => $competition ? route('submissions.create', $competition) : route('submissions.index'),
            ], 419);
        });
    })->create();
