@extends('layouts.admin')
@section('page', 'Data Administrasi')
@section('breadcrumb')
    <li><a href="#" class="breadcrumb-item nav-link">Pendaftaran </a></li>
    <li><a href="#" class="breadcrumb-item nav-link disabled">/ </a></li>
    <li><a href="#" class="breadcrumb-item active nav-link active"> Formulir</a></li>
@endsection
@section('style')
    {{-- cdn flatpickr --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.5.0/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
@endsection
@section('content')
    <style>
        label {
            margin-top: 5px;
        }
    </style>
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
        @if ($message = Session::get('danger'))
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
                <div class="alert alert-info py-2 px-3 mb-2" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="fas fa-info-circle fa-lg text-primary"></i>
                        <strong style="font-size: 15px;">Petunjuk Pengisian Formulir:</strong>
                    </div>
                    <div class="row g-1 small text-dark" style="font-weight: 700; font-size: 13.5px;">
                        <div class="col-12 col-md-6">&bull; Lengkapi semua data (isi tanda <kbd>-</kbd> jika tidak ada).</div>
                        <div class="col-12 col-md-6">&bull; Klik tombol <strong>Simpan Data</strong> di bagian paling bawah form.</div>
                        <div class="col-12 col-md-6">&bull; Data dapat diubah berkali-kali sebelum divalidasi.</div>
                        <div class="col-12 col-md-6">&bull; Harap simpan / unduh PDF setelah selesai mengisi formulir.</div>
                    </div>
                </div>
                <div class="white-box p-3">
                    @php
                        $candidateNo = $calon?->no_online ?: ($pokok->no_online ?? null);
                        $hasValidNo = !empty($candidateNo) && preg_match('~^082\.\d+/(?:BA|TA)$~i', trim((string) $candidateNo));
                        $isCalonValidated = ($isValidated ?? false)
                            || $hasValidNo
                            || request('from') === 'hasil-validasi';
                        $displayNoValidasi = $candidateNo ?: '-';
                    @endphp
                    @if ($isCalonValidated)
                        <div class="alert alert-warning border border-warning d-flex align-items-center mb-3 p-3 shadow-sm" role="alert">
                            <i class="fas fa-exclamation-triangle fa-2x text-warning me-3"></i>
                            <div>
                                <h6 class="alert-heading fw-bold mb-1 text-dark">Data Sudah Tervalidasi</h6>
                                <span>Data calon ini sudah divalidasi oleh <strong>{{ $validatorKodim ?? 'Kodim terkait' }}</strong> dengan nomor validasi <strong>{{ $displayNoValidasi }}</strong>@if (!empty($pokok->tanggal_validasi)) pada tanggal <strong>{{ $pokok->tanggal_validasi }}</strong>@endif.</span>
                            </div>
                        </div>
                    @endif
                    @if ($isCalonValidated)
                        <div class="alert alert-success d-flex justify-content-between align-items-center" role="alert">
                            <div>
                                <i class="fas fa-check-circle me-1"></i>
                                <strong>Status: Tervalidasi</strong> &mdash; Nomor Validasi: <strong>{{ $displayNoValidasi }}</strong>
                                @if (!empty($pokok->tanggal_validasi))
                                    ({{ $pokok->tanggal_validasi }})
                                @endif
                                @if (!empty($validatorKodim))
                                    &bull; Divalidasi oleh: <strong>{{ $validatorKodim }}</strong>
                                @endif
                                @if ($calon?->updated_at)
                                    &bull; Terakhir diedit: {{ date('d/m/Y H:i', strtotime($calon->updated_at)) }}
                                @endif
                            </div>
                            <span class="badge bg-success">TERVALIDASI</span>
                        </div>
                    @elseif ($adminReview ?? false)
                        <div class="alert alert-warning d-flex justify-content-between align-items-center" role="alert">
                            <div>
                                <i class="fas fa-info-circle me-1"></i>
                                <strong>Status: Belum Validasi</strong> &mdash; Silakan cek data, perbaiki jika perlu, lalu klik <strong>{{ ($isValidationBlocked ?? false) ? 'Update' : 'Validasi' }}</strong>.
                                @if ($status == 1 && $calon->updated_at)
                                    &bull; Terakhir diedit: {{ date('d/m/Y H:i', strtotime($calon->updated_at)) }}
                                @endif
                            </div>
                            <span class="badge bg-warning text-dark">BELUM VALIDASI</span>
                        </div>
                        @if ($isValidationBlocked ?? false)
                            <div class="alert alert-danger d-flex align-items-center" role="alert">
                                <i class="fas fa-ban me-2"></i>
                                <div>{{ $validationBlockedMessage }}</div>
                            </div>
                        @endif
                    @elseif ($status == 1)
                        <div class="alert alert-success" role="alert">
                            Terakhir di edit {{ date('d/m/Y H:i', strtotime($calon->updated_at)) }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                            <strong class="text-danger">Silahkan cek data kembali, pastikan data sesuai !</strong>
                        </div>
                    @endif
                    <form id="calon-formulir-form" action="{{ ($adminReview ?? false) ? route('calon.verify.update', $calon->id) : route('calon.form.store') }}" method="post" novalidate>
                        @csrf
                        @if ($adminReview ?? false) @method('PUT') @endif
                        <input type="hidden" name="pokok_id" value="{{ $pokok->id }}">
                        <input type="hidden" name="status" value="{{ $status }}">
                        <input type="hidden" name="calon_id" value="{{ $calon != null ? $calon->id : 0 }}">
                        <input type="hidden" name="from" value="{{ request('from') }}">
                        <div class="accordion" id="accordionPanelsStayOpenExample">
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="panelsStayOpen-headingOne">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#panelsStayOpen-collapseOne" aria-expanded="true"
                                        aria-controls="panelsStayOpen-collapseOne">
                                        Data diri
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseOne" class="accordion-collapse collapse show"
                                    aria-labelledby="panelsStayOpen-headingOne">
                                    <div class="accordion-body">
                                        @include('calon.component.data_diri', [
                                            'dik' => $setting->dik,
                                            'calon' => $calon,
                                            'setting' => $setting,
                                        ])
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="panelsStayOpen-headingTwo">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#panelsStayOpen-collapseTwo" aria-expanded="false"
                                        aria-controls="panelsStayOpen-collapseTwo">
                                        Pendidikan
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseTwo" class="accordion-collapse collapse"
                                    aria-labelledby="panelsStayOpen-headingTwo">
                                    <div class="accordion-body">
                                        @include('calon.component.pendidikan', [
                                            'pendidikan' => $pendidikan,
                                            'calon' => $calon,
                                        ])
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="panelsStayOpen-headingThree">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#panelsStayOpen-collapseThree" aria-expanded="false"
                                        aria-controls="panelsStayOpen-collapseThree">
                                        Orang tua / wali
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseThree" class="accordion-collapse collapse"
                                    aria-labelledby="panelsStayOpen-headingThree">
                                    <div class="accordion-body">
                                        @include('calon.component.wali', [
                                            'wali' => $wali,
                                            'calon' => $calon,
                                        ])
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="panelsStayOpen-headingFour">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#panelsStayOpen-collapseFour" aria-expanded="false"
                                        aria-controls="panelsStayOpen-collapseFour">
                                        Lain -lain
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseFour" class="accordion-collapse collapse"
                                    aria-labelledby="panelsStayOpen-headingFour">
                                    <div class="accordion-body">
                                        @include('calon.component.lain', ['calon' => $calon])
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 my-3">
                            @if ($adminReview ?? false)
                                <button type="submit" class="btn btn-success me-2">
                                    <i class="fas fa-save me-1"></i> Update
                                </button>
                                @if (!$isCalonValidated && !($isValidationBlocked ?? false))
                                    <button type="submit" formaction="{{ route('calon.verify.submit', $calon->id) }}" formmethod="post" class="btn btn-primary me-2" onclick="return confirm('Apakah Anda yakin ingin memvalidasi calon ini?')">
                                        <i class="fas fa-check-circle me-1"></i> Validasi
                                    </button>
                                @endif
                                @if ($isCalonValidated)
                                    <a href="{{ route('calon.print', $calon->id) }}" target="_blank" class="btn btn-info text-white">
                                        <i class="fas fa-print me-1"></i> Cetak
                                    </a>
                                @endif
                            @else
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i> {{ $status == 0 ? 'Simpan' : 'Update' }} data
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    {{-- cdn flatpickr --}}
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="{{ asset('js/umur1.js') }}?v={{ filemtime(public_path('js/umur1.js')) }}"></script>
    <script>
        function syncKabLainya() {
            const val = ($('#select-kab').val() || '').toString().trim().toLowerCase();
            const isLainya = val === 'lainya' || val === 'lainnya';
            $('#kab-lainya-wrapper').toggle(isLainya);
            $('#input-kab-lainya').prop('required', isLainya);
            if (!isLainya) {
                $('#input-kab-lainya').val('');
            }
        }

        $(document).ready(function() {
            if ($('#select-kab').length && typeof $.fn.select2 !== 'undefined') {
                $('#select-kab').select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Pilih Kabupaten/Kota',
                    allowClear: true,
                    width: '100%'
                });
                $(document).on('select2:open', function() {
                    const searchField = document.querySelector('.select2-search__field');
                    if (searchField) {
                        searchField.focus();
                    }
                });
            }

            $('#select-kab').on('change', syncKabLainya);
            syncKabLainya();
        });

        function syncUmurFromBirthDate(lhrInput) {
            var lhr = parseDateValue(lhrInput);
            if (!lhr) {
                return;
            }
            var dik = {!! json_encode($setting->dik) !!};
            var result = ageCalculator(lhr, dik);
            if (!result[1]) {
                return;
            }
            $('#umr').val(result[0]);
            var date = result[1];
            var termuda = {!! json_encode($setting->termuda) !!};
            var tertua = {!! json_encode($setting->tertua) !!};
            const now = new Date(lhr.getFullYear(), lhr.getMonth(), lhr.getDate()).getTime();
            const min = tertua ? new Date(tertua + 'T00:00:00').getTime() : null;
            const max = termuda ? new Date(termuda + 'T00:00:00').getTime() : null;
            if ((min === null || now >= min) && (max === null || now <= max)) {
                var a = 'Umur memenuhi persyaratan';
            } else {
                var a = 'Umur tidak memenuhi persyaratan';
            }
            $('#ket-umr').val(a);
            $('#u_thn').val(date.years);
            $('#u_bln').val(date.months);
            $('#u_hri').val(date.days);
        }

        // flatpickr init
        if (typeof flatpickr !== 'undefined') {
            flatpickr('#lhr', {
                dateFormat: 'd-m-Y',
                defaultDate: @json(\App\Support\BirthDate::formatOrNull(old('calon.tgl_lahir', $calon?->tgl_lahir ?: $pokok?->tgl_lahir))),
                maxDate: 'today',
                allowInput: true,
                onReady: function(selectedDates, dateStr) {
                    syncUmurFromBirthDate(selectedDates[0] || dateStr || $('#lhr').val());
                },
                onChange: function(selectedDates, dateStr) {
                    syncUmurFromBirthDate(selectedDates[0] || dateStr);
                }
            });
        }

        $('#lhr').on('change', function() {
            syncUmurFromBirthDate($(this).val());
        });

        $(document).ready(function() {
            syncUmurFromBirthDate($('#lhr').val());
            syncNilaiSections();
        });

        $('input').focusout(function() {
            // Uppercase-ize contents
            this.value = this.value.toLocaleUpperCase();
        });
        @php
            $tahunNilaiLama = $setting && is_array($setting->tahun_nilai_lama)
                ? array_map('intval', $setting->tahun_nilai_lama)
                : [2017, 2018, 2019];
        @endphp
        const tahunNilaiLama = {!! json_encode($tahunNilaiLama) !!};

        function syncNilaiSections() {
            const rawYear = $('#lulus').val();
            const year = parseInt(rawYear, 10);
            const show2019 = year > 0 && tahunNilaiLama.includes(year);
            const show2020 = year > 0 && !tahunNilaiLama.includes(year);
            $('#2019').toggle(show2019);
            $('#tg-HMKiy').toggle(show2020);
            $('#2019 input[name^="nilai2019["]').prop('required', false);
            $('#2019 input[name="nilai2019[ind]"], #2019 input[name="nilai2019[ing]"], #2019 input[name="nilai2019[mtk]"]').prop('required', show2019);
            $('#tg-HMKiy input[data-required-if-visible]').prop('required', show2020);
        }
        $('#lulus').on('change', syncNilaiSections);
        syncNilaiSections();

        const calonForm = document.getElementById('calon-formulir-form');
        if (calonForm) {
            let lastSubmitter = null;
            calonForm.querySelectorAll('button[type="submit"]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    lastSubmitter = this;
                });
            });

            calonForm.addEventListener('submit', function(event) {
                event.preventDefault();
                syncNilaiSections();
                syncKabLainya();
                const kabLainyaInput = document.getElementById('input-kab-lainya');
                if (kabLainyaInput && kabLainyaInput.required) {
                    kabLainyaInput.value = kabLainyaInput.value.trim();
                }
                const invalid = calonForm.querySelector(':invalid');
                if (invalid) {
                    const panel = invalid.closest('.accordion-collapse');
                    if (panel && !panel.classList.contains('show')) {
                        bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).show();
                    }
                    setTimeout(function() {
                        invalid.focus();
                        invalid.reportValidity();
                    }, panel ? 250 : 0);
                    return;
                }
                const submitter = event.submitter || lastSubmitter;
                const methodOverride = calonForm.querySelector('input[name="_method"]');
                if (submitter && submitter.hasAttribute('formaction')) {
                    calonForm.action = submitter.formAction || submitter.getAttribute('formaction');
                    if (methodOverride) methodOverride.value = (submitter.getAttribute('formmethod') || 'POST').toUpperCase();
                } else {
                    calonForm.action = "{{ ($adminReview ?? false) ? route('calon.verify.update', $calon->id) : route('calon.form.store') }}";
                    if (methodOverride) methodOverride.value = "{{ ($adminReview ?? false) ? 'PUT' : 'POST' }}";
                }
                calonForm.submit();
            });
        }

        // $('#lhr').change(function (e) {
        //     var lhr = $(this).val();
        //     var dik = $('#dik').val();
        //     var result = ageCalculator(lhr,dik);
        //     $('#umr').val(result[0]);
        //     var date = result[1];
        //     var a = ageValidation(date);
        //     $('#ket-umr').val(a);
        //     console.log(date.years);
        //     $('#u_thn').val(date.years);
        //     $('#u_bln').val(date.months);
        //     $('#u_hri').val(date.days);
        // });

        $('#jab_a').hide();
        $('#jab_i').hide();
        $('#jab_wa').hide();
        $('#jab_wi').hide();

        $('input[name=jab_a]').change(function() {
            var val = $(this).val();
            if (val == 'true') {
                $('#jab_a').show();
            } else {
                $('#jab_a').hide();
            }
        });
        $('input[name=jab_wa]').change(function() {
            var val = $(this).val();
            if (val == 'true') {
                $('#jab_wa').show();
            } else {
                $('#jab_wa').hide();
            }
        });
        $('input[name=jab_i]').change(function() {
            var val = $(this).val();
            if (val == 'true') {
                $('#jab_i').show();
            } else {
                $('#jab_i').hide();
            }
        });
        $('input[name=jab_wi]').change(function() {
            var val = $(this).val();
            if (val == 'true') {
                $('#jab_wi').show();
            } else {
                $('#jab_wi').hide();
            }
        });

        // $('#kerja').hide();
        $(".pernah_kerja").change(function(e) {
            let val = $(".pernah_kerja:checked").val();
            if ((val || '').toLowerCase() == 'ya') {
                $('#kerja').show();
            } else {
                $('#kerja').hide();
            }
        });

        function kerja() {
            let val = $(".pernah_kerja:checked").val();
            if ((val || '').toLowerCase() == 'ya') {
                $('#kerja').show();
            } else {
                $('#kerja').hide();
            }
        }

        kerja();
    </script>

@endsection
