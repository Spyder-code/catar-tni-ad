@extends('layouts.admin')
@section('page', 'Manajemen Admin')
@section('breadcrumb')
    <li><a href="{{ route('home') }}" class="breadcrumb-item nav-link">Dashboard</a></li>
    <li class="breadcrumb-item active">/ Manajemen Admin</li>
@endsection
@section('content')
<div class="container-fluid">
    @if (session('success'))<div class="alert alert-success mt-3">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger mt-3"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="white-box p-3 mt-2">
        <h3 class="box-title mb-1" style="font-size: 1.3rem !important;">Tambah Admin</h3>
        <p class="text-muted mb-2 small fw-bold">Upload Data Pokok terlebih dahulu agar pilihan Kodim muncul di sini.</p>
        @if ($kodims->isEmpty())
            <div class="alert alert-warning py-2 px-3">Belum ada Kodim di Data Pokok. <a href="{{ route('pokok') }}">Upload Data Pokok</a> sebelum menambah admin.</div>
        @else
            <form action="{{ route('admin-management.store') }}" method="post" data-nrp-form class="pokok-filter-card mb-2">
                @csrf
                <div class="row g-2">
                    <div class="col-12 col-md-3">
                        <label for="new-name" class="pokok-filter-label">Nama</label>
                        <input id="new-name" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-username" class="pokok-filter-label">Username</label>
                        <input id="new-username" name="username" class="form-control form-control-sm" value="{{ old('username') }}" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-email" class="pokok-filter-label">Email</label>
                        <input id="new-email" type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" autocomplete="off" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-kodim" class="pokok-filter-label">Kodim</label>
                        <select id="new-kodim" name="kodim" class="form-control form-control-sm" required>
                            <option value="">Pilih Kodim</option>
                            @foreach ($kodims as $kodim)
                                <option value="{{ $kodim }}" @selected(old('kodim') === $kodim)>{{ $kodim }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-pangkat" class="pokok-filter-label">Pangkat <small class="text-muted fw-bold">(Wajib jika PJ)</small></label>
                        <input id="new-pangkat" name="pangkat" class="form-control form-control-sm" value="{{ old('pangkat') }}" maxlength="50" placeholder="Contoh: Sertu" data-pj-required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-nrp" class="pokok-filter-label">NRP <small class="text-muted fw-bold">(Wajib jika PJ)</small></label>
                        <input id="new-nrp" name="nrp" class="form-control form-control-sm" value="{{ old('nrp') }}" maxlength="50" data-nrp data-pj-required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-password" class="pokok-filter-label">Password</label>
                        <input id="new-password" type="password" name="password" class="form-control form-control-sm" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="new-password-confirmation" class="pokok-filter-label">Konfirmasi Password</label>
                        <input id="new-password-confirmation" type="password" name="password_confirmation" class="form-control form-control-sm" minlength="8" required autocomplete="new-password-confirmation">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="pokok-filter-label">Penanggung Jawab / TTD</label>
                        <div class="d-flex align-items-center gap-3 pt-1">
                            <label class="mb-0 fw-bold" style="font-size: 13.5px;"><input type="radio" name="penanggung_jawab" value="1" @checked(old('penanggung_jawab') === '1') required> Ya</label>
                            <label class="mb-0 fw-bold" style="font-size: 13.5px;"><input type="radio" name="penanggung_jawab" value="0" @checked(old('penanggung_jawab', '0') === '0')> Tidak</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="pokok-filter-label">Bisa Batalkan Validasi</label>
                        <div class="d-flex align-items-center gap-3 pt-1">
                            <label class="mb-0 fw-bold" style="font-size: 13.5px;"><input type="radio" name="bisa_batal_validasi" value="1" @checked(old('bisa_batal_validasi', '1') === '1') required> Ya</label>
                            <label class="mb-0 fw-bold" style="font-size: 13.5px;"><input type="radio" name="bisa_batal_validasi" value="0" @checked(old('bisa_batal_validasi') === '0')> Tidak</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">
                    <small class="text-muted fw-bold">Hanya satu admin per Kodim. Memilih "Ya" akan mengganti penanggung jawab sebelumnya.</small>
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-user-plus"></i> Tambah Admin</button>
                </div>
            </form>
        @endif
    </div>

    <div class="white-box p-3 mt-3">
        <h3 class="box-title mb-2" style="font-size: 1.3rem !important;">Daftar Admin</h3>
        <div class="table-responsive"><table class="table table-striped align-middle table-sm">
            <thead>
                <tr class="table-dark">
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Pangkat</th>
                    <th>NRP</th>
                    <th>Kodim</th>
                    <th>Penanggung jawab / TTD</th>
                    <th>Bisa Batalkan Validasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($admins as $admin)
                <tr>
                    <td><strong>{{ $admin->name }}</strong></td>
                    <td>
                        @if ($admin->isSuperadmin())
                            <span class="badge bg-primary"><i class="fas fa-user-shield"></i> Superadmin</span>
                        @else
                            <span class="badge bg-info text-dark">Admin</span>
                        @endif
                    </td>
                    <td>{{ $admin->username }}</td>
                    <td>{{ $admin->email }}</td>
                    <td>{{ $admin->pangkat ?: '—' }}</td>
                    <td><code>{{ $admin->nrp ?: '—' }}</code></td>
                    <td><span class="badge bg-secondary">{{ $admin->kodim }}</span></td>
                    <td>
                        @if ($admin->isPenanggungJawab())
                            <span class="badge bg-success"><i class="fas fa-check"></i> Ya</span>
                        @else
                            <span class="badge bg-light text-dark">Tidak</span>
                        @endif
                    </td>
                    <td>
                        @if ($admin->canBatalValidasi())
                            <span class="badge bg-success"><i class="fas fa-check"></i> Ya</span>
                        @else
                            <span class="badge bg-light text-dark">Tidak</span>
                        @endif
                    </td>
                    <td>
                        <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#edit-admin-{{ $admin->id }}"><i class="fas fa-edit"></i> Edit</button>
                        @if ($admin->isSuperadmin())
                            <span class="badge bg-light text-muted border" title="Akun superadmin tidak dapat dihapus dari menu ini"><i class="fas fa-lock"></i> Akun inti</span>
                        @else
                            <form class="d-inline" action="{{ route('admin-management.destroy', $admin) }}" method="post" onsubmit="return confirm('Hapus admin ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger text-white" type="submit"><i class="fas fa-trash"></i> Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
                <tr class="collapse" id="edit-admin-{{ $admin->id }}"><td colspan="10">
                    <form action="{{ route('admin-management.update', $admin) }}" method="post" class="p-3 border rounded bg-light" data-nrp-form>
                        @csrf @method('PUT')
                        <div class="row g-2">
                            <div class="col-md-4 mb-2"><label class="pokok-filter-label" for="name-{{ $admin->id }}">Nama</label><input class="form-control form-control-sm" id="name-{{ $admin->id }}" name="name" value="{{ $admin->name }}" required></div>
                            <div class="col-md-4 mb-2"><label class="pokok-filter-label" for="username-{{ $admin->id }}">Username</label><input class="form-control form-control-sm" id="username-{{ $admin->id }}" name="username" value="{{ $admin->username }}" required></div>
                            <div class="col-md-4 mb-2"><label class="pokok-filter-label" for="email-{{ $admin->id }}">Email</label><input class="form-control form-control-sm" type="email" id="email-{{ $admin->id }}" name="email" value="{{ $admin->email }}" required></div>
                            <div class="col-md-4 mb-2"><label class="pokok-filter-label" for="pangkat-{{ $admin->id }}">Pangkat</label><input class="form-control form-control-sm" id="pangkat-{{ $admin->id }}" name="pangkat" value="{{ $admin->pangkat }}" maxlength="50" placeholder="Contoh: Sertu" data-pj-required><div class="form-text mt-0">Wajib jika PJ.</div></div>
                            <div class="col-md-4 mb-2"><label class="pokok-filter-label" for="nrp-{{ $admin->id }}">NRP</label><input class="form-control form-control-sm" id="nrp-{{ $admin->id }}" name="nrp" value="{{ $admin->nrp }}" maxlength="50" data-nrp data-pj-required><div class="form-text mt-0">Wajib jika PJ.</div></div>
                            <div class="col-md-4 mb-2"><label class="pokok-filter-label" for="kodim-{{ $admin->id }}">Kodim</label><select class="form-control form-control-sm" id="kodim-{{ $admin->id }}" name="kodim" required>@foreach ($kodims as $kodim)<option value="{{ $kodim }}" @selected($admin->kodim === $kodim)>{{ $kodim }}</option>@endforeach</select></div>
                            <div class="col-md-6 mb-2"><label class="pokok-filter-label" for="password-{{ $admin->id }}">Password baru (opsional)</label><input class="form-control form-control-sm" type="password" id="password-{{ $admin->id }}" name="password" minlength="8" placeholder="Kosongkan jika tetap"></div>
                            <div class="col-md-6 mb-2"><label class="pokok-filter-label" for="password-confirmation-{{ $admin->id }}">Konfirmasi Password baru (opsional)</label><input class="form-control form-control-sm" type="password" id="password-confirmation-{{ $admin->id }}" name="password_confirmation" minlength="8" placeholder="Kosongkan jika tetap"></div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2 pt-2 border-top">
                            <div class="d-flex flex-wrap align-items-center gap-4">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="pokok-filter-label mb-0">Penanggung jawab / TTD:</span>
                                    <label class="mb-0 fw-bold"><input type="radio" name="penanggung_jawab" value="1" @checked($admin->isPenanggungJawab()) required> Ya</label>
                                    <label class="mb-0 fw-bold"><input type="radio" name="penanggung_jawab" value="0" @checked(!$admin->isPenanggungJawab())> Tidak</label>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="pokok-filter-label mb-0">Bisa batalkan validasi:</span>
                                    <label class="mb-0 fw-bold"><input type="radio" name="bisa_batal_validasi" value="1" @checked($admin->canBatalValidasi()) required> Ya</label>
                                    <label class="mb-0 fw-bold"><input type="radio" name="bisa_batal_validasi" value="0" @checked(!$admin->canBatalValidasi())> Tidak</label>
                                </div>
                            </div>
                            <button class="btn btn-sm btn-success text-white" type="submit"><i class="fas fa-save"></i> Simpan Perubahan</button>
                        </div>
                    </form>
                </td></tr>
            @empty
                <tr><td colspan="10" class="text-center py-4 text-muted">Belum ada admin.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
@section('script')
<script>
    document.querySelectorAll('[data-nrp-form]').forEach(function (form) {
        var requiredFields = form.querySelectorAll('[data-nrp], [data-pj-required]');
        function updateRequirement() {
            var selected = form.querySelector('input[name="penanggung_jawab"]:checked');
            var isPj = !!(selected && selected.value === '1');
            requiredFields.forEach(function (field) {
                field.required = isPj;
            });
        }
        form.querySelectorAll('input[name="penanggung_jawab"]').forEach(function (radio) {
            radio.addEventListener('change', updateRequirement);
        });
        updateRequirement();
    });
</script>
@endsection
