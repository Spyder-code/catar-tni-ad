<!DOCTYPE html>
<html dir="ltr" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Pendaftaran TNI - Admin Dashboard</title>
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logo-icon.png') }}">
    <link href="{{ asset('dashboard') }}/css/style.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.25/css/jquery.dataTables.min.css">
    <link href="{{ asset('css/admin-accessible.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @yield('style')
</head>

<body>
    <div class="preloader">
        <div class="lds-ripple">
            <div class="lds-pos"></div>
            <div class="lds-pos"></div>
        </div>
    </div>

    <div id="main-wrapper" data-layout="vertical" data-navbarbg="skin5" data-sidebartype="full"
        data-sidebar-position="absolute" data-header-position="absolute" data-boxed-layout="full">
        <div class="fixed-top" style="z-index: 99999">
            <header class="topbar" data-navbarbg="skin5">
                <nav class="navbar top-navbar navbar-expand-md navbar-dark">
                    <div class="navbar-header" data-logobg="skin6">
                        <a class="navbar-brand d-flex align-items-center" style="margin-left:10px" href="{{ (Auth::guard('web')->check()) ? (Auth::guard('web')->user()->isSuperadmin() ? route('home') : route('pokok')) : (Auth::guard('calon')->check() ? route('calon.form') : route('login')) }}">
                            <b class="logo-icon">
                                <img src="{{ asset('images/tni-logo.png') }}" alt="Pendaftaran TNI" style="height: 38px; width: auto;" />
                            </b>
                            <span class="logo-text fw-bold text-dark ps-2" style="font-size: 15px; letter-spacing: 0.5px;">
                                Pendaftaran TNI
                            </span>
                        </a>
                        <a class="nav-toggler waves-effect waves-light text-dark d-block d-md-none"
                            href="javascript:void(0)"><i class="ti-menu ti-close"></i></a>
                    </div>
                    <div class="navbar-collapse collapse" id="navbarSupportedContent" data-navbarbg="skin5">
                        <ul class="navbar-nav d-none d-md-block d-lg-none">
                            <li class="nav-item">
                                <a class="nav-toggler nav-link waves-effect waves-light text-white"
                                    href="javascript:void(0)"><i class="ti-menu ti-close"></i></a>
                            </li>
                        </ul>
                        <ul class="navbar-nav ms-auto d-flex align-items-center">
                            <li class=" in">
                                <form role="search" class="app-search d-none d-md-block me-3">
                                    <input type="text" placeholder="Search..." class="form-control mt-0">
                                    <a href="" class="active">
                                        <i class="fa fa-search"></i>
                                    </a>
                                </form>
                            </li>
                            <li>
                                <a class="profile-pic" href="#">
                                    @if (Auth::guard('web')->check())
                                    <img src="{{ Auth::guard('web')->user()->avatar }}" alt="user-img" width="36" class="img-circle">
                                    <span class="text-white font-medium">
                                        {{ Auth::guard('web')->user()->name }}
                                    </span>
                                    @elseif (Auth::guard('calon')->check())
                                    <img src="{{ asset('images/logo-icon.png') }}" alt="user-img" width="36" class="img-circle">
                                    <span class="text-white font-medium">
                                        {{ Auth::guard('calon')->user()->nama }}
                                    </span>
                                    @endif
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </header>
        </div>

        <div class="fixed-top">
            <aside class="left-sidebar" data-sidebarbg="skin6">
                <div class="scroll-sidebar">
                    <nav class="sidebar-nav">
                        <ul id="sidebarnav">
                            @if (Auth::guard('web')->check())
                            @if (Auth::guard('web')->user()->isSuperadmin())
                            <li class="sidebar-item pt-2">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('home') }}"
                                    aria-expanded="false">
                                    <i class="far fa-clock" aria-hidden="true"></i>
                                    <span class="hide-menu">Dashboard</span>
                                </a>
                            </li>
                            @endif
                            <li class="sidebar-item{{ !Auth::guard('web')->user()->isSuperadmin() ? ' pt-2' : '' }}">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('profile') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-user" aria-hidden="true"></i>
                                    <span class="hide-menu">Profile</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('pokok') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-database" aria-hidden="true"></i>
                                    <span class="hide-menu">Data pokok</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('calon') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-database" aria-hidden="true"></i>
                                    <span class="hide-menu">Data calon</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('calon.hasilValidasi') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-check-square" aria-hidden="true"></i>
                                    <span class="hide-menu">Hasil Validasi</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('rekapitulasi') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-table" aria-hidden="true"></i>
                                    <span class="hide-menu">Rekapitulasi</span>
                                </a>
                            </li>
                            @if (Auth::guard('web')->user()->isSuperadmin())
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('monitoring.belum-ekg') }}" aria-expanded="false">
                                    <i class="fa fa-heartbeat" aria-hidden="true"></i>
                                    <span class="hide-menu">Belum EKG</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('monitoring.melengkapi-administrasi') }}" aria-expanded="false">
                                    <i class="fa fa-file-pdf" aria-hidden="true"></i>
                                    <span class="hide-menu">Melengkapi Administrasi</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('monitoring.sudah-ekg-belum-panpus') }}" aria-expanded="false">
                                    <i class="fa fa-clipboard-list" aria-hidden="true"></i>
                                    <span class="hide-menu">Sudah EKG Belum Panpus</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('admin-activity.index') }}" aria-expanded="false">
                                    <i class="fa fa-history" aria-hidden="true"></i>
                                    <span class="hide-menu">Riwayat Aktivitas</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('admin-management.index') }}" aria-expanded="false">
                                    <i class="fa fa-users" aria-hidden="true"></i>
                                    <span class="hide-menu">Manajemen Admin</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('landing-page.edit',1) }}"
                                    aria-expanded="false">
                                    <i class="fa fa-cog" aria-hidden="true"></i>
                                    <span class="hide-menu">Setting</span>
                                </a>
                            </li>
                            @endif
                            <li class="text-center p-20 upgrade-btn">
                                <form action="{{ route('logout') }}" method="post">
                                    @csrf
                                    <button class="btn w-100 btn-danger text-white" onclick="return confirm('Are you sure?')">
                                        <i class="fa fa-toggle-off"></i>
                                        Logout</button>
                                </form>
                            </li>
                            @elseif (Auth::guard('calon')->check())
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" href="{{ route('calon.form') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-pencil-alt" aria-hidden="true"></i>
                                    <span class="hide-menu">Administrasi</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" target="d_blank" href="{{ route('calon.biodata') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-user" aria-hidden="true"></i>
                                    <span class="hide-menu">Riwayat Hidup PDF</span>
                                </a>
                            </li>
                            <li class="sidebar-item">
                                <a class="sidebar-link waves-effect waves-dark sidebar-link" target="d_blank" href="{{ route('calon.nilai') }}"
                                    aria-expanded="false">
                                    <i class="fa fa-hourglass-end" aria-hidden="true"></i>
                                    <span class="hide-menu">Nilai PDF</span>
                                </a>
                            </li>
                            <li class="text-center p-20 upgrade-btn">
                                <form id="calon-logout-form" action="{{ route('logout.calon') }}" method="post">
                                    @csrf
                                    <button class="btn w-100 btn-danger text-white" type="submit" onclick="return confirm('Are you sure?')">
                                        <i class="fa fa-toggle-off"></i>
                                        Logout</button>
                                </form>
                            </li>
                            @endif
                        </ul>
                    </nav>
                </div>
            </aside>
        </div>

        <div class="page-wrapper" style="min-height: 250px; padding-top: 64px;">
            <div class="container-fluid">

                @yield('content')

            </div>

            <footer class="footer text-center"> {{ date('Y') }} © Pendaftaran TNI
            </footer>
        </div>
    </div>

    <script src="{{ asset('dashboard') }}/js/jquery.min.js"></script>
    <script src="{{ asset('dashboard') }}/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('dashboard') }}/js/sidebarmenu.js"></script>
    <script src="{{ asset('dashboard') }}/js/custom.js"></script>
    <script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
    @yield('script')

    @if ($popup = session('validated_popup'))
        <div class="modal fade" id="validation-success-modal" tabindex="-1" aria-labelledby="validationSuccessModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="mb-3 text-success">
                            <i class="fas fa-check-circle fa-4x"></i>
                        </div>
                        <h4 class="fw-bold text-success mb-3">Selamat data sudah tervalidasi</h4>
                        <div class="card bg-light border p-3 text-start mx-auto" style="max-width: 380px;">
                            <div class="row mb-2">
                                <div class="col-5 fw-bold text-secondary">no validasi</div>
                                <div class="col-7 fw-bold text-primary">: {{ $popup['no_validasi'] }}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-5 fw-bold text-secondary">nama</div>
                                <div class="col-7 fw-bold text-dark text-uppercase">: {{ $popup['nama'] }}</div>
                            </div>
                            <div class="row">
                                <div class="col-5 fw-bold text-secondary">sumber</div>
                                <div class="col-7 fw-bold text-dark">: {{ $popup['sumber'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                        <button type="button" class="btn btn-primary px-5 fw-bold" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('validation-success-modal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    var validationSuccessModal = new bootstrap.Modal(modalEl);
                    validationSuccessModal.show();
                }
            });
        </script>
    @endif

    @if ($alreadyPopup = session('already_validated_popup'))
        <div class="modal fade" id="already-validated-modal" tabindex="-1" aria-labelledby="alreadyValidatedModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-exclamation-triangle fa-4x"></i>
                        </div>
                        <h4 class="fw-bold text-dark mb-2">Data Sudah Tervalidasi</h4>
                        <p class="text-danger fw-bold mb-3" style="font-size: 1.05rem;">
                            {{ $alreadyPopup['message'] ?? ("Data calon ini sudah divalidasi oleh " . ($alreadyPopup['kodim'] ?? 'Kodim lain')) }}
                        </p>
                        <div class="card bg-light border p-3 text-start mx-auto" style="max-width: 380px;">
                            <div class="row mb-2">
                                <div class="col-5 fw-bold text-secondary">no validasi</div>
                                <div class="col-7 fw-bold text-primary">: {{ $alreadyPopup['no_validasi'] }}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-5 fw-bold text-secondary">nama</div>
                                <div class="col-7 fw-bold text-dark text-uppercase">: {{ $alreadyPopup['nama'] }}</div>
                            </div>
                            <div class="row">
                                <div class="col-5 fw-bold text-secondary">divalidasi oleh</div>
                                <div class="col-7 fw-bold text-danger">: {{ $alreadyPopup['kodim'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                        <button type="button" class="btn btn-primary px-5 fw-bold" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('already-validated-modal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    var alreadyValidatedModal = new bootstrap.Modal(modalEl);
                    alreadyValidatedModal.show();
                }
            });
        </script>
    @endif

    @if ($updatedPopup = session('updated_popup'))
        <div class="modal fade" id="update-success-modal" tabindex="-1" aria-labelledby="updateSuccessModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="mb-3 text-success">
                            <i class="fas fa-check-circle fa-4x"></i>
                        </div>
                        <h4 class="fw-bold text-success mb-2" id="updateSuccessModalLabel">Data sudah terupdate</h4>
                        <p class="text-muted mb-3">Perubahan data calon berhasil disimpan.</p>
                        @if (!empty($updatedPopup['nama']))
                            <div class="card bg-light border p-3 text-start mx-auto" style="max-width: 380px;">
                                <div class="row mb-1">
                                    <div class="col-5 fw-bold text-secondary">Nama</div>
                                    <div class="col-7 fw-bold text-dark text-uppercase">: {{ $updatedPopup['nama'] }}</div>
                                </div>
                                @if (!empty($updatedPopup['no_animo']))
                                    <div class="row mb-1">
                                        <div class="col-5 fw-bold text-secondary">No Animo</div>
                                        <div class="col-7 fw-bold text-dark">: {{ $updatedPopup['no_animo'] }}</div>
                                    </div>
                                @endif
                                @if (!empty($updatedPopup['no_validasi']))
                                    <div class="row">
                                        <div class="col-5 fw-bold text-secondary">No Validasi</div>
                                        <div class="col-7 fw-bold text-primary">: {{ $updatedPopup['no_validasi'] }}</div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer justify-content-center border-0 pt-0 pb-4">
                        <button type="button" class="btn btn-primary px-5 fw-bold" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('update-success-modal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    var updateSuccessModal = new bootstrap.Modal(modalEl);
                    updateSuccessModal.show();
                }
            });
        </script>
    @endif

    @php
        $autoLogoutConfig = null;
        if (Auth::guard('web')->check() && in_array(Auth::guard('web')->user()->role, ['admin', 'superadmin'], true)) {
            $autoLogoutConfig = [
                'formId' => 'admin-auto-logout-form',
                'logoutAction' => route('logout'),
                'loginUrl' => route('login.admin'),
                'sessionKey' => \App\Http\Middleware\EnforceAdminSessionLifetime::SESSION_KEY,
            ];
        } elseif (Auth::guard('calon')->check()) {
            $autoLogoutConfig = [
                'formId' => 'calon-auto-logout-form',
                'logoutAction' => route('logout.calon'),
                'loginUrl' => route('login'),
                'sessionKey' => \App\Http\Middleware\EnforceAdminSessionLifetime::CALON_SESSION_KEY,
            ];
        }
    @endphp

    @if ($autoLogoutConfig !== null)
        @php
            $sessionMaxSeconds = \App\Http\Middleware\EnforceAdminSessionLifetime::MAX_LIFETIME_SECONDS;
            $authStartedAt = (int) session($autoLogoutConfig['sessionKey'], now()->timestamp);
            $remainingMs = max(0, (($authStartedAt + $sessionMaxSeconds) - now()->timestamp) * 1000);
        @endphp
        <form id="{{ $autoLogoutConfig['formId'] }}" action="{{ $autoLogoutConfig['logoutAction'] }}" method="POST" class="d-none">
            @csrf
        </form>
        <script>
            (function () {
                var idleLimitMs = {{ $sessionMaxSeconds * 1000 }};
                var remainingMs = {{ $remainingMs }};
                var expiresAt = Date.now() + remainingMs;
                var loggedOut = false;
                var logoutTimer = null;
                var lastResetAt = Date.now();

                function triggerAutoLogout() {
                    if (loggedOut) {
                        return;
                    }
                    loggedOut = true;
                    var form = document.getElementById(@json($autoLogoutConfig['formId']));
                    if (form) {
                        form.submit();
                    } else {
                        window.location.href = @json($autoLogoutConfig['loginUrl']);
                    }
                }

                function scheduleLogout(delayMs) {
                    if (logoutTimer) {
                        clearTimeout(logoutTimer);
                    }
                    logoutTimer = setTimeout(triggerAutoLogout, Math.max(0, delayMs));
                }

                function resetIdleTimer() {
                    if (loggedOut) {
                        return;
                    }
                    var now = Date.now();
                    if (now - lastResetAt < 1000) {
                        return;
                    }
                    lastResetAt = now;
                    expiresAt = now + idleLimitMs;
                    scheduleLogout(idleLimitMs);
                }

                if (remainingMs <= 0) {
                    triggerAutoLogout();
                    return;
                }

                scheduleLogout(remainingMs);

                ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (eventName) {
                    document.addEventListener(eventName, resetIdleTimer, { passive: true });
                });

                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden && Date.now() >= expiresAt) {
                        triggerAutoLogout();
                    }
                });
            })();
        </script>
    @endif
</body>

</html>
