@extends('layouts.admin')
@section('page', 'Monitoring Sudah EKG Belum Panpus')
@section('breadcrumb')
    <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    <li class="breadcrumb-item active">/ Monitoring Sudah EKG Belum Panpus</li>
@endsection
@section('content')
<div class="container-fluid">
    <div class="white-box p-3 mt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="box-title mb-0" style="font-size: 1.25rem !important;">Monitoring Sudah EKG Belum Panpus</h3>
                <small class="text-muted">Daftar calon yang sudah EKG namun belum masuk Panpus sesuai jadwal.</small>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a href="{{ route('monitoring.sudah-ekg-belum-panpus.export', ['q' => request('q')]) }}" class="btn btn-sm btn-success text-white">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
                <form method="get" action="{{ route('monitoring.sudah-ekg-belum-panpus') }}" class="d-flex gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / no pendaftaran">
                    <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                    @if (request()->filled('q'))
                        <a href="{{ route('monitoring.sudah-ekg-belum-panpus') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                        <th>Tgl EKG Awal</th>
                        <th>Tgl EKG Pelaksanaan</th>
                        <th>Tgl Masuk Panpus</th>
                        <th>Tgl Submit</th>
                        <th style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td class="text-center">{{ ($data->firstItem() ?? 1) + $loop->index }}</td>
                            <td><span class="fw-bold text-primary">{{ $item->no_online }}</span></td>
                            <td>{{ $item->nama }}</td>
                            <td>{{ $item->tem_lahir ? $item->tem_lahir . ', ' : '' }}{{ \App\Support\BirthDate::formatDisplay($item->tgl_lahir) }}</td>
                            <td>{{ $item->sudah_ekg ?: '-' }}</td>
                            <td>{{ $item->sudah_masuk_pusat ?: '-' }}</td>
                            <td>{{ $item->tanggal_ekg_awal?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ $item->tanggal_ekg_pelaksanaan?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ $item->tanggal_masuk_panpus?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ $item->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-info text-white"
                                    data-bs-toggle="modal" data-bs-target="#detail-panpus-modal"
                                    data-no="{{ $item->no_online }}"
                                    data-nama="{{ $item->nama }}"
                                    data-ttl="{{ ($item->tem_lahir ? $item->tem_lahir . ', ' : '') . \App\Support\BirthDate::formatDisplay($item->tgl_lahir) }}"
                                    data-ekg="{{ $item->sudah_ekg ?: '-' }}"
                                    data-pusat="{{ $item->sudah_masuk_pusat ?: '-' }}"
                                    data-awal="{{ $item->tanggal_ekg_awal?->format('d-m-Y') ?? '-' }}"
                                    data-pelaksanaan="{{ $item->tanggal_ekg_pelaksanaan?->format('d-m-Y') ?? '-' }}"
                                    data-ketekg="{{ $item->keterangan_ekg }}"
                                    data-panpus="{{ $item->tanggal_masuk_panpus?->format('d-m-Y') ?? '-' }}"
                                    data-ketpanpus="{{ $item->keterangan_panpus ?: '-' }}"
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

<div class="modal fade" id="detail-panpus-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Sudah EKG Belum Panpus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered mb-0">
                    <tr><th style="width: 260px;">No Pendaftaran</th><td id="panpus-no"></td></tr>
                    <tr><th>Nama</th><td id="panpus-nama"></td></tr>
                    <tr><th>Tempat, Tanggal Lahir</th><td id="panpus-ttl"></td></tr>
                    <tr><th>Apakah Sudah EKG</th><td id="panpus-ekg"></td></tr>
                    <tr><th>Apakah Sudah Masuk Pusat</th><td id="panpus-pusat"></td></tr>
                    <tr><th>Tanggal EKG Awal</th><td id="panpus-awal"></td></tr>
                    <tr><th>Tanggal EKG Pelaksanaan</th><td id="panpus-pelaksanaan"></td></tr>
                    <tr><th>Keterangan EKG</th><td id="panpus-ketekg" style="white-space: pre-wrap;"></td></tr>
                    <tr><th>Tanggal Masuk Panpus</th><td id="panpus-tgl"></td></tr>
                    <tr><th>Keterangan Masuk Panpus</th><td id="panpus-ket" style="white-space: pre-wrap;"></td></tr>
                    <tr><th>Waktu Submit</th><td id="panpus-submit"></td></tr>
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
    document.getElementById('detail-panpus-modal')?.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        document.getElementById('panpus-no').textContent = btn.dataset.no;
        document.getElementById('panpus-nama').textContent = btn.dataset.nama;
        document.getElementById('panpus-ttl').textContent = btn.dataset.ttl;
        document.getElementById('panpus-ekg').textContent = btn.dataset.ekg;
        document.getElementById('panpus-pusat').textContent = btn.dataset.pusat;
        document.getElementById('panpus-awal').textContent = btn.dataset.awal;
        document.getElementById('panpus-pelaksanaan').textContent = btn.dataset.pelaksanaan;
        document.getElementById('panpus-ketekg').textContent = btn.dataset.ketekg;
        document.getElementById('panpus-tgl').textContent = btn.dataset.panpus;
        document.getElementById('panpus-ket').textContent = btn.dataset.ketpanpus;
        document.getElementById('panpus-submit').textContent = btn.dataset.submit;
    });
</script>
@endsection
