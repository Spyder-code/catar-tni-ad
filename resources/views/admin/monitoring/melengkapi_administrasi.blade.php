@extends('layouts.admin')
@section('page', 'Monitoring Melengkapi Administrasi')
@section('breadcrumb')
    <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    <li class="breadcrumb-item active">/ Monitoring Melengkapi Administrasi</li>
@endsection
@section('content')
<div class="container-fluid">
    <div class="white-box p-3 mt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="box-title mb-0" style="font-size: 1.25rem !important;">Monitoring Melengkapi Administrasi</h3>
                <small class="text-muted">Daftar calon yang mengunggah berkas kekurangan administrasi.</small>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a href="{{ route('monitoring.melengkapi-administrasi.export', ['q' => request('q')]) }}" class="btn btn-sm btn-success text-white">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
                <form method="get" action="{{ route('monitoring.melengkapi-administrasi') }}" class="d-flex gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / no pendaftaran">
                    <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                    @if (request()->filled('q'))
                        <a href="{{ route('monitoring.melengkapi-administrasi') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 55px;">No</th>
                        <th>No Pendaftaran</th>
                        <th>Nama</th>
                        <th>Tempat, Tgl Lahir</th>
                        <th>Sudah EKG</th>
                        <th>Sudah Masuk Pusat</th>
                        <th>Tgl Masuk Pusat</th>
                        <th>Keterangan</th>
                        <th>File Kekurangan</th>
                        <th>Tgl Submit</th>
                        <th style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        @php
                            $fileUrl = route('monitoring.melengkapi-administrasi.file', $item->id);
                        @endphp
                        <tr>
                            <td class="text-center">{{ ($data->firstItem() ?? 1) + $loop->index }}</td>
                            <td><span class="fw-bold text-primary">{{ $item->no_online }}</span></td>
                            <td>{{ $item->nama }}</td>
                            <td>{{ $item->tem_lahir ? $item->tem_lahir . ', ' : '' }}{{ \App\Support\BirthDate::formatDisplay($item->tgl_lahir) }}</td>
                            <td>{{ $item->sudah_ekg ?: '-' }}</td>
                            <td>{{ $item->sudah_masuk_pusat ?: '-' }}</td>
                            <td>{{ $item->tanggal_masuk_pusat?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($item->keterangan, 60) }}</td>
                            <td>
                                <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </a>
                            </td>
                            <td>{{ $item->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-info text-white"
                                    data-bs-toggle="modal" data-bs-target="#detail-adm-modal"
                                    data-no="{{ $item->no_online }}"
                                    data-nama="{{ $item->nama }}"
                                    data-ttl="{{ ($item->tem_lahir ? $item->tem_lahir . ', ' : '') . \App\Support\BirthDate::formatDisplay($item->tgl_lahir) }}"
                                    data-ekg="{{ $item->sudah_ekg ?: '-' }}"
                                    data-pusat="{{ $item->sudah_masuk_pusat ?: '-' }}"
                                    data-tgl="{{ $item->tanggal_masuk_pusat?->format('d-m-Y') ?? '-' }}"
                                    data-ket="{{ $item->keterangan }}"
                                    data-filename="{{ $item->file_kekurangan_original_name ?: 'file.pdf' }}"
                                    data-fileurl="{{ $fileUrl }}"
                                    data-submit="{{ $item->created_at?->format('d-m-Y H:i') }}">
                                    <i class="fas fa-eye"></i> Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">Belum ada data masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
    </div>
</div>

<div class="modal fade" id="detail-adm-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Melengkapi Administrasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered mb-0">
                    <tr><th style="width: 220px;">No Pendaftaran</th><td id="adm-no"></td></tr>
                    <tr><th>Nama</th><td id="adm-nama"></td></tr>
                    <tr><th>Tempat, Tanggal Lahir</th><td id="adm-ttl"></td></tr>
                    <tr><th>Apakah Sudah EKG</th><td id="adm-ekg"></td></tr>
                    <tr><th>Apakah Sudah Masuk Pusat</th><td id="adm-pusat"></td></tr>
                    <tr><th>Tanggal Masuk Pusat</th><td id="adm-tgl"></td></tr>
                    <tr><th>Keterangan Kekurangan</th><td id="adm-ket" style="white-space: pre-wrap;"></td></tr>
                    <tr><th>File Kekurangan</th><td><a id="adm-file" href="#" target="_blank" class="btn btn-sm btn-danger text-white"><i class="fas fa-file-pdf"></i> <span id="adm-filename"></span></a></td></tr>
                    <tr><th>Waktu Submit</th><td id="adm-submit"></td></tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
@section('script')
<script>
    document.getElementById('detail-adm-modal')?.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        document.getElementById('adm-no').textContent = btn.dataset.no;
        document.getElementById('adm-nama').textContent = btn.dataset.nama;
        document.getElementById('adm-ttl').textContent = btn.dataset.ttl;
        document.getElementById('adm-ekg').textContent = btn.dataset.ekg;
        document.getElementById('adm-pusat').textContent = btn.dataset.pusat;
        document.getElementById('adm-tgl').textContent = btn.dataset.tgl;
        document.getElementById('adm-ket').textContent = btn.dataset.ket;
        document.getElementById('adm-filename').textContent = btn.dataset.filename;
        document.getElementById('adm-file').href = btn.dataset.fileurl;
        document.getElementById('adm-submit').textContent = btn.dataset.submit;
    });
</script>
@endsection
