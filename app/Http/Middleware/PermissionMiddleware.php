<?php

namespace App\Http\Middleware;

use App\Models\Competition;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        $competition = $request->route('competition');
        abort_unless($user && collect($permissions)->contains(function ($permission) use ($user, $competition) {
            if ($permission === 'competitions.list') {
                return $user->canListCompetitions();
            }

            if ($competition instanceof Competition) {
                return $user->hasCompetitionPermission($competition, $permission);
            }

            return $user->hasPermission($permission);
        }), 403);

        return $next($request);
    }
}
