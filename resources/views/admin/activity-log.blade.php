@extends('layouts.admin')

@section('page', 'Riwayat Aktivitas')

@section('breadcrumb')
    @if (Auth::user()->isSuperadmin())
        <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    @endif
    <li class="breadcrumb-item active">{{ Auth::user()->isSuperadmin() ? '/ ' : '' }}Riwayat Aktivitas</li>
@endsection

@section('content')
<div class="container-fluid">
    <div class="white-box p-3 mt-2">
        <h3 class="box-title mb-2" style="font-size: 1.3rem !important;">Riwayat Aktivitas</h3>
        <div class="pokok-filter-card">
            <form method="GET" action="{{ route('admin-activity.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="pokok-filter-label">Peran</label>
                    <select name="role" class="form-select form-select-sm" aria-label="Peran">
                        <option value="">Semua peran</option>
                        <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admin</option>
                        <option value="superadmin" @selected(($filters['role'] ?? '') === 'superadmin')>Superadmin</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="pokok-filter-label">ID Pengguna</label>
                    <input type="number" min="1" name="user_id" class="form-control form-control-sm" placeholder="ID pengguna" value="{{ $filters['user_id'] ?? '' }}">
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="pokok-filter-label">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $filters['date_from'] ?? '' }}" aria-label="Dari tanggal">
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label class="pokok-filter-label">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $filters['date_to'] ?? '' }}" aria-label="Sampai tanggal">
                </div>
                <div class="col-12 col-md-auto d-flex gap-2 ms-auto">
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-filter"></i> Filter</button>
                    <a href="{{ route('admin-activity.index') }}" class="btn btn-sm btn-secondary">Reset</a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle table-sm">
                <thead>
                    <tr class="table-dark">
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Peran</th>
                        <th>Aktivitas</th>
                        <th>Rute / Path</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td><strong>{{ $log->created_at?->format('d-m-Y H:i:s') }}</strong></td>
                            <td><strong>{{ $log->user_name }}</strong> <small class="text-muted">({{ $log->user_id }})</small></td>
                            <td><span class="badge bg-secondary">{{ $log->user_role }}</span></td>
                            <td><strong>{{ $log->action }}</strong></td>
                            <td>{{ $log->route_name ?? $log->path }}<br><small class="text-muted">{{ $log->path }}</small></td>
                            <td><span class="badge bg-dark">{{ $log->method }}</span></td>
                            <td><span class="badge {{ $log->status_code < 400 ? 'bg-success' : 'bg-danger' }}">{{ $log->status_code }}</span></td>
                            <td><code>{{ $log->ip_address }}</code></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-2">{{ $logs->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
