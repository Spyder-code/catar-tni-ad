@extends('layouts.standalone')
@section('title', 'Melengkapi Administrasi - Penerimaan TNI AD')

@section('content')
<div class="standalone-card">
    <div class="standalone-card-header">
        <span class="portal-badge mb-2">
            <i class="fas fa-file-pdf text-warning"></i> Berkas Administrasi Pusat
        </span>
        <h1 class="h3 fw-bolder gold-gradient-text mb-1">Form Melengkapi Administrasi</h1>
        <p class="text-white-50 mb-0" style="font-size: 0.95rem;">Silakan verifikasi identitas dan unggah dokumen kekurangan administrasi dalam format PDF.</p>
    </div>
    <div class="standalone-card-body">
        @include('portal.partials.header_and_auth', [
            'pokok' => $pokok,
            'loginAction' => route('portal.melengkapi-administrasi.login'),
            'showQuestionCard' => false,
            'defaultSudahEkg' => 'Sudah',
            'defaultSudahMasukPusat' => 'Sudah',
        ])

        @if ($pokok)
            @if ($latestSubmission)
                <div class="alert alert-info border-0 small mb-4">
                    <i class="fas fa-history me-1"></i> Terakhir dikirim pada <strong>{{ $latestSubmission->created_at?->format('d-m-Y H:i') }}</strong> ({{ $latestSubmission->file_kekurangan_original_name ?: 'file.pdf' }}).
                </div>
            @endif

            <div class="standalone-divider"></div>

            <form method="post" action="{{ route('portal.melengkapi-administrasi.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="input_sudah_ekg" name="sudah_ekg" value="{{ old('sudah_ekg', $latestSubmission?->sudah_ekg ?? 'Sudah') }}">
                <input type="hidden" id="input_sudah_masuk_pusat" name="sudah_masuk_pusat" value="{{ old('sudah_masuk_pusat', $latestSubmission?->sudah_masuk_pusat ?? 'Sudah') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="tanggal_masuk_pusat" class="form-label">Tanggal Masuk Pusat <span class="text-danger">*</span></label>
                        <input type="text" id="tanggal_masuk_pusat" name="tanggal_masuk_pusat" class="form-control date-dmy"
                            value="{{ old('tanggal_masuk_pusat', $latestSubmission?->tanggal_masuk_pusat?->format('d-m-Y')) }}"
                            placeholder="dd-mm-yyyy" required>
                    </div>
                    <div class="col-12">
                        <label for="keterangan" class="form-label mb-0">Keterangan <span class="text-danger">*</span></label>
                        <div class="standalone-sub-label">tulis semua kekurangan ketika masuk pusat</div>
                        <textarea id="keterangan" name="keterangan" rows="4" class="form-control" placeholder="Tuliskan seluruh kekurangan administrasi ketika masuk pusat..." required>{{ old('keterangan', $latestSubmission?->keterangan) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label for="file_kekurangan" class="form-label">Upload File Kekurangan <span class="text-danger">*</span></label>
                        <input type="file" id="file_kekurangan" name="file_kekurangan" class="form-control" accept=".pdf,application/pdf" required>
                        <div class="standalone-sub-label mt-1 mb-0"><i class="fas fa-info-circle me-1"></i> Wajib file PDF, maksimal ukuran 10 MB.</div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-portal-primary py-3 px-4 w-100 w-sm-auto">
                        <i class="fas fa-paper-plane"></i>
                        <span>Kirim Berkas Kekurangan</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
