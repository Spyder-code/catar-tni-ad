<div class="form-group row">
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>NISN SD</label>
        @error('pendidikan.nisnsd')
            <div>
                <strong class="text-danger small">NISN SD tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="number" style="text-transform: uppercase" @error('pendidikan.nisnsd') autofocus @enderror
            name="pendidikan[nisnsd]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->nisnsd : old('pendidikan.nisnsd') }}"
            onkeypress="return this.value.length < 10;"
            oninput="if(this.value.length>=10) { this.value = this.value.slice(0,10); }"
            placeholder="0051234567">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>SD</label>
        @error('pendidikan.sd')
            <div>
                <strong class="text-danger small">SD tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" @error('pendidikan.sd') autofocus @enderror
            name="pendidikan[sd]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->sd : old('pendidikan.sd') }}"
            placeholder="SDN 1 MOJOKERTO">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Tahun lulus SD</label>
        @error('pendidikan.l_sd')
            <div>
                <strong class="text-danger small">Tahun lulus SD tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('pendidikan.l_sd') autofocus @enderror onkeypress="return this.value.length < 4;"
            oninput="if(this.value.length>=4) { this.value = this.value.slice(0,4); }" type="number"
            name="pendidikan[l_sd]" class="form-control"
            value="{{ $pendidikan != null ? $pendidikan->l_sd : old('pendidikan.l_sd') }}"
            placeholder="2017">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Kab/Kota Lulus SD</label>
        @error('pendidikan.kab_sd')
            <div>
                <strong class="text-danger small">Kab/Kota tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" @error('pendidikan.kab_sd') autofocus @enderror
            name="pendidikan[kab_sd]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->kab_sd : old('pendidikan.kab_sd') }}"
            placeholder="MOJOKERTO">
    </div>
</div>
<div class="form-group row">
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>NISN SMP</label>
        @error('pendidikan.nisnsmp')
            <div>
                <strong class="text-danger small">NISN SMP tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="number" style="text-transform: uppercase" @error('pendidikan.nisnsmp') autofocus @enderror
            name="pendidikan[nisnsmp]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->nisnsmp : old('pendidikan.nisnsmp') }}"
            onkeypress="return this.value.length < 10;"
            oninput="if(this.value.length>=10) { this.value = this.value.slice(0,10); }"
            placeholder="0052345678">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>SMP</label>
        @error('pendidikan.smp')
            <div>
                <strong class="text-danger small">SMP tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" @error('pendidikan.smp') autofocus @enderror
            name="pendidikan[smp]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->smp : old('pendidikan.smp') }}"
            placeholder="SMPN 1 MOJOKERTO">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Tahun lulus SMP</label>
        @error('pendidikan.l_smp')
            <div>
                <strong class="text-danger small">Tahun lulus SMP tidak boleh kosong</strong>
            </div>
        @enderror
        <input @error('pendidikan.l_smp') autofocus @enderror onkeypress="return this.value.length < 4;"
            oninput="if(this.value.length>=4) { this.value = this.value.slice(0,4); }" type="number"
            name="pendidikan[l_smp]" class="form-control"
            value="{{ $pendidikan != null ? $pendidikan->l_smp : old('pendidikan.l_smp') }}"
            placeholder="2020">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Kab/Kota Lulus SMP</label>
        @error('pendidikan.kab_smp')
            <div>
                <strong class="text-danger small">Kab/Kota tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" @error('pendidikan.kab_smp') autofocus @enderror
            name="pendidikan[kab_smp]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->kab_smp : old('pendidikan.kab_smp') }}"
            placeholder="MOJOKERTO">
    </div>
</div>
<div class="form-group row">
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>NISN SMA</label>
        @error('pendidikan.nisnsma')
            <div>
                <strong class="text-danger small">NISN SMA tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="number" style="text-transform: uppercase" @error('pendidikan.nisnsma') autofocus @enderror
            name="pendidikan[nisnsma]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->nisnsma : old('pendidikan.nisnsma') }}"
            onkeypress="return this.value.length < 10;"
            oninput="if(this.value.length>=10) { this.value = this.value.slice(0,10); }"
            placeholder="0053456789">
    </div>
    <div class="col-sm-12 col-12 mt-2 col-md-6">
        <label>Dikum</label>
        @error('pendidikan.dikum')
            <div>
                <strong class="text-danger small">Dikum tidak boleh kosong</strong>
            </div>
        @enderror
        @php
            $dikumOptions = \App\Models\Pendidikan::DIKUM_OPTIONS;
            $rawDikum = $pendidikan ? ($pendidikan->getRawOriginal('dikum') ?? '') : '';
            $fallbackDikum = \App\Models\Pendidikan::matchDikumOption($pokok?->jenis_sekolah, $pokok?->nama_sekolah);
            $selectedDikum = strtoupper(trim((string) old('pendidikan.dikum', $rawDikum !== '' ? $rawDikum : $fallbackDikum)));
        @endphp
        <select name="pendidikan[dikum]" class="form-select" @error('pendidikan.dikum') autofocus @enderror required>
            <option value="">Pilih Dikum</option>
            @foreach ($dikumOptions as $option)
                <option value="{{ $option }}" {{ $selectedDikum === $option ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-12 col-12 mt-2 col-md-6">
        <label>Jurusan</label>
        @error('pendidikan.jur')
            <div>
                <strong class="text-danger small">Jurusan tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" name="pendidikan[jur]"
            class="form-control validate-symbol"
            value="{{ old('pendidikan.jur', $pendidikan?->jur ?: ($pokok?->jur ?? '')) }}"
            placeholder="IPA">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Kab/Kota Lulus</label>
        @error('pendidikan.kab_sma')
            <div>
                <strong class="text-danger small">Kab/Kota tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" @error('pendidikan.kab_sma') autofocus @enderror
            name="pendidikan[kab_sma]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->kab_sma : old('pendidikan.kab_sma') }}"
            placeholder="MOJOKERTO">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Alamat Sekolah SMA</label>
        @error('pendidikan.almt_sma')
            <div>
                <strong class="text-danger small">Alamat Sekolah SMA tidak boleh kosong</strong>
            </div>
        @enderror
        <input type="text" style="text-transform: uppercase" @error('pendidikan.almt_sma') autofocus @enderror
            name="pendidikan[almt_sma]" class="form-control validate-symbol"
            value="{{ $pendidikan != null ? $pendidikan->almt_sma : old('pendidikan.almt_sma') }}"
            placeholder="JL. PAHLAWAN NO. 10, MOJOKERTO">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Tahun lulus SMA</label>
        @error('pendidikan.l_sma')
            <div>
                <strong class="text-danger small">Tahun lulus tidak boleh kosong</strong>
            </div>
        @enderror
        <select name="pendidikan[l_sma]" class="form-select" id="lulus">
            @php
                $minTahun = (int)($setting->tahun_lulus_min ?? 2017);
                $maxTahun = (int)($setting->tahun_lulus_max ?? 2030);
                if ($minTahun > $maxTahun) {
                    $tmp = $minTahun;
                    $minTahun = $maxTahun;
                    $maxTahun = $tmp;
                }
                $pokokThLulusDigits = preg_replace('/\D+/', '', (string) ($pokok?->th_lulus ?? ''));
                $pokokThLulus = strlen($pokokThLulusDigits) === 4 ? (int) $pokokThLulusDigits : 0;
                $fallbackThLulus = ($pokokThLulus >= $minTahun && $pokokThLulus <= $maxTahun) ? $pokokThLulus : 0;
                $currentSelected = old('pendidikan.l_sma', ($pendidikan && (int) $pendidikan->l_sma > 0) ? $pendidikan->l_sma : $fallbackThLulus);
            @endphp
            <option value="0" {{ (string)$currentSelected === '0' ? 'selected' : '' }}>Pilih Tahun Lulus SMA</option>
            @for ($th = $minTahun; $th <= $maxTahun; $th++)
                <option value="{{ $th }}" {{ (string)$currentSelected === (string)$th ? 'selected' : '' }}>{{ $th }}</option>
            @endfor
        </select>
    </div>
    @if (env('PONPES'))
        <div class="col-lg-6 col-12 mt-2 col-md-6">
            <label>{{ $setting->label_ponpes }}</label>
            @error('pendidikan.ponpes')
                <div>
                    <strong class="text-danger small">{{ $setting->label_ponpes }} tidak boleh kosong</strong>
                </div>
            @enderror
            <input type="text" style="text-transform: uppercase" @error('pendidikan.ponpes') autofocus @enderror
                name="pendidikan[ponpes]" class="form-control validate-symbol"
                value="{{ $pendidikan != null ? $pendidikan->ponpes : $pokok->ponpes }}"
                placeholder="PP. TEBUIRENG">
        </div>
        <div class="col-lg-6 col-12 mt-2 col-md-6">
            <label>{{ $setting->label_kabupaten_ponpes }}</label>
            @error('pendidikan.kabupaten_ponpes')
                <div>
                    <strong class="text-danger small">{{ $setting->label_kabupaten_ponpes }} tidak boleh kosong</strong>
                </div>
            @enderror
            <input type="text" style="text-transform: uppercase"
                @error('pendidikan.kabupaten_ponpes') autofocus @enderror name="pendidikan[kabupaten_ponpes]"
                class="form-control validate-symbol"
                value="{{ $pendidikan != null ? $pendidikan->kabupaten_ponpes : '' }}"
                placeholder="JOMBANG">
        </div>
        <div class="col-lg-12 col-12 mt-2 col-md-12">
            <label>{{ $setting->label_alamat_ponpes }}</label>
            @error('pendidikan.alamat_ponpes')
                <div>
                    <strong class="text-danger small">{{ $setting->label_alamat_ponpes }} tidak boleh kosong</strong>
                </div>
            @enderror
            <input type="text" style="text-transform: uppercase"
                @error('pendidikan.alamat_ponpes') autofocus @enderror name="pendidikan[alamat_ponpes]"
                class="form-control validate-symbol"
                value="{{ $pendidikan != null ? $pendidikan->alamat_ponpes : '' }}"
                placeholder="JL. RAYA TEBUIRENG NO. 26">
        </div>
    @endif
</div>
@include('calon.nilai2019')
@include('calon.nilai2020')
