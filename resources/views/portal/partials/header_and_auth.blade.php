@if ($message = Session::get('success'))
    <div class="alert alert-success border-0 d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="fas fa-check-circle fa-lg"></i>
        <div class="fw-semibold">{{ $message }}</div>
    </div>
@endif
@if ($message = Session::get('danger'))
    <div class="alert alert-danger border-0 d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="fas fa-exclamation-circle fa-lg"></i>
        <div class="fw-semibold">{{ $message }}</div>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger border-0 mb-4" role="alert">
        <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Periksa kembali isian Anda:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (!$pokok)
    <form method="post" action="{{ $loginAction }}" class="mt-2">
        @csrf
        <div class="mb-3">
            <label for="no_pendaftaran" class="portal-label">
                <i class="fas fa-id-card"></i> No Pendaftaran <span class="text-danger">*</span>
            </label>
            <input type="text" id="no_pendaftaran" name="no_pendaftaran" class="form-control form-control-portal"
                value="{{ old('no_pendaftaran') }}" placeholder="Contoh: 082.00001/BA" required autofocus>
        </div>
        <div class="mb-4">
            <label for="tgl_lahir" class="portal-label">
                <i class="fas fa-calendar-alt"></i> Tanggal Lahir (dd-mm-yyyy) <span class="text-danger">*</span>
            </label>
            <input type="text" id="tgl_lahir" name="tgl_lahir" class="form-control form-control-portal date-dmy"
                value="{{ old('tgl_lahir') }}" placeholder="dd-mm-yyyy" required>
        </div>
        <button type="submit" class="btn-portal-primary py-3 w-100">
            <span>Masuk &amp; Verifikasi</span>
            <i class="fas fa-arrow-right"></i>
        </button>
    </form>

    <div class="portal-info-box mt-4">
        <div class="d-flex gap-2 align-items-start">
            <i class="fas fa-info-circle text-warning mt-1"></i>
            <div class="small">
                <strong class="text-white d-block mb-1">Panduan Akses Calon</strong>
                Gunakan <strong>No Pendaftaran</strong> (No Validasi) dan <strong>Tanggal Lahir</strong> dengan format <code>dd-mm-yyyy</code> yang terdaftar pada panitia.
            </div>
        </div>
    </div>
@else
    <div class="standalone-info-box mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <span class="portal-badge portal-badge-green">
                <i class="fas fa-user-check"></i> Data Calon Terverifikasi
            </span>
            <form method="post" action="{{ route('portal.logout') }}" class="m-0">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ url()->current() }}">
                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold px-3">
                    <i class="fas fa-sign-out-alt me-1"></i> Keluar
                </button>
            </form>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="standalone-info-label">Nama</div>
                <div class="standalone-info-value">{{ $pokok->nama ?? '-' }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="standalone-info-label">No Pendaftaran</div>
                <div class="standalone-info-value text-warning">{{ $pokok->no_online ?? '-' }}</div>
            </div>
            <div class="col-12 col-md-4">
                <div class="standalone-info-label">Tempat Tanggal Lahir</div>
                <div class="standalone-info-value">
                    {{ $pokok->tem_lahir ? $pokok->tem_lahir . ', ' : '' }}{{ \App\Support\BirthDate::formatDisplay($pokok->tgl_lahir) }}
                </div>
            </div>
        </div>
    </div>

    @php
        $currentSudahEkg = old('sudah_ekg', $latestSubmission?->sudah_ekg ?? ($defaultSudahEkg ?? 'Belum'));
        $currentSudahMasukPusat = old('sudah_masuk_pusat', $latestSubmission?->sudah_masuk_pusat ?? ($defaultSudahMasukPusat ?? 'Belum'));
    @endphp

    <div class="standalone-question-card mb-4">
        <div class="d-flex align-items-center gap-2 fw-bold text-warning mb-3" style="font-size: 1rem;">
            <i class="fas fa-question-circle"></i>
            <span>Konfirmasi Status Peserta</span>
        </div>
        <div class="mb-3">
            <div class="fw-bold text-white mb-2" style="font-size: 0.98rem;">1. Apakah Sudah EKG?</div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <button type="button"
                    class="btn btn-sm px-3 py-2 fw-bold status-choice-btn {{ $currentSudahEkg === 'Belum' ? 'btn-warning text-dark' : 'btn-outline-warning' }}"
                    data-target="input_sudah_ekg" data-value="Belum" data-active-class="btn-warning text-dark" data-inactive-class="btn-outline-warning">
                    <i class="fas fa-times-circle me-1"></i> Belum
                </button>
                <button type="button"
                    class="btn btn-sm px-3 py-2 fw-bold status-choice-btn {{ $currentSudahEkg === 'Sudah' ? 'btn-success text-white' : 'btn-outline-light' }}"
                    data-target="input_sudah_ekg" data-value="Sudah" data-active-class="btn-success text-white" data-inactive-class="btn-outline-light">
                    <i class="fas fa-check-circle me-1"></i> Sudah
                </button>
                @if (!empty($showQuestionCard) && !request()->routeIs('portal.belum-ekg'))
                    <a href="{{ route('portal.belum-ekg') }}" class="btn btn-sm btn-link text-warning text-decoration-underline fw-semibold">
                        Buka Form Belum EKG &rarr;
                    </a>
                @endif
            </div>
        </div>
        <div class="pt-2 border-top border-secondary">
            <div class="fw-bold text-white mb-2" style="font-size: 0.98rem;">2. Apakah Sudah Masuk Pusat?</div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <button type="button"
                    class="btn btn-sm px-3 py-2 fw-bold status-choice-btn {{ $currentSudahMasukPusat === 'Belum' ? 'btn-warning text-dark' : 'btn-outline-warning' }}"
                    data-target="input_sudah_masuk_pusat" data-value="Belum" data-active-class="btn-warning text-dark" data-inactive-class="btn-outline-warning">
                    <i class="fas fa-times-circle me-1"></i> Belum
                </button>
                <button type="button"
                    class="btn btn-sm px-3 py-2 fw-bold status-choice-btn {{ $currentSudahMasukPusat === 'Sudah' ? 'btn-success text-white' : 'btn-outline-light' }}"
                    data-target="input_sudah_masuk_pusat" data-value="Sudah" data-active-class="btn-success text-white" data-inactive-class="btn-outline-light">
                    <i class="fas fa-check-circle me-1"></i> Sudah
                </button>
                @if (!empty($showQuestionCard) && !request()->routeIs('portal.sudah-ekg-belum-panpus'))
                    <a href="{{ route('portal.sudah-ekg-belum-panpus') }}" class="btn btn-sm btn-link text-warning text-decoration-underline fw-semibold">
                        Buka Form Sudah EKG Belum Panpus &rarr;
                    </a>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.status-choice-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetId = btn.dataset.target;
                    var value = btn.dataset.value;
                    var hiddenInput = document.getElementById(targetId);
                    if (hiddenInput) {
                        hiddenInput.value = value;
                    }
                    document.querySelectorAll('.status-choice-btn[data-target="' + targetId + '"]').forEach(function (sib) {
                        sib.classList.remove.apply(sib.classList, sib.dataset.activeClass.split(' '));
                        sib.classList.add.apply(sib.classList, sib.dataset.inactiveClass.split(' '));
                    });
                    btn.classList.remove.apply(btn.classList, btn.dataset.inactiveClass.split(' '));
                    btn.classList.add.apply(btn.classList, btn.dataset.activeClass.split(' '));
                });
            });
        });
    </script>
@endif
