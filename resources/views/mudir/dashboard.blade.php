{{-- resources/views/mudir/dashboard.blade.php - FIXED WITH BAR CHART --}}
@extends('layouts.app')

@section('title', 'Dashboard Mudir')
@section('page-title', 'Dashboard Mudir')

@section('content')
<div class="row justify-content-end">
    <!-- Card: Siswa Aktif -->
    <div class="col-md-4 mb-4">
        <div class="card text-white bg-primary border-0 shadow">
            <div class="card-body text-center">
                <i class="fas fa-user-graduate fa-2x mb-2"></i>
                <h4>Siswa Aktif</h4>
                <h2>{{ $totalActiveStudents ?? 0 }}</h2>
            </div>
        </div>
    </div>

    <!-- Card: Total Kas -->
    <div class="col-md-4 mb-4">
        <div class="card text-white bg-success border-0 shadow">
            <div class="card-body text-center">
                <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                <h4>Total Kas</h4>
                <h2>Rp {{ number_format($totalCash ?? 0, 0, ',', '.') }}</h2>
            </div>
        </div>
    </div>

    <!-- Card: Orangtua Terdaftar -->
    <div class="col-md-4 mb-4">
        <div class="card text-white bg-info border-0 shadow">
            <div class="card-body text-center">
                <i class="fas fa-user-plus fa-2x mb-2"></i>
                <h4>Orangtua Terdaftar</h4>
                <h2>{{ $totalRegistered ?? 0 }}</h2>
            </div>
        </div>
    </div>
</div>


@if(($totalActiveStudents ?? 0) > 0)
    <!-- Charts (only show if there's data) -->
    <div class="row">
        <!-- Student Level Chart - CHANGED TO BAR CHART -->
        <div class="col-md-6 mb-4">
            <div class="card shadow">
                <div class="card-header">
                    <h5 class="mb-0">Jumlah Siswa Berdasarkan Level</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="levelChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Monthly Income Chart -->
        <div class="col-md-6 mb-4">
            <div class="card shadow">
                <div class="card-header">
                    <h5 class="mb-0">Grafik Arus Kas 12 Bulan Terakhir</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height: 300px;">
                        <canvas id="incomeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Level Chart - CHANGED TO BAR CHART (SAME AS ADMIN)
    const levelCtx = document.getElementById('levelChart').getContext('2d');
    const levelChart = new Chart(levelCtx, {
        type: 'bar', // Changed from 'doughnut' to 'bar'
        data: {
            labels: ['Iqro Level 1', 'Iqro Level 2', 'Kelas Tahsin', 'Kelas Tahfidz'],
            datasets: [{
                label: 'Jumlah Siswa',
                data: [
                    {{ $studentsByLevel['Iqro level1'] ?? 0 }},
                    {{ $studentsByLevel['Iqro level2'] ?? 0 }},
                    {{ $studentsByLevel['Kelas Tahsin'] ?? 0 }},
                    {{ $studentsByLevel['Kelas Tahfidz'] ?? 0 }}
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.8)',   // Green
                    'rgba(23, 162, 184, 0.8)',  // Cyan
                    'rgba(255, 193, 7, 0.8)',   // Yellow
                    'rgba(220, 53, 69, 0.8)'    // Red
                ],
                borderColor: [
                    'rgba(40, 167, 69, 1)',
                    'rgba(23, 162, 184, 1)',
                    'rgba(255, 193, 7, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false // Hide legend for bar chart
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' siswa';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        callback: function(value) {
                            return value + ' siswa';
                        }
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        maxRotation: 45,
                        minRotation: 0
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });

    // Income Chart
    const incomeCtx = document.getElementById('incomeChart').getContext('2d');
    const incomeChart = new Chart(incomeCtx, {
        type: 'line',
        data: {
            labels: [
                @php
                    $labels = [];
                    for ($i = 11; $i >= 0; $i--) {
                        $labels[] = "'" . \Carbon\Carbon::now()->subMonths($i)->format('M Y') . "'";
                    }
                    echo implode(', ', $labels);
                @endphp
            ],
            datasets: [{
                label: 'Pendapatan',
                data: [
                    @if(isset($monthlyIncome))
                        @foreach($monthlyIncome as $income)
                            {{ $income }},
                        @endforeach
                    @else
                        0,0,0,0,0,0,0,0,0,0,0,0
                    @endif
                ],
                borderColor: '#007bff',
                backgroundColor: 'rgba(0,123,255,0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#007bff',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
    </script>
    @endsection

@else
    <!-- Empty State -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow">
                <div class="card-body text-center py-5">
                    <i class="fas fa-mosque fa-5x text-muted mb-4"></i>
                    <h3>Selamat Datang di Dashboard Mudir! 🕌</h3>
                    <p class="text-muted mb-4">Pantau perkembangan Rumah Quran Al-Fajar dari sini.</p>
                    
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-2"></i>Informasi</h6>
                        <ul class="list-unstyled mb-0 text-start">
                            <li>• Data siswa dan keuangan akan ditampilkan setelah admin menginput data</li>
                            <li>• Dashboard ini akan menampilkan statistik real-time</li>
                            <li>• Grafik dan laporan akan muncul otomatis setelah ada data</li>
                            <li>• Untuk menambah data, hubungi admin sistem</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection