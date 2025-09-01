{{-- resources/views/admin/dashboard.blade.php - WITH BAR CHART --}}
@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard')

@section('content')

<div class="row">
    <!-- Stats Cards -->
    <div class="col-md-4 mb-4">
        <div class="card text-white bg-primary border-0 shadow">
            <div class="card-body text-center">
                <i class="fas fa-user-graduate fa-2x mb-2"></i>
                <h4>Siswa Aktif</h4>
                <h2>{{ $totalActiveStudents ?? 0 }}</h2>
                @if(($totalActiveStudents ?? 0) === 0)
                    <small class="opacity-75">Belum ada siswa</small>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card text-white bg-success border-0 shadow">
            <div class="card-body text-center">
                <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                <h4>Total Kas</h4>
                <h2>Rp {{ number_format($totalCash ?? 0, 0, ',', '.') }}</h2>
                @if(($totalCash ?? 0) === 0)
                    <small class="opacity-75">Belum ada transaksi</small>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card text-white bg-info border-0 shadow">
            <div class="card-body text-center">
                <i class="fas fa-user-plus fa-2x mb-2"></i>
                <h4>Orangtua Terdaftar</h4>
                <h2>{{ $totalRegistered ?? 0 }}</h2>
                @if(($totalRegistered ?? 0) === 0)
                    <small class="opacity-75">Belum ada registrasi</small>
                @endif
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
    // Level Chart - CHANGED TO BAR CHART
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
                    <i class="fas fa-rocket fa-5x text-muted mb-4"></i>
                    <h3>Selamat Datang di Rumah Quran Al-Fajar! 🚀</h3>
                    <p class="text-muted mb-4">Sistem siap digunakan. Mari mulai dengan menambahkan data pertama.</p>
                    
                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h5><i class="fas fa-user-plus text-primary me-2"></i>Langkah 1</h5>
                                            <p class="mb-3">Tambahkan siswa pertama</p>
                                            <a href="{{ route('admin.students.create') }}" class="btn btn-primary">
                                                <i class="fas fa-plus me-1"></i>Tambah Siswa
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h5><i class="fas fa-cog text-success me-2"></i>Langkah 2</h5>
                                            <p class="mb-3">Konfigurasi WhatsApp API</p>
                                            <button class="btn btn-success" onclick="showWhatsAppConfig()">
                                                <i class="fas fa-whatsapp me-1"></i>Konfigurasi
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Informasi</h6>
                            <ul class="list-unstyled mb-0 text-start">
                                <li>• Admin dapat membuat akun orangtua melalui form tambah siswa</li>
                                <li>• SPP akan dibuat otomatis setiap bulan untuk siswa aktif</li>
                                <li>• Reminder WhatsApp akan dikirim H-3 sebelum jatuh tempo</li>
                                <li>• Dashboard akan menampilkan grafik setelah ada data</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @section('scripts')
    <script>
    function showWhatsAppConfig() {
        alert(`Untuk mengaktifkan WhatsApp reminder:\n\n1. Daftar di https://fonnte.com\n2. Dapatkan token API\n3. Masukkan token ke file .env:\n   FONNTE_TOKEN=your_token_here\n4. Restart aplikasi\n\nSetelah itu reminder akan berjalan otomatis!`);
    }
    </script>
    @endsection
@endif
@endsection