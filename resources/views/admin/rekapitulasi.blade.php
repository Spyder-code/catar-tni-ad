@extends('layouts.admin')
@section('page', 'Rekapitulasi')
@section('style')
<style>
    .rekap-header {
        text-align: center;
        padding: .75rem 1rem 1rem;
        border-bottom: 2px solid #cbd5e1;
        margin-bottom: 1rem;
        position: relative;
    }
    .rekap-title {
        font-size: 1.35rem !important;
        font-weight: 900 !important;
        color: #0f172a !important;
        letter-spacing: 0.4px;
        margin-bottom: .25rem !important;
    }
    .rekap-subtitle {
        font-size: 1rem !important;
        font-weight: 700 !important;
        color: #334155 !important;
        margin: 0;
    }
    .rekap-table-wrap {
        border: 2px solid #94a3b8;
        border-radius: .75rem;
        overflow: auto;
    }
    .rekap-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0;
        font-size: 15px;
    }
    .rekap-table th,
    .rekap-table td {
        padding: .65rem .95rem;
        border-bottom: 1.5px solid #cbd5e1;
        border-right: 1px solid #cbd5e1;
        vertical-align: middle;
    }
    .rekap-table th:last-child,
    .rekap-table td:last-child {
        border-right: none;
    }
    .rekap-table thead th {
        background: #1e293b;
        color: #ffffff;
        font-weight: 800;
        text-align: center;
    }
    .rekap-table thead th.rekap-col-wilayah {
        text-align: left;
    }
    .rekap-table tbody td {
        background: #ffffff;
        color: #0f172a;
        font-weight: 600;
    }
    .rekap-table tbody tr:nth-child(even) td {
        background: #f8fafc;
    }
    .rekap-table tbody tr:hover td {
        background: #eef2ff;
    }
    .rekap-col-no {
        width: 65px;
        text-align: center;
    }
    .rekap-col-num {
        width: 150px;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }
    .rekap-table tfoot td {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 800;
        font-size: 15.5px;
        border-top: 2px solid #475569;
        border-bottom: 1.5px solid #94a3b8;
    }
    .rekap-table tfoot tr.rekap-grand-total td {
        background: #1e293b;
        color: #ffffff;
        font-weight: 900;
        font-size: 16px;
        border-top: 2px solid #0f172a;
        border-bottom: none;
    }
    .rekap-pokok-box {
        margin-top: 1.25rem;
        border: 2px solid #94a3b8;
        border-radius: .75rem;
        overflow: hidden;
        background: #f8fafc;
    }
    .rekap-pokok-box-title {
        background: #1b4332;
        color: #ffffff;
        padding: .7rem 1rem;
        font-weight: 800;
        font-size: 1rem;
        margin: 0;
    }
    .rekap-pokok-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        font-size: 15.5px;
    }
    .rekap-pokok-table th,
    .rekap-pokok-table td {
        padding: .75rem 1rem;
        text-align: center;
        border-right: 1px solid #cbd5e1;
        font-variant-numeric: tabular-nums;
    }
    .rekap-pokok-table th:last-child,
    .rekap-pokok-table td:last-child {
        border-right: none;
    }
    .rekap-pokok-table th {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 800;
        border-bottom: 1.5px solid #94a3b8;
    }
    .rekap-pokok-table td {
        background: #ffffff;
        color: #0f172a;
        font-weight: 900;
        font-size: 1.25rem;
    }
    @media print {
        .topbar,
        .left-sidebar,
        .footer,
        .rekap-no-print {
            display: none !important;
        }
        .page-wrapper {
            margin-left: 0 !important;
            padding-top: 0 !important;
        }
        .white-box {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        .rekap-table th,
        .rekap-table td,
        .rekap-pokok-table th,
        .rekap-pokok-table td {
            padding: 5px 8px !important;
            font-size: 12px !important;
        }
    }
</style>
@endsection
@section('breadcrumb')
    @if (Auth::user()->isSuperadmin())
        <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">{{ Auth::user()->isSuperadmin() ? '/ ' : '' }}Rekapitulasi</li>
@endsection
@section('content')
<div class="container-fluid">
    <div class="white-box mt-3 p-3 p-md-4">
        <div class="row align-items-center justify-content-between mb-3 g-2 rekap-no-print">
            <div class="col-12 col-md-auto">
                <form action="{{ route('rekapitulasi') }}" method="get" class="d-flex flex-wrap align-items-center gap-2">
                    <div class="d-flex align-items-center gap-1">
                        <label for="filter-tanggal-validasi" class="form-label mb-0 small fw-bold text-secondary">Tgl Validasi:</label>
                        <input id="filter-tanggal-validasi" type="date" name="tanggal_validasi" class="form-control form-control-sm"
                            value="{{ $tanggalValidasi ?? request('tanggal_validasi') }}">
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <label for="filter-tanggal-akhir" class="form-label mb-0 small text-secondary">s/d</label>
                        <input id="filter-tanggal-akhir" type="date" name="tanggal_akhir" class="form-control form-control-sm"
                            value="{{ $tanggalAkhir ?? request('tanggal_akhir') }}" title="Tanggal Akhir (Opsional)">
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    @if (!empty($tanggalValidasi) || !empty($tanggalAkhir))
                        <a href="{{ route('rekapitulasi') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                            <i class="fas fa-undo me-1"></i> Reset
                        </a>
                    @endif
                </form>
            </div>
            <div class="col-12 col-md-auto d-flex gap-2 justify-content-end">
                <a href="{{ route('rekapitulasi.export', ['tanggal_validasi' => $tanggalValidasi ?? request('tanggal_validasi'), 'tanggal_akhir' => $tanggalAkhir ?? request('tanggal_akhir')]) }}"
                    class="btn btn-sm btn-success text-white">
                    <i class="fas fa-file-excel me-1"></i> Export Excel
                </a>
                <button type="button" class="btn btn-sm btn-secondary text-white" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Cetak Rekapitulasi
                </button>
            </div>
        </div>

        <div class="rekap-header">
            <h3 class="rekap-title text-uppercase">REKAPITULASI ANIMO VALIDASI / DAFTAR ULANG</h3>
            <p class="rekap-subtitle">{{ $tanggalLabel }}</p>
        </div>

        <div class="rekap-table-wrap">
            <table class="rekap-table">
                <thead>
                    <tr>
                        <th class="rekap-col-no">No</th>
                        <th class="rekap-col-wilayah">Wilayah</th>
                        <th class="rekap-col-num">CABA</th>
                        <th class="rekap-col-num">CATA</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $index => $row)
                        <tr>
                            <td class="rekap-col-no">{{ $index + 1 }}</td>
                            <td>{{ $row['wilayah'] }}</td>
                            <td class="rekap-col-num">{{ number_format($row['caba']) }}</td>
                            <td class="rekap-col-num">{{ number_format($row['cata']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="text-end">Total</td>
                        <td class="rekap-col-num">{{ number_format($validasiTotals['caba']) }}</td>
                        <td class="rekap-col-num">{{ number_format($validasiTotals['cata']) }}</td>
                    </tr>
                    <tr class="rekap-grand-total">
                        <td colspan="2" class="text-end">Total Jumlah</td>
                        <td colspan="2" class="text-center">{{ number_format($validasiTotals['total']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="rekap-pokok-box">
            <h4 class="rekap-pokok-box-title">Seluruh Data Pokok (Tervalidasi &amp; Belum Tervalidasi)</h4>
            <table class="rekap-pokok-table">
                <thead>
                    <tr>
                        <th>CABA</th>
                        <th>CATA</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ number_format($pokokTotals['caba']) }}</td>
                        <td>{{ number_format($pokokTotals['cata']) }}</td>
                        <td>{{ number_format($pokokTotals['total']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
