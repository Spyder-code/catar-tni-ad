@extends('layouts.app')

@section('title', 'Verifikasi Akun Calon - Penerimaan TNI AD')

@section('style')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.5.0/flatpickr.min.css">
<style>
    /* Daftar calon (>= 768px): flex list yang wrap, bukan tabel overflow.
       Saat ruang tidak cukup, blok aksi turun ke baris berikutnya. */
    .calon-list {
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 14px;
        overflow: hidden;
    }
    .calon-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem 1rem;
        padding: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        transition: background 0.2s ease;
    }
    .calon-row:last-child {
        border-bottom: 0;
    }
    .calon-row:hover {
        background: rgba(255, 255, 255, 0.04);
    }
    .calon-row-info {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        flex: 1 1 260px;
        min-width: 0;
    }
    .calon-row-index {
        flex: 0 0 auto;
        width: 2.25rem;
        height: 2.25rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: rgba(197, 155, 39, 0.18);
        border: 1px solid rgba(197, 155, 39, 0.4);
        color: var(--tni-gold-light);
        font-weight: 800;
    }
    .calon-row-body {
        min-width: 0;
    }
    .calon-row-name {
        font-size: 1.1rem;
        font-weight: 800;
        line-height: 1.25;
        color: #ffffff;
        overflow-wrap: anywhere;
    }
    .calon-row-sub {
        font-size: 0.85rem;
        font-weight: 700;
        color: #fef08a;
    }
    .calon-animo {
        padding: 0.4rem 0.75rem;
        font-size: 1rem;
        letter-spacing: 0.5px;
        color: #fde047;
    }
    .calon-row-action {
        flex: 1 1 190px;
        display: flex;
        justify-content: flex-end;
    }
    .calon-row-action .btn {
        white-space: nowrap;
    }
    .calon-mobile-card {
        background: rgba(20, 50, 32, 0.5);
        border: 1px solid rgba(197, 155, 39, 0.25);
        border-radius: 14px;
        padding: 1rem;
        margin-bottom: 0.85rem;
        transition: all 0.2s ease;
    }
    .calon-mobile-card:hover {
        background: rgba(20, 50, 32, 0.75);
        border-color: var(--tni-gold);
    }
</style>
@endsection

@section('content')
<div class="container py-2 py-lg-4">
    <div class="row align-items-center justify-content-center g-4 g-lg-5">
        <!-- Left Hero Column -->
        <div class="col-lg-5 text-center text-lg-start">
            <div class="d-inline-block text-center mb-3 mb-lg-4">
                <img src="{{ asset('images/tni-logo.png') }}" alt="Lambang TNI AD" class="auth-hero-crest mb-2 mb-lg-3">
                <div class="portal-badge">
                    <i class="fas fa-user-check text-warning"></i>
                    <span>Verifikasi Identitas</span>
                </div>
            </div>
            <h1 class="display-6 fw-bolder gold-gradient-text mb-2">
                Pilih Akun Calon
            </h1>
            <p class="text-white fw-bold mb-3 mb-lg-4" style="max-width: 520px; font-size: 1.25rem; line-height: 1.6;">
                Ditemukan data calon prajurit yang cocok dengan Nomor Animo Anda. Silakan pilih akun dan verifikasi tanggal lahir Anda untuk masuk.
            </p>
            <div class="d-none d-lg-block">
                <a href="{{ route('login') }}" class="btn btn-outline-light py-2 px-4" style="border-radius: 12px; font-size: 1.05rem; font-weight: 800;">
                    <i class="fas fa-arrow-left me-2"></i> Ganti Nomor Animo
                </a>
            </div>
        </div>

        <!-- Right Card Column -->
        <div class="col-lg-7">
            <div class="portal-card p-3 p-sm-4 p-md-5">
                <div class="d-flex align-items-center justify-content-between mb-3 mb-md-4 pb-3 border-bottom border-secondary border-opacity-50">
                    <div>
                        <span class="portal-badge portal-badge-green mb-1">
                            <i class="fas fa-list-check"></i> Hasil Pencarian
                        </span>
                        <h2 class="h5 h4-md fw-bold text-white mb-0 mt-1">Daftar Calon Peserta</h2>
                    </div>
                    <span class="badge bg-success bg-opacity-75 px-3 py-2 small">
                        {{ count($data) }} Ditemukan
                    </span>
                </div>

                @if ($message = Session::get('danger'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="fas fa-exclamation-circle fa-lg"></i>
                        <div class="small fw-semibold flex-grow-1">{{ $message }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Desktop / Tablet List View (>= 768px) — wrap, tanpa scroll horizontal -->
                <div class="d-none d-md-block mb-3">
                    <div class="calon-list">
                        @foreach ($data as $item)
                            <div class="calon-row">
                                <div class="calon-row-info">
                                    <span class="calon-row-index">{{ $loop->iteration }}</span>
                                    <div class="calon-row-body">
                                        <div class="calon-row-name">{{ $item->nama }}</div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                            <span class="badge bg-dark border border-warning font-monospace calon-animo">
                                                {{ $item->effectiveNoAnimo() }}
                                            </span>
                                            <span class="calon-row-sub">Calon Prajurit TNI AD</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="calon-row-action">
                                    <button type="button" class="btn btn-portal-primary py-2 px-4"
                                        style="font-size: 1.05rem; font-weight: 900;"
                                        data-bs-toggle="modal"
                                        data-bs-target="#exampleModal-{{ $item->id }}">
                                        <span>Verifikasi &amp; Masuk</span>
                                        <i class="fas fa-arrow-right ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Mobile Card View (< 768px) -->
                <div class="d-block d-md-none mb-3">
                    @foreach ($data as $item)
                        <div class="calon-mobile-card">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-success bg-opacity-25 p-2 text-warning">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bolder text-white" style="font-size: 1.2rem;">{{ $item->nama }}</div>
                                        <div class="fw-bold" style="font-size: 1rem; color: #fef08a;">Pendaftar #{{ $loop->iteration }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <span class="badge bg-dark border border-warning px-3 py-2 font-monospace text-warning" style="font-size: 1.05rem;">
                                    <i class="fas fa-id-card me-2"></i> {{ $item->effectiveNoAnimo() }}
                                </span>
                            </div>
                            <button type="button" class="btn btn-portal-primary w-100 py-3"
                                style="font-size: 1.15rem; font-weight: 900;"
                                data-bs-toggle="modal"
                                data-bs-target="#exampleModal-{{ $item->id }}">
                                <i class="fas fa-calendar-check me-2"></i>
                                <span>Verifikasi Tanggal Lahir</span>
                            </button>
                        </div>
                    @endforeach
                </div>

                <div class="d-block d-lg-none text-center mt-3 pt-2">
                    <a href="{{ route('login') }}" class="btn btn-outline-light w-100 py-3" style="font-size: 1.1rem; font-weight: 800;">
                        <i class="fas fa-arrow-left me-2"></i> Ganti Nomor Animo
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals Placed at Root Level (Outside card & table to prevent stacking/backdrop blocking clicks) -->
@foreach ($data as $item)
    <div class="modal fade" id="exampleModal-{{ $item->id }}"
        aria-labelledby="exampleModal-{{ $item->id }}Label" aria-hidden="true">
        <form action="{{ route('login.calon') }}" method="POST" class="modal-dialog modal-dialog-centered text-start">
            @csrf
            <input type="hidden" name="no_animo" value="{{ $item->effectiveNoAnimo() }}">
            <div class="modal-content modal-content-portal">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <div class="text-warning">
                            <i class="fas fa-lock"></i>
                        </div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="exampleModal-{{ $item->id }}Label">
                            Konfirmasi Tanggal Lahir
                        </h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-sm-4">
                    <div class="portal-info-box mb-3">
                        <div class="d-flex gap-2">
                            <i class="fas fa-shield-alt text-warning mt-1"></i>
                            <div class="small">
                                Silakan masukkan tanggal lahir <strong>{{ $item->nama }}</strong> sesuai data ijazah/akta kelahiran untuk autentikasi keamanan.
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="tgl_lahir-{{ $item->id }}" class="portal-label">
                            <i class="fas fa-calendar-alt"></i> Tanggal Lahir Calon
                        </label>
                        <input id="tgl_lahir-{{ $item->id }}" type="text"
                            class="form-control form-control-portal tgl_lahir @error('tgl_lahir') is-invalid @enderror"
                            name="tgl_lahir"
                            placeholder="dd-mm-yyyy"
                            required autocomplete="off">
                        @error('tgl_lahir')
                            <span class="invalid-feedback d-block mt-1" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light px-4 py-2" style="font-size: 1.05rem; font-weight: 800;" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-portal-primary px-4 py-2" style="font-size: 1.1rem; font-weight: 900;">
                        <i class="fas fa-check-circle me-2"></i> Buka Portal Peserta
                    </button>
                </div>
            </div>
        </form>
    </div>
@endforeach
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.5.0/flatpickr.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var tertua = @json(optional($setting)->tertua);
        var termuda = @json(optional($setting)->termuda);

        flatpickr('.tgl_lahir', {
            dateFormat: 'd-m-Y',
            minDate: tertua ? flatpickr.parseDate(tertua, 'Y-m-d') : null,
            maxDate: termuda ? flatpickr.parseDate(termuda, 'Y-m-d') : null,
            allowInput: true,
            disableMobile: true
        });
    });
</script>
@endsection
