<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $judgeSession = $request->session()->get('staff_judge_login');

        if ($judgeSession && $user?->is_judge && $request->isMethodSafe() && !$request->expectsJson()) {
            return response()->view('auth.judge-admin-access', [
                'canAccessAdmin' => $user->canAccessAdmin(),
            ], 403)->header('Cache-Control', 'no-store');
        }

        abort_unless($user?->canAccessAdmin() && !$judgeSession, 403);

        return $next($request);
    }
}
