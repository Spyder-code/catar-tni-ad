<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo-icon.png') }}">
    <title>@yield('title', 'Portal Calon - Penerimaan TNI AD')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        .standalone-shell {
            max-width: 860px;
            margin: 0 auto;
            width: 100%;
        }
        .standalone-card {
            background: var(--tni-card-bg);
            border: 1.5px solid var(--tni-card-border);
            border-radius: 1.25rem;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65), 0 0 0 1px rgba(250, 204, 21, 0.12);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            overflow: hidden;
        }
        .standalone-card-header {
            background: linear-gradient(135deg, rgba(20, 50, 32, 0.98) 0%, rgba(10, 28, 17, 0.98) 100%);
            border-bottom: 2px solid rgba(250, 204, 21, 0.4);
            padding: 1.5rem 1.75rem;
        }
        .standalone-card-body {
            padding: 1.75rem;
        }
        .standalone-info-box {
            background: rgba(7, 21, 12, 0.72);
            border: 1.5px solid rgba(34, 197, 94, 0.45);
            border-radius: 0.9rem;
            padding: 1.15rem 1.35rem;
        }
        .standalone-info-label {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--tni-gold-light);
            font-weight: 800;
            margin-bottom: 0.2rem;
        }
        .standalone-info-value {
            font-size: 1.05rem;
            font-weight: 800;
            color: #ffffff;
        }
        .standalone-question-card {
            background: rgba(20, 50, 32, 0.85);
            border: 1.5px solid rgba(250, 204, 21, 0.55);
            border-radius: 0.9rem;
            padding: 1.25rem 1.35rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
        }
        .standalone-sub-label {
            font-size: 0.9rem;
            color: var(--tni-gold-light);
            font-weight: 600;
            margin-bottom: 0.45rem;
        }
        .standalone-card .form-control,
        .standalone-card textarea.form-control {
            background: rgba(7, 21, 12, 0.85);
            border: 1.5px solid rgba(250, 204, 21, 0.35);
            color: #ffffff;
            border-radius: 0.65rem;
            padding: 0.7rem 0.95rem;
            font-weight: 600;
            font-size: 1rem;
        }
        .standalone-card .form-control:focus {
            background: rgba(7, 21, 12, 0.98);
            border-color: var(--tni-gold-bright);
            box-shadow: 0 0 0 0.2rem rgba(250, 204, 21, 0.2);
            color: #ffffff;
        }
        .standalone-card .form-control::placeholder {
            color: rgba(241, 245, 249, 0.55);
        }
        .standalone-card input[type="file"].form-control {
            padding: 0.55rem 0.85rem;
        }
        .standalone-card .form-label {
            color: #ffffff;
            font-weight: 700;
            font-size: 0.98rem;
        }
        .standalone-divider {
            border-top: 1px solid rgba(250, 204, 21, 0.2);
            margin: 1.25rem 0;
        }
    </style>
    @yield('style')
</head>

<body>
    <!-- Official Portal Top Bar (Standalone without external links) -->
    <nav class="navbar portal-navbar">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="portal-brand">
                <img src="{{ asset('images/tni-logo.png') }}" alt="Lambang TNI AD" class="portal-brand-logo">
                <div class="portal-brand-title">
                    <span class="portal-brand-sub">Republik Indonesia &bull; TNI AD</span>
                    <span class="portal-brand-main">Pendaftaran Calon Prajurit</span>
                </div>
            </div>
            <span class="portal-badge d-none d-sm-inline-flex">
                <i class="fas fa-shield-alt text-warning"></i>
                <span>Kartika Eka Paksi</span>
            </span>
        </div>
    </nav>

    <main class="flex-grow-1 py-4 py-md-5">
        <div class="container">
            <div class="standalone-shell">
                @yield('content')
            </div>
        </div>
    </main>

    <footer class="portal-footer">
        <div class="container">
            <div class="row align-items-center gy-3">
                <div class="col-md-6 text-center text-md-start">
                    <div class="footer-brand justify-content-center justify-content-md-start mb-1">
                        <img src="{{ asset('images/tni-logo.png') }}" alt="TNI AD" class="footer-logo">
                        <div>
                            <div class="footer-motto">Kartika Eka Paksi</div>
                            <div class="fw-bolder text-white" style="font-size: 1rem;">Pusat Penerimaan Prajurit TNI AD</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <div class="anti-fraud-banner mb-1">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span>GRATIS! Penerimaan Prajurit TNI AD Tidak Dipungut Biaya Apapun.</span>
                    </div>
                    <div class="text-white fw-bold" style="font-size: 0.88rem;">
                        &copy; {{ date('Y') }} Panitia Pusat Penerimaan Calon Prajurit TNI AD.
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof flatpickr !== 'undefined') {
                flatpickr('.date-dmy', {
                    dateFormat: 'd-m-Y',
                    allowInput: true
                });
            }
        });
    </script>
    @yield('script')
</body>

</html>
