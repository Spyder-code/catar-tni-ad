@extends('layouts.standalone')
@section('title', 'Sudah EKG Belum Panpus - Penerimaan TNI AD')

@section('content')
<div class="standalone-card">
    <div class="standalone-card-header">
        <span class="portal-badge mb-2">
            <i class="fas fa-clipboard-check text-warning"></i> Konfirmasi EKG &amp; Panpus
        </span>
        <h1 class="h3 fw-bolder gold-gradient-text mb-1">Form Sudah EKG Belum Panpus</h1>
        <p class="text-white-50 mb-0" style="font-size: 0.95rem;">Silakan verifikasi identitas dan lengkapi data pelaksanaan EKG serta jadwal Panpus.</p>
    </div>
    <div class="standalone-card-body">
        @include('portal.partials.header_and_auth', [
            'pokok' => $pokok,
            'loginAction' => route('portal.sudah-ekg-belum-panpus.login'),
            'showQuestionCard' => true,
            'defaultSudahEkg' => 'Sudah',
            'defaultSudahMasukPusat' => 'Belum',
        ])

        @if ($pokok)
            @if ($latestSubmission)
                <div class="alert alert-info border-0 small mb-4">
                    <i class="fas fa-history me-1"></i> Terakhir dikirim pada <strong>{{ $latestSubmission->created_at?->format('d-m-Y H:i') }}</strong>. Anda dapat mengirim pembaruan jika diperlukan.
                </div>
            @endif

            <div class="standalone-divider"></div>

            <form method="post" action="{{ route('portal.sudah-ekg-belum-panpus.store') }}">
                @csrf
                <input type="hidden" id="input_sudah_ekg" name="sudah_ekg" value="{{ old('sudah_ekg', $latestSubmission?->sudah_ekg ?? 'Sudah') }}">
                <input type="hidden" id="input_sudah_masuk_pusat" name="sudah_masuk_pusat" value="{{ old('sudah_masuk_pusat', $latestSubmission?->sudah_masuk_pusat ?? 'Belum') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="tanggal_ekg_awal" class="form-label">Tanggal EKG Awal <span class="text-danger">*</span></label>
                        <input type="text" id="tanggal_ekg_awal" name="tanggal_ekg_awal" class="form-control date-dmy"
                            value="{{ old('tanggal_ekg_awal', $latestSubmission?->tanggal_ekg_awal?->format('d-m-Y')) }}"
                            placeholder="dd-mm-yyyy" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="tanggal_ekg_pelaksanaan" class="form-label">Tanggal EKG Pelaksanaan <span class="text-danger">*</span></label>
                        <input type="text" id="tanggal_ekg_pelaksanaan" name="tanggal_ekg_pelaksanaan" class="form-control date-dmy"
                            value="{{ old('tanggal_ekg_pelaksanaan', $latestSubmission?->tanggal_ekg_pelaksanaan?->format('d-m-Y')) }}"
                            placeholder="dd-mm-yyyy" required>
                    </div>
                    <div class="col-12">
                        <label for="keterangan_ekg" class="form-label">Keterangan kenpa tidak ikut EKG Sesuai Jadwal <span class="text-danger">*</span></label>
                        <textarea id="keterangan_ekg" name="keterangan_ekg" rows="3" class="form-control" placeholder="Tuliskan alasan tidak mengikuti EKG sesuai jadwal awal..." required>{{ old('keterangan_ekg', $latestSubmission?->keterangan_ekg) }}</textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="tanggal_masuk_panpus" class="form-label">Tanggal Masuk Panpus <span class="text-warning small">(Optional)</span></label>
                        <input type="text" id="tanggal_masuk_panpus" name="tanggal_masuk_panpus" class="form-control date-dmy"
                            value="{{ old('tanggal_masuk_panpus', $latestSubmission?->tanggal_masuk_panpus?->format('d-m-Y')) }}"
                            placeholder="dd-mm-yyyy">
                    </div>
                    <div class="col-12">
                        <label for="keterangan_panpus" class="form-label">Keterangan kenpa masuk panpus tidak Sesuai Jadwal</label>
                        <textarea id="keterangan_panpus" name="keterangan_panpus" rows="3" class="form-control" placeholder="Tidak Hadir / Sakit">{{ old('keterangan_panpus', $latestSubmission?->keterangan_panpus) }}</textarea>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-portal-primary py-3 px-4 w-100 w-sm-auto">
                        <i class="fas fa-paper-plane"></i>
                        <span>Simpan Data</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
