{{-- resources/views/orangtua/spp.blade.php - FIXED PAGINATION --}}
@extends('layouts.app')

@section('title', 'SPP Anak')
@section('page-title', 'SPP Anak')

@section('content')

<!-- SPP Summary Cards (jika ada data) -->
@if($sppPayments->count() > 0)
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h4>{{ $sppPaidCount }}</h4>
                    <small>SPP Lunas</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h4>{{ $sppPendingCount }}</h4>
                    <small>SPP Pending</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h4>Rp {{ number_format($totalSppAmount, 0, ',', '.') }}</h4>
                    <small>Total SPP</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h4>Rp {{ number_format($totalPaidAmount, 0, ',', '.') }}</h4>
                    <small>Total Terbayar</small>
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0"><i class="fas fa-filter me-2"></i>Filter SPP</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('orangtua.spp') }}" class="row g-3">
            @if($students->count() > 1)
                <div class="col-md-4">
                    <label for="student_id" class="form-label">Pilih Anak</label>
                    <select class="form-select" id="student_id" name="student_id">
                        <option value="">Semua Anak</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ request('student_id') == $student->id ? 'selected' : '' }}>
                                {{ $student->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            
            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Lunas</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Belum Lunas</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="year" class="form-label">Tahun</label>
                <select class="form-select" id="year" name="year">
                    @foreach($years as $year)
                        <option value="{{ $year }}" {{ request('year', date('Y')) == $year ? 'selected' : '' }}>
                            {{ $year }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <a href="{{ route('orangtua.spp') }}" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- SPP Data -->
@if($sppPayments->count() > 0)
    @if($selectedStudent)
        <!-- Single Student View -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0">
                    <i class="fas fa-user-graduate me-2"></i>SPP {{ $selectedStudent->name }}
                </h6>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Level:</strong> 
                        <span class="badge bg-{{ $selectedStudent->level_badge_color }}">{{ $selectedStudent->level }}</span>
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong> 
                        <span class="badge bg-{{ $selectedStudent->status_badge_color }}">{{ $selectedStudent->status_text }}</span>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Periode</th>
                                <th>Jumlah</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th>Tanggal Bayar</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sppPayments as $spp)
                                <tr>
                                    <td>
                                        <strong>{{ $spp->month_year }}</strong>
                                    </td>
                                    <td>
                                        <span class="text-primary fw-bold">
                                            Rp {{ number_format($spp->amount, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $spp->due_date->format('d/m/Y') }}
                                    </td>
                                    <td>
                                        @if($spp->payment_status === 'paid')
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle"></i> Lunas
                                            </span>
                                        @elseif($spp->due_date < now())
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle"></i> Terlambat
                                            </span>
                                        @else
                                            <span class="badge bg-warning">
                                                <i class="fas fa-clock"></i> Belum Lunas
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($spp->payment_date)
                                            {{ $spp->payment_date->format('d/m/Y') }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($spp->payment_status === 'paid')
                                            <small class="text-success">
                                                <i class="fas fa-check me-1"></i>Sudah dibayar
                                            </small>
                                        @else
                                            @php
                                                $daysUntil = $spp->days_until_due;
                                            @endphp
                                            
                                            @if($daysUntil < 0)
                                                <small class="text-danger">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    Terlambat {{ abs($daysUntil) }} hari
                                                </small>
                                            @elseif($daysUntil == 0)
                                                <small class="text-warning">
                                                    <i class="fas fa-clock me-1"></i>
                                                    Jatuh tempo hari ini
                                                </small>
                                            @else
                                                <small class="text-info">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    {{ $daysUntil }} hari lagi
                                                </small>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <!-- Multiple Students View -->
        @foreach($sppByStudent as $studentId => $studentSppPayments)
            @php
                $student = $studentSppPayments->first()->student;
                $studentPaidCount = $studentSppPayments->where('payment_status', 'paid')->count();
                $studentPendingCount = $studentSppPayments->where('payment_status', 'pending')->count();
                $studentOverdueCount = $studentSppPayments->where('payment_status', 'pending')->filter(function($spp) {
                    return $spp->due_date < now();
                })->count();
                $studentPendingAmount = $studentSppPayments->where('payment_status', 'pending')->sum('amount');
            @endphp
            
            <div class="card mb-4">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6 class="mb-0">
                                <i class="fas fa-user-graduate me-2"></i>{{ $student->name }}
                            </h6>
                            <small class="text-muted">
                                Level: <span class="badge bg-{{ $student->level_badge_color }}">{{ $student->level }}</span>
                                Status: <span class="badge bg-{{ $student->status_badge_color }}">{{ $student->status_text }}</span>
                            </small>
                        </div>
                        <div class="col-md-4 text-end">
                            @if($studentPendingAmount > 0)
                                <div class="mt-2">
                                    <small class="text-primary">
                                        Total Tagihan: <strong>Rp {{ number_format($studentPendingAmount, 0, ',', '.') }}</strong>
                                    </small>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Periode</th>
                                    <th>Jumlah</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Status</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($studentSppPayments->sortByDesc('due_date')->take(6) as $spp)
                                    <tr>
                                        <td>{{ $spp->month_year }}</td>
                                        <td>Rp {{ number_format($spp->amount, 0, ',', '.') }}</td>
                                        <td>{{ $spp->due_date->format('d/m/Y') }}</td>
                                        <td>
                                            @if($spp->payment_status === 'paid')
                                                <span class="badge bg-success">Lunas</span>
                                            @elseif($spp->due_date < now())
                                                <span class="badge bg-danger">Terlambat</span>
                                            @else
                                                <span class="badge bg-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($spp->payment_status === 'paid')
                                                <small class="text-success">Sudah dibayar</small>
                                            @else
                                                <small class="text-warning">{{ $spp->days_until_due_text }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    @if($studentSppPayments->count() > 6)
                        <div class="text-center mt-3">
                            <a href="{{ route('orangtua.spp', ['student_id' => $student->id]) }}" class="btn btn-outline-primary btn-sm">
                                Lihat Semua SPP ({{ $studentSppPayments->count() }} total)
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    @endif
    
    <!-- FIXED: Custom Pagination sama seperti admin students -->
    @if($sppPayments->hasPages())
        <div class="card">
            <div class="card-body">
                <!-- IMPROVED PAGINATION SECTION -->
                <!-- Main Pagination -->
                <nav aria-label="Data SPP pagination" class="d-flex justify-content-center">
                    <ul class="pagination pagination-custom">
                        {{-- Previous Page Link --}}
                        @if ($sppPayments->onFirstPage())
                            <li class="page-item disabled">
                                <span class="page-link">
                                    <i class="fas fa-chevron-left"></i>
                                </span>
                            </li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $sppPayments->previousPageUrl() }}" rel="prev">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        @endif

                        {{-- Pagination Elements --}}
                        @foreach ($sppPayments->getUrlRange(1, $sppPayments->lastPage()) as $page => $url)
                            @if ($page == $sppPayments->currentPage())
                                <li class="page-item active">
                                    <span class="page-link">{{ $page }}</span>
                                </li>
                            @else
                                <li class="page-item">
                                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach

                        {{-- Next Page Link --}}
                        @if ($sppPayments->hasMorePages())
                            <li class="page-item">
                                <a class="page-link" href="{{ $sppPayments->nextPageUrl() }}" rel="next">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        @else
                            <li class="page-item disabled">
                                <span class="page-link">
                                    <i class="fas fa-chevron-right"></i>
                                </span>
                            </li>
                        @endif
                    </ul>
                </nav>

                <!-- Pagination Info -->
                <div class="text-center mt-3">
                    <small class="text-muted">
                        Menampilkan {{ $sppPayments->firstItem() }} - {{ $sppPayments->lastItem() }} 
                        dari {{ $sppPayments->total() }} data SPP
                    </small>
                </div>

                <!-- Quick Jump to Page (for large datasets) -->
                @if($sppPayments->lastPage() > 10)
                    <div class="quick-jump text-center mt-3">
                        <form method="GET" action="{{ route('orangtua.spp') }}"
                            class="d-inline-flex align-items-center gap-2">
                            @foreach(request()->except('page') as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <span class="text-muted small">Loncat ke halaman:</span>
                            <input type="number" name="page" class="form-control form-control-sm" style="width: 80px;" min="1"
                                max="{{ $sppPayments->lastPage() }}" value="{{ $sppPayments->currentPage() }}" placeholder="1">
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @endif
    
@else
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-money-bill-wave fa-4x text-muted mb-3"></i>
            <h5>Belum Ada Data SPP</h5>
            <p class="text-muted">Data pembayaran SPP anak Anda akan ditampilkan di sini.</p>
            
            <div class="alert alert-info mt-4">
                <h6><i class="fas fa-info-circle me-2"></i>Informasi Pembayaran</h6>
                <ul class="list-unstyled mb-0">
                    <li>• Pembayaran SPP dilakukan secara tunai di Rumah Quran Al-Fajar</li>
                    <li>• Jam operasional: Senin-Jumat 08:00-16:00</li>
                    <li>• Untuk informasi lebih lanjut hubungi admin: 0812 7674 9009</li>
                </ul>
            </div>
        </div>
    </div>
@endif

<!-- Payment Info -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Cara Pembayaran</h6>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li>Datang ke Rumah Quran Al-Fajar</li>
                    <li>Sebutkan nama anak dan periode SPP yang akan dibayar</li>
                    <li>Lakukan pembayaran tunai kepada admin</li>
                    <li>Status pembayaran akan diupdate oleh admin</li>
                </ol>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Lokasi & Kontak</h6>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <i class="fas fa-map-marker-alt me-2 text-danger"></i>
                    <strong>Alamat:</strong><br>
                    <small>Jl. Aman Gg. Idola, Duri, Riau</small>
                </div>
                <div class="mb-2">
                    <i class="fas fa-phone me-2 text-success"></i>
                    <strong>Telepon:</strong><br>
                    <small>0812 7674 9009</small>
                </div>
                <div class="mb-2">
                    <i class="fas fa-envelope me-2 text-primary"></i>
                    <strong>Email:</strong><br>
                    <small>rumahquranalfajar@gmail.com</small>
                </div>
                <div>
                    <i class="fas fa-clock me-2 text-warning"></i>
                    <strong>Jam Operasional:</strong><br>
                    <small>Senin-Jumat: 08:00-16:00<br></small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
/* Custom Pagination Styling sama seperti admin */
.pagination-custom {
    margin: 0;
    gap: 5px;
}

.pagination-custom .page-link {
    border: 1px solid #dee2e6;
    color: #495057;
    padding: 10px 15px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    min-width: 45px;
    text-align: center;
    text-decoration: none;
}

.pagination-custom .page-link:hover {
    background-color: #e9ecef;
    border-color: #adb5bd;
    color: #495057;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.pagination-custom .page-item.active .page-link {
    background-color: #2c5c5c;
    border-color: #2c5c5c;
    color: white;
    font-weight: bold;
    box-shadow: 0 2px 8px rgba(44, 92, 92, 0.3);
}

.pagination-custom .page-item.disabled .page-link {
    background-color: #f8f9fa;
    border-color: #dee2e6;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.6;
}

.pagination-container {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid #e9ecef;
}

.pagination-info {
    color: #6c757d;
    font-size: 14px;
}

.pagination-info strong {
    color: #495057;
}

.quick-jump input {
    text-align: center;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .pagination-custom .page-link {
        padding: 8px 12px;
        font-size: 14px;
        min-width: 40px;
    }

    .pagination-info {
        font-size: 13px;
        text-align: center;
    }

    .pagination-container {
        padding: 15px;
    }

    .quick-jump {
        flex-direction: column;
        gap: 10px;
    }
}
</style>
@endsection

@section('scripts')
<script>
// Auto refresh every 5 minutes
setTimeout(function() {
    if (confirm('Refresh halaman untuk update data terbaru?')) {
        location.reload();
    }
}, 300000); // 5 minutes

// Keyboard navigation untuk pagination
document.addEventListener('keydown', function(e) {
    @if($sppPayments->count() > 0)
        const currentPage = {{ $sppPayments->currentPage() }};
        const totalPages = {{ $sppPayments->lastPage() }};
        
        if (e.ctrlKey) {
            switch(e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    if (currentPage > 1) {
                        window.location.href = '{{ $sppPayments->previousPageUrl() }}';
                    }
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    if (currentPage < totalPages) {
                        window.location.href = '{{ $sppPayments->nextPageUrl() }}';
                    }
                    break;
                case 'Home':
                    e.preventDefault();
                    window.location.href = '{{ $sppPayments->url(1) }}';
                    break;
                case 'End':
                    e.preventDefault();
                    window.location.href = '{{ $sppPayments->url($sppPayments->lastPage()) }}';
                    break;
            }
        }
    @endif
});

// Show keyboard shortcuts hint in console untuk orangtua
console.log('💡 Keyboard shortcuts for SPP pagination:');
console.log('Ctrl + ← : Previous page');
console.log('Ctrl + → : Next page');
console.log('Ctrl + Home : First page');
console.log('Ctrl + End : Last page');
</script>
@endsection