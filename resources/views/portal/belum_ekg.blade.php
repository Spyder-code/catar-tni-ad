@extends('layouts.standalone')
@section('title', 'Konfirmasi Belum EKG - Penerimaan TNI AD')

@section('content')
<div class="standalone-card">
    <div class="standalone-card-header">
        <span class="portal-badge mb-2">
            <i class="fas fa-heartbeat text-warning"></i> Konfirmasi Jadwal EKG
        </span>
        <h1 class="h3 fw-bolder gold-gradient-text mb-1">Form Konfirmasi Belum EKG</h1>
        <p class="text-white-50 mb-0" style="font-size: 0.95rem;">Silakan verifikasi identitas dan lengkapi jadwal serta alasan belum mengikuti EKG.</p>
    </div>
    <div class="standalone-card-body">
        @include('portal.partials.header_and_auth', [
            'pokok' => $pokok,
            'loginAction' => route('portal.belum-ekg.login'),
            'showQuestionCard' => true,
            'defaultSudahEkg' => 'Belum',
            'defaultSudahMasukPusat' => 'Belum',
        ])

        @if ($pokok)
            @if ($latestSubmission)
                <div class="alert alert-info border-0 small mb-4">
                    <i class="fas fa-history me-1"></i> Terakhir dikirim pada <strong>{{ $latestSubmission->created_at?->format('d-m-Y H:i') }}</strong>. Anda dapat mengirim pembaruan jika diperlukan.
                </div>
            @endif

            <div class="standalone-divider"></div>

            <form method="post" action="{{ route('portal.belum-ekg.store') }}">
                @csrf
                <input type="hidden" id="input_sudah_ekg" name="sudah_ekg" value="{{ old('sudah_ekg', $latestSubmission?->sudah_ekg ?? 'Belum') }}">
                <input type="hidden" id="input_sudah_masuk_pusat" name="sudah_masuk_pusat" value="{{ old('sudah_masuk_pusat', $latestSubmission?->sudah_masuk_pusat ?? 'Belum') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="tanggal_ekg_awal" class="form-label">Tanggal EKG Awal <span class="text-danger">*</span></label>
                        <input type="text" id="tanggal_ekg_awal" name="tanggal_ekg_awal" class="form-control date-dmy"
                            value="{{ old('tanggal_ekg_awal', $latestSubmission?->tanggal_ekg_awal?->format('d-m-Y')) }}"
                            placeholder="dd-mm-yyyy" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="tanggal_ekg_akhir" class="form-label">Tanggal EKG Akhir <span class="text-danger">*</span></label>
                        <input type="text" id="tanggal_ekg_akhir" name="tanggal_ekg_akhir" class="form-control date-dmy"
                            value="{{ old('tanggal_ekg_akhir', $latestSubmission?->tanggal_ekg_akhir?->format('d-m-Y')) }}"
                            placeholder="dd-mm-yyyy" required>
                    </div>
                    <div class="col-12">
                        <label for="keterangan" class="form-label mb-0">Keterangan <span class="text-danger">*</span></label>
                        <div class="standalone-sub-label">kenpa tidak ikut EKG Sesuai Jadwal</div>
                        <textarea id="keterangan" name="keterangan" rows="4" class="form-control" placeholder="Tuliskan alasan tidak dapat mengikuti EKG sesuai jadwal..." required>{{ old('keterangan', $latestSubmission?->keterangan) }}</textarea>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-portal-primary py-3 px-4 w-100 w-sm-auto">
                        <i class="fas fa-paper-plane"></i>
                        <span>Simpan Data Belum EKG</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
