<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class SetTenantDatabase
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost(); 
        // contoh: daftar1.ajenram82.my.id

        // ambil prefix subdomain
        $subdomain = explode('.', $host)[0];

        // mapping database
        $databaseMap = [
            'daftar' => 'catar',
            'daftar1' => 'catar_agama',
            'daftar2' => 'catar_agama',
            // domain utama (produksi catar-new) memakai database dari .env
            'ajenram82' => env('DB_DATABASE', 'catar_new'),
        ];

        // host yang tidak ter-map (mis. www.*) memakai database default .env
        $database = $databaseMap[$subdomain] ?? env('DB_DATABASE', 'catar');

        // override config database
        Config::set('database.connections.mysql.database', $database);

        // Koneksi berikutnya akan memakai konfigurasi database tenant ini.
        DB::purge('mysql');

        return $next($request);
    
    }
}
