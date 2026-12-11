@extends('layouts.admin')
@section('page', 'Data Pokok')
@section('style')
<style>
    .pokok-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .75rem; padding-bottom: .6rem; border-bottom: 2px solid #e2e8f0; }
    .pokok-actions-group { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
    .pokok-actions-group .btn { margin: 0 !important; }
    .pokok-filter-card {
        background: #f8fafc;
        border: 2px solid #cbd5e1;
        border-radius: 12px;
        padding: 10px 14px;
        margin-bottom: 10px;
    }
    .pokok-filter-label {
        display: block;
        font-size: 13px !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        margin-bottom: 2px !important;
        white-space: nowrap;
    }
    .pokok-table-shell { max-height: 68vh; overflow: auto; border: 2px solid #94a3b8; border-radius: .75rem; scrollbar-color: #a5b8cc #edf2f7; }
    .pokok-table { width: max-content; min-width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; font-size: 15px; }
    .pokok-table th, .pokok-table td { white-space: nowrap; padding: .75rem .95rem; border-bottom: 1.5px solid #cbd5e1; vertical-align: middle; }
    .pokok-table thead th { position: sticky; top: 0; z-index: 2; background: #1e293b; color: #ffffff; font-size: 15px; font-weight: 800; box-shadow: 0 2px 4px rgba(0,0,0,0.15); }
    .pokok-table tbody td { background: #fff; color: #0f172a; font-weight: 600; }
    .pokok-table .pokok-no { width: 55px; min-width: 55px; max-width: 55px; text-align: center; }
    .pokok-table .pokok-created-at { width: 140px; min-width: 140px; max-width: 140px; }
    .pokok-table .pokok-id { width: 65px; min-width: 65px; max-width: 65px; }
    .pokok-table .pokok-no-animo { width: 190px; min-width: 190px; max-width: 190px; }
    .pokok-table .pokok-no-online { width: 170px; min-width: 170px; max-width: 170px; }
    .pokok-table .pokok-nama { width: 250px; min-width: 250px; max-width: 250px; }
    .pokok-table .pokok-row-actions { display: flex; gap: .4rem; }
    .pokok-table .pokok-row-actions form { margin: 0; }
    .pokok-table-note { color: #0f172a; font-size: 13.5px; font-weight: 700; margin: .45rem 0 0; }
    .pokok-table tbody .pokok-no-animo,
    .pokok-table tbody .pokok-no-online,
    .pokok-table tbody .pokok-nama { overflow: hidden; text-overflow: ellipsis; }
    .pokok-table .pokok-aksi { position: sticky; right: 0; z-index: 1; width: 155px; min-width: 155px; background: #fff; box-shadow: -3px 0 6px rgba(0,0,0,0.12); }
    .pokok-table thead .pokok-aksi { z-index: 3; background: #1e293b; color: #ffffff; }
    .pokok-table thead th a { color: #ffffff; text-decoration: none; display: flex; align-items: center; justify-content: space-between; gap: .35rem; font-weight: 800; }
    .pokok-table thead th a:hover { color: #facc15; }
    .pokok-table thead th a .sort-icon { font-size: .85rem; }
</style>
@endsection
@section('breadcrumb')
    @if (Auth::user()->isSuperadmin())
        <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">{{ Auth::user()->isSuperadmin() ? '/ ' : '' }}Data Pokok</li>
@endsection
@section('content')
<div class="container-fluid">
    @if ($message = Session::get('success'))
        <div class="alert alert-success mt-3" role="alert">{{ $message }}</div>
    @endif
    @if ($message = Session::get('danger'))
        <div class="alert alert-danger mt-3" role="alert">{{ $message }}</div>
    @endif
    @if ($summary = Session::get('import_summary'))
        <div class="alert alert-{{ ($summary['skipped'] ?? 0) > 0 ? 'warning' : 'info' }} mt-3" role="alert">
            <strong>Hasil import:</strong>
            {{ $summary['rows'] ?? 0 }} baris dibaca —
            {{ $summary['created'] ?? 0 }} baru,
            {{ $summary['updated'] ?? 0 }} diperbarui,
            {{ $summary['skipped'] ?? 0 }} dilewati
            @if (!empty($summary['blank']))
                , {{ $summary['blank'] }} baris kosong
            @endif
            @if (!empty($summary['reasons']))
                <ul class="mb-1 mt-2 ps-3">
                    @foreach ($summary['reasons'] as $reason)
                        <li>{{ $reason['label'] }}: <strong>{{ $reason['count'] }} baris</strong></li>
                    @endforeach
                </ul>
            @endif
            @if (!empty($summary['report']))
                <a href="{{ route('pokok.importReport', ['file' => $summary['report']]) }}" class="btn btn-sm btn-outline-dark mt-1">
                    <i class="fas fa-download me-1"></i> Unduh laporan baris yang dilewati (CSV)
                </a>
            @endif
        </div>
    @endif

    <div class="white-box mt-3 p-3">
        <div class="pokok-actions">
            <h3 class="box-title mb-0" style="font-size: 1.35rem; font-weight: 800;">Data Pokok</h3>
            @if (Auth::user()->isSuperadmin())
            <div class="pokok-actions-group">
                <form action="{{ route('pokok.import') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" onchange="this.form.submit()" id="file" hidden>
                    <label for="file" class="btn btn-sm btn-primary text-white mb-0" style="cursor: pointer;"><i class="fas fa-upload me-1"></i> Import Excel</label>
                </form>
                <form action="{{ route('pokok.exportAll') }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success text-white"><i class="fas fa-file-excel me-1"></i> Export Semua</button>
                </form>
                <form action="{{ route('pokok.exportFilter', array_filter($filters)) }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success text-white"><i class="fas fa-filter me-1"></i> Export Filter</button>
                </form>
                <a href="{{ route('pokok.create') }}" class="btn btn-sm btn-success text-white"><i class="fas fa-plus me-1"></i> Tambah Data</a>
                <form action="{{ route('pokok.destroy') }}" method="post">
                    @csrf
                    <button type="submit" onclick="return confirm('Hapus semua data pokok?')" class="btn btn-sm btn-danger text-white"><i class="fas fa-trash-alt me-1"></i> Hapus Semua</button>
                </form>
            </div>
            @endif
        </div>

        <form method="get" action="{{ route('pokok') }}" class="pokok-filter-card">
            <!-- Baris 1: Pencarian + Tanggal + Tombol Filter/Reset -->
            <div class="row g-2 align-items-end mb-2">
                <div class="col-md-5 col-lg-5">
                    <label for="filter-q" class="pokok-filter-label">Cari Data Pokok</label>
                    <input type="search" name="q" id="filter-q" class="form-control form-control-sm"
                        value="{{ $filters['q'] ?? '' }}" maxlength="100"
                        placeholder="No Animo, nama, No Validasi, NIK, telp, sekolah…">
                </div>
                <div class="col-6 col-md-3 col-lg-3">
                    <label for="filter-created-at" class="pokok-filter-label">Tgl Dibuat</label>
                    <input type="date" name="created_at" id="filter-created-at" class="form-control form-control-sm" value="{{ $filters['created_at'] ?? '' }}">
                </div>
                <div class="col-6 col-md-4 col-lg-4 d-flex gap-2 align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="fas fa-filter me-1"></i> Terapkan Filter
                    </button>
                    <a href="{{ route('pokok') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-undo me-1"></i> Reset
                    </a>
                </div>
            </div>

            <!-- Baris 2: 5 Dropdown Filter Sejajar -->
            <div class="row g-2">
                <div class="col-6 col-md-2">
                    <label for="filter-jenis" class="pokok-filter-label">Jenis</label>
                    <select name="jenis" id="filter-jenis" class="form-control form-control-sm">
                        <option value="">Semua jenis</option>
                        <option value="CABA" @selected(($filters['jenis'] ?? '') === 'CABA')>CABA (Bintara)</option>
                        <option value="CATA" @selected(($filters['jenis'] ?? '') === 'CATA')>CATA (Tamtama)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter-validasi" class="pokok-filter-label">Status Validasi</label>
                    <select name="validasi" id="filter-validasi" class="form-control form-control-sm">
                        <option value="">Semua status</option>
                        <option value="sudah" @selected(($filters['validasi'] ?? '') === 'sudah')>Sudah validasi</option>
                        <option value="belum" @selected(($filters['validasi'] ?? '') === 'belum')>Belum validasi</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="filter-jalur_pendaftaran" class="pokok-filter-label">Jalur Masuk</label>
                    <select name="jalur_pendaftaran" id="filter-jalur_pendaftaran" class="form-control form-control-sm">
                        <option value="">Semua Jalur Masuk</option>
                        @foreach ($options['jalur_pendaftaran'] as $option)
                            <option value="{{ $option }}" @selected(($filters['jalur_pendaftaran'] ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter-kdpanda" class="pokok-filter-label">Panda</label>
                    <select name="kdpanda" id="filter-kdpanda" class="form-control form-control-sm">
                        <option value="">Semua Panda</option>
                        @foreach ($options['kdpanda'] as $option)
                            <option value="{{ $option }}" @selected(($filters['kdpanda'] ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="filter-kodim" class="pokok-filter-label">Kodim</label>
                    <select name="kodim" id="filter-kodim" class="form-control form-control-sm">
                        <option value="">Semua Kodim</option>
                        @foreach ($options['kodim'] as $option)
                            <option value="{{ $option }}" @selected(($filters['kodim'] ?? '') === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if (!empty($sort))
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">
            @endif
            @if (!empty($perPage))
                <input type="hidden" name="per_page" value="{{ $perPage }}">
            @endif
        </form>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2" style="font-size: 13.5px; font-weight: 700; color: #1e293b;">
            <p class="mb-0 text-dark fw-bold">Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} data.</p>
            <div class="d-flex align-items-center gap-2">
                <label for="filter-per-page" class="mb-0 text-dark fw-bold" style="white-space: nowrap;">Tampilkan:</label>
                <select id="filter-per-page" class="form-control form-control-sm" style="width: auto; min-width: 95px; height: 34px !important; min-height: 34px !important; padding: 2px 8px !important;" onchange="window.location.href=this.value">
                    @foreach ([10, 25, 50, 100] as $limit)
                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $limit, 'page' => 1]) }}" @selected($perPage == $limit)>{{ $limit }} baris</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="pokok-table-shell" role="region" aria-label="Tabel data pokok, geser untuk melihat kolom lain" tabindex="0">
            <table class="pokok-table">
                <thead>
                    <tr>
                        <th class="pokok-no">No</th>
                        <th class="pokok-created-at">
                            <a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'direction' => ($sort === 'created_at' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tgl Dibuat">
                                <span>Tgl Dibuat</span>
                                <span class="sort-icon text-muted">@if ($sort === 'created_at'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                            </a>
                        </th>
                        @foreach (\App\Models\Pokok::EXCEL_COLUMNS as $column => $label)
                            <th class="{{ in_array($column, ['no_animo', 'no_animo_baru', 'no_online', 'nama']) ? 'pokok-' . str_replace('_', '-', $column === 'no_animo_baru' ? 'no_animo' : $column) : '' }}">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'direction' => ($sort === $column && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan {{ $label }}">
                                    <span>{{ $label }}</span>
                                    <span class="sort-icon text-muted">@if ($sort === $column){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                        @endforeach
                        @if (Auth::user()->isSuperadmin())<th class="pokok-aksi">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td class="pokok-no">{{ ($data->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="pokok-created-at">{{ $item->created_at ? date('d-m-Y H:i', strtotime($item->created_at)) : '-' }}</td>
                            @foreach (\App\Models\Pokok::EXCEL_COLUMNS as $column => $label)
                                <td class="{{ in_array($column, ['no_animo', 'no_animo_baru', 'no_online', 'nama']) ? 'pokok-' . str_replace('_', '-', $column === 'no_animo_baru' ? 'no_animo' : $column) : '' }}"
                                    @if (in_array($column, ['no_animo', 'no_animo_baru', 'no_online', 'nama'])) title="{{ $item->{$column} ?? '' }}" @endif>{{ $column === 'tgl_lahir' ? \App\Support\BirthDate::formatDisplay($item->{$column}) : ($item->{$column} ?? '-') }}</td>
                            @endforeach
                            @if (Auth::user()->isSuperadmin())<td class="pokok-aksi">
                                <div class="pokok-row-actions">
                                    <a href="{{ route('pokok.edit', $item) }}" class="btn btn-sm btn-primary text-white">Edit</a>
                                    <form action="{{ route('pokok.delete', $item) }}" method="post">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="return confirm('Hapus data ini?')" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </div>
                            </td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ count(\App\Models\Pokok::EXCEL_COLUMNS) + (Auth::user()->isSuperadmin() ? 3 : 2) }}" class="text-center py-4">Tidak ada data untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="pokok-table-note">Geser tabel ke kanan untuk melihat seluruh kolom.</p>
        <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
