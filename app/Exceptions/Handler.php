<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman telah berakhir. Silakan login kembali.',
                ], 419);
            }

            return redirect()->route($this->resolveExpiredLoginRoute($request))
                ->with('danger', 'Sesi halaman telah berakhir. Silakan login kembali.');
        });
    }

    private function resolveExpiredLoginRoute(Request $request): string
    {
        if (Auth::guard('web')->check()) {
            return 'login.admin';
        }

        if ($request->is(
            'admin',
            'admin/*',
            'login',
            'logout',
            'main',
            'pokok*',
            'calon',
            'calon/*/verifikasi',
            'calon/*/batalkan-validasi',
            'calon/*/print',
            'calon/destroy*',
            'calon/export*',
            'calon/data/*',
            'hasil-validasi*',
            'rekapitulasi*',
            'admin-activity*',
            'admin-management*',
            'landing-page*',
            'profile*',
            'sync/*'
        )) {
            return 'login.admin';
        }

        $refererPath = ltrim((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), '/');
        if ($refererPath !== '' && preg_match('#^(admin|main|pokok|hasil-validasi|rekapitulasi|admin-activity|admin-management|landing-page|profile)(/|$)#', $refererPath)) {
            return 'login.admin';
        }

        return 'login';
    }
}
