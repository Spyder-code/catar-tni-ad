<div class="form-group row">
    <div class="col-sm">
        <label>No Validasi</label>
        <input type="text" class="form-control"
            value="{{ $calon?->no_online ?: ($pokok?->no_online ?? '') }}"
            placeholder="-" disabled>
    </div>
    <div class="col-sm">
        <label>No Animo</label>
        <input type="text" class="form-control"
            value="{{ $pokok?->no_animo ?? '' }}"
            placeholder="-" disabled>
    </div>
</div>
<div class="form-group row">
    <div class="col-sm">
        <label>Nama</label>
        @error('calon.nama')
            <div>
                <strong class="text-danger small">Nama tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('calon.nama') autofocus @enderror type="text" style="text-transform: uppercase"
            name="calon[nama]" class="form-control validate-symbol" {{ ($adminReview ?? false) ? '' : 'readonly' }}
            value="{{ old('calon.nama', $calon?->nama ?: ($pokok?->nama ?? '')) }}" placeholder="AHMAD YANI">
    </div>
    <div class="col-sm">
        <label>No. Kartu Keluarga</label>
        @error('calon.no_kk')
            <div>
                <strong class="text-danger small">No.Kartu Keluarga tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('calon.no_kk') autofocus @enderror type="text" style="text-transform: uppercase"
            name="calon[no_kk]" class="form-control" onkeypress="return this.value.length < 18;"
            oninput="if(this.value.length>=18) { this.value = this.value.slice(0,18); }"
            value="{{ old('calon.no_kk', $calon?->no_kk ?? '') }}"
            placeholder="3516012304950001">
    </div>
    <div class="col-sm">
        <label>No KTP</label>
        @error('calon.ktp')
            <div>
                <strong class="text-danger small">{{ $message }}</strong>
            </div>
        @enderror
        @php
            $calonKtpDigits = preg_replace('/\D+/', '', (string) ($calon?->ktp ?? ''));
            $pokokNikDigits = preg_replace('/\D+/', '', (string) ($pokok?->nik ?? ''));
            $defaultKtp = $calonKtpDigits !== '' ? substr($calonKtpDigits, 0, 16) : substr($pokokNikDigits, 0, 16);
        @endphp
        <input @error('calon.ktp') autofocus @enderror type="number" name="calon[ktp]" class="form-control ktp"
            onkeypress="return this.value.length < 16;"
            oninput="if(this.value.length>=16) { this.value = this.value.slice(0,16); }"
            value="{{ old('calon.ktp', $defaultKtp) }}"
            placeholder="3516010101010001">
    </div>
</div>
<div class="form-group row">
    <div class="col-sm">
        <label>Tempat lahir</label>
        @error('calon.tem_lahir')
            <div>
                <strong class="text-danger small">Tempat lahir tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('calon.tem_lahir') autofocus @enderror type="text" style="text-transform: uppercase"
            name="calon[tem_lahir]" class="form-control validate-symbol"
            value="{{ old('calon.tem_lahir', $calon?->tem_lahir ?: ($pokok?->tem_lahir ?? '')) }}" placeholder="MOJOKERTO">
    </div>
    <div class="col-sm">
        <label>Tanggal lahir <small>(DD-MM-YYYY)</small></label>
        @error('calon.tgl_lahir')
            <div>
                <strong class="text-danger small">Tanggal lahir tidak boleh kosong</strong>
            </div>
        @enderror
        @php
            $resolvedTglLahir = \App\Support\BirthDate::formatOrNull(old('calon.tgl_lahir', $calon?->tgl_lahir ?: $pokok?->tgl_lahir));
            $parsedResolvedTglLahir = \App\Support\BirthDate::parse($resolvedTglLahir);
            $computedAge = $parsedResolvedTglLahir ? \App\Support\Age::between($parsedResolvedTglLahir, $dik) : null;
            $initialUmr = old('calon.umr', $calon?->umr ?: ($computedAge ? \App\Support\Age::label($computedAge) : ''));
            $initialUHri = old('calon.u_hri', $calon?->u_hri ?? ($computedAge ? (string) $computedAge['days'] : ''));
            $initialUBln = old('calon.u_bln', $calon?->u_bln ?? ($computedAge ? (string) $computedAge['months'] : ''));
            $initialUThn = old('calon.u_thn', $calon?->u_thn ?? ($computedAge ? (string) $computedAge['years'] : ''));
            $initialKetUmr = old('calon.ket_umr', $calon?->ket_umr ?: ($parsedResolvedTglLahir ? \App\Support\Age::requirementLabel($parsedResolvedTglLahir, $setting) : ''));
        @endphp
        <input @error('calon.tgl_lahir') autofocus @enderror type="text" id="lhr" name="calon[tgl_lahir]"
            class="form-control"
            value="{{ $resolvedTglLahir }}"
            placeholder="17-08-2005">
    </div>
    <div class="col-sm">
        <label>DIK <small>(DD/MM/YYYY)</small></label>
        <input type="text" class="form-control" value="{{ \App\Support\BirthDate::formatDmySlash($dik) ?? '-' }}"
            placeholder="dd/mm/yyyy" readonly>
        <input type="hidden" id="dik" name="calon[dik]" value="{{ \App\Support\BirthDate::formatYmd($dik) }}">
    </div>
</div>
@if ($setting->lihat_umur == 1)
    <div class="form-group row">
        <div class="col-sm">
            <label>Umur</label>
            <input type="text" style="text-transform: uppercase"
                value="{{ $initialUmr }}" id="umr" name="calon[umr]" readonly
                class="form-control" placeholder="19 TAHUN">
        </div>
        <div class="col-4">
            <label>Hari</label>
            <input type="text" style="text-transform: uppercase" readonly
                value="{{ $initialUHri }}" id="u_hri" name="calon[u_hri]"
                class="form-control" placeholder="15">
        </div>
        <div class="col-4">
            <label>Bulan</label>
            <input type="text" style="text-transform: uppercase" readonly
                value="{{ $initialUBln }}" id="u_bln" name="calon[u_bln]"
                class="form-control" placeholder="6">
        </div>
        <div class="col-4">
            <label>Tahun</label>
            <input type="text" style="text-transform: uppercase" readonly
                value="{{ $initialUThn }}" id="u_thn" name="calon[u_thn]"
                class="form-control" placeholder="19">
        </div>
        <div class="col-sm">
            <label>Keterangan Umur</label>
            <input type="text" style="text-transform: uppercase"
                value="{{ $initialKetUmr }}" id="ket-umr" name="calon[ket_umr]"
                readonly class="form-control" >
        </div>
    </div>
@else
    <div class="form-group row">
        <input type="hidden" style="text-transform: uppercase"
            value="{{ $initialUmr }}" id="umr" name="calon[umr]" readonly
            class="form-control">
        <input type="hidden" style="text-transform: uppercase" readonly
            value="{{ $initialUHri }}" id="u_hri" name="calon[u_hri]"
            class="form-control">
        <input type="hidden" style="text-transform: uppercase" readonly
            value="{{ $initialUThn }}" id="u_thn" name="calon[u_thn]"
            class="form-control">
        <input type="hidden" style="text-transform: uppercase"
            value="{{ $initialKetUmr }}" id="ket-umr" name="calon[ket_umr]"
            readonly class="form-control">
        <input type="hidden" style="text-transform: uppercase" readonly
            value="{{ $initialUBln }}" id="u_bln" name="calon[u_bln]"
            class="form-control">
    </div>
@endif
<div class="form-group row">
    <div class="col-sm">
        <label>Suku</label>
        @error('calon.suku')
            <div>
                <strong class="text-danger small">Suku tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('calon.suku') autofocus @enderror type="text" style="text-transform: uppercase"
            name="calon[suku]" class="form-control validate-symbol"
            value="{{ old('calon.suku', $calon?->suku ?: ($pokok?->suku ?? '')) }}" placeholder="JAWA">
    </div>
    <div class="col-sm">
        <label>Agama</label>
        @error('calon.agama')
            <div>
                <strong class="text-danger small">Agama tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('calon.agama') autofocus @enderror type="text" style="text-transform: uppercase"
            name="calon[agama]" class="form-control validate-symbol"
            value="{{ old('calon.agama', $calon?->agama ?: ($pokok?->agama ?? '')) }}" placeholder="ISLAM">
    </div>
</div>
<div class="form-group row">
    <div class="col-12 col-md-3 col-sm-6 mb-2">
        <label>Tinggi Badan (cm)</label>
        @error('calon.tb')
            <div>
                <strong class="text-danger small">Tinggi badan tidak valid</strong>
            </div>
        @enderror
        <input type="number" name="calon[tb]" class="form-control"
            value="{{ old('calon.tb', $calon != null && $calon->tb !== null ? $calon->tb : ($pokok != null ? $pokok->tb : '')) }}"
            placeholder="168" min="100" max="250">
    </div>
    <div class="col-12 col-md-3 col-sm-6 mb-2">
        <label>Berat Badan (kg)</label>
        @error('calon.bb')
            <div>
                <strong class="text-danger small">Berat badan tidak valid</strong>
            </div>
        @enderror
        <input type="number" name="calon[bb]" class="form-control"
            value="{{ old('calon.bb', $calon != null && $calon->bb !== null ? $calon->bb : ($pokok != null ? $pokok->bb : '')) }}"
            placeholder="60" min="30" max="200">
    </div>
    <div class="col-12 col-md-3 col-sm-6 mb-2">
        <label>Tindik</label>
        @error('calon.tindik')
            <div>
                <strong class="text-danger small">Tindik tidak valid</strong>
            </div>
        @enderror
        @php
            $currentTindik = old('calon.tindik', $calon != null ? $calon->tindik : 'Tidak Ada');
            $isTindikAda = in_array(strtolower(trim((string)$currentTindik)), ['ada', 'ya', 'true', '1']);
        @endphp
        <select name="calon[tindik]" class="form-control form-select">
            <option value="Tidak Ada" {{ !$isTindikAda ? 'selected' : '' }}>Tidak Ada</option>
            <option value="Ada" {{ $isTindikAda ? 'selected' : '' }}>Ada</option>
        </select>
    </div>
    <div class="col-12 col-md-3 col-sm-6 mb-2">
        <label>Tato</label>
        @error('calon.tatto')
            <div>
                <strong class="text-danger small">Tato tidak valid</strong>
            </div>
        @enderror
        @php
            $currentTatto = old('calon.tatto', $calon != null ? $calon->tatto : 'Tidak Ada');
            $isTattoAda = in_array(strtolower(trim((string)$currentTatto)), ['ada', 'ya', 'true', '1']);
        @endphp
        <select name="calon[tatto]" class="form-control form-select">
            <option value="Tidak Ada" {{ !$isTattoAda ? 'selected' : '' }}>Tidak Ada</option>
            <option value="Ada" {{ $isTattoAda ? 'selected' : '' }}>Ada</option>
        </select>
    </div>
</div>
<div class="form-group row">
    <div class="col-sm-8">
        <label>Jalan</label>
        @error('calon.alamat')
            <div>
                <strong class="text-danger small">Jalan tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('calon.alamat') autofocus @enderror type="text" style="text-transform: uppercase"
            name="calon[alamat]" class="form-control validate-symbol"
            value="{{ old('calon.alamat', $calon?->alamat ?: ($pokok?->alamat_c ?? '')) }}"
            placeholder="JL. GAJAH MADA NO. 45">
    </div>
    <div class="col">
        <label>RT</label>
        @error('calon.rt')
            <div>
                <strong class="text-danger small">RT tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="number" onkeypress="return this.value.length < 3;"
            oninput="if(this.value.length>=3) { this.value = this.value.slice(0,3); }" name="calon[rt]"
            class="form-control" value="{{ $calon != null ? $calon->rt : old('calon.rt') }}"
            placeholder="001">
    </div>
    <div class="col">
        <label>RW</label>
        @error('calon.rw')
            <div>
                <strong class="text-danger small">RW tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="number" onkeypress="return this.value.length < 3;"
            oninput="if(this.value.length>=3) { this.value = this.value.slice(0,3); }" name="calon[rw]"
            class="form-control" value="{{ $calon != null ? $calon->rw : old('calon.rw') }}"
            placeholder="002">
    </div>
    <div class="col">
        <label>No rumah</label>
        @error('calon.no')
            <div>
                <strong class="text-danger small">No rumah tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="calon[no]" class="form-control"
            value="{{ $calon != null ? $calon->no : old('calon.no') }}"
            placeholder="12A">
    </div>
</div>
<div class="form-group row">
    <div class="col">
        <label>Dusun</label>
        @error('calon.dsn')
            <div>
                <strong class="text-danger small">Dusun tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="calon[dsn]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->dsn : old('calon.dsn') }}"
            placeholder="KEDUNGKLINTER">
    </div>
    <div class="col-sm">
        <label>Desa</label>
        @error('calon.ds')
            <div>
                <strong class="text-danger small">Desa tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="calon[ds]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->ds : old('calon.ds') }}"
            placeholder="KEDUNGMANGU">
    </div>
    <div class="col">
        <label>Kecamatan</label>
        @error('calon.kec')
            <div>
                <strong class="text-danger small">Kecamatan tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="calon[kec]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->kec : old('calon.kec') }}"
            placeholder="PUNGGING">
    </div>
    <div class="col">
        <label>Kabupaten/Kota</label>
        @error('calon.kab')
            <div>
                <strong class="text-danger small">Kabupaten/Kota tidak boleh kosong</strong>
            </div>
        @enderror
        @php
            $daftarKab = [
                'Kota Batu', 'Kota Blitar', 'Kota Kediri', 'Kota Madiun', 'Kota Malang',
                'Kota Mojokerto', 'Kota Pasuruan', 'Kota Probolinggo', 'Kota Surabaya',
                'Kabupaten Bangkalan', 'Kabupaten Banyuwangi', 'Kabupaten Blitar',
                'Kabupaten Bojonegoro', 'Kabupaten Bondowoso', 'Kabupaten Gresik',
                'Kabupaten Jember', 'Kabupaten Jombang', 'Kabupaten Kediri',
                'Kabupaten Lamongan', 'Kabupaten Lumajang', 'Kabupaten Madiun',
                'Kabupaten Magetan', 'Kabupaten Malang', 'Kabupaten Mojokerto',
                'Kabupaten Nganjuk', 'Kabupaten Ngawi', 'Kabupaten Pacitan',
                'Kabupaten Pamekasan', 'Kabupaten Pasuruan', 'Kabupaten Ponorogo',
                'Kabupaten Probolinggo', 'Kabupaten Sampang', 'Kabupaten Sidoarjo',
                'Kabupaten Situbondo', 'Kabupaten Sumenep', 'Kabupaten Trenggalek',
                'Kabupaten Tuban', 'Kabupaten Tulungagung',
            ];
            $selectedKabRaw = trim((string) old('calon.kab', $calon?->kab ?? ''));
            $matchedDaftarKab = null;
            foreach ($daftarKab as $item) {
                if (strcasecmp($selectedKabRaw, $item) === 0) {
                    $matchedDaftarKab = $item;
                    break;
                }
            }
            $isExplicitLainya = in_array(strtolower($selectedKabRaw), ['lainya', 'lainnya'], true);
            $isCustomKab = $selectedKabRaw !== '' && $matchedDaftarKab === null && !$isExplicitLainya;
            $isLainya = $isExplicitLainya || $isCustomKab;
            $customKabValue = old('calon.kab_lainya', $isCustomKab ? $selectedKabRaw : '');
        @endphp
        <select name="calon[kab]" id="select-kab" class="form-select select2">
            <option value="">Pilih Kabupaten/Kota</option>
            @foreach ($daftarKab as $item)
                <option value="{{ $item }}" {{ $matchedDaftarKab === $item ? 'selected' : '' }}>{{ $item }}</option>
            @endforeach
            <option value="Lainya" {{ $isLainya ? 'selected' : '' }}>Lainya</option>
        </select>
    </div>
</div>
<div class="form-group row" id="kab-lainya-wrapper" style="{{ $isLainya ? '' : 'display: none;' }}">
    <div class="col-12">
        <label for="input-kab-lainya">Tuliskan kabupatenmu selain kabupaten diatas</label>
        @error('calon.kab_lainya')
            <div>
                <strong class="text-danger small">{{ $message }}</strong>
            </div>
        @enderror
        <input @error('calon.kab_lainya') autofocus @enderror
            type="text"
            id="input-kab-lainya"
            name="calon[kab_lainya]"
            class="form-control validate-symbol"
            style="text-transform: uppercase"
            value="{{ $customKabValue }}"
            placeholder="KABUPATEN SLEMAN"
            {{ $isLainya ? 'required' : '' }}>
    </div>
</div>
<div class="form-group row">
    <div class="col">
        <label>No telphone</label>
        @error('calon.telp')
            <div>
                <strong class="text-danger small">No telephone tidak boleh kosong</strong>
            </div>
        @enderror
        @php
            $pokokTelpDigits = preg_replace('/\D+/', '', (string) ($pokok?->no_telp_wa ?? ''));
            if (str_starts_with($pokokTelpDigits, '628')) {
                $pokokTelpDigits = '0' . substr($pokokTelpDigits, 2);
            }
            $defaultCalonTelp = $calon?->telp ?: substr($pokokTelpDigits, 0, 15);
        @endphp
        <input type="number" onkeypress="return this.value.length < 15;"
            oninput="if(this.value.length>=15) { this.value = this.value.slice(0,15); }" name="calon[telp]"
            class="form-control" value="{{ old('calon.telp', $defaultCalonTelp) }}"
            placeholder="081234567890">
    </div>
    <div class="col-sm">
        <label>Daftar ke</label>
        @error('calon.daftar_ke')
            <div>
                <strong class="text-danger small">Daftar Ke- tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="number" name="calon[daftar_ke]" class="form-control"
            value="{{ $calon != null ? $calon->daftar_ke : old('calon.daftar_ke') }}"
            placeholder="1">
    </div>
    <div class="col-sm">
        <label>Aspek tidak lulus</label>
        @error('calon.aspek_tl')
            <div>
                <strong class="text-danger small">Aspek tidak lulus tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="calon[aspek_tl]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->aspek_tl : old('calon.aspek_tl') }}"
            placeholder="KESEHATAN (ATAU -)">
    </div>
    <div class="col-sm">
        <label>Keahlian</label>
        @error('calon.keahlian')
            <div>
                <strong class="text-danger small">Keahlian tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="calon[keahlian]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->keahlian : old('calon.keahlian') }}"
            placeholder="KOMPUTER, BELADIRI">
    </div>
</div>
<div class="form-group row">
    <div class="col">
        <label>Prestasi Propinsi</label>
        <input type="text" style="text-transform: uppercase" name="calon[prestasi_provinsi]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->prestasi_provinsi : old('calon.prestasi_provinsi') }}"
            placeholder="JUARA 1 PENCAK SILAT">
    </div>
    <div class="col">
        <label>Prestasi Nasional</label>
        <input type="text" style="text-transform: uppercase" name="calon[prestasi_nasional]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->prestasi_nasional : old('calon.prestasi_nasional') }}"
            placeholder="JUARA 2 RENANG">
    </div>
</div>
<div class="form-group row">
    <div class="col-12 col-md-3">
        <label>Email</label>
        <input type="text" name="calon[email]" class="form-control"
            value="{{ old('calon.email', $calon?->email ?: ($pokok?->email ?? '')) }}"
            placeholder="ahmadyani@gmail.com">
    </div>
    <div class="col-12 col-md-3">
        <label>Hobi</label>
        <input type="text" style="text-transform: uppercase" name="calon[hobi]"
            class="form-control validate-symbol" value="{{ $calon != null ? $calon->hobi : old('calon.hobi') }}"
            placeholder="SEPAK BOLA">
    </div>
    <div class="col-12 col-md-6">
        <label>Motivasi Daftar</label>
        <input type="text" style="text-transform: uppercase" name="calon[motifasi]"
            class="form-control validate-symbol" value="{{ $calon != null ? $calon->motifasi : old('calon.motifasi') }}"
            placeholder="MENGABDI KEPADA NEGARA DAN MENJADI PRAJURIT TNI AD">
    </div>
</div>
<div class="form-group row">
    <div class="col-12 col-md-4">
        <label>Apakah pernah bekerja?</label>
        <div class="form-check">
            <input class="form-check-input pernah_kerja" type="radio" name="calon[pernah_kerja]"
                id="exampleRadios1" value="YA"
                {{ $calon != null ? ($calon->pernah_kerja == 'YA' ? 'checked' : '') : (old('calon.pernah_kerja') == 'YA' ? 'checked' : '') }}>
            <label class="form-check-label" for="exampleRadios1">YA</label>
        </div>
        <div class="form-check">
            <input class="form-check-input pernah_kerja" type="radio" name="calon[pernah_kerja]"
                id="exampleRadios2" value="TIDAK"
                {{ $calon != null ? ($calon->pernah_kerja == 'TIDAK' ? 'checked' : '') : (old('calon.pernah_kerja') == 'TIDAK' ? 'checked' : '') }}>
            <label class="form-check-label" for="exampleRadios2">TIDAK</label>
        </div>
    </div>
    <div class="col-12 col-md-8">
        <div class="row" id="kerja">
            <div class="col-12 mb-2">
                <label>Pernah kerja dimana</label>
                <input type="text" style="text-transform: uppercase" name="calon[tempat_kerja]"
                    class="form-control validate-symbol"
                    value="{{ $calon != null ? $calon->tempat_kerja : old('calon.tempat_kerja') }}"
                    placeholder="PT. MAJU BERSAMA">
            </div>
            <div class="col-12 mb-2">
                <label>Berapa lama kerja</label>
                <input type="text" style="text-transform: uppercase" name="calon[lama_kerja]"
                    class="form-control validate-symbol"
                    value="{{ $calon != null ? $calon->lama_kerja : old('calon.lama_kerja') }}"
                    placeholder="1 TAHUN">
            </div>
        </div>
    </div>
</div>
