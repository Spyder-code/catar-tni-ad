@extends('layouts.admin')
@section('page','Dashboard')
@section('breadcrumb')
    <li><a href="#" class="fw-normal">Dashboard</a></li>
@endsection

@section('content')
<div class="container-fluid">
    <!-- ============================================================== -->
    <!-- Three charts -->
    <!-- ============================================================== -->
    <div class="row justify-content-center g-3 mb-1">
        <div class="col-lg-4 col-md-12">
            <div class="white-box analytics-info p-3 mb-2">
                <h3 class="box-title mb-1" style="font-size: 1.15rem !important;">Total Visitor</h3>
                <ul class="list-inline two-part d-flex align-items-center mb-0">
                    <li>
                        <div id="sparklinedash"><canvas width="67" height="30"
                                style="display: inline-block; width: 67px; height: 30px; vertical-align: top;"></canvas>
                        </div>
                    </li>
                    <li class="ms-auto"><span class="counter text-success">{{ $visitor->sum('count') }}</span></li>
                </ul>
            </div>
        </div>
        <div class="col-lg-4 col-md-12">
            <div class="white-box analytics-info p-3 mb-2">
                <h3 class="box-title mb-1" style="font-size: 1.15rem !important;">Total User Register</h3>
                <ul class="list-inline two-part d-flex align-items-center mb-0">
                    <li>
                        <div id="sparklinedash2"><canvas width="67" height="30"
                                style="display: inline-block; width: 67px; height: 30px; vertical-align: top;"></canvas>
                        </div>
                    </li>
                    <li class="ms-auto"><span class="counter text-purple">{{ $user->count() }}</span></li>
                </ul>
            </div>
        </div>
        <div class="col-lg-4 col-md-12">
            <div class="white-box analytics-info p-3 mb-2">
                <h3 class="box-title mb-1" style="font-size: 1.15rem !important;">Unique Visitor</h3>
                <ul class="list-inline two-part d-flex align-items-center mb-0">
                    <li>
                        <div id="sparklinedash3"><canvas width="67" height="30"
                                style="display: inline-block; width: 67px; height: 30px; vertical-align: top;"></canvas>
                        </div>
                    </li>
                    <li class="ms-auto"><span class="counter text-info">{{ $visitor->count() }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 col-lg-12 col-sm-12">
            <div class="white-box p-3 mb-3">
                <div class="d-md-flex align-items-center justify-content-between mb-2">
                    <h3 class="box-title mb-0" style="font-size: 1.25rem !important;">User Register</h3>
                    <small class="text-muted fw-bold">10 pendaftar terbaru</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped align-middle table-sm no-wrap">
                        <thead>
                            <tr class="table-dark">
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">Name</th>
                                <th class="border-top-0">Email</th>
                                <th class="border-top-0">Register on</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($user->sortByDesc('created_at')->take(10) as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="txt-oflo fw-bold">{{ $item->name }}</td>
                                <td>{{ $item->email }}</td>
                                <td class="txt-oflo fw-bold text-muted">{{ date('d F Y', strtotime($item->created_at)) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 col-lg-12 col-sm-12">
            <div class="white-box p-3 mb-3">
                <div class="d-md-flex align-items-center justify-content-between mb-2">
                    <h3 class="box-title mb-0" style="font-size: 1.25rem !important;">Visitor Terkini</h3>
                    <small class="text-muted fw-bold">10 pengunjung terbaru</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped align-middle table-sm no-wrap">
                        <thead>
                            <tr class="table-dark">
                                <th class="border-top-0">#</th>
                                <th class="border-top-0">IP address</th>
                                <th class="border-top-0">Location</th>
                                <th class="border-top-0">Count</th>
                                <th class="border-top-0">Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($visitor->sortByDesc('created_at')->take(10) as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="txt-oflo"><code>{{ $item->ip }}</code></td>
                                <td>{{ $item->location }}</td>
                                <td><span class="badge bg-secondary">{{ $item->count }}</span></td>
                                <td class="txt-oflo fw-bold text-muted">{{ date('d F Y, H:i:s', strtotime($item->updated_at)) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($visitor->sortByDesc('created_at')->take(10) as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="txt-oflo">{{ $item->ip }}</td>
                                <td>{{ $item->location }}</td>
                                <td>{{ $item->count }}</td>
                                <td class="txt-oflo">{{ date('d F Y, H:i:s', strtotime($item->updated_at)) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
