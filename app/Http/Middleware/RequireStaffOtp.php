<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireStaffOtp
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();
        if ($user && ($guard->viaRemember() || $request->session()->get('staff_otp_user') !== $user->getAuthIdentifier())) {
            $guard->logoutCurrentDevice();
            $request->session()->forget('staff_otp_user');
            $request->session()->regenerate(true);
        }

        return $next($request);
    }
}
