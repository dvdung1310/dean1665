<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JudgeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if(!$request->user()?->is_judge){
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('judge.login')->withErrors(['email'=>'Tài khoản này không có quyền truy cập cổng chấm thi.']);
        }
        return $next($request);
    }
}
