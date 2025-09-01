{{-- resources/views/orangtua/dashboard.blade.php - UPDATED WITH MULTIPLE CHILDREN --}}
@extends('layouts.app')

@section('title', 'Dashboard Orangtua')
@section('page-title', 'Dashboard Orangtua')

@section('content')
<!-- Welcome Message -->
<div class="alert alert-info border-0 shadow-sm mb-4">
    <div class="d-flex align-items-center">
        <i class="fas fa-hand-paper fa-2x text-info me-3"></i>
        <div>
            <h5 class="mb-1">Assalamu'alaikum, {{ auth()->user()->name }}!</h5>
            <p class="mb-0">Selamat datang di portal orangtua Rumah Quran Al-Fajar. Pantau perkembangan putra/putri Anda di sini.</p>
        </div>
    </div>
</div>

<!-- Stats Cards (2 Kolom) -->
<div class="row mb-4">
    <!-- Total Anak -->
    <div class="col-md-6 mb-3">
        <div class="card text-white bg-primary border-0 shadow h-100">
            <div class="card-body text-center d-flex flex-column justify-content-center">
                <i class="fas fa-child fa-2x mb-2"></i>
                <h4>Total Anak</h4>
                <h2>{{ $totalStudents }}</h2>
            </div>
        </div>
    </div>

    <!-- Total Tagihan -->
    <div class="col-md-6 mb-3">
        <div class="card text-white bg-warning border-0 shadow h-100">
            <div class="card-body text-center d-flex flex-column justify-content-center">
                <i class="fas fa-receipt fa-2x mb-2"></i>
                <h4>Total Tagihan SPP</h4>
                <h2>{{ $totalUnpaidBills }}</h2>
                <small>Rp {{ number_format($totalUnpaidAmount, 0, ',', '.') }}</small>
            </div>
        </div>
    </div>
</div>


<div class="row">
    <!-- Student Cards -->
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5><i class="fas fa-users me-2"></i>Daftar Anak</h5>
            @if($totalStudents > 1)
                <span class="badge bg-info">{{ $totalStudents }} Anak</span>
            @endif
        </div>
        
        @if($students->count() > 0)
            @foreach($students as $student)
            @php
                $studentSppPaid = $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->count();
                $studentSppPending = $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->count();
                $studentOverdue = $student->sppPayments()->where('payment_status', 'pending')->where('due_date', '<', now())->where('is_active', true)->count();
                $studentPendingAmount = $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->sum('amount');
            @endphp
            
            <div class="card mb-3 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <div class="bg-{{ $student->level_badge_color }} rounded-circle d-inline-flex align-items-center justify-content-center" 
                                 style="width: 60px; height: 60px;">
                                <i class="fas fa-user-graduate fa-2x text-white"></i>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <h5 class="mb-1">{{ $student->name }}</h5>
                            <div class="mb-2">
                                <span class="badge bg-{{ $student->level_badge_color }}">{{ $student->level }}</span>
                                <span class="badge bg-{{ $student->status_badge_color }} ms-1">{{ $student->status_text }}</span>
                            </div>
                            <p class="text-muted mb-1">
                                <i class="fas fa-calendar me-1"></i>Masuk: {{ $student->entry_date->format('d M Y') }}
                            </p>
                            @if($student->isActive())
                                <div class="progress mb-2" style="height: 8px;">
                                    <div class="progress-bar bg-success" 
                                         style="width: {{ $student->progress_percentage }}%"></div>
                                </div>
                                <small class="text-success">Progress: {{ number_format($student->progress_percentage, 1) }}%</small>
                            @else
                                <small class="text-success">
                                    <i class="fas fa-graduation-cap"></i> Telah lulus semua level
                                </small>
                            @endif
                        </div>
                        <div class="col-md-3 ms-auto">
                            <!-- Mini Stats for this student -->
                            <div class="row g-2 text-center">
                                <div class="col-6">
                                    <div class="bg-success bg-opacity-25 p-2 rounded">
                                        <small class="text-success fw-bold">{{ $studentSppPaid }}</small>
                                        <br><small class="text-muted">Lunas</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-warning bg-opacity-25 p-2 rounded">
                                        <small class="text-warning fw-bold">{{ $studentSppPending }}</small>
                                        <br><small class="text-muted">Pending</small>
                                    </div>
                                </div>
                            </div>
                            @if($studentPendingAmount > 0)
                                <div class="mt-2 text-center">
                                    <small class="text-danger">
                                        Tagihan: Rp {{ number_format($studentPendingAmount, 0, ',', '.') }}
                                    </small>
                                </div>
                            @endif
                            @if($studentOverdue > 0)
                                <div class="mt-1 text-center">
                                    <span class="badge bg-danger">{{ $studentOverdue }} Terlambat</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        @else
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
                    <h5>Belum Ada Anak Terdaftar</h5>
                    <p class="text-muted">Silakan hubungi admin untuk mendaftarkan anak Anda sebagai siswa.</p>
                    <div class="alert alert-warning">
                        <strong>Kontak Admin:</strong><br>
                        <i class="fas fa-phone me-1"></i> 081234567890<br>
                        <i class="fas fa-envelope me-1"></i> admin@alfajar.com
                    </div>
                </div>
            </div>
        @endif
    </div>
    
    <!-- Sidebar Info -->
    <div class="col-lg-4">
        <!-- Account Info -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-user me-2"></i>Informasi Akun</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Nama:</strong><br>
                    <span class="text-muted">{{ auth()->user()->name }}</span>
                </div>
                <div class="mb-3">
                    <strong>Username:</strong><br>
                    <span class="text-muted">{{ auth()->user()->username }}</span>
                </div>
                <div class="mb-3">
                    <strong>No. HP:</strong><br>
                    <span class="text-muted">{{ auth()->user()->phone }}</span>
                </div>
                <hr>
                <div class="text-center">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt me-1"></i>
                        Data Anda aman dan terlindungi
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Financial Summary -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-wallet me-2"></i>Ringkasan Tagihan SPP</h6>
            </div>
            <div class="card-body">
                <div class="row text-center mb-3">
                    <div class="col-6">
                        <div class="border-end">
                            <h4 class="text-success mb-0">{{ $totalPaidBills }}</h4>
                            <small class="text-muted">SPP Lunas</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <h4 class="text-warning mb-0">{{ $totalUnpaidBills }}</h4>
                        <small class="text-muted">Tagihan</small>
                    </div>
                </div>
                
                @if($totalUnpaidAmount > 0)
                    <div class="alert alert-warning mb-3">
                        <h6 class="mb-1"><i class="fas fa-exclamation-triangle me-1"></i>Total Tagihan</h6>
                        <strong class="text-danger">Rp {{ number_format($totalUnpaidAmount, 0, ',', '.') }}</strong>
                    </div>
                @endif
                
                @if($overdueBills > 0)
                    <div class="alert alert-danger mb-0">
                        <small>
                            <i class="fas fa-clock me-1"></i>
                            {{ $overdueBills }} SPP terlambat
                        </small>
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Important Info -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-bell me-2"></i>Informasi Penting</h6>
            </div>
            <div class="card-body">             
                <div class="alert alert-warning mb-3">
                    <h6><i class="fas fa-money-bill-wave me-2"></i>Pembayaran SPP</h6>
                    <small>Pembayaran dilakukan secara tunai di  Rumah Quran Al-Fajar</small>
                </div>
                <div class="alert alert-success mb-0">
                    <h6><i class="fas fa-clock me-2"></i>Jam Operasional</h6>
                    <small>
                        Senin - Jumat: 08:00 - 16:00 WIB<br>
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Contact Info -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="fas fa-phone me-2"></i>Kontak</h6>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <i class="fas fa-map-marker-alt me-2 text-danger"></i>
                    <small>Jl. Aman Gg. Idola, Duri</small>
                </div>
                <div class="mb-2">
                    <i class="fas fa-phone me-2 text-success"></i>
                    <small>0812 7674 9009</small>
                </div>
                <div class="mb-2">
                    <i class="fas fa-envelope me-2 text-primary"></i>
                    <small>rumahquranalfajar@gmail.com</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function showAllSummary() {
    alert('Fitur ringkasan lengkap akan segera hadir!');
}

// Auto refresh every 5 minutes
setTimeout(function() {
    if (confirm('Refresh halaman untuk update data terbaru?')) {
        location.reload();
    }
}, 300000); // 5 minutes
</script>
@endsection