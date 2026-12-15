@extends('layouts.admin')
@section('page', 'Monitoring Belum EKG')
@section('breadcrumb')
    <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    <li class="breadcrumb-item active">/ Monitoring Belum EKG</li>
@endsection
@section('content')
<div class="container-fluid">
    <div class="white-box p-3 mt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="box-title mb-0" style="font-size: 1.25rem !important;">Monitoring Belum EKG</h3>
                <small class="text-muted">Daftar calon yang mengisi form konfirmasi belum EKG.</small>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a href="{{ route('monitoring.belum-ekg.export', ['q' => request('q')]) }}" class="btn btn-sm btn-success text-white">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
                <form method="get" action="{{ route('monitoring.belum-ekg') }}" class="d-flex gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / no pendaftaran">
                    <button type="submit" class="btn btn-sm btn-primary">Cari</button>
                    @if (request()->filled('q'))
                        <a href="{{ route('monitoring.belum-ekg') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                        <th>Tgl EKG Akhir</th>
                        <th>Keterangan</th>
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
                            <td>{{ $item->tanggal_ekg_akhir?->format('d-m-Y') ?? '-' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($item->keterangan, 60) }}</td>
                            <td>{{ $item->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-info text-white btn-detail-belum-ekg"
                                    data-bs-toggle="modal" data-bs-target="#detail-belum-ekg-modal"
                                    data-no="{{ $item->no_online }}"
                                    data-nama="{{ $item->nama }}"
                                    data-ttl="{{ ($item->tem_lahir ? $item->tem_lahir . ', ' : '') . \App\Support\BirthDate::formatDisplay($item->tgl_lahir) }}"
                                    data-ekg="{{ $item->sudah_ekg ?: '-' }}"
                                    data-pusat="{{ $item->sudah_masuk_pusat ?: '-' }}"
                                    data-awal="{{ $item->tanggal_ekg_awal?->format('d-m-Y') ?? '-' }}"
                                    data-akhir="{{ $item->tanggal_ekg_akhir?->format('d-m-Y') ?? '-' }}"
                                    data-ket="{{ $item->keterangan }}"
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

<div class="modal fade" id="detail-belum-ekg-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Belum EKG</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered mb-0">
                    <tr><th style="width: 220px;">No Pendaftaran</th><td id="det-no"></td></tr>
                    <tr><th>Nama</th><td id="det-nama"></td></tr>
                    <tr><th>Tempat, Tanggal Lahir</th><td id="det-ttl"></td></tr>
                    <tr><th>Apakah Sudah EKG</th><td id="det-ekg"></td></tr>
                    <tr><th>Apakah Sudah Masuk Pusat</th><td id="det-pusat"></td></tr>
                    <tr><th>Tanggal EKG Awal</th><td id="det-awal"></td></tr>
                    <tr><th>Tanggal EKG Akhir</th><td id="det-akhir"></td></tr>
                    <tr><th>Keterangan</th><td id="det-ket" style="white-space: pre-wrap;"></td></tr>
                    <tr><th>Waktu Submit</th><td id="det-submit"></td></tr>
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
    document.getElementById('detail-belum-ekg-modal')?.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        document.getElementById('det-no').textContent = btn.dataset.no;
        document.getElementById('det-nama').textContent = btn.dataset.nama;
        document.getElementById('det-ttl').textContent = btn.dataset.ttl;
        document.getElementById('det-ekg').textContent = btn.dataset.ekg;
        document.getElementById('det-pusat').textContent = btn.dataset.pusat;
        document.getElementById('det-awal').textContent = btn.dataset.awal;
        document.getElementById('det-akhir').textContent = btn.dataset.akhir;
        document.getElementById('det-ket').textContent = btn.dataset.ket;
        document.getElementById('det-submit').textContent = btn.dataset.submit;
    });
</script>
@endsection
