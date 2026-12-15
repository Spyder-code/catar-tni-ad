<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnforceAdminSessionLifetime
{
    public const MAX_LIFETIME_SECONDS = 3600;

    public const SESSION_KEY = 'admin_auth_started_at';

    public const CALON_SESSION_KEY = 'calon_auth_started_at';

    /**
     * Enforce a 1-hour inactivity (idle) timeout for admin, superadmin, and calon users.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $guardConfigs = [
            [
                'guard' => 'web',
                'roles' => ['admin', 'superadmin'],
                'sessionKey' => self::SESSION_KEY,
                'loginRoute' => 'login.admin',
            ],
            [
                'guard' => 'calon',
                'roles' => null,
                'sessionKey' => self::CALON_SESSION_KEY,
                'loginRoute' => 'login',
            ],
        ];

        foreach ($guardConfigs as $config) {
            if (!Auth::guard($config['guard'])->check()) {
                continue;
            }

            if ($config['roles'] !== null) {
                $user = Auth::guard($config['guard'])->user();
                if (!$user || !in_array($user->role, $config['roles'], true)) {
                    continue;
                }
            }

            $startedAt = $request->session()->get($config['sessionKey']);
            if ($startedAt === null) {
                $request->session()->put($config['sessionKey'], now()->timestamp);
                continue;
            }

            if ((now()->timestamp - (int) $startedAt) < self::MAX_LIFETIME_SECONDS) {
                $request->session()->put($config['sessionKey'], now()->timestamp);
                continue;
            }

            Auth::guard($config['guard'])->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi login Anda telah berakhir karena tidak ada aktivitas selama 1 jam. Silakan login kembali.',
                ], 401);
            }

            if ($request->is('/', 'home', 'pilih', 'login', 'admin', 'pilih/akun', 'login-calon')) {
                return $next($request);
            }

            return redirect()->route($config['loginRoute'])
                ->with('danger', 'Sesi login Anda telah berakhir karena tidak ada aktivitas selama 1 jam. Silakan login kembali.');
        }

        return $next($request);
    }
}
