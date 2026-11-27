@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h2 class="mb-4">Dashboard</h2>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Total Laporan</small>
                    <h2>{{ $totalReports }}</h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Menunggu</small>
                    <h2>{{ $pendingReports }}</h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Diproses</small>
                    <h2>{{ $processReports }}</h2>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted">Selesai</small>
                    <h2>{{ $doneReports }}</h2>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5>Laporan Berdasarkan Status</h5>
                <div style="height: 320px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

        <div class="card shadow-sm ">
            <div class="card-body">
                <h5>Laporan Terbaru</h5>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th>Pelapor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($latestReports as $report)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $report->title }}</td>
                                <td>{{ $report->category?->name ?? '-' }}</td>
                                <td>{{ $report->user?->name ?? '-' }}</td>
                                <td>{{ $report->status }}</td>

                            </tr>
                            @empty
                            <tr>
                            <td colspan="5" class="text-center">Belum ada laporan</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5>Laporan Berdasarkan Kategori</h5>
                <div style="height: 320px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('statusChart');

    new Chart(ctx,{
        type: 'bar',
        data: {
            labels: @json($statusLabels),
            datasets: [{
                label: 'jumlah laporan',
                data: @json($statusValues)
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });


    new Chart(document.getElementById('categoryChart'),{
        type: 'bar',
        data: {
            labels: @json($categoryLabels),
            datasets:[{
                label: 'jumlah laporan',
                data: @json($categoryValues)
            }]
        },

        options:{
            indexAxis: 'y',
            responsive: true,
            scales: {
                x: {beginAtZero: true}
            }

        }

    });


</script>
@endsection