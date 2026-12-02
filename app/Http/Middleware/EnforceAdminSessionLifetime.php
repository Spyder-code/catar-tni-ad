<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnforceAdminSessionLifetime
{
    public const MAX_LIFETIME_SECONDS = 3600;

    public const SESSION_KEY = 'admin_auth_started_at';

    /**
     * Enforce a maximum 1-hour authentication lifetime for admin and superadmin users.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('web')->check()) {
            return $next($request);
        }

        $user = Auth::guard('web')->user();
        if (!$user || !in_array($user->role, ['admin', 'superadmin'], true)) {
            return $next($request);
        }

        $startedAt = $request->session()->get(self::SESSION_KEY);
        if ($startedAt === null) {
            $request->session()->put(self::SESSION_KEY, now()->timestamp);

            return $next($request);
        }

        if ((now()->timestamp - (int) $startedAt) < self::MAX_LIFETIME_SECONDS) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi login Anda telah berakhir (maksimal 1 jam). Silakan login kembali.',
            ], 401);
        }

        if ($request->is('/', 'home', 'pilih', 'login', 'admin', 'pilih/akun', 'login-calon', 'calon/logout')) {
            return $next($request);
        }

        return redirect()->route('login.admin')
            ->with('danger', 'Sesi login Anda telah berakhir (maksimal 1 jam). Silakan login kembali.');
    }
}
