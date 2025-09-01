{{-- resources/views/mudir/students.blade.php - FIXED PAGINATION --}}
@extends('layouts.app')

@section('title', 'Data Siswa')
@section('page-title', '')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Siswa</h2>
        <div>
            <span class="badge bg-primary fs-6">{{ $students->total() ?? 0 }} Total Siswa</span>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="card mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ request('status', 'active') === 'active' ? 'active' : '' }}"
                        href="{{ route('mudir.students', ['status' => 'active']) }}">
                        <i class="fas fa-play-circle text-success"></i> Sedang Belajar
                        <span class="badge bg-success ms-1">{{ $totalActiveStudents ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') === 'completed' ? 'active' : '' }}"
                        href="{{ route('mudir.students', ['status' => 'completed']) }}">
                        <i class="fas fa-graduation-cap text-primary"></i> Lulus
                        <span class="badge bg-primary ms-1">{{ $totalCompletedStudents ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') === 'inactive' ? 'active' : '' }}"
                        href="{{ route('mudir.students', ['status' => 'inactive']) }}">
                        <i class="fas fa-pause-circle text-secondary"></i> Tidak Aktif / Keluar
                        <span class="badge bg-secondary ms-1">{{ $totalInactiveStudents ?? 0 }}</span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('mudir.students') }}" class="row g-3 mb-3 align-items-end">
                <input type="hidden" name="status" value="{{ request('status', 'active') }}">

                <div class="col-md-4">
                    <label for="search" class="form-label">Cari Siswa</label>
                    <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}"
                        placeholder="Nama siswa...">
                </div>

                <div class="col-md-4">
                    <label for="level" class="form-label">Level</label>
                    <select class="form-select" id="level" name="level">
                        <option value="">Semua Level</option>
                        <option value="Iqro level1" {{ request('level') == 'Iqro level1' ? 'selected' : '' }}>Iqro Level 1
                        </option>
                        <option value="Iqro level2" {{ request('level') == 'Iqro level2' ? 'selected' : '' }}>Iqro Level 2
                        </option>
                        <option value="Kelas Tahsin" {{ request('level') == 'Kelas Tahsin' ? 'selected' : '' }}>Kelas Tahsin
                        </option>
                        <option value="Kelas Tahfidz" {{ request('level') == 'Kelas Tahfidz' ? 'selected' : '' }}>Kelas
                            Tahfidz</option>
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>

                <div class="col-md-2 d-grid">
                    <a href="{{ route('mudir.students') }}" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>


    @if($students->isEmpty())
        <div class="text-center py-5">
            @if($isSearchWithNoResults ?? false)
                {{-- Search with no results --}}
                <i class="fas fa-search fa-4x text-warning mb-3"></i>
                <h4>Data Tidak Ditemukan</h4>
                <p class="text-muted">
                    Tidak ada siswa yang sesuai dengan pencarian
                    @if(request('search'))
                        "<strong>{{ request('search') }}</strong>"
                    @endif
                    @if(request('level'))
                        pada level "<strong>{{ request('level') }}</strong>"
                    @endif
                </p>
            @else
                {{-- No data at all --}}
                @if(request('status') === 'completed')
                    <i class="fas fa-user-graduate fa-4x text-muted mb-3"></i>
                    <h4>Belum ada siswa yang lulus</h4>
                    <p class="text-muted">Siswa yang sudah menyelesaikan semua level akan ditampilkan di sini</p>

                @elseif(request('status') === 'inactive')
                    <i class="fas fa-pause-circle fa-4x text-secondary mb-3"></i>
                    <h4>Belum ada siswa tidak aktif</h4>
                    <p class="text-muted">Siswa yang tidak aktif atau keluar akan ditampilkan di sini</p>

                @else
                    <i class="fas fa-user-graduate fa-4x text-muted mb-3"></i>
                    <h4>Belum ada siswa aktif</h4>
                    <p class="text-muted">Data siswa akan ditampilkan setelah admin menginput data</p>
                @endif
            @endif
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Level & Progress</th>
                                <th>Tanggal Lahir</th>
                                <th>Kontak Orangtua</th>
                                <th>Aktivitas Terbaru</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $index => $student)
                                <tr>
                                    <td>{{ $students->firstItem() + $index }}</td>
                                    <td>
                                        <div>
                                            <strong>{{ $student->name }}</strong>
                                        </div>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i> Masuk: {{ $student->entry_date->format('d/m/Y') }}
                                        </small>
                                        @if($student->last_level_change)
                                            <br><small class="text-info">
                                                <i class="fas fa-arrow-up"></i> Update level:
                                                {{ $student->last_level_change->format('d/m/Y') }}
                                            </small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="mb-2">
                                            <span class="badge bg-{{ $student->level_badge_color }}">{{ $student->level }}</span>

                                            @if (!empty($student->completed_levels))
                                                <div class="mt-1">
                                                    @foreach($student->completed_levels as $completedLevel)
                                                        <span
                                                            class="badge bg-success text-decoration-line-through">{{ $completedLevel }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        @if($student->isActive())
                                            <div class="progress-info">
                                                <small class="text-muted">{{ $student->progress_description }}</small>
                                                <div class="progress mt-1" style="height: 8px;">
                                                    <div class="progress-bar bg-success"
                                                        style="width: {{ $student->progress_percentage }}%">
                                                    </div>
                                                </div>
                                                <small
                                                    class="text-success">{{ number_format($student->progress_percentage, 1) }}%</small>
                                                @if($student->last_progress_update)
                                                    <br><small class="text-muted">Update:
                                                        {{ $student->last_progress_update->format('d/m/Y') }}</small>
                                                @endif
                                            </div>
                                        @else
                                            <small class="text-success">
                                                <i class="fas fa-check-circle"></i> Selesai semua level
                                            </small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($student->birth_date)
                                            {{ $student->birth_date->format('d/m/Y') }}
                                            <br><small class="text-muted">
                                                {{ $student->birth_date->age }} tahun
                                            </small>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small>
                                            @if($student->parent)
                                                <strong>{{ $student->parent->name }}</strong><br>
                                                <span class="text-muted">{{ $student->parent_phone }}</span>
                                            @else
                                                <strong>{{ $student->parent_name }}</strong><br>
                                                <span class="text-muted">{{ $student->parent_phone }}</span>
                                            @endif
                                        </small>
                                    </td>
                                    <td>
                                        @if($student->histories && $student->histories->count() > 0)
                                            @php $latestHistory = $student->histories->first(); @endphp
                                            <div class="d-flex align-items-center mb-1">
                                                <i class="{{ $latestHistory->type_icon }} me-1"></i>
                                                <small class="fw-bold">{{ $latestHistory->title }}</small>
                                            </div>
                                            <small class="text-muted">{{ $latestHistory->recorded_date->format('d/m/Y') }}</small>
                                            @if($student->histories->count() > 1)
                                                <br><small class="text-primary">+{{ $student->histories->count() - 1 }} lainnya</small>
                                            @endif
                                        @else
                                            <small class="text-muted">Belum ada history</small>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- IMPROVED PAGINATION FOR MUDIR -->
                @if($students->hasPages())
                    <div class="pagination-container mt-4">
                        <!-- Results Summary -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="pagination-info">
                                    Menampilkan <strong>{{ $students->firstItem() }}</strong> -
                                    <strong>{{ $students->lastItem() }}</strong>
                                    dari <strong>{{ $students->total() }}</strong> siswa
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <small class="text-muted">
                                    Halaman <strong>{{ $students->currentPage() }}</strong> dari
                                    <strong>{{ $students->lastPage() }}</strong>
                                </small>
                            </div>
                        </div>

                        <!-- Main Pagination -->
                        <nav aria-label="Data siswa pagination" class="d-flex justify-content-center">
                            <ul class="pagination pagination-mudir">
                                {{-- Previous Page Link --}}
                                @if ($students->onFirstPage())
                                    <li class="page-item disabled">
                                        <span class="page-link">
                                            <i class="fas fa-chevron-left"></i>
                                        </span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $students->previousPageUrl() }}" rel="prev">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                @endif

                                {{-- First Page --}}
                                @if($students->currentPage() > 3)
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $students->url(1) }}">1</a>
                                    </li>
                                    @if($students->currentPage() > 4)
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    @endif
                                @endif

                                {{-- Page Numbers Around Current Page --}}
                                @for($i = max(1, $students->currentPage() - 2); $i <= min($students->lastPage(), $students->currentPage() + 2); $i++)
                                    @if($i == $students->currentPage())
                                        <li class="page-item active">
                                            <span class="page-link">{{ $i }}</span>
                                        </li>
                                    @else
                                        <li class="page-item">
                                            <a class="page-link" href="{{ $students->url($i) }}">{{ $i }}</a>
                                        </li>
                                    @endif
                                @endfor

                                {{-- Last Page --}}
                                @if($students->currentPage() < $students->lastPage() - 2)
                                    @if($students->currentPage() < $students->lastPage() - 3)
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    @endif
                                    <li class="page-item">
                                        <a class="page-link"
                                            href="{{ $students->url($students->lastPage()) }}">{{ $students->lastPage() }}</a>
                                    </li>
                                @endif

                                {{-- Next Page Link --}}
                                @if ($students->hasMorePages())
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $students->nextPageUrl() }}" rel="next">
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
                        @if($students->lastPage() > 10)
                            <div class="quick-jump text-center mt-3">
                                <form method="GET" action="{{ route('mudir.students') }}"
                                    class="d-inline-flex align-items-center gap-2">
                                    @foreach(request()->except('page') as $key => $value)
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endforeach
                                    <span class="text-muted small">Loncat ke halaman:</span>
                                    <input type="number" name="page" class="form-control form-control-sm" style="width: 80px;" min="1"
                                        max="{{ $students->lastPage() }}" value="{{ $students->currentPage() }}" placeholder="1">
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-arrow-right"></i>
                                    </button>
                                </form>
                            </div>
                        @endif

                        <!-- Mobile Compact Pagination -->
                        <div class="d-md-none mt-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        @if(!$students->onFirstPage())
                                            <a href="{{ $students->previousPageUrl() }}" class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-chevron-left"></i> Sebelumnya
                                            </a>
                                        @else
                                            <span class="btn btn-outline-secondary btn-sm disabled">
                                                <i class="fas fa-chevron-left"></i> Sebelumnya
                                            </span>
                                        @endif

                                        <span class="text-muted">
                                            <strong>{{ $students->currentPage() }}</strong> /
                                            <strong>{{ $students->lastPage() }}</strong>
                                        </span>

                                        @if($students->hasMorePages())
                                            <a href="{{ $students->nextPageUrl() }}" class="btn btn-outline-success btn-sm">
                                                Selanjutnya <i class="fas fa-chevron-right"></i>
                                            </a>
                                        @else
                                            <span class="btn btn-outline-secondary btn-sm disabled">
                                                Selanjutnya <i class="fas fa-chevron-right"></i>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-2 text-center">
                                        <small class="text-muted">
                                            {{ $students->firstItem() }}-{{ $students->lastItem() }} dari {{ $students->total() }}
                                            siswa
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

@endsection

@section('styles')
    <style>
        /* Custom Pagination Styling for Mudir */
        .pagination-mudir {
            margin: 0;
            gap: 5px;
        }

        .pagination-mudir .page-link {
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

        .pagination-mudir .page-link:hover {
            background-color: #d4edda;
            border-color: #28a745;
            color: #155724;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.2);
        }

        .pagination-mudir .page-item.active .page-link {
            background-color: #28a745;
            border-color: #28a745;
            color: white;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.4);
        }

        .pagination-mudir .page-item.disabled .page-link {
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
            .pagination-mudir .page-link {
                padding: 8px 12px;
                font-size: 14px;
                min-width: 40px;
            }

            .pagination-info {
                font-size: 13px;
                text-align: center;
                margin-bottom: 10px;
            }

            .pagination-container {
                padding: 15px;
            }

            .quick-jump {
                flex-direction: column;
                gap: 10px;
            }
        }

        /* Table enhancements for better readability */
        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            color: #495057;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, .02);
        }

        .badge {
            font-size: 0.75em;
        }

        .progress {
            background-color: #e9ecef;
        }

        /* Status badges color coding */
        .badge.bg-success {
            background-color: #28a745 !important;
        }

        .badge.bg-primary {
            background-color: #007bff !important;
        }

        .badge.bg-warning {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }

        .badge.bg-info {
            background-color: #17a2b8 !important;
        }

        .badge.bg-secondary {
            background-color: #6c757d !important;
        }
    </style>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Auto refresh notification setiap 5 menit
            setTimeout(function () {
                if (confirm('Refresh halaman untuk melihat data terbaru?')) {
                    location.reload();
                }
            }, 300000); // 5 minutes

            // Keyboard navigation untuk pagination
            document.addEventListener('keydown', function (e) {
                const currentPage = {{ $students->currentPage() }};
                const totalPages = {{ $students->lastPage() }};

                if (e.ctrlKey) {
                    switch (e.key) {
                        case 'ArrowLeft':
                            e.preventDefault();
                            if (currentPage > 1) {
                                window.location.href = '{{ $students->previousPageUrl() }}';
                            }
                            break;
                        case 'ArrowRight':
                            e.preventDefault();
                            if (currentPage < totalPages) {
                                window.location.href = '{{ $students->nextPageUrl() }}';
                            }
                            break;
                        case 'Home':
                            e.preventDefault();
                            window.location.href = '{{ $students->url(1) }}';
                            break;
                        case 'End':
                            e.preventDefault();
                            window.location.href = '{{ $students->url($students->lastPage()) }}';
                            break;
                    }
                }
            });

            // Show keyboard shortcuts hint in console
            console.log('💡 Keyboard shortcuts for pagination:');
            console.log('Ctrl + ← : Previous page');
            console.log('Ctrl + → : Next page');
            console.log('Ctrl + Home : First page');
            console.log('Ctrl + End : Last page');

            // Enhanced search functionality
            const searchInput = document.getElementById('search');
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function () {
                    clearTimeout(searchTimeout);
                    if (this.value.length >= 3) {
                        searchTimeout = setTimeout(() => {
                            this.form.submit();
                        }, 1000);
                    }
                });
            }

            // Auto-submit per page changes
            const perPageSelect = document.getElementById('per_page');
            if (perPageSelect) {
                perPageSelect.addEventListener('change', function () {
                    this.form.submit();
                });
            }
        });

        // Helper function untuk format number dengan separator
        function formatNumber(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        }

        // Show loading state saat form di-submit
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function () {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    submitBtn.disabled = true;

                    // Reset setelah 5 detik jika belum redirect
                    setTimeout(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }, 5000);
                }
            });
        });
    </script>
@endsection