## Menjalankan aplikasi

Aplikasi ini menggunakan Laravel 13 dan mendukung PHP 8.5. Untuk menjalankan secara lokal, siapkan PHP 8.5 beserta ekstensi yang diminta Composer, salin `.env.example` ke `.env`, lalu jalankan `composer install`, `php artisan key:generate`, dan `php artisan serve`. Atur koneksi MySQL di `.env` sebelum membuka halaman yang membaca data.

Untuk deployment Docker, jalankan `docker compose build` lalu `docker compose up -d` pada host yang sudah memiliki network `server_net` dan layanan MySQL sesuai `docker-compose.yml`. Image aplikasi menggunakan PHP 8.5.12.

Verifikasi cepat: `php artisan route:list` dan `vendor/bin/phpunit`.

## Deployment produksi — ajenram82.my.id & ajenrem082.my.id

- **Container**: `catar-tni-new` (image `catar-tni-new:latest`), hanya listen port 80 internal, join network eksternal `server_net`.
- **Vhost nginx**: `/opt/server/infra/nginx/conf.d/catar-new.conf` → `ajenram82.my.id` + `www`, sertifikat `/etc/nginx/ssl/ajenram82.my.id/`; `/opt/server/infra/nginx/conf.d/catar-new-ajenrem.conf` → `ajenrem082.my.id` + `www`, sertifikat `/etc/nginx/ssl/ajenrem082.my.id/` (Let's Encrypt, SAN apex + www). Upstream memakai `resolver 127.0.0.11` + variabel `$upstream_*` supaya tidak 502 saat IP container berubah.
- **Database**: `catar_new` di container `mysql` (mariadb 11.4), user `catar_user` — kredensial sama dengan proyek catar lama yang berjalan di `daftar.ajenram82.my.id`. `ajenrem082` tidak ter-map di `SetTenantDatabase` sehingga otomatis memakai `DB_DATABASE` (`catar_new`).
- **Migrasi & storage link otomatis** saat container start: `php artisan migrate --force` dan `php artisan storage:link` ada di `entrypoint` (idempoten, aman untuk restart).
- **Pemetaan tenant**: `app/Http/Middleware/SetTenantDatabase.php` memilih database berdasarkan subdomain; host yang tidak ter-map memakai `DB_DATABASE` dari `.env`.
- **Source di-bake ke image** (tanpa bind mount) → setiap perubahan kode wajib `docker compose build` lalu `docker compose up -d`.
- **TrustProxies** di-set `*` karena aplikasi hanya dijangkau lewat nginx dan tidak mem-publish port ke host.
- **Rute publik**: `/` → `302` ke `/home` (query string seperti `utm_*` ikut diteruskan), sehingga `/` dan `/home` sama-sama menampilkan **halaman informasi**. `/home` merender `resources/views/layouts/user.blade.php` (layout `layouts.app`): heading_1/heading_2, slider dokumentasi, kotak "Pengumuman & Petunjuk" dari `settings.content`, dan tetap toleran saat tabel `settings` masih kosong. Pilihan jalur pendaftaran dipisah ke `/pilih` (`resources/views/home.blade.php`).
- **Catatan riwayat**: `resources/views/layouts/user.blade.php` sempat hilang karena tertimpa merge commit `c480d38` (merge `d48b997` + `1f03db7`), sehingga `/home` 500 `View [layouts.user] not found`. File sudah di-restore dari `d48b997` — jangan dihapus dari tree saat merge berikutnya.
- **Domain lama**: `ajenram82.my.id` sebelumnya dipakai vhost `sipendaf.conf` (container-nya sudah tidak ada). File di-disable menjadi `sipendaf.conf.disabled` di direktori conf.d nginx.

## Import data pokok (Excel)

- **Kolom**: urutan kolom wajib mengikuti `Pokok::EXCEL_COLUMNS` (baris 1 = header, data mulai baris 2). `NO ANIMO` = kolom B, `NO VALIDASI` = C, `STATUS` = AC, `TANGGAL VALIDASI` = AD, `NO ANIMO BARU` = AE.
- **Kunci pencocokan**: `no_animo` (atau `no_animo_baru` bila sudah terisi) lalu `no_online`; `pokok.no_online` ber-index UNIQUE.
- **Chunk reading 1.000 baris** (`PokokImport::chunkSize()`): file ~7.800 baris butuh ~82MB. Tanpa chunk, PhpSpreadsheet memuat seluruh sheet dan **gagal di `memory_limit` 128M** (pernah terjadi di produksi: import berhenti di tengah sehingga sebagian baris tidak masuk).
- **Limit PHP** di-bake lewat `Dockerfile` (`zz-app-limits.ini`): `memory_limit=256M`, `upload_max_filesize=20M`, `post_max_size=32M`.
- **Baris yang tidak masuk tidak lagi hilang diam-diam**: setiap baris yang dilewati dicatat (nomor baris Excel, NO ANIMO, NO VALIDASI, nama, alasan) lalu ditampilkan sebagai ringkasan di halaman Data Pokok + file CSV `storage/app/import-reports/import-pokok-*.csv` (unduh via rute `pokok.importReport`).
- **Alasan skip** (`PokokImport::SKIP_LABELS`): `kunci_kosong`, `duplikat_no_animo_di_file`, `no_validasi_bentrok` (nomor validasi sudah dipakai kandidat lain), `sudah_diproses`, `data_tujuan_hilang`.
- **Update tidak menimpa data lama**: untuk baris yang sudah ada, hanya `no_online`/`status`/`tanggal_validasi`/`no_animo_baru` yang diperbarui, ditambah kolom lain yang masih **kosong** di database (nama, NIK, alamat, koramil, babinsa, dst.). `no_animo` lama tetap sebagai histori.
- **NO ANIMO kosong** di Excel tetapi `NO VALIDASI` cocok dengan data yang ada → baris diperbarui, bukan dibuang.

## Manajemen admin & hasil validasi

- **Superadmin ikut dikelola di menu Manajemen Admin** (`AdminManagementController`): dapat di-set Kodim + Penanggung Jawab/TTD (`users.penanggung_jawab_kodim`) sehingga namanya dipakai sebagai penanda tangan surat. Role tidak pernah diubah dari menu ini, dan akun superadmin tidak bisa dihapus (hanya admin biasa).
- **Input No Animo** pada form calon & form validasi admin (`calon/component/data_diri.blade.php`) selalu membaca `pokok.no_animo`, bukan `no_animo_baru`.
- **Data diri calon**: yang terkunci hanya No Validasi, No Animo (disabled), Nama, DIK, serta Umur/Hari/Bulan/Tahun/Keterangan Umur (readonly — dihitung server). Field data diri lain (tempat lahir, suku, agama, KK/KTP, alamat, dll.) editable oleh calon.
- **Export Excel Hasil Validasi** (`resources/views/export/hasilValidasi.blade.php`): kolom `NO. DAFTAR_2` diisi `pokok.no_animo`; kolom `NO ANIMO BARU` tetap `pokok.no_animo_baru`.
- **Urutan kolom tabel Hasil Validasi**: Tanggal lahir berada setelah Username Admin Validasi, Tgl Validasi setelah Tempat lahir. Kolom No animo & Nama tampil penuh (tanpa ellipsis).

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 1500 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
