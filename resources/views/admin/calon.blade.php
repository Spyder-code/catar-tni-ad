@extends('layouts.admin')
@section('page', 'Data Calon')
@section('style')
<style>
    .calon-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .75rem; padding-bottom: .6rem; border-bottom: 2px solid #e2e8f0; }
    .calon-actions-group { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
    .calon-actions-group .btn { margin: 0 !important; }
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
    .pokok-table .calon-check { width: 45px; min-width: 45px; text-align: center; }
    .pokok-table .pokok-id { width: 65px; min-width: 65px; max-width: 65px; }
    .pokok-table .pokok-no-animo { width: 190px; min-width: 190px; max-width: 190px; }
    .pokok-table .pokok-nama { width: 250px; min-width: 250px; max-width: 250px; }
    .pokok-table-note { color: #0f172a; font-size: 13.5px; font-weight: 700; margin: .45rem 0 0; }
    .pokok-table tbody .pokok-no-animo,
    .pokok-table tbody .pokok-nama { overflow: hidden; text-overflow: ellipsis; }
    .pokok-table .pokok-aksi { position: sticky; right: 0; z-index: 1; width: 145px; min-width: 145px; background: #fff; box-shadow: -3px 0 6px rgba(0,0,0,0.12); text-align: center; }
    .pokok-table thead .pokok-aksi { z-index: 3; background: #1e293b; color: #ffffff; }
    .pokok-table .pokok-row-actions { display: flex; gap: .4rem; justify-content: center; }
    .pokok-table thead th a { color: #ffffff; text-decoration: none; display: flex; align-items: center; justify-content: space-between; gap: .35rem; font-weight: 800; }
    .pokok-table thead th a:hover { color: #facc15; }
    .pokok-table thead th a .sort-icon { font-size: .85rem; }
</style>
@endsection
@section('breadcrumb')
    @if (Auth::user()->isSuperadmin())
        <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">{{ Auth::user()->isSuperadmin() ? '/ ' : '' }}Data Calon</li>
@endsection
@section('content')
<div class="container-fluid">
    @if ($message = Session::get('success'))
        <div class="alert alert-success mt-3" role="alert">{{ $message }}</div>
    @endif
    @if ($message = Session::get('danger'))
        <div class="alert alert-danger mt-3" role="alert">{{ $message }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger mt-3" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="white-box mt-3 p-3">
        <div class="calon-actions">
            <h3 class="box-title mb-0" style="font-size: 1.35rem; font-weight: 800;">Data Calon</h3>
            <div class="calon-actions-group">
                <form action="{{ route('calon.data.exportAll') }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success text-white"><i class="fas fa-file-excel me-1"></i> Export Excel Semua</button>
                </form>
                <form action="{{ route('calon.data.exportCsvAll') }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-file-csv me-1"></i> Export CSV Semua</button>
                </form>
                <form action="{{ route('calon.data.exportFilter', request()->query()) }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success text-white"><i class="fas fa-filter me-1"></i> Export Excel by Filter</button>
                </form>
                <form action="{{ route('calon.data.exportCsvFilter', request()->query()) }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-file-csv me-1"></i> Export CSV by Filter</button>
                </form>
                @if (Auth::user()->isSuperadmin())
                <form action="{{ route('calon.deleteAll') }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" onclick="return confirm('Hapus semua data calon?')" class="btn btn-sm btn-danger text-white"><i class="fas fa-trash-alt me-1"></i> Hapus Semua</button>
                </form>
                @endif
            </div>
        </div>

        <form method="get" action="{{ route('calon') }}" class="pokok-filter-card" aria-label="Filter data calon">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="calon-search" class="pokok-filter-label">Cari Calon</label>
                    <input id="calon-search" name="q" type="search" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, NIK, no animo, no validasi">
                </div>
                <div class="col-6 col-md-2">
                    <label for="calon-jenis" class="pokok-filter-label">Jenis</label>
                    <select id="calon-jenis" name="jenis" class="form-control form-control-sm">
                        <option value="">Semua jenis</option>
                        <option value="CABA" @selected(request('jenis') === 'CABA')>CABA</option>
                        <option value="CATA" @selected(request('jenis') === 'CATA')>CATA</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="calon-validasi" class="pokok-filter-label">Validasi</label>
                    <select id="calon-validasi" name="validasi" class="form-control form-control-sm">
                        <option value="">Semua status</option>
                        <option value="sudah" @selected(request('validasi') === 'sudah')>Sudah validasi</option>
                        <option value="belum" @selected(request('validasi') === 'belum')>Belum validasi</option>
                    </select>
                </div>
                @if ($kodims->isNotEmpty())
                <div class="col-12 col-md-2">
                    <label for="calon-kodim" class="pokok-filter-label">Kodim</label>
                    <select id="calon-kodim" name="kodim" class="form-control form-control-sm">
                        <option value="">Semua Kodim</option>
                        @foreach ($kodims as $kodim)
                            <option value="{{ $kodim }}" @selected(request('kodim') === $kodim)>{{ $kodim }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter me-1"></i> Cari / Filter</button>
                    <a href="{{ route('calon') }}" class="btn btn-secondary btn-sm"><i class="fas fa-undo me-1"></i> Reset</a>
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
            <p class="mb-0 text-dark fw-bold">Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} data calon.</p>
            <div class="d-flex align-items-center gap-2">
                <label for="calon-per-page" class="mb-0 text-dark fw-bold" style="white-space: nowrap;">Tampilkan:</label>
                <select id="calon-per-page" class="form-control form-control-sm" style="width: auto; min-width: 95px; height: 34px !important; min-height: 34px !important; padding: 2px 8px !important;" onchange="window.location.href=this.value">
                    @foreach ([10, 25, 50, 100] as $limit)
                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $limit, 'page' => 1]) }}" @selected($perPage == $limit)>{{ $limit }} baris</option>
                    @endforeach
                </select>
            </div>
        </div>

        <form action="{{ route('calon.data.export') }}" method="post" id="form-export-selected">
            @csrf
            <div class="pokok-table-shell" role="region" aria-label="Tabel data calon, geser untuk melihat kolom lain" tabindex="0">
                <table class="pokok-table">
                    <thead>
                        <tr>
                            <th class="calon-check"><input type="checkbox" id="check-all" style="height: 18px; width: 18px"></th>
                            <th class="pokok-id">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'id', 'direction' => ($sort === 'id' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan ID">
                                    <span>ID</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'id'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th class="pokok-no-animo">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'no_animo', 'direction' => ($sort === 'no_animo' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan No animo">
                                    <span>No animo</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'no_animo'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th class="pokok-no-animo">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'no_online', 'direction' => ($sort === 'no_online' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}">
                                    <span>No validasi</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'no_online'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th class="pokok-nama">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'nama', 'direction' => ($sort === 'nama' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Nama">
                                    <span>Nama</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'nama'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'tgl_lahir', 'direction' => ($sort === 'tgl_lahir' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tanggal lahir">
                                    <span>Tanggal lahir</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'tgl_lahir'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'tem_lahir', 'direction' => ($sort === 'tem_lahir' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tempat lahir">
                                    <span>Tempat lahir</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'tem_lahir'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'updated_at', 'direction' => ($sort === 'updated_at' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tanggal daftar">
                                    <span>Tanggal daftar</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'updated_at'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th class="pokok-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $item)
                        <tr>
                            <td class="calon-check">
                                <input type="checkbox" name="calon[]" value="{{ $item->id }}" style="height: 18px; width: 18px" class="form-check calon-item">
                            </td>
                            <td class="pokok-id">{{ $item->id }}</td>
                            <td class="pokok-no-animo" title="{{ $item->no_animo }}">{{ $item->no_animo ?? '-' }}</td>
                            <td class="pokok-no-animo">{{ $item->no_online ?: '-' }}</td>
                            <td class="pokok-nama" title="{{ $item->nama }}">{{ $item->nama ?? '-' }}</td>
                            <td>{{ $item->tgl_lahir ? date('d F Y', strtotime($item->tgl_lahir)) : '-' }}</td>
                            <td>{{ $item->tem_lahir ?? '-' }}</td>
                            <td>{{ $item->updated_at ? date('d F Y', strtotime($item->updated_at)) : '-' }}</td>
                            <td class="pokok-aksi">
                                <div class="pokok-row-actions">
                                    @if (!preg_match('~^082\.\d{5}/(?:BA|TA)$~', (string) $item->no_online))
                                        <a href="{{ route('calon.verify.show', $item->id) }}" class="btn btn-sm btn-primary">Cek</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">Tidak ada data calon.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="pokok-table-note">Geser tabel ke kanan untuk melihat seluruh kolom.</p>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                <button type="submit" class="btn btn-primary text-white"><i class="fas fa-file-excel"></i> Export Terpilih (Excel)</button>
                <button type="submit" formaction="{{ route('calon.data.exportCsv') }}" class="btn btn-outline-primary"><i class="fas fa-file-csv"></i> Export Terpilih (CSV)</button>
                <button type="button" class="btn btn-outline-secondary" id="uncheck">Uncheck All</button>
            </div>
            <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script>
    $('#check-all').on('change', function () {
        $('.calon-item').prop('checked', this.checked);
    });
    $('#uncheck').on('click', function () {
        $('.calon-item').prop('checked', false);
        $('#check-all').prop('checked', false);
    });
    $('.calon-item').on('change', function () {
        if (!this.checked) {
            $('#check-all').prop('checked', false);
        } else if ($('.calon-item:checked').length === $('.calon-item').length) {
            $('#check-all').prop('checked', true);
        }
    });

    $('#form-export-selected').on('submit', function (e) {
        if ($('.calon-item:checked').length === 0) {
            e.preventDefault();
            alert('Harap pilih data calon terlebih dahulu');
            return false;
        }
    });

    function deleteCalon(id) {
        if (!confirm('Hapus calon ini?')) {
            return;
        }
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        const url = {!! json_encode(route('calon.destroy')) !!};
        $.ajax({
            type: 'DELETE',
            url: url,
            data: { id: id },
            success: function () {
                location.reload();
            },
            error: function (xhr) {
                alert(xhr.responseJSON?.message || 'Gagal menghapus calon.');
            }
        });
    }
</script>
@endsection
