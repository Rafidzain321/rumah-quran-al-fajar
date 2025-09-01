{{-- resources/views/admin/students/index.blade.php - FIXED WITH 3 TABS --}}
@extends('layouts.app')

@section('page-title', '')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Siswa</h2>
        <div>
            <a href="{{ route('admin.students.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Siswa
            </a>
        </div>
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

    <!-- Status Tabs - UPDATED WITH 3 TABS -->
    <div class="card mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ request('status', 'active') === 'active' ? 'active' : '' }}"
                        href="{{ route('admin.students', ['status' => 'active']) }}">
                        <i class="fas fa-play-circle text-success"></i> Sedang Belajar
                        <span class="badge bg-success ms-1">{{ $totalActiveStudents }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request('status') === 'completed' ? 'active' : '' }}"
                        href="{{ route('admin.students', ['status' => 'completed']) }}">
                        <i class="fas fa-graduation-cap text-primary"></i> Lulus
                        <span class="badge bg-primary ms-1">{{ $totalCompletedStudents }}</span>
                    </a>
                </li>
                <!-- NEW TAB: Tidak Aktif -->
                <li class="nav-item">
                    <a class="nav-link {{ request('status') === 'inactive' ? 'active' : '' }}"
                        href="{{ route('admin.students', ['status' => 'inactive']) }}">
                        <i class="fas fa-pause-circle text-secondary"></i> Tidak Aktif / Keluar
                        <span class="badge bg-secondary ms-1">{{ $totalInactiveStudents }}</span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('admin.students') }}" class="row g-3 mb-3 align-items-end">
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
                        @foreach($levels as $level)
                            <option value="{{ $level }}" {{ request('level') == $level ? 'selected' : '' }}>
                                {{ $level }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>

                <div class="col-md-2 d-grid">
                    <a href="{{ route('admin.students') }}" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    @if($students->isEmpty())
        <div class="text-center py-5">
            @if($isSearchWithNoResults)
                {{-- Tampilan ketika pencarian tidak ditemukan --}}
                <i class="fas fa-search fa-4x text-warning mb-3"></i>
                <h4 class="text-warning">Data Tidak Ditemukan</h4>
                <p class="text-muted mb-4">
                    Tidak ada siswa yang cocok dengan pencarian:
                    @if($search)
                        <strong>"{{ $search }}"</strong>
                    @endif
                </p>
            @else
                {{-- Tampilan default untuk setiap tab --}}
                @if(request('status') === 'completed')
                    <i class="fas fa-graduation-cap fa-4x text-primary mb-3"></i>
                    <h4>Belum ada siswa yang lulus</h4>
                    <p class="text-muted">Siswa yang sudah menyelesaikan semua level akan ditampilkan di sini</p>
                @elseif(request('status') === 'inactive')
                    <i class="fas fa-pause-circle fa-4x text-secondary mb-3"></i>
                    <h4>Belum ada siswa tidak aktif</h4>
                    <p class="text-muted">Siswa yang tidak aktif atau keluar akan ditampilkan di sini</p>
                @else
                    <i class="fas fa-user-graduate fa-4x text-muted mb-3"></i>
                    <h4>Belum ada siswa aktif</h4>
                    <p class="text-muted">Mulai tambahkan data siswa pertama</p>
                    <a href="{{ route('admin.students.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Siswa
                    </a>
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
                                <th>Kontak</th>
                                <th>Aktivitas Terbaru</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $index => $student)
                                <tr class="{{ request('status') === 'inactive' ? 'table-secondary' : '' }}">
                                    <td>{{ $students->firstItem() + $index }}</td>
                                    <td>
                                        <div>
                                            <strong>{{ $student->name }}</strong>                                            
                                            <!-- Tanggal Masuk & Info Tambahan -->
                                            @if($student->current_status === 'inactive')
                                                <br><small class="text-muted">
                                                    <i class="fas fa-calendar"></i> Masuk: {{ $student->entry_date->format('d/m/Y') }}
                                                </small>
                                                @if($student->last_level_change)
                                                    <br><small class="text-secondary">
                                                        <i class="fas fa-pause"></i> Tidak aktif sejak: {{ $student->last_level_change->format('d/m/Y') }}
                                                    </small>
                                                @endif
                                            @else
                                                <br><small class="text-muted">
                                                    <i class="fas fa-calendar"></i> Masuk: {{ $student->entry_date->format('d/m/Y') }}
                                                </small>
                                                @if($student->last_level_change)
                                                    <br><small class="text-info">
                                                        <i class="fas fa-arrow-up"></i> Update level: {{ $student->last_level_change->format('d/m/Y') }}
                                                    </small>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="mb-2">
                                            <span class="badge bg-{{ $student->level_badge_color }}">{{ $student->level }}</span>

                                            @if (!empty($student->completed_levels))
                                                <div class="mt-1">
                                                    @foreach($student->completed_levels as $completedLevel)
                                                        <span class="badge bg-success text-decoration-line-through">{{ $completedLevel }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        @if($student->isActive())
                                            <!-- Progress untuk siswa aktif -->
                                            <div class="progress-info">
                                                <small class="text-muted">{{ $student->progress_description }}</small>
                                                <div class="progress mt-1" style="height: 8px;">
                                                    <div class="progress-bar bg-success" style="width: {{ $student->progress_percentage }}%"></div>
                                                </div>
                                                <small class="text-success">{{ number_format($student->progress_percentage, 1) }}%</small>
                                                @if($student->last_progress_update)
                                                    <br><small class="text-muted">Update: {{ $student->last_progress_update->format('d/m/Y') }}</small>
                                                @endif
                                            </div>
                                        @elseif($student->current_status === 'completed')
                                            <!-- Status untuk siswa lulus -->
                                            <small class="text-success">
                                                <i class="fas fa-check-circle"></i> Selesai semua level
                                            </small>
                                        @elseif($student->current_status === 'inactive')
                                            <!-- Status untuk siswa tidak aktif -->
                                            <div class="text-secondary">
                                                <small>
                                                    <i class="fas fa-pause-circle"></i> Tidak melanjutkan
                                                </small>
                                                @if($student->progress_percentage > 0)
                                                    <br><small class="text-muted">Progress terakhir: {{ $student->progress_description }}</small>
                                                    <div class="progress mt-1" style="height: 6px;">
                                                        <div class="progress-bar bg-secondary" style="width: {{ $student->progress_percentage }}%"></div>
                                                    </div>
                                                    <small class="text-secondary">{{ number_format($student->progress_percentage, 1) }}%</small>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <small>
                                            @if($student->parent)
                                                <strong>Orangtua:</strong> {{ $student->parent->name }}<br>
                                                <span class="text-muted">{{ $student->parent_phone }}</span>
                                            @else
                                                <span class="text-muted">{{ $student->parent_name }}</span><br>
                                                <span class="text-muted">{{ $student->parent_phone }}</span>
                                            @endif
                                        </small>
                                    </td>
                                    <td>
                                        @if($student->histories->count() > 0)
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

                                    <td>
                                        <div class="btn-group" role="group">
                                            <!-- Tombol Lihat History -->
                                            <a href="{{ route('admin.students.history', $student) }}" class="btn btn-sm btn-info"
                                                title="Lihat Riwayat Aktivitas">
                                                <i class="fas fa-history"></i>
                                            </a>

                                            <!-- Tombol Update Progress (HANYA untuk siswa aktif) -->
                                            @if($student->isActive())
                                                <button type="button" class="btn btn-sm btn-success" title="Update Progres Belajar"
                                                    onclick="openProgressModal({{ json_encode([
                                                        'id' => $student->id,
                                                        'name' => $student->name,
                                                        'level' => $student->level,
                                                        'level_badge_color' => $student->level_badge_color,
                                                        'progress_percentage' => $student->progress_percentage,
                                                        'progress_description' => $student->progress_description,
                                                        'iqro_page' => $student->iqro_page,
                                                        'juz_progress' => $student->juz_progress,
                                                        'ayat_progress' => $student->ayat_progress,
                                                        'surat_progress' => $student->surat_progress,
                                                        'notes' => $student->notes
                                                    ]) }})">
                                                    <i class="fas fa-chart-line"></i>
                                                </button>
                                            @endif

                                            <!-- Tombol Aktifkan Kembali (untuk siswa tidak aktif) -->
                                            @if($student->current_status === 'inactive')
                                                <form method="POST" action="{{ route('admin.students.update', $student) }}" class="d-inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="name" value="{{ $student->name }}">
                                                    <input type="hidden" name="address" value="{{ $student->address }}">
                                                    <input type="hidden" name="level" value="{{ $student->level }}">
                                                    <input type="hidden" name="birth_date" value="{{ $student->birth_date->format('Y-m-d') }}">
                                                    <input type="hidden" name="entry_date" value="{{ $student->entry_date->format('Y-m-d') }}">
                                                    <input type="hidden" name="parent_name" value="{{ $student->parent_name }}">
                                                    <input type="hidden" name="parent_phone" value="{{ $student->parent_phone }}">
                                                    <input type="hidden" name="current_status" value="active">
                                                    <button type="submit" class="btn btn-sm btn-success" 
                                                            title="Aktifkan Kembali"
                                                            onclick="return confirm('Aktifkan kembali siswa {{ $student->name }}?')">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            <!-- Tombol Edit -->
                                            <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-sm btn-warning"
                                                title="Edit Data Siswa">
                                                <i class="fas fa-edit"></i>
                                            </a>

                                            <!-- Tombol Hapus -->
                                            <form method="POST" action="{{ route('admin.students.destroy', $student) }}"
                                                class="d-inline" onsubmit="return confirm('Yakin ingin menghapus siswa ini? Data tidak dapat dikembalikan!')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus Siswa">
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

                <!-- PAGINATION (sama seperti sebelumnya) -->
                @if($students->hasPages())
                    <!-- Main Pagination -->
                    <nav aria-label="Data siswa pagination" class="d-flex justify-content-center">
                        <ul class="pagination pagination-custom">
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

                            {{-- Pagination Elements --}}
                            @foreach ($students->getUrlRange(1, $students->lastPage()) as $page => $url)
                                @if ($page == $students->currentPage())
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

                    <!-- Quick Jump to Page -->
                    @if($students->lastPage() > 10)
                        <div class="quick-jump text-center mt-3">
                            <form method="GET" action="{{ route('admin.students') }}" class="d-inline-flex align-items-center gap-2">
                                @foreach(request()->except('page') as $key => $value)
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endforeach
                                <span class="text-muted small">Loncat ke halaman:</span>
                                <input type="number" name="page" class="form-control form-control-sm" style="width: 80px;" min="1"
                                    max="{{ $students->lastPage() }}" value="{{ $students->currentPage() }}" placeholder="1">
                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    @endif

    <!-- Progress Modal (sama seperti sebelumnya) -->
    <div class="modal fade" id="progressModal" tabindex="-1" aria-labelledby="progressModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="progressModalLabel">
                        <i class="fas fa-chart-line me-2"></i>Update Progress Belajar
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="progressForm" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-body">
                        <div class="row">
                            <!-- Student Info -->
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Informasi Siswa</h6>
                                        <div class="mb-2">
                                            <strong>Nama:</strong><br>
                                            <span id="studentName" class="text-muted"></span>
                                        </div>
                                        <div class="mb-2">
                                            <strong>Level:</strong><br>
                                            <span id="studentLevel" class="badge bg-primary"></span>
                                        </div>
                                        <div class="mb-2">
                                            <strong>Progress Saat Ini:</strong><br>
                                            <div class="progress mt-2" style="height: 8px;">
                                                <div id="currentProgress" class="progress-bar bg-success" style="width: 0%">
                                                </div>
                                            </div>
                                            <small id="progressText" class="text-muted"></small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Progress Form (sama seperti sebelumnya) -->
                            <div class="col-md-8">
                                <!-- Progress Fields Container -->
                                <div id="progressFields">
                                    <!-- Iqro Level 1 & 2 Fields -->
                                    <div id="iqroFields" class="progress-field" style="display: none;">
                                        <div class="alert alert-info">
                                            <h6><i class="fas fa-book me-2"></i>Progress Iqro</h6>
                                            <small id="iqroInfo" class="text-muted"></small>
                                        </div>
                                        <div class="mb-3">
                                            <label for="iqro_page" class="form-label">Halaman Terakhir</label>
                                            <input type="number" class="form-control" id="iqro_page" name="iqro_page"
                                                min="1" max="155" placeholder="Masukkan halaman">
                                            <div class="form-text">
                                                <span id="iqroRange"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- TAHFIDZ FIELDS -->
                                    <div id="tahfidzFields" class="progress-field" style="display: none;">
                                        <div class="alert alert-primary">
                                            <h6><i class="fas fa-book-quran me-2"></i>Progress Tahfidz</h6>
                                            <small class="text-muted">Progress dihitung berdasarkan Juz. Surat dan Ayat hanya untuk catatan.</small>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="juz_progress" class="form-label">Juz <span class="text-danger">*</span></label>
                                                    <select class="form-control" id="juz_progress" name="juz_progress" required>
                                                        <option value="">Pilih Juz</option>
                                                        @for($i = 1; $i <= 30; $i++)
                                                            <option value="{{ $i }}">Juz {{ $i }}{{ $i == 30 ? ' (Juz Amma)' : '' }}</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="surat_progress_tahfidz" class="form-label">Surat</label>
                                                    <input type="text" class="form-control" id="surat_progress_tahfidz"
                                                        name="surat_progress_tahfidz" placeholder="Contoh: Al-Baqarah">
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="ayat_progress_tahfidz" class="form-label">Ayat</label>
                                                    <input type="number" class="form-control" id="ayat_progress_tahfidz"
                                                        name="ayat_progress_tahfidz" min="1" placeholder="Nomor ayat">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Progress Preview -->
                                        <div class="alert alert-info">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <small><strong>Preview Progress:</strong></small>
                                                    <div class="progress mt-1" style="height: 8px;">
                                                        <div id="tahfidzProgressPreview" class="progress-bar bg-success" style="width: 0%"></div>
                                                    </div>
                                                    <small id="tahfidzProgressText" class="text-success">0% (Pilih Juz)</small>
                                                </div>
                                                <div class="col-md-6">
                                                    <small><strong>Target Khatam:</strong> Juz 30 = 100%</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tahsin Fields -->
                                    <div id="tahsinFields" class="progress-field" style="display: none;">
                                        <div class="alert alert-warning">
                                            <h6><i class="fas fa-microphone me-2"></i>Progress Tahsin</h6>
                                            <small class="text-muted">Update progress perbaikan bacaan Al-Quran</small>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="surat_progress_tahsin" class="form-label">Surat</label>
                                                    <select class="form-select" id="surat_progress_tahsin" name="surat_progress">
                                                        <option value="">Pilih Surat</option>
                                                        @foreach(['Al-Fatihah', 'Al-Baqarah', 'Ali-Imran', 'An-Nisa', 'Al-Maidah', 'Al-An\'am', 'Al-A\'raf', 'Al-Anfal', 'At-Taubah', 'Yunus', 'Hud', 'Yusuf', 'Ar-Ra\'d', 'Ibrahim', 'Al-Hijr', 'An-Nahl', 'Al-Isra', 'Al-Kahf', 'Maryam', 'Ta-Ha', 'Al-Anbiya', 'Al-Hajj', 'Al-Mu\'minun', 'An-Nur', 'Al-Furqan', 'Ash-Shu\'ara', 'An-Naml', 'Al-Qasas', 'Al-Ankabut', 'Ar-Rum', 'Luqman', 'As-Sajdah', 'Al-Ahzab', 'Saba', 'Fatir', 'Ya-Sin', 'As-Saffat', 'Sad', 'Az-Zumar', 'Ghafir', 'Fussilat', 'Ash-Shura', 'Az-Zukhruf', 'Ad-Dukhan', 'Al-Jathiyah', 'Al-Ahqaf', 'Muhammad', 'Al-Fath', 'Al-Hujurat', 'Qaf', 'Adh-Dhariyat', 'At-Tur', 'An-Najm', 'Al-Qamar', 'Ar-Rahman', 'Al-Waqi\'ah', 'Al-Hadid', 'Al-Mujadilah', 'Al-Hashr', 'Al-Mumtahanah', 'As-Saff', 'Al-Jumu\'ah', 'Al-Munafiqun', 'At-Taghabun', 'At-Talaq', 'At-Tahrim', 'Al-Mulk', 'Al-Qalam', 'Al-Haqqah', 'Al-Ma\'arij', 'Nuh', 'Al-Jinn', 'Al-Muzzammil', 'Al-Muddaththir', 'Al-Qiyamah', 'Al-Insan', 'Al-Mursalat', 'An-Naba', 'An-Nazi\'at', 'Abasa', 'At-Takwir', 'Al-Infitar', 'Al-Mutaffifin', 'Al-Inshiqaq', 'Al-Buruj', 'At-Tariq', 'Al-A\'la', 'Al-Ghashiyah', 'Al-Fajr', 'Al-Balad', 'Ash-Shams', 'Al-Layl', 'Ad-Duha', 'Ash-Sharh', 'At-Tin', 'Al-Alaq', 'Al-Qadr', 'Al-Bayyinah', 'Az-Zalzalah', 'Al-Adiyat', 'Al-Qari\'ah', 'At-Takathur', 'Al-Asr', 'Al-Humazah', 'Al-Fil', 'Quraysh', 'Al-Ma\'un', 'Al-Kawthar', 'Al-Kafirun', 'An-Nasr', 'Al-Masad', 'Al-Ikhlas', 'Al-Falaq', 'An-Nas'] as $surat)
                                                            <option value="{{ $surat }}">{{ $surat }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="ayat_progress_tahsin" class="form-label">Ayat</label>
                                                    <input type="number" class="form-control" id="ayat_progress_tahsin"
                                                        name="ayat_progress" min="1" placeholder="Nomor ayat">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Notes Field -->
                                <div class="mb-3">
                                    <label for="notes" class="form-label">
                                        <i class="fas fa-comment-alt me-1"></i>Catatan Ustadz
                                    </label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"
                                        placeholder="Catatan progress, perkembangan, atau evaluasi..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Batal
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i>Simpan Progress
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('styles')
    <style>
        /* Custom Pagination Styling */
        .pagination-custom {
            margin: 0;
            gap: 5px;
        }

        .search-result-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .no-results-icon {
            animation: bounce 2s infinite;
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

        /* Inactive students styling */
        .table-secondary {
            background-color: rgba(108, 117, 125, 0.1) !important;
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

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
    </style>
@endsection

@section('scripts')
    <script>
        let tahfidzData = {};

        window.openProgressModal = function (student) {
            console.log('=== MODAL DATA CHECK ===');
            console.log('Complete student object:', student);

            // Set modal title and form action
            document.getElementById('progressModalLabel').innerHTML =
                `<i class="fas fa-chart-line me-2"></i>Update Progress - ${student.name}`;

            document.getElementById('progressForm').action = `{{ url('admin/students') }}/${student.id}/progress`;

            // Fill student info
            document.getElementById('studentName').textContent = student.name;
            document.getElementById('studentLevel').textContent = student.level;
            document.getElementById('studentLevel').className = `badge bg-${student.level_badge_color}`;

            // Fill progress bar
            const progressBar = document.getElementById('currentProgress');
            const progressText = document.getElementById('progressText');
            progressBar.style.width = `${student.progress_percentage || 0}%`;
            progressText.textContent = student.progress_description || 'Belum ada progress';

            // Show appropriate fields and fill current values
            showFieldsForLevel(student.level);
            fillCurrentValues(student);

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('progressModal'));
            modal.show();
        };

        document.addEventListener('DOMContentLoaded', function () {
            console.log('=== PAGE LOADED - INITIALIZING ===');
            loadTahfidzData();
            initializeProgressModal();
        });

        function loadTahfidzData() {
            console.log('Tahfidz data loading skipped - using manual input now');
            tahfidzData = {};
        }

        function initializeProgressModal() {
            // Form submission handler
            document.getElementById('progressForm').addEventListener('submit', function (e) {
                e.preventDefault();
                console.log('=== FORM SUBMISSION START ===');

                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;

                // Set loading state
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Menyimpan...';
                submitBtn.disabled = true;

                // Prepare form data
                const formData = new FormData(this);

                // Log form data for debugging
                console.log('Form data being sent:');
                for (let [key, value] of formData.entries()) {
                    console.log(`${key}: ${value}`);
                }

                // Submit form
                fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                    .then(response => {
                        console.log('Form submission response status:', response.status);
                        if (response.ok) {
                            console.log('Form submission successful, reloading page...');
                            window.location.reload();
                        } else {
                            return response.text().then(text => {
                                console.error('Form submission failed:', text);
                                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Form submission error:', error);
                        alert('Terjadi kesalahan saat menyimpan progress: ' + error.message);
                    })
                    .finally(() => {
                        // Reset button state
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    });
            });
        }

        function showFieldsForLevel(level) {
            console.log('=== SHOWING FIELDS FOR LEVEL ===', level);

            // Hide all fields first AND disable them
            document.querySelectorAll('.progress-field').forEach(field => {
                field.style.display = 'none';
                field.querySelectorAll('input, select, textarea').forEach(input => {
                    input.disabled = true;
                    input.removeAttribute('required');
                });
            });

            // Show appropriate fields and enable them
            switch (level) {
                case 'Iqro level1':
                case 'Iqro level2':
                    const iqroFields = document.getElementById('iqroFields');
                    iqroFields.style.display = 'block';
                    document.getElementById('iqro_page').disabled = false;
                    document.getElementById('iqro_page').setAttribute('required', 'required');
                    break;

                case 'Kelas Tahfidz':
                    const tahfidzFields = document.getElementById('tahfidzFields');
                    tahfidzFields.style.display = 'block';

                    // Enable fields dengan ID yang benar
                    document.getElementById('juz_progress').disabled = false;
                    document.getElementById('juz_progress').setAttribute('required', 'required');
                    document.getElementById('surat_progress_tahfidz').disabled = false;
                    document.getElementById('ayat_progress_tahfidz').disabled = false;

                    // Add Juz change listener untuk preview
                    document.getElementById('juz_progress').addEventListener('change', updateTahfidzPreview);

                    console.log('Tahfidz fields enabled correctly');
                    break;

                case 'Kelas Tahsin':
                    const tahsinFields = document.getElementById('tahsinFields');
                    tahsinFields.style.display = 'block';
                    document.getElementById('surat_progress_tahsin').disabled = false;
                    document.getElementById('surat_progress_tahsin').setAttribute('required', 'required');
                    document.getElementById('ayat_progress_tahsin').disabled = false;
                    document.getElementById('ayat_progress_tahsin').setAttribute('required', 'required');
                    console.log('Tahsin fields shown and enabled');
                    break;

                default:
                    console.warn('Unknown level:', level);
            }
        }

        function fillCurrentValues(student) {
            console.log('=== FILLING CURRENT VALUES ===', student);

            // Clear all fields first
            document.getElementById('progressForm').querySelectorAll('input, select, textarea').forEach(field => {
                field.value = '';
            });

            // Fill level-specific fields
            if (student.iqro_page && (student.level === 'Iqro level1' || student.level === 'Iqro level2')) {
                document.getElementById('iqro_page').value = student.iqro_page;
                console.log('Set iqro_page:', student.iqro_page);
            }

            // Handle Tahfidz fields
            if (student.level === 'Kelas Tahfidz') {
                console.log('Filling Tahfidz fields:', {
                    juz: student.juz_progress,
                    surat: student.surat_progress,
                    ayat: student.ayat_progress
                });

                if (student.juz_progress) {
                    document.getElementById('juz_progress').value = student.juz_progress;
                    updateTahfidzPreview(); // Update preview
                }
                if (student.surat_progress) {
                    document.getElementById('surat_progress_tahfidz').value = student.surat_progress;
                }
                if (student.ayat_progress) {
                    document.getElementById('ayat_progress_tahfidz').value = student.ayat_progress;
                }
            }

            // Handle Tahsin fields
            if (student.level === 'Kelas Tahsin') {
                if (student.surat_progress) {
                    document.getElementById('surat_progress_tahsin').value = student.surat_progress;
                }
                if (student.ayat_progress) {
                    document.getElementById('ayat_progress_tahsin').value = student.ayat_progress;
                }
            }

            // Fill notes
            if (student.notes) {
                document.getElementById('notes').value = student.notes;
            }

            console.log('=== FILL VALUES COMPLETED ===');
        }

        function updateTahfidzPreview() {
            const juzSelect = document.getElementById('juz_progress');
            if (!juzSelect) return;

            const juz = parseInt(juzSelect.value);
            if (isNaN(juz) || juz < 1 || juz > 30) {
                document.getElementById('tahfidzProgressPreview').style.width = '0%';
                document.getElementById('tahfidzProgressText').textContent = '0% (Pilih Juz)';
                return;
            }

            // Calculate preview progress: (Juz / 30) * 100
            const percentage = Math.round((juz / 30) * 100);

            document.getElementById('tahfidzProgressPreview').style.width = percentage + '%';
            document.getElementById('tahfidzProgressText').textContent = `${percentage}% (Juz ${juz})`;
        }

        // Auto refresh notification (optional)
        setTimeout(function () {
            if (confirm('Refresh halaman untuk update data terbaru?')) {
                location.reload();
            }
        }, 300000); // 5 minutes
    </script>
@endsection