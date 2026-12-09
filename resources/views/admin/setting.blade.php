@extends('layouts.admin')
@section('page','Blank page')
@section('style')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.5.0/flatpickr.min.css">
    <script src="https://cdn.tiny.cloud/1/ip0rkeafploig1u7xvh8y8bb0c7qg3gz1kesdzcwab09fnzx/tinymce/5/tinymce.min.js" referrerpolicy="origin"></script>
@endsection
@section('breadcrumb')
    <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard </a></li>
    <li><a href="#" class="breadcrumb-item nav-link disabled">/ </a></li>
    <li><a href="#" class="breadcrumb-item active nav-link active"> Setting</a></li>
@endsection
@section('content')
    <div class="container-fluid">
        @if ($message = Session::get('success'))
        <div class="row">
            <div class="col mt-3">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>{{ $message }}</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        </div>
        @endif
        @if ($message = Session::get('error'))
        <div class="row">
            <div class="col mt-3">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>{{ $message }}</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        </div>
        @endif
        <div class="row">
            <div class="col-md-12">
                <div class="white-box">
                    <form id="settingForm" action="{{ route('landing-page.update', $landingPage) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <table style="width: 100%">
                            <thead>
                                <tr>
                                    <td width="20%">Landing Page Heading :</td>
                                    <td width="70%"><input type="text" value="{{ $landingPage->lp_heading }}" name="lp_heading" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td width="20%">Judul Pilihan Santri :</td>
                                    <td width="70%"><input type="text" value="{{ $landingPage->lp_title_santri }}" name="lp_title_santri" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td width="20%">Judul Pilihan Reguler :</td>
                                    <td width="70%"><input type="text" value="{{ $landingPage->lp_title_reguler }}" name="lp_title_reguler" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td width="20%">Pendaftaran :</td>
                                    <td width="70%"><input type="text" value="{{ $landingPage->pendaftaran }}" name="pendaftaran" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td width="20%">Heading 1 :</td>
                                    <td width="70%"><input type="text" value="{{ $landingPage->heading_1 }}" name="heading_1" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td>Heading 2 :</td>
                                    <td><input type="text" value="{{ $landingPage->heading_2 }}" name="heading_2" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td>Content</td>
                                    <td><textarea name="content" id="example" rows="20">{{ $landingPage->content }}</textarea></td>
                                </tr>
                                <tr>
                                    <td>
                                        Tgl Lahir TERTUA
                                        <br><small class="text-muted">Batas paling AWAL / minimum &mdash; tanggal lahir kandidat tertua</small>
                                    </td>
                                    <td><input type="text" id="tertua" name="tertua" value="{{ \App\Support\BirthDate::formatYmd($landingPage->tertua) }}"
                                            class="form-control tgl-setting" placeholder="dd-mm-yyyy"></td>
                                </tr>
                                <tr>
                                    <td>
                                        Tgl Lahir TERMUDA
                                        <br><small class="text-muted">Batas paling AKHIR / maksimum &mdash; tanggal lahir kandidat termuda</small>
                                    </td>
                                    <td><input type="text" id="termuda" name="termuda" value="{{ \App\Support\BirthDate::formatYmd($landingPage->termuda) }}"
                                            class="form-control tgl-setting" placeholder="dd-mm-yyyy"></td>
                                </tr>
                                <tr>
                                    <td>
                                        Tahun Lulus SMA Batas Bawah
                                        <br><small class="text-muted">Batas paling awal / minimum tahun lulus SMA pada pilihan calon</small>
                                    </td>
                                    <td>
                                        <input type="number" id="tahun_lulus_min" name="tahun_lulus_min" 
                                            value="{{ old('tahun_lulus_min', $landingPage->tahun_lulus_min ?? 2017) }}" 
                                            class="form-control" placeholder="Contoh: 2017" min="2000" max="2100">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        Tahun Lulus SMA Batas Atas
                                        <br><small class="text-muted">Batas paling akhir / maksimum tahun lulus SMA pada pilihan calon</small>
                                    </td>
                                    <td>
                                        <input type="number" id="tahun_lulus_max" name="tahun_lulus_max" 
                                            value="{{ old('tahun_lulus_max', $landingPage->tahun_lulus_max ?? 2030) }}" 
                                            class="form-control" placeholder="Contoh: 2030" min="2000" max="2100">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        Format Nilai SMA
                                        <br><small class="text-muted">Pilih tahun yang menggunakan <b>Format Lama (2019)</b>.<br>Tahun yang tidak dicentang akan otomatis menggunakan <b>Format Baru (2020)</b>.</small>
                                    </td>
                                    <td>
                                        @php
                                            $selectedTahunLama = old('tahun_nilai_lama', $landingPage->tahun_nilai_lama_list ?? ['2017', '2018', '2019']);
                                            $minYearVal = old('tahun_lulus_min', $landingPage->tahun_lulus_min ?? 2017);
                                            $maxYearVal = old('tahun_lulus_max', $landingPage->tahun_lulus_max ?? 2030);
                                        @endphp
                                        <div id="tahun_nilai_container" class="p-3 border rounded bg-light" style="max-height: 250px; overflow-y: auto;">
                                            @for ($y = $minYearVal; $y <= $maxYearVal; $y++)
                                                @php $isOld = in_array((string)$y, $selectedTahunLama); @endphp
                                                <div class="form-check form-check-inline mb-2 me-3 tahun-item" data-year="{{ $y }}">
                                                    <input class="form-check-input tahun-nilai-checkbox" type="checkbox" 
                                                        name="tahun_nilai_lama[]" value="{{ $y }}" id="th_{{ $y }}"
                                                        {{ $isOld ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="th_{{ $y }}">
                                                        <span class="badge {{ $isOld ? 'bg-warning text-dark' : 'bg-secondary text-white' }} badge-year">
                                                            {{ $y }}
                                                        </span>
                                                        <small class="badge-status text-muted ms-1">({{ $isOld ? 'Format Lama' : 'Format Baru' }})</small>
                                                    </label>
                                                </div>
                                            @endfor
                                        </div>
                                        <div class="mt-2 text-muted small">
                                            <i class="fas fa-info-circle"></i> Centang = Format Lama (UN/Nilai 2019). Tidak dicentang = Format Baru (Rapor/Nilai 2020).
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        DIK
                                        <br><small class="text-muted">Tanggal mulai pendidikan (TMT DIK). Format: <b>dd/mm/yyyy</b></small>
                                    </td>
                                    <td>
                                        <input type="text" id="dik" name="dik"
                                            value="{{ \App\Support\BirthDate::formatYmd($landingPage->dik) }}"
                                            class="form-control dik-setting" placeholder="dd/mm/yyyy" autocomplete="off">
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        Batas Waktu Batalkan Validasi
                                        <br><small class="text-muted">Batas tanggal & waktu terakhir pembatalan validasi calon. Melewati batas ini, tombol "Batalkan validasi" pada halaman Hasil Validasi tidak akan muncul.</small>
                                    </td>
                                    <td>
                                        <input type="datetime-local" id="batas_waktu_batal_validasi" name="batas_waktu_batal_validasi" 
                                            value="{{ old('batas_waktu_batal_validasi', $landingPage->batas_waktu_batal_validasi ? date('Y-m-d\TH:i', strtotime($landingPage->batas_waktu_batal_validasi)) : '') }}" 
                                            class="form-control">
                                        <small class="text-muted">Kosongkan jika tidak ada pembatasan waktu batalkan validasi.</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        Handle Pendaftaran
                                        <br><small class="text-muted">Mengatur status pembukaan/penutupan validasi pendaftaran untuk sumber CABA dan CATA.</small>
                                    </td>
                                    <td>
                                        @php
                                            $currentStatusPendaftaran = old('status_pendaftaran', $landingPage->getStatusPendaftaranMode());
                                        @endphp
                                        <div class="p-3 border rounded bg-light">
                                            @foreach (\App\Models\Setting::statusPendaftaranOptions() as $value => $option)
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" name="status_pendaftaran"
                                                        id="status_pendaftaran_{{ $value }}" value="{{ $value }}"
                                                        {{ $currentStatusPendaftaran === $value ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="status_pendaftaran_{{ $value }}">
                                                        <strong>{{ $option['label'] }}</strong>
                                                        <br><small class="text-muted">{{ $option['description'] }}</small>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>KET UMUR</td>
                                    <td>
                                        <label for="perlihatkan">
                                            <input type="radio" class="custom-control-input" name="lihat_umur" value="1" id="perlihatkan" {{ $landingPage->lihat_umur==1?'checked':'' }}/> Perlihatkan
                                        </label>
                                        <label for="sembunyikan">
                                            <input type="radio" class="custom-control-input" name="lihat_umur" value="0" id="sembunyikan" {{ $landingPage->lihat_umur==0?'checked':'' }}/> Sembunyikan
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Label Ponpes</td>
                                    <td><input type="text" name="label_ponpes" value="{{ $landingPage->label_ponpes }}" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td>Label Alamat Ponpes</td>
                                    <td><input type="text" name="label_alamat_ponpes" value="{{ $landingPage->label_alamat_ponpes }}" class="form-control"></td>
                                </tr>
                                <tr>
                                    <td>Label Kabupaten Ponpes</td>
                                    <td><input type="text" name="label_kabupaten_ponpes" value="{{ $landingPage->label_kabupaten_ponpes }}" class="form-control"></td>
                                </tr>
                            </thead>
                        </table>
                        <button type="submit" class="btn btn-success mt-3"><i class="fas fa-save"></i> Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        flatpickr('.tgl-setting', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd-m-Y',
            allowInput: true,
        });

        flatpickr('.dik-setting', {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: true,
        });

        tinymce.init({
        selector: 'textarea',
        plugins: 'advlist autolink lists link image charmap print preview hr anchor pagebreak',
        toolbar_mode: 'floating',
    });

        // Dynamic year checkbox builder when min / max changes
        const minInput = document.getElementById('tahun_lulus_min');
        const maxInput = document.getElementById('tahun_lulus_max');
        const container = document.getElementById('tahun_nilai_container');

        function updateYearBadges() {
            container.querySelectorAll('.tahun-nilai-checkbox').forEach(function(cb) {
                const isChecked = cb.checked;
                const wrapper = cb.closest('.tahun-item');
                if (wrapper) {
                    const badge = wrapper.querySelector('.badge-year');
                    const status = wrapper.querySelector('.badge-status');
                    if (badge) {
                        badge.className = 'badge badge-year ' + (isChecked ? 'bg-warning text-dark' : 'bg-secondary text-white');
                    }
                    if (status) {
                        status.textContent = isChecked ? '(Format Lama)' : '(Format Baru)';
                    }
                }
            });
        }

        container.addEventListener('change', function(e) {
            if (e.target.classList.contains('tahun-nilai-checkbox')) {
                updateYearBadges();
            }
        });

        function refreshYearRange() {
            const min = parseInt(minInput.value, 10);
            const max = parseInt(maxInput.value, 10);
            if (isNaN(min) || isNaN(max) || min > max) return;

            // Collect current checked states
            const checkedYears = new Set();
            container.querySelectorAll('.tahun-nilai-checkbox:checked').forEach(function(cb) {
                checkedYears.add(cb.value);
            });

            container.innerHTML = '';
            for (let y = min; y <= max; y++) {
                const strY = String(y);
                const isChecked = checkedYears.has(strY);
                const itemDiv = document.createElement('div');
                itemDiv.className = 'form-check form-check-inline mb-2 me-3 tahun-item';
                itemDiv.dataset.year = strY;
                itemDiv.innerHTML = `
                    <input class="form-check-input tahun-nilai-checkbox" type="checkbox" 
                        name="tahun_nilai_lama[]" value="${strY}" id="th_${strY}" ${isChecked ? 'checked' : ''}>
                    <label class="form-check-label" for="th_${strY}">
                        <span class="badge badge-year ${isChecked ? 'bg-warning text-dark' : 'bg-secondary text-white'}">${strY}</span>
                        <small class="badge-status text-muted ms-1">(${isChecked ? 'Format Lama' : 'Format Baru'})</small>
                    </label>
                `;
                container.appendChild(itemDiv);
            }
        }

        minInput.addEventListener('change', refreshYearRange);
        maxInput.addEventListener('change', refreshYearRange);

        // Cegah tersimpan kalau batas TERTUA (min) lebih besar dari TERMUDA (max)
        document.getElementById('settingForm').addEventListener('submit', function(e) {
            var tertua = document.getElementById('tertua');
            var termuda = document.getElementById('termuda');
            if (tertua.value && termuda.value && tertua.value > termuda.value) {
                e.preventDefault();
                alert('Tidak dapat disimpan!\n\nTgl Lahir TERTUA (batas AWAL/minimum) harus lebih awal daripada Tgl Lahir TERMUDA (batas AKHIR/maksimum).');
                return;
            }

            var minLulus = parseInt(minInput.value, 10);
            var maxLulus = parseInt(maxInput.value, 10);
            if (!isNaN(minLulus) && !isNaN(maxLulus) && minLulus > maxLulus) {
                e.preventDefault();
                alert('Tidak dapat disimpan!\n\nTahun Lulus SMA Batas Bawah tidak boleh lebih besar dari Batas Atas.');
                return;
            }
        });
    </script>
@endsection
