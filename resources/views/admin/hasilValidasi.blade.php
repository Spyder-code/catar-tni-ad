@extends('layouts.admin')
@section('page', 'Hasil Validasi')
@section('style')
<style>
    .calon-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; }
    .calon-actions-group { display: flex; flex-wrap: wrap; gap: .5rem; }
    .calon-actions-group .btn { margin: 0 !important; }
    .stat-card {
        border-radius: .85rem;
        border: 2px solid #cbd5e1;
        background: #fff;
        padding: .85rem 1.15rem;
        box-shadow: 0 4px 12px rgba(0,0,0,.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,.12); }
    .stat-card .stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }
    .stat-card .stat-title { font-size: .88rem; color: #1e293b; font-weight: 800; text-transform: uppercase; margin-bottom: .15rem; }
    .stat-card .stat-value { font-size: 1.8rem; font-weight: 900; color: #0f172a; margin: 0; line-height: 1.1; }
    .stat-card .stat-desc { font-size: .88rem; color: #334155; font-weight: 700; margin-top: .15rem; }
    .pokok-table-shell { max-height: 68vh; overflow: auto; border: 2px solid #94a3b8; border-radius: .75rem; scrollbar-color: #a5b8cc #edf2f7; }
    .pokok-table { width: max-content; min-width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; font-size: 15px; }
    .pokok-table th, .pokok-table td { white-space: nowrap; padding: .85rem 1rem; border-bottom: 1.5px solid #cbd5e1; vertical-align: middle; }
    .pokok-table thead th { position: sticky; top: 0; z-index: 2; background: #1e293b; color: #ffffff; font-size: 15px; font-weight: 800; box-shadow: 0 2px 4px rgba(0,0,0,0.15); }
    .pokok-table tbody td { background: #fff; color: #0f172a; font-weight: 600; }
    .pokok-table .pokok-no { width: 55px; min-width: 55px; max-width: 55px; text-align: center; }
    .pokok-table .calon-check { width: 45px; min-width: 45px; text-align: center; }
    .pokok-table .pokok-no-animo { width: 190px; min-width: 190px; max-width: 190px; }
    .pokok-table .pokok-nama { width: 250px; min-width: 250px; max-width: 250px; }
    .pokok-table-note { color: #0f172a; font-size: 14px; font-weight: 700; margin: .55rem 0 0; }
    .pokok-table tbody .pokok-no-animo,
    .pokok-table tbody .pokok-nama { overflow: hidden; text-overflow: ellipsis; }
    .pokok-table .pokok-aksi { position: sticky; right: 0; z-index: 1; width: 115px; min-width: 115px; background: #fff; box-shadow: -3px 0 6px rgba(0,0,0,0.12); text-align: center; }
    .pokok-table thead .pokok-aksi { z-index: 3; background: #1e293b; color: #ffffff; }
    .pokok-table tbody td.pokok-aksi.dropdown-open,
    .pokok-table tbody td.pokok-aksi:has(.dropdown-menu.show),
    .pokok-table tbody tr:hover td.pokok-aksi,
    .pokok-table tbody td.pokok-aksi:focus-within { z-index: 100; }
    .pokok-table .pokok-aksi .dropdown-toggle { min-height: 34px !important; padding: 4px 14px !important; font-size: 13.5px !important; }
    .pokok-table .pokok-row-actions { display: flex; gap: .4rem; justify-content: center; }
    .pokok-table thead th a { color: inherit; text-decoration: none; display: flex; align-items: center; justify-content: space-between; gap: .35rem; }
    .pokok-table thead th a:hover { color: #0284c7; }
    .pokok-table thead th a .sort-icon { font-size: .75rem; }
</style>
@endsection
@section('breadcrumb')
    @if (Auth::user()->isSuperadmin())
        <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">{{ Auth::user()->isSuperadmin() ? '/ ' : '' }}Hasil Validasi</li>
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

    {{-- STATISTIK HASIL VALIDASI --}}
    <div class="row g-2 mt-1 mb-2">
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div>
                    <div class="stat-title">Jumlah Keseluruhan</div>
                    <div class="stat-value text-primary">{{ number_format($statistics['total'] ?? 0) }}</div>
                    <div class="stat-desc">
                        @if (request('tanggal_validasi'))
                            Per tgl {{ date('d/m/Y', strtotime(request('tanggal_validasi'))) }}
                        @else
                            Total calon tervalidasi
                        @endif
                    </div>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div>
                    <div class="stat-title">Sumber Bintara (BA)</div>
                    <div class="stat-value text-warning">{{ number_format($statistics['bintara'] ?? 0) }}</div>
                    <div class="stat-desc">
                        @if ($statistics['total'] > 0)
                            {{ round(($statistics['bintara'] / $statistics['total']) * 100, 1) }}% dari total
                        @else
                            0% dari total
                        @endif
                    </div>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-user-shield"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div>
                    <div class="stat-title">Sumber Tamtama (TA)</div>
                    <div class="stat-value text-danger">{{ number_format($statistics['tamtama'] ?? 0) }}</div>
                    <div class="stat-desc">
                        @if ($statistics['total'] > 0)
                            {{ round(($statistics['tamtama'] / $statistics['total']) * 100, 1) }}% dari total
                        @else
                            0% dari total
                        @endif
                    </div>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="white-box p-3">
        <div class="calon-actions mb-2">
            <div>
                <h3 class="box-title mb-0" style="font-size: 1.3rem !important;">
                    Hasil Validasi
                    @if (!empty($setting?->batas_waktu_batal_validasi))
                        @if ($isBatalValidasiExpired)
                            <span class="badge bg-danger ms-2" style="font-size: .75rem;"><i class="fas fa-clock"></i> Batas Waktu Telah Berakhir: {{ date('d-m-Y H:i', strtotime($setting->batas_waktu_batal_validasi)) }}</span>
                        @else
                            <span class="badge bg-warning text-dark ms-2" style="font-size: .75rem;"><i class="fas fa-clock"></i> Batas Pembatalan: {{ date('d-m-Y H:i', strtotime($setting->batas_waktu_batal_validasi)) }}</span>
                        @endif
                    @endif
                </h3>
                <small class="text-muted fw-bold">
                    @if (!Auth::user()->isSuperadmin())
                        Menampilkan data calon yang Anda validasi ({{ Auth::user()->name }}).
                    @else
                        Menampilkan seluruh data calon yang telah divalidasi oleh semua admin.
                    @endif
                </small>
            </div>
            <div class="calon-actions-group">
                <form action="{{ route('calon.hasilValidasi.exportAll') }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-file-excel"></i> Export Semua</button>
                </form>
                <form action="{{ route('calon.hasilValidasi.exportFilter', request()->query()) }}" method="post" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success text-white"><i class="fas fa-filter"></i> Export by Filter</button>
                </form>
            </div>
        </div>

        {{-- FILTER FORM --}}
        <div class="pokok-filter-card">
            <form method="get" action="{{ route('calon.hasilValidasi') }}" class="row g-2 align-items-end" aria-label="Filter hasil validasi">
                <div class="col-12 col-md-3">
                    <label for="validasi-search" class="pokok-filter-label">Cari calon</label>
                    <input id="validasi-search" name="q" type="search" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama, NIK, no animo, no validasi">
                </div>
                <div class="col-6 col-md-2">
                    <label for="validasi-tanggal" class="pokok-filter-label">Tgl Validasi</label>
                    <input id="validasi-tanggal" name="tanggal_validasi" type="date" class="form-control form-control-sm" value="{{ request('tanggal_validasi') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label for="validasi-jenis" class="pokok-filter-label">Sumber / Jenis</label>
                    <select id="validasi-jenis" name="jenis" class="form-control form-control-sm">
                        <option value="">Semua sumber</option>
                        <option value="CABA" @selected(request('jenis') === 'CABA')>Bintara (CABA)</option>
                        <option value="CATA" @selected(request('jenis') === 'CATA')>Tamtama (CATA)</option>
                    </select>
                </div>
                @if (Auth::user()->isSuperadmin())
                <div class="col-6 col-md-2">
                    <label for="validasi-kodim" class="pokok-filter-label">Kodim</label>
                    <select id="validasi-kodim" name="kodim" class="form-control form-control-sm">
                        <option value="">Semua Kodim</option>
                        @foreach ($kodims as $kodim)
                            <option value="{{ $kodim }}" @selected(request('kodim') === $kodim)>{{ $kodim }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="validasi-admin" class="pokok-filter-label">Username Admin Validasi</label>
                    <select id="validasi-admin" name="admin_id" class="form-control form-control-sm">
                        <option value="">Semua Admin</option>
                        @foreach ($adminValidators as $adminUser)
                            <option value="{{ $adminUser->id }}" @selected(request('admin_id') == $adminUser->id || request('admin') == $adminUser->id)>
                                {{ $adminUser->username }}@if ($adminUser->kodim) ({{ $adminUser->kodim }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                @else
                <div class="col-6 col-md-3">
                    <label for="validasi-admin" class="pokok-filter-label">Username Admin Validasi</label>
                    <input id="validasi-admin" type="text" class="form-control form-control-sm bg-light" value="{{ Auth::user()->username }}" readonly>
                </div>
                @endif
                <div class="col-12 col-md-auto d-flex gap-2 ms-auto">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter"></i> Filter</button>
                    <a href="{{ route('calon.hasilValidasi') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
            <p class="mb-0 text-muted">Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} calon tervalidasi.@if (!Auth::user()->isSuperadmin()) Validator: <strong>{{ Auth::user()->username }}</strong>.@endif</p>
            <div class="d-flex align-items-center gap-2">
                <label for="calon-per-page" class="mb-0 text-muted" style="font-size: .82rem; font-weight: 600; white-space: nowrap;">Tampilkan:</label>
                <select id="calon-per-page" class="form-control form-control-sm" style="width: auto; min-width: 95px;" onchange="window.location.href=this.value">
                    @foreach ([10, 25, 50, 100] as $limit)
                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $limit, 'page' => 1]) }}" @selected($perPage == $limit)>{{ $limit }} baris</option>
                    @endforeach
                </select>
            </div>
        </div>

        <form action="{{ route('calon.hasilValidasi.export') }}" method="post" id="form-export-selected">
            @csrf
            <div class="pokok-table-shell" role="region" aria-label="Tabel hasil validasi, geser untuk melihat kolom lain" tabindex="0">
                <table class="pokok-table">
                    <thead>
                        <tr>
                            <th class="pokok-no">No</th>
                            <th class="calon-check"><input type="checkbox" id="check-all" style="height: 18px; width: 18px"></th>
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
                            <th>Sumber</th>
                            <th class="pokok-nama">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'nama', 'direction' => ($sort === 'nama' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Nama">
                                    <span>Nama</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'nama'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'validated_by', 'direction' => ($sort === 'validated_by' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Username Admin Validasi">
                                    <span>Username Admin Validasi</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'validated_by'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'validated_at', 'direction' => ($sort === 'validated_at' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tanggal validasi">
                                    <span>Tgl Validasi</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'validated_at'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>No. KK</th>
                            <th>No KTP (NIK)</th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'tem_lahir', 'direction' => ($sort === 'tem_lahir' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tempat lahir">
                                    <span>Tempat lahir</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'tem_lahir'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'tgl_lahir', 'direction' => ($sort === 'tgl_lahir' && $direction === 'asc') ? 'desc' : 'asc', 'page' => 1]) }}" title="Urutkan Tanggal lahir">
                                    <span>Tanggal lahir</span>
                                    <span class="sort-icon text-muted">@if ($sort === 'tgl_lahir'){!! $direction === 'asc' ? '▲' : '▼' !!}@else<span style="opacity:.35;">⇅</span>@endif</span>
                                </a>
                            </th>
                            <th>DIK</th>
                            <th>Umur</th>
                            <th>Ket Umur</th>
                            <th>Suku</th>
                            <th>Agama</th>
                            <th>Jalan / Alamat</th>
                            <th>RT</th>
                            <th>RW</th>
                            <th>No Rumah</th>
                            <th>Dusun</th>
                            <th>Desa</th>
                            <th>Kecamatan</th>
                            <th>Kabupaten / Kota</th>
                            <th>No Telepon</th>
                            <th>Daftar Ke</th>
                            <th>Aspek Tidak Lulus</th>
                            <th>Keahlian</th>
                            <th>Prestasi Provinsi</th>
                            <th>Prestasi Nasional</th>
                            <th>Email</th>
                            <th>Hobi</th>
                            <th>Motivasi</th>
                            <th>Pernah Kerja</th>
                            <th>Tempat Kerja</th>
                            <th>Lama Kerja</th>
                            <th class="pokok-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $item)
                        @php
                            $noOnlineUpper = strtoupper(trim((string) $item->no_online));
                            if (str_ends_with($noOnlineUpper, '/TA')) {
                                $isTA = true;
                            } elseif (str_ends_with($noOnlineUpper, '/BA')) {
                                $isTA = false;
                            } else {
                                $isTA = $item->pokok ? $item->pokok->resolveSourceType() === 'TA' : false;
                            }
                            $sumberLabel = $isTA ? 'TAMTAMA' : 'BINTARA';
                            $sumberBadge = $isTA ? 'badge bg-danger text-white' : 'badge bg-warning text-dark';
                            $tglValidasi = $item->validated_at
                                ? date('d-m-Y H:i', strtotime($item->validated_at))
                                : ($item->pokok?->tanggal_validasi ?: '-');
                            $petugasUsername = $item->validator?->username ?? ($item->pokok?->validator?->username ?? '-');
                            $usiaDisplay = $item->umr ?: ($item->u_thn ? $item->u_thn . ' Thn ' . $item->u_bln . ' Bln ' . $item->u_hri . ' Hri' : '-');
                        @endphp
                        <tr>
                            <td class="pokok-no">{{ ($data->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="calon-check">
                                <input type="checkbox" name="calon[]" value="{{ $item->id }}" style="height: 18px; width: 18px" class="form-check calon-item">
                            </td>
                            <td class="pokok-no-animo" title="{{ $item->pokok?->no_animo }}">{{ $item->pokok?->no_animo ?? '-' }}</td>
                            <td class="pokok-no-animo">
                                <span class="fw-bold text-primary">{{ $item->no_online ?: '-' }}</span>
                            </td>
                            <td>
                                <span class="{{ $sumberBadge }}">{{ $sumberLabel }}</span>
                            </td>
                            <td class="pokok-nama" title="{{ $item->nama }}">{{ $item->nama ?? '-' }}</td>
                            <td><span class="fw-bold text-dark">{{ $petugasUsername }}</span></td>
                            <td>{{ $tglValidasi }}</td>
                            <td><code>{{ $item->no_kk ?: '-' }}</code></td>
                            <td><code>{{ $item->ktp ?: '-' }}</code></td>
                            <td>{{ $item->tem_lahir ?: ($item->pokok?->tem_lahir ?: '-') }}</td>
                            <td>{{ \App\Support\BirthDate::formatDisplay($item->tgl_lahir ?: $item->pokok?->tgl_lahir) }}</td>
                            <td>{{ $item->dik ? (strtotime($item->dik) ? date('d-m-Y', strtotime($item->dik)) : $item->dik) : '-' }}</td>
                            <td>{{ $usiaDisplay }}</td>
                            <td>{{ $item->ket_umr ?: '-' }}</td>
                            <td>{{ $item->suku ?: ($item->pokok?->suku ?: '-') }}</td>
                            <td>{{ $item->agama ?: ($item->pokok?->agama ?: '-') }}</td>
                            <td>{{ $item->alamat ?: ($item->pokok?->alamat_c ?: '-') }}</td>
                            <td>{{ $item->rt ?: '-' }}</td>
                            <td>{{ $item->rw ?: '-' }}</td>
                            <td>{{ $item->no ?: '-' }}</td>
                            <td>{{ $item->dsn ?: '-' }}</td>
                            <td>{{ $item->ds ?: '-' }}</td>
                            <td>{{ $item->kec ?: '-' }}</td>
                            <td>{{ $item->kab ?: '-' }}</td>
                            <td>{{ $item->telp ?: ($item->pokok?->no_telp_wa ?: '-') }}</td>
                            <td>{{ $item->daftar_ke ?: '-' }}</td>
                            <td>{{ $item->aspek_tl ?: '-' }}</td>
                            <td>{{ $item->keahlian ?: '-' }}</td>
                            <td>{{ $item->prestasi_provinsi ?: '-' }}</td>
                            <td>{{ $item->prestasi_nasional ?: '-' }}</td>
                            <td>{{ $item->email ?: ($item->pokok?->email ?: '-') }}</td>
                            <td>{{ $item->hobi ?: '-' }}</td>
                            <td>{{ $item->motifasi ?: '-' }}</td>
                            <td>{{ $item->pernah_kerja ?: '-' }}</td>
                            <td>{{ $item->tempat_kerja ?: '-' }}</td>
                            <td>{{ $item->lama_kerja ?: '-' }}</td>
                            <td class="pokok-aksi">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-primary dropdown-toggle text-white" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Aksi
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('calon.verify.show', ['calon' => $item->id, 'from' => 'hasil-validasi']) }}" title="Edit / Perbaiki Data Calon">
                                                <i class="fas fa-edit text-warning"></i> Edit
                                            </a>
                                        </li>
                                        @if ($canBatalValidasi)
                                        <li>
                                            <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#cancel-validation-modal" data-action="{{ route('calon.verify.cancel', $item->id) }}" data-name="{{ $item->nama }}" data-number="{{ $item->no_online }}">
                                                <i class="fas fa-undo"></i> Batalkan validasi
                                            </button>
                                        </li>
                                        @endif
                                        <li>
                                            <a class="dropdown-item" href="{{ route('calon.print', $item->id) }}" target="_blank" title="Cetak Surat Pendaftaran">
                                                <i class="fas fa-print text-primary"></i> Cetak
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="38" class="text-center py-4 text-muted">Tidak ada data hasil validasi.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="pokok-table-note">Geser tabel ke kanan untuk melihat seluruh kolom.</p>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                <button type="submit" class="btn btn-sm btn-primary text-white"><i class="fas fa-file-excel"></i> Export Terpilih (Excel)</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="uncheck">Uncheck All</button>
            </div>
            <div class="mt-3">{{ $data->links('pagination::bootstrap-5') }}</div>
        </form>
    </div>
</div>

@if ($canBatalValidasi)
<div class="modal fade" id="cancel-validation-modal" tabindex="-1" aria-labelledby="cancel-validation-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="cancel-validation-form" method="post">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="cancel-validation-title">Batalkan validasi calon</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p>Nomor validasi <strong id="cancel-validation-number"></strong> milik <strong id="cancel-validation-name"></strong> akan dikosongkan. Calon perlu diverifikasi kembali.</p>
                    <label class="d-flex align-items-start gap-2" for="cancel-validation-consent">
                        <input type="checkbox" id="cancel-validation-consent" name="persetujuan" value="1" required>
                        <span>Saya menyetujui pembatalan validasi ini.</span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button>
                    <button type="submit" id="cancel-validation-submit" class="btn btn-danger" disabled>Batalkan validasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('script')
<script>
    const cancelModal = document.getElementById('cancel-validation-modal');
    if (cancelModal) {
        cancelModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('cancel-validation-form').action = button.dataset.action;
            document.getElementById('cancel-validation-name').textContent = button.dataset.name;
            document.getElementById('cancel-validation-number').textContent = button.dataset.number;
            document.getElementById('cancel-validation-consent').checked = false;
            document.getElementById('cancel-validation-submit').disabled = true;
        });
        document.getElementById('cancel-validation-consent').addEventListener('change', function () {
            document.getElementById('cancel-validation-submit').disabled = !this.checked;
        });
    }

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

    $(document).on('show.bs.dropdown', '.pokok-aksi .dropdown', function () {
        $(this).closest('td.pokok-aksi').addClass('dropdown-open');
    });
    $(document).on('hide.bs.dropdown', '.pokok-aksi .dropdown', function () {
        $(this).closest('td.pokok-aksi').removeClass('dropdown-open');
    });
</script>
@endsection
