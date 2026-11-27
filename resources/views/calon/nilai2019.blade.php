<div id="2019" class="container">
    <div class="form-group row">
        <div class="col-sm-4 col-12 mt-2">
            <label>Bhs. Indonesia</label>
            <input type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" name="nilai2019[ind]" step="any" value="{{ $nilai2019!=null?$nilai2019->ind :old('nilai2019.ind') }}" class="form-control input-nilai" id="p1" >
        </div>
        <div class="col-sm-4 col-12 mt-2">
            <label>Bhs. Inggris</label>
            <input type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" name="nilai2019[ing]" step="any" value="{{ $nilai2019!=null?$nilai2019->ing :old('nilai2019.ing') }}" class="form-control input-nilai" id="p2" >
        </div>
        <div class="col-sm-4 col-12 mt-2">
            <label>Matematika</label>
            <input type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" name="nilai2019[mtk]" step="any" value="{{ $nilai2019!=null?$nilai2019->mtk :old('nilai2019.mtk') }}" class="form-control input-nilai" id="p3" >
        </div>
    </div>
    <div class="form-group row">
        <div class="col-sm-4 col-12 mt-2">
            <label>Kompetensi</label>
            <input type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" name="nilai2019[kom]" step="any" value="{{ $nilai2019!=null?$nilai2019->kom :old('nilai2019.kom') }}" class="form-control input-nilai" id="p10" >
        </div>
        <div class="col-sm-4 col-12 mt-2">
            <label>Lain</label>
            <input type="number" onkeypress="return this.value.length < 5;" oninput="if(this.value.length>=5) { this.value = this.value.slice(0,5); }" name="nilai2019[lain]" step="any" value="{{ $nilai2019!=null?$nilai2019->lain :old('nilai2019.lain') }}" class="form-control input-nilai" id="p11" >
        </div>
        <div class="col-sm-4 col-12 mt-2">
            <label>Rata-rata</label>
            <input readonly type="number" onkeypress="return this.value.length < 10;" oninput="if(this.value.length>=10) { this.value = this.value.slice(0,10); }" name="nilai2019[rata]" step="any" value="{{ $nilai2019!=null?$nilai2019->rata :old('nilai2019.rata') }}" class="form-control input-nilai" id="rata" >
        </div>
    </div>
</div>

<script src="{{ asset('dashboard') }}/js/jquery.min.js"></script>
<script>
    $('#2019 .input-nilai:not(#rata)').on('keyup change', function (e) {
        var total = 0;
        var count = 0;
        $('#2019 .input-nilai:not(#rata)').each(function() {
            var val = $(this).val();
            if (val !== '' && !isNaN(val)) {
                total += parseFloat(val);
                count++;
            }
        });
        if (count > 0) {
            var rata = total / count;
            $('#rata').val(rata.toFixed(2));
        } else {
            $('#rata').val('');
        }
    });
</script>
