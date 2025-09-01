{{-- resources/views/admin/spp/detail.blade.php - UPDATED WITH STATUS FILTER --}}
@extends('layouts.app')

@section('page-title', 'Detail SPP - ' . $student->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>Detail SPP - {{ $student->name }}</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.spp') }}">Data SPP</a></li>
                <li class="breadcrumb-item active">{{ $student->name }}</li>
            </ol>
        </nav>
    </div>
    <a href="{{ route('admin.spp') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<!-- Student Info Card -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="text-center">
                    <div class="bg-{{ $student->level_badge_color }} rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                         style="width: 80px; height: 80px;">
                        <i class="fas fa-user-graduate fa-3x text-white"></i>
                    </div>
                    <h5>{{ $student->name }}</h5>
                    <span class="badge bg-{{ $student->level_badge_color }} fs-6">{{ $student->level }}</span>
                </div>
            </div>
            <div class="col-md-9">
                <div class="row">
                    <div class="col-md-4">
                        <strong>Tanggal Masuk:</strong><br>
                        <span class="text-muted">{{ $student->entry_date->format('d F Y') }}</span>
                    </div>
                    <div class="col-md-4">
                        <strong>Orangtua:</strong><br>
                        <span class="text-muted">{{ $student->parent_name }}</span><br>
                        <small class="text-muted">{{ $student->parent_phone }}</small>
                    </div>
                    <div class="col-md-4">
                        <strong>Status:</strong><br>
                        <span class="badge bg-{{ $student->status_badge_color }}">{{ $student->status_text }}</span>
                    </div>
                </div>
                
                <!-- UPDATED: Enhanced Statistics Row with new status -->
                <div class="row mt-4">
                    <div class="col-md-2">
                        <div class="bg-primary bg-opacity-25 p-3 rounded text-center">
                            <h5 class="text-primary mb-0">{{ $stats['total_spp'] }}</h5>
                            <small class="text-muted">Total SPP</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="bg-success bg-opacity-25 p-3 rounded text-center">
                            <h5 class="text-success mb-0">{{ $stats['paid_spp'] }}</h5>
                            <small class="text-muted">Lunas</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="bg-warning bg-opacity-25 p-3 rounded text-center">
                            <h5 class="text-warning mb-0">{{ $stats['pending_spp'] }}</h5>
                            <small class="text-muted">Pending</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="bg-danger bg-opacity-25 p-3 rounded text-center">
                            <h5 class="text-danger mb-0">{{ $stats['overdue_spp'] }}</h5>
                            <small class="text-muted">Terlambat</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="bg-secondary bg-opacity-25 p-3 rounded text-center">
                            <h6 class="text-secondary mb-0">Rp {{ number_format($stats['pending_amount'], 0, ',', '.') }}</h6>
                            <small class="text-muted">Total Tagihan</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- UPDATED: Enhanced Filter Form - FIXED DEFAULT VALUES -->
<div class="card mb-4">
    <div class="card-header">
        <h6 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Riwayat SPP</h6>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.spp.detail', $student) }}" class="row g-3">
            <div class="col-md-2">
                <label for="year" class="form-label">Tahun</label>
                <select class="form-select" id="year" name="year">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yearOption)
                        <option value="{{ $yearOption }}" {{ $year == $yearOption ? 'selected' : '' }}>
                            {{ $yearOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="month" class="form-label">Bulan</label>
                <select class="form-select" id="month" name="month">
                    <option value="">Semua Bulan</option>
                    @foreach($months as $monthNum => $monthName)
                        <option value="{{ $monthNum }}" {{ $month == $monthNum ? 'selected' : '' }}>
                            {{ $monthName }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status Pembayaran</label>
                <select class="form-select" id="status" name="status">
                    @foreach($statusOptions as $statusValue => $statusLabel)
                        <option value="{{ $statusValue === 'all' ? '' : $statusValue }}" 
                                {{ (($status === $statusValue) || ($status === null && $statusValue === 'all')) ? 'selected' : '' }}>
                            {{ $statusLabel }}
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
                    <a href="{{ route('admin.spp.detail', $student) }}" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Current Filter Info - UPDATED to show when no filters -->
@if($status || $month || $year)
<div class="alert alert-info mb-4">
    <div class="d-flex align-items-center">
        <i class="fas fa-info-circle me-2"></i>
        <div>
            <strong>Filter Aktif:</strong>
            @if($status)
                Status: <span class="badge bg-primary">{{ $statusOptions[$status] ?? 'Unknown' }}</span>
            @endif
            @if($month)
                Bulan: <span class="badge bg-success">{{ $months[$month] }}</span>
            @endif
            @if($year)
                Tahun: <span class="badge bg-warning">{{ $year }}</span>
            @endif
            <a href="{{ route('admin.spp.detail', $student) }}" class="btn btn-sm btn-outline-primary ms-2">
                <i class="fas fa-times"></i> Hapus Semua Filter
            </a>
        </div>
    </div>
</div>
@else
@endif

<!-- SPP History Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h6 class="mb-0">
                <i class="fas fa-history me-2"></i>Riwayat SPP {{ $student->name }}
            </h6>
            <div>
                <small class="text-muted">
                    Menampilkan {{ $sppPayments->firstItem() ?? 0 }} - {{ $sppPayments->lastItem() ?? 0 }} 
                    dari {{ $sppPayments->total() }} SPP
                </small>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($sppPayments->count() > 0)
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Periode</th>
                            <th>Jumlah</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th>Tanggal Bayar</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sppPayments as $index => $spp)
                            <tr class="{{ $spp->payment_status === 'pending' && $spp->due_date < now() ? 'table-warning' : '' }}">
                                <td>{{ $sppPayments->firstItem() + $index }}</td>
                                <td>
                                    <strong class="text-primary">{{ $spp->month_year }}</strong>
                                    @if($spp->auto_generated)
                                        <br><small class="text-muted">
                                            <i class="fas fa-robot"></i> Auto Generated
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-success fw-bold">
                                        Rp {{ number_format($spp->amount, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td>
                                    <strong>{{ $spp->due_date->format('d/m/Y') }}</strong>
                                    <br><small class="text-muted">
                                        {{ $spp->due_date->format('l') }}
                                    </small>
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
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($spp->payment_date)
                                        <strong>{{ $spp->payment_date->format('d/m/Y') }}</strong>
                                        <br><small class="text-success">{{ $spp->payment_date->format('H:i') }}</small>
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
                                        @elseif($daysUntil <= 3)
                                            <small class="text-warning">
                                                <i class="fas fa-clock me-1"></i>
                                                {{ $daysUntil }} hari lagi
                                            </small>
                                        @else
                                            <small class="text-info">
                                                <i class="fas fa-calendar me-1"></i>
                                                {{ $daysUntil }} hari lagi
                                            </small>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        @if($spp->payment_status === 'pending')
                                            <form method="POST" action="{{ route('admin.spp.update-status', $spp) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="payment_status" value="paid">
                                                <button type="submit" class="btn btn-success btn-sm" 
                                                        onclick="return confirm('Tandai sebagai lunas?')"
                                                        title="Tandai Lunas">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.spp.update-status', $spp) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="payment_status" value="pending">
                                                <button type="submit" class="btn btn-warning btn-sm" 
                                                        onclick="return confirm('Tandai sebagai belum lunas?')"
                                                        title="Tandai Belum Lunas">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            </form>
                                        @endif
                                        
                                        <a href="{{ route('admin.spp.edit', $spp) }}" 
                                           class="btn btn-primary btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form method="POST" action="{{ route('admin.spp.destroy', $spp) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" 
                                                    onclick="return confirm('Yakin ingin menghapus SPP ini?')"
                                                    title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <!-- IMPROVED PAGINATION SECTION - SAME AS STUDENTS PAGE -->
            @if($sppPayments->hasPages())
                <!-- Main Pagination -->
                <nav aria-label="SPP pagination" class="d-flex justify-content-center">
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

                <!-- Quick Jump to Page (for large datasets) -->
                @if($sppPayments->lastPage() > 10)
                    <div class="quick-jump text-center mt-3">
                        <form method="GET" action="{{ route('admin.spp.detail', $student) }}" class="d-inline-flex align-items-center gap-2">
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
            @endif
        @else
            <div class="text-center py-5">
                <i class="fas fa-money-bill-wave fa-4x text-muted mb-3"></i>
                <h5>Tidak Ada Data SPP</h5>
                @if($status || $month || $year)
                    <p class="text-muted">Tidak ada SPP yang sesuai dengan filter yang dipilih.</p>
                    <a href="{{ route('admin.spp.detail', $student) }}" class="btn btn-primary">
                        <i class="fas fa-eye"></i> Lihat Semua SPP
                    </a>
                @else
                    <p class="text-muted">Data SPP untuk siswa ini belum tersedia.</p>
                @endif
            </div>
        @endif
    </div>
</div>

<!-- Alert for overdue payments -->
@if($stats['overdue_spp'] > 0 && !$status)
<div class="row mt-4">
    <div class="col-12">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h6 class="mb-0">
                    <i class="fas fa-exclamation-triangle"></i> 
                    SPP Terlambat ({{ $stats['overdue_spp'] }} tagihan)
                </h6>
            </div>
            <div class="card-body">
                <p class="mb-2">Siswa ini memiliki {{ $stats['overdue_spp'] }} tagihan SPP yang terlambat.</p>
                <p class="mb-3">Total tagihan tertunggak: <strong>Rp {{ number_format($stats['pending_amount'], 0, ',', '.') }}</strong></p>
                <a href="{{ route('admin.spp.detail', [$student, 'status' => 'overdue']) }}" class="btn btn-danger btn-sm">
                    <i class="fas fa-eye"></i> Lihat SPP Terlambat
                </a>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('styles')
<style>
/* Custom Pagination Styling - SAME AS STUDENTS PAGE */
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

/* Filter alert styling */
.alert-success {
    border-left: 4px solid #28a745;
}

.alert-info {
    border-left: 4px solid #17a2b8;
}

/* Table responsive improvements */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .btn-group-sm .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.775rem;
    }
}

/* Status badges improvements */
.badge {
    font-size: 0.75em;
    padding: 0.35em 0.65em;
}

/* Card header improvements */
.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

/* Button group improvements */
.btn-group-sm .btn {
    margin-right: 2px;
}

.btn-group-sm .btn:last-child {
    margin-right: 0;
}

/* Loading state for buttons */
.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Overdue row highlighting */
.table-warning {
    background-color: rgba(255, 193, 7, 0.1) !important;
}

.table-warning td {
    border-color: rgba(255, 193, 7, 0.2);
}

/* Progress indicators */
.progress {
    height: 8px;
    background-color: #f8f9fa;
    border-radius: 4px;
    overflow: hidden;
}

.progress-bar {
    transition: width 0.3s ease;
}

/* Statistics cards improvements */
.bg-opacity-25 {
    border-radius: 8px;
    border: 1px solid rgba(0, 0, 0, 0.125);
}

/* Alert improvements */
.alert {
    border-radius: 8px;
    border: none;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Form improvements */
.form-select, .form-control {
    border-radius: 6px;
    border: 1px solid #ced4da;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.form-select:focus, .form-control:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

/* Card improvements */
.card {
    border: 1px solid #dee2e6;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.card-header h6 {
    margin-bottom: 0;
    font-weight: 600;
}

/* Icon improvements */
.fas, .far {
    width: 1em;
    text-align: center;
}

/* Breadcrumb improvements */
.breadcrumb {
    background-color: transparent;
    padding: 0;
    margin-bottom: 0;
}

.breadcrumb-item + .breadcrumb-item::before {
    content: "›";
    color: #6c757d;
}

/* Button improvements */
.btn {
    border-radius: 6px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.btn-sm {
    font-size: 0.775rem;
    padding: 0.25rem 0.5rem;
}

/* Responsive table improvements */
@media (max-width: 992px) {
    .table-responsive {
        border: 1px solid #dee2e6;
        border-radius: 8px;
    }
}

/* Filter form improvements */
.row.g-3 {
    margin-bottom: 1rem;
}

/* Quick actions improvements */
.d-grid .btn {
    border-radius: 6px;
}

/* Small text improvements */
small {
    font-size: 0.825em;
}

.text-muted {
    color: #6c757d !important;
}

/* Badge improvements */
.badge.fs-6 {
    font-size: 0.9rem !important;
}

/* Statistics improvements */
.bg-primary.bg-opacity-25 {
    background-color: rgba(13, 110, 253, 0.25) !important;
}

.bg-success.bg-opacity-25 {
    background-color: rgba(25, 135, 84, 0.25) !important;
}

.bg-warning.bg-opacity-25 {
    background-color: rgba(255, 193, 7, 0.25) !important;
}

.bg-danger.bg-opacity-25 {
    background-color: rgba(220, 53, 69, 0.25) !important;
}

.bg-secondary.bg-opacity-25 {
    background-color: rgba(108, 117, 125, 0.25) !important;
}
</style>
@endsection

@section('scripts')
<script>
// Add loading state to status update buttons
document.querySelectorAll('form button[type="submit"]').forEach(button => {
    button.addEventListener('click', function() {
        const form = this.closest('form');
        if (form && form.action.includes('update-status')) {
            setTimeout(() => {
                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            }, 100);
        }
    });
});

// Auto refresh every 5 minutes
setTimeout(function() {
    if (confirm('Refresh halaman untuk update data terbaru?')) {
        location.reload();
    }
}, 300000); // 5 minutes

// Enhanced filter functionality
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit when filter changes
    const filterSelects = document.querySelectorAll('#year, #month, #status');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            // Optional: Auto-submit on change (uncomment if needed)
            // this.form.submit();
        });
    });
    
    // Show filter summary
    const activeFilters = [];
    if (document.getElementById('status').value) activeFilters.push('Status');
    if (document.getElementById('month').value) activeFilters.push('Bulan');
    if (document.getElementById('year').value !== '{{ date("Y") }}') activeFilters.push('Tahun');
    
    if (activeFilters.length > 0) {
        console.log('Filter aktif:', activeFilters.join(', '));
    }
});

// Keyboard shortcuts for filter
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        document.getElementById('status').focus();
    }
    if (e.ctrlKey && e.key === 'r') {
        e.preventDefault();
        window.location.href = '{{ route("admin.spp.detail", $student) }}';
    }
});

// Show tooltip for keyboard shortcuts
console.log('💡 Keyboard shortcuts:');
console.log('Ctrl + F: Focus on status filter');
console.log('Ctrl + R: Reset all filters');
</script>
@endsection