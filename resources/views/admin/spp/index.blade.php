{{-- resources/views/admin/spp/index.blade.php - UPDATED WITH PAGINATION --}}
@extends('layouts.app')

@section('page-title', '')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data SPP</h2>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0"><i class="fas fa-filter me-2"></i>Filter SPP</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.spp') }}" class="row g-3">
                <div class="col-md-2">
                    <label for="search" class="form-label">Cari Siswa</label>
                    <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}"
                        placeholder="Nama siswa...">
                </div>
                <div class="col-md-2">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua Status</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Lunas</option>
                        <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Terlambat</option>
                    </select>
                </div>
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
                        <a href="{{ route('admin.spp') }}" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($studentsWithSpp->isEmpty())
        <div class="text-center py-5">
            @if($isSearchWithNoResults)
                {{-- Tampilan ketika pencarian tidak ditemukan --}}
                <i class="fas fa-search fa-4x text-warning mb-3"></i>
                <h4 class="text-warning">Data SPP Tidak Ditemukan</h4>
                <p class="text-muted mb-4">
                    Tidak ada siswa yang cocok dengan pencarian: <strong>"{{ $search }}"</strong>
                    @if($status)
                        dengan status <span class="badge bg-info">{{ ucfirst($status) }}</span>
                    @endif
                    @if($month)
                        bulan <span class="badge bg-success">{{ $months[$month] }}</span>
                    @endif
                    @if($year != date('Y'))
                        tahun <span class="badge bg-warning">{{ $year }}</span>
                    @endif
                </p>
            @else
                {{-- Tampilan default ketika belum ada data SPP --}}
                <i class="fas fa-money-bill-wave fa-4x text-muted mb-3"></i>
                <h4>Belum ada data SPP</h4>
                <p class="text-muted">Data SPP siswa akan ditampilkan di sini</p>
            @endif
        </div>
    @else
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Daftar SPP Siswa</h6>
                    <div>
                        <!-- PERBAIKAN: Pagination Info -->
                        <small class="text-muted">
                            Menampilkan {{ $paginationInfo['from'] }} - {{ $paginationInfo['to'] }}
                            dari {{ $paginationInfo['total'] }} siswa
                        </small>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Siswa</th>
                                <th>Level</th>
                                <th>SPP Terakhir</th>
                                <th>Status Pembayaran</th>
                                <th>Ringkasan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($studentsWithSpp as $index => $item)
                                @php
                                    $student = $item['student'];
                                    $latestSpp = $item['latest_spp'];
                                    $pendingCount = $item['pending_count'];
                                    $overdueCount = $item['overdue_count'];
                                    $pendingAmount = $item['pending_amount'];
                                    $totalSpp = $item['total_spp'];
                                    $paidSpp = $item['paid_spp'];
                                @endphp
                                <tr>
                                    <td>{{ $paginationInfo['from'] + $index }}</td>
                                    <td>
                                        <div>
                                            <strong>{{ $student->name }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $student->level_badge_color }}">
                                            {{ $student->level }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($latestSpp)
                                            <div>
                                                <strong>{{ $latestSpp->month_year }}</strong>
                                                <br><small class="text-muted">
                                                    Jatuh tempo: {{ $latestSpp->due_date->format('d/m/Y') }}
                                                </small>
                                                <br><small class="text-primary">
                                                    Rp {{ number_format($latestSpp->amount, 0, ',', '.') }}
                                                </small>
                                            </div>
                                        @else
                                            <small class="text-muted">Belum ada SPP</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($latestSpp)
                                            @if($latestSpp->payment_status === 'paid')
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check-circle"></i> Lunas
                                                </span>
                                                @if($latestSpp->payment_date)
                                                    <br><small class="text-success">
                                                        {{ $latestSpp->payment_date->format('d/m/Y') }}
                                                    </small>
                                                @endif
                                            @elseif($latestSpp->due_date < now())
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-exclamation-triangle"></i> Terlambat
                                                </span>
                                                <br><small class="text-danger">
                                                    {{ abs($latestSpp->days_until_due) }} hari
                                                </small>
                                            @else
                                                <span class="badge bg-warning">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                                <br><small class="text-warning">
                                                    {{ $latestSpp->days_until_due }} hari lagi
                                                </small>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary">No Data</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small">
                                            <div class="d-flex justify-content-between">
                                                <span>Total SPP:</span>
                                                <strong>{{ $totalSpp }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between text-success">
                                                <span>Lunas:</span>
                                                <strong>{{ $paidSpp }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between text-warning">
                                                <span>Pending:</span>
                                                <strong>{{ $pendingCount }}</strong>
                                            </div>
                                            @if($overdueCount > 0)
                                                <div class="d-flex justify-content-between text-danger">
                                                    <span>Terlambat:</span>
                                                    <strong>{{ $overdueCount }}</strong>
                                                </div>
                                            @endif
                                            @if($pendingAmount > 0)
                                                <div class="d-flex justify-content-between text-primary">
                                                    <span>Tagihan:</span>
                                                    <strong>Rp {{ number_format($pendingAmount, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group-vertical btn-group-sm" role="group">
                                            <!-- Detail SPP Button -->
                                            <a href="{{ route('admin.spp.detail', $student) }}" class="btn btn-info mb-1"
                                                title="Lihat Detail SPP">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>

                                            <!-- PERBAIKAN: Tombol Lunas Semua (jika ada pending) -->
                                            @if($pendingCount > 0)
                                                <form method="POST" action="{{ route('admin.spp.mark-all-paid', $student) }}"
                                                    class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-success mb-1"
                                                        onclick="return confirm('Yakin ingin melunasi SEMUA {{ $pendingCount }} SPP tertunggak untuk {{ $student->name }}?\n\nTotal: Rp {{ number_format($pendingAmount, 0, ',', '.') }}')"
                                                        title="Lunasi Semua SPP Tertunggak">
                                                        <i class="fas fa-check-double"></i> Lunas Semua
                                                    </button>
                                                </form>
                                            @endif

                                            <!-- Quick Action for Latest SPP -->
                                            @if($latestSpp && $latestSpp->payment_status === 'pending')
                                                <form method="POST" action="{{ route('admin.spp.update-status', $latestSpp) }}"
                                                    class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="payment_status" value="paid">
                                                    <button type="submit" class="btn btn-warning"
                                                        onclick="return confirm('Tandai SPP {{ $latestSpp->month_year }} sebagai lunas?')"
                                                        title="Tandai SPP Terakhir Lunas">
                                                        <i class="fas fa-check"></i> Lunas
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- PERBAIKAN: Custom Pagination -->
                @if($paginationInfo['has_pages'])
                    <div class="d-flex justify-content-center mt-4">
                        <nav aria-label="SPP pagination">
                            <ul class="pagination pagination-custom">
                                <!-- Previous -->
                                @if($paginationInfo['has_prev'])
                                    <li class="page-item">
                                        <a class="page-link"
                                            href="{{ request()->fullUrlWithQuery(['page' => $paginationInfo['prev_page']]) }}">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                @else
                                    <li class="page-item disabled">
                                        <span class="page-link"><i class="fas fa-chevron-left"></i></span>
                                    </li>
                                @endif

                                <!-- Page Numbers (maksimal 5 tombol) -->
                                @php
                                    $start = max(1, $paginationInfo['current_page'] - 2);
                                    $end = min($paginationInfo['last_page'], $paginationInfo['current_page'] + 2);

                                    // Adjust jika terlalu sedikit tombol
                                    if ($end - $start < 4 && $paginationInfo['last_page'] > 4) {
                                        if ($start == 1) {
                                            $end = min($paginationInfo['last_page'], 5);
                                        } else {
                                            $start = max(1, $paginationInfo['last_page'] - 4);
                                        }
                                    }
                                @endphp

                                @for($i = $start; $i <= $end; $i++)
                                    @if($i == $paginationInfo['current_page'])
                                        <li class="page-item active">
                                            <span class="page-link">{{ $i }}</span>
                                        </li>
                                    @else
                                        <li class="page-item">
                                            <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $i]) }}">{{ $i }}</a>
                                        </li>
                                    @endif
                                @endfor

                                <!-- Next -->
                                @if($paginationInfo['has_next'])
                                    <li class="page-item">
                                        <a class="page-link"
                                            href="{{ request()->fullUrlWithQuery(['page' => $paginationInfo['next_page']]) }}">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                @else
                                    <li class="page-item disabled">
                                        <span class="page-link"><i class="fas fa-chevron-right"></i></span>
                                    </li>
                                @endif
                            </ul>
                        </nav>
                    </div>
                @endif
            </div>
        </div>

    @endif
@endsection

@section('styles')
    <style>
        /* Custom Pagination Styling */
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
        setTimeout(function () {
            if (confirm('Refresh halaman untuk cek update pembayaran terbaru?')) {
                location.reload();
            }
        }, 300000); // 5 minutes

        // Quick search functionality
        document.getElementById('search').addEventListener('input', function () {
            if (this.value.length >= 3 || this.value.length === 0) {
                clearTimeout(window.searchTimeout);
                window.searchTimeout = setTimeout(() => {
                    this.form.submit();
                }, 1000);
            }
        });
    </script>
@endsection