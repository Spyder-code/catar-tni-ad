<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  ...$guards
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? ['web', 'calon'] : $guards;

        foreach ($guards as $guard) {
            if ($guard === 'calon' && Auth::guard('calon')->check()) {
                return redirect()->route('calon.form');
            }

            if (($guard === 'web' || $guard === null) && Auth::guard('web')->check()) {
                $user = Auth::guard('web')->user();
                if ($user && method_exists($user, 'isSuperadmin') && !$user->isSuperadmin()) {
                    return redirect()->route('pokok');
                }

                return redirect(RouteServiceProvider::HOME);
            }
        }

        return $next($request);
    }
}
