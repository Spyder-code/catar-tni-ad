<div class="form-group row">
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Nomor BPJS</label>
        <input type="number" @error('calon.bpjs') autofocus @enderror name="calon[bpjs]"
            class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->bpjs : old('calon.bpjs') }}"
            onkeypress="return this.value.length < 13;"
            oninput="if(this.value.length>=13) { this.value = this.value.slice(0,13); }"
            placeholder="0001234567890">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Instagram <small>(Nama Akun)</small></label>
        <input type="text" @error('calon.inst') autofocus @enderror
            name="calon[inst]" class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->inst : old('calon.inst') }}"
            placeholder="@ahmadyani_">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Facebook <small>(Nama Akun)</small></label>
        <input type="text" @error('calon.face') autofocus @enderror
            name="calon[face]" class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->face : old('calon.face') }}"
            placeholder="Ahmad Yani">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Tiktok <small>(Nama Akun)</small></label>
        <input type="text" @error('calon.tiktok') autofocus @enderror
            name="calon[tiktok]" class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->tiktok : old('calon.tiktok') }}"
            placeholder="@ahmadyani_">
    </div>
    <div class="col-lg-4 col-12 mt-2 col-md-6">
        <label>Twiter <small>(Nama Akun)</small></label>
        <input type="text" @error('calon.twiter') autofocus @enderror
            name="calon[twiter]" class="form-control validate-symbol"
            value="{{ $calon != null ? $calon->twiter : old('calon.twiter') }}"
            placeholder="@ahmadyani_">
    </div>
</div>