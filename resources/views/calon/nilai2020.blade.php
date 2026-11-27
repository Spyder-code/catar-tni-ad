<link rel="stylesheet" href="{{ asset('css') }}/tabel.css">
<script src="{{ asset('dashboard') }}/js/jquery.min.js"></script>
<div class="tg-wrap">
    <table id="tg-HMKiy" class="tg bg-white" style="table-layout: fixed; width: 100%">
        <colgroup>
        <col style="width: 50px">
        <col style="width: 138px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        <col style="width: 60px">
        </colgroup>
    <thead>
    <tr>
        <th class="tg-ih3h" rowspan="3">no</th>
        <th class="tg-ih3h" rowspan="3">Mata pelajaran</th>
        <th class="tg-ih3h" colspan="4">kelas X</th>
        <th class="tg-ih3h" colspan="4">kelas XI</th>
        <th class="tg-ih3h" colspan="4">Kelas XII</th>
    </tr>
    <tr>
        <td class="tg-c3ow" colspan="2">smt 1</td>
        <td class="tg-c3ow" colspan="2">smt 2</td>
        <td class="tg-c3ow" colspan="2">smt 1</td>
        <td class="tg-c3ow" colspan="2">smt 2</td>
        <td class="tg-c3ow" colspan="2">smt 1</td>
        <td class="tg-c3ow" colspan="2">smt 2</td>
    </tr>
    <tr>
        <td class="tg-c3ow" colspan="1">Peng</td>
        <td class="tg-c3ow" colspan="1">Ketr</td>
        <td class="tg-c3ow" colspan="1">Peng</td>
        <td class="tg-c3ow" colspan="1">Ketr</td>
        <td class="tg-c3ow" colspan="1">Peng</td>
        <td class="tg-c3ow" colspan="1">Ketr</td>
        <td class="tg-c3ow" colspan="1">Peng</td>
        <td class="tg-c3ow" colspan="1">Ketr</td>
        <td class="tg-c3ow" colspan="1">Peng</td>
        <td class="tg-c3ow" colspan="1">Ketr</td>
        <td class="tg-c3ow" colspan="1">Peng</td>
        <td class="tg-c3ow" colspan="1">Ketr</td>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td class="tg-c3ow">1</td>
        <td class="tg-c3ow">B. Indonesia</td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bipeng1 :old('nilai.bipeng1') }}" step="any" name="nilai[bipeng1]" id="ind1"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->biket1 :old('nilai.biket1') }}" step="any" name="nilai[biket1]" id="ind2"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bipeng2 :old('nilai.bipeng2') }}" step="any" name="nilai[bipeng2]" id="ind3"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->biket2 :old('nilai.biket2') }}" step="any" name="nilai[biket2]" id="ind4"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bipeng3 :old('nilai.bipeng3') }}" step="any" name="nilai[bipeng3]" id="ind5"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->biket3 :old('nilai.biket3') }}" step="any" name="nilai[biket3]" id="ind6" ></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bipeng4 :old('nilai.bipeng4') }}" step="any" name="nilai[bipeng4]" id="ind7"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->biket4 :old('nilai.biket4') }}" step="any" name="nilai[biket4]" id="ind8"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bipeng5 :old('nilai.bipeng5') }}" step="any" name="nilai[bipeng5]" id="ind9"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->biket5 :old('nilai.biket5') }}" step="any" name="nilai[biket5]" id="ind10"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bipeng6 :old('nilai.bipeng6') }}" step="any" name="nilai[bipeng6]" id="ind11"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->biket6 :old('nilai.biket6') }}" step="any" name="nilai[biket6]" id="ind12"></td>
    </tr>
    <tr>
        <td class="tg-c3ow">2</td>
        <td class="tg-c3ow">matematika</td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkpeng1 :old('nilai.mtkpeng1') }}" step="any" name="nilai[mtkpeng1]" id="mtk1"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkket1 :old('nilai.mtkket1') }}" step="any" name="nilai[mtkket1]" id="mtk2"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkpeng2 :old('nilai.mtkpeng2') }}" step="any" name="nilai[mtkpeng2]" id="mtk3"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkket2 :old('nilai.mtkket2') }}" step="any" name="nilai[mtkket2]" id="mtk4"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkpeng3 :old('nilai.mtkpeng3') }}" step="any" name="nilai[mtkpeng3]" id="mtk5"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkket3 :old('nilai.mtkket3') }}" step="any" name="nilai[mtkket3]" id="mtk6"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkpeng4 :old('nilai.mtkpeng4') }}" step="any" name="nilai[mtkpeng4]" id="mtk7"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkket4 :old('nilai.mtkket4') }}" step="any" name="nilai[mtkket4]" id="mtk8"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkpeng5 :old('nilai.mtkpeng5') }}" step="any" name="nilai[mtkpeng5]" id="mtk9"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkket5 :old('nilai.mtkket5') }}" step="any" name="nilai[mtkket5]" id="mtk10"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkpeng6 :old('nilai.mtkpeng6') }}" step="any" name="nilai[mtkpeng6]" id="mtk11"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->mtkket6 :old('nilai.mtkket6') }}" step="any" name="nilai[mtkket6]" id="mtk12"></td>
    </tr>
    <tr>
        <td class="tg-c3ow">3</td>
        <td class="tg-c3ow">B. Inggris</td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigpeng1 :old('nilai.bigpeng1') }}" step="any" name="nilai[bigpeng1]" id="ing1"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigket1 :old('nilai.bigket1') }}" step="any" name="nilai[bigket1]" id="ing2"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigpeng2 :old('nilai.bigpeng2') }}" step="any" name="nilai[bigpeng2]" id="ing3"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigket2 :old('nilai.bigket2') }}" step="any" name="nilai[bigket2]" id="ing4"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigpeng3 :old('nilai.bigpeng3') }}" step="any" name="nilai[bigpeng3]" id="ing5"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigket3 :old('nilai.bigket3') }}" step="any" name="nilai[bigket3]" id="ing6"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigpeng4 :old('nilai.bigpeng4') }}" step="any" name="nilai[bigpeng4]" id="ing7"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigket4 :old('nilai.bigket4') }}" step="any" name="nilai[bigket4]" id="ing8"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigpeng5 :old('nilai.bigpeng5') }}" step="any" name="nilai[bigpeng5]" id="ing9"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigket5 :old('nilai.bigket5') }}" step="any" name="nilai[bigket5]" id="ing10"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigpeng6 :old('nilai.bigpeng6') }}" step="any" name="nilai[bigpeng6]" id="ing11"></td>
        <td class="tg-c3ow"><input class="input" data-required-if-visible type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->bigket6 :old('nilai.bigket6') }}" step="any" name="nilai[bigket6]" id="ing12"></td>
    </tr>
    <tr>
        <td class="tg-c3ow"></td>
        <td class="tg-c3ow">jumlah</td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah1     :old('nilai.jumlah1') }}" step="any" name="nilai[jumlah1]" id="jmlh1" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah_ket1 :old('nilai.jumlah_ket1') }}" step="any" name="nilai[jumlah_ket1]" id="jmlh2" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah2     :old('nilai.jumlah2') }}" step="any" name="nilai[jumlah2]" id="jmlh3" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah_ket2 :old('nilai.jumlah_ket2') }}" step="any" name="nilai[jumlah_ket2]" id="jmlh4" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah3     :old('nilai.jumlah3') }}" step="any" name="nilai[jumlah3]" id="jmlh5" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah_ket3 :old('nilai.jumlah_ket3') }}" step="any" name="nilai[jumlah_ket3]" id="jmlh6" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah4     :old('nilai.jumlah4') }}" step="any" name="nilai[jumlah4]" id="jmlh7" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah_ket4 :old('nilai.jumlah_ket4') }}" step="any" name="nilai[jumlah_ket4]" id="jmlh8" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah5     :old('nilai.jumlah5') }}" step="any" name="nilai[jumlah5]" id="jmlh9" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah_ket5 :old('nilai.jumlah_ket5') }}" step="any" name="nilai[jumlah_ket5]" id="jmlh10" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah6     :old('nilai.jumlah6') }}" step="any" name="nilai[jumlah6]" id="jmlh11" readonly="" min="0" max="600"></td>
        <td class="tg-c3ow"><input class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->jumlah_ket6 :old('nilai.jumlah_ket6') }}" step="any" name="nilai[jumlah_ket6]" id="jmlh12" readonly="" min="0" max="600"></td>
    </tr>
        <tr>
        <td class="tg-c3ow"></td>
        <td class="tg-c3ow">rta2 peng/ketr</td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata1     :old('nilai.rata1') }}" step="any" name="nilai[rata1]" id="ra1" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_ket1 :old('nilai.rata_ket1') }}" step="any" name="nilai[rata_ket1]" id="ra2" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata2     :old('nilai.rata2') }}" step="any" name="nilai[rata2]" id="ra3" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_ket2 :old('nilai.rata_ket2') }}" step="any" name="nilai[rata_ket2]" id="ra4" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata3     :old('nilai.rata3') }}" step="any" name="nilai[rata3]" id="ra5" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_ket3 :old('nilai.rata_ket3') }}" step="any" name="nilai[rata_ket3]" id="ra6" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata4     :old('nilai.rata4') }}" step="any" name="nilai[rata4]" id="ra7" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_ket4 :old('nilai.rata_ket4') }}" step="any" name="nilai[rata_ket4]" id="ra8" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata5     :old('nilai.rata5') }}" step="any" name="nilai[rata5]" id="ra9" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_ket5 :old('nilai.rata_ket5') }}" step="any" name="nilai[rata_ket5]" id="ra10" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata6     :old('nilai.rata6') }}" step="any" name="nilai[rata6]" id="ra11" readonly=""></td>
        <td class="tg-c3ow"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_ket6 :old('nilai.rata_ket6') }}" step="any" name="nilai[rata_ket6]" id="ra12" readonly=""></td>
    </tr>
    <tr>
        <td class="tg-c3ow"></td>
        <td class="tg-c3ow">rata2 smt</td>
        <td class="tg-c3ow" colspan="2"><input style="width: 100%" class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_smt1 :old('nilai.rata_smt1') }}" step="any" name="nilai[rata_smt1]" id="rb1" readonly=""></td>
        <td class="tg-c3ow" colspan="2"><input style="width: 100%" class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_smt2 :old('nilai.rata_smt2') }}" step="any" name="nilai[rata_smt2]" id="rb2" readonly=""></td>
        <td class="tg-c3ow" colspan="2"><input style="width: 100%" class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_smt3 :old('nilai.rata_smt3') }}" step="any" name="nilai[rata_smt3]" id="rb3" readonly=""></td>
        <td class="tg-c3ow" colspan="2"><input style="width: 100%" class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_smt4 :old('nilai.rata_smt4') }}" step="any" name="nilai[rata_smt4]" id="rb4" readonly=""></td>
        <td class="tg-c3ow" colspan="2"><input style="width: 100%" class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_smt5 :old('nilai.rata_smt5') }}" step="any" name="nilai[rata_smt5]" id="rb5" readonly=""></td>
        <td class="tg-c3ow" colspan="2"><input style="width: 100%" class="input" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_smt6 :old('nilai.rata_smt6') }}" step="any" name="nilai[rata_smt6]" id="rb6" readonly=""></td>
    </tr>
    <tr>
        <td class="tg-c3ow"></td>
        <td class="tg-c3ow">rata2 kls</td>
        <td class="tg-c3ow" colspan="4"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_kls1 :old('nilai.rata_kls1') }}" step="any" name="nilai[rata_kls1]" id="rc1" readonly=""></td>
        <td class="tg-c3ow" colspan="4"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_kls2 :old('nilai.rata_kls2') }}" step="any" name="nilai[rata_kls2]" id="rc2" readonly=""></td>
        <td class="tg-c3ow" colspan="4"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_kls3 :old('nilai.rata_kls3') }}" step="any" name="nilai[rata_kls3]" id="rc3" readonly=""></td>
    </tr>
    <tr>
        <td class="tg-c3ow"></td>
        <td class="tg-c3ow">rata2 akhir</td>
        <td class="tg-c3ow" colspan="12"><input class="input" style="width: 100%" type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" value="{{ $nilai!=null?$nilai->rata_akhir :old('nilai.rata_akhir') }}" step="any" name="nilai[rata_akhir]" id="rd" readonly=""></td>
    </tr>
    </tbody>
    </table>
</div>

<script src="{{ asset('dashboard') }}/js/jquery.min.js"></script>
<script>
    $('#tg-HMKiy :input[type="number"]:not([readonly])').on('keyup change', function (e) {
        var jmlh = [];
        var total = 0;
        var k = 0;
        var h = 0;

        for (let j = 1; j <= 12; j++) {
            var a = $('#ind' + j).val();
            var b = $('#mtk' + j).val();
            var c = $('#ing' + j).val();

            var valInd = (a !== '' && !isNaN(a)) ? parseFloat(a) : 0;
            var valMtk = (b !== '' && !isNaN(b)) ? parseFloat(b) : 0;
            var valIng = (c !== '' && !isNaN(c)) ? parseFloat(c) : 0;

            var jum = valInd + valMtk + valIng;
            var ra = jum / 3;

            $('#jmlh' + j).val(jum % 1 === 0 ? jum : jum.toFixed(2));
            $('#ra' + j).val(ra.toFixed(2));
            jmlh.push(jum);
            total += jum;
        }

        for (let i = 1; i <= 6; i++) {
            var rb = jmlh[k] + jmlh[k + 1];
            var totalRb = rb / 6;
            $('#rb' + i).val(totalRb.toFixed(2));
            k = k + 2;
        }

        for (let i = 1; i <= 3; i++) {
            var rc = jmlh[h] + jmlh[h + 1] + jmlh[h + 2] + jmlh[h + 3];
            var totalRc = rc / 12;
            $('#rc' + i).val(totalRc.toFixed(2));
            h = h + 4;
        }

        var akhir = total / 36;
        $('#rd').val(akhir.toFixed(2));
    });
</script>
