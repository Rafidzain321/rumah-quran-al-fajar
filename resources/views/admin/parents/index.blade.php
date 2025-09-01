{{-- resources/views/admin/parents/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Kelola Orangtua')
@section('page-title', 'Kelola Orangtua & Anak')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4>Manajemen Orangtua & Anak</h4>
        <p class="text-muted">Kelola hubungan antara orangtua dan anak-anak mereka</p>
    </div>
    <div>
        <a href="{{ route('admin.students.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Tambah Siswa
        </a>
    </div>
</div>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.parents') }}">
            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">Cari Orangtua</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Nama atau username orangtua..." 
                           value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jumlah Anak</label>
                    <select name="children_count" class="form-control">
                        <option value="">Semua</option>
                        <option value="0" {{ request('children_count') == '0' ? 'selected' : '' }}>Belum punya anak</option>
                        <option value="1" {{ request('children_count') == '1' ? 'selected' : '' }}>1 Anak</option>
                        <option value="2" {{ request('children_count') == '2' ? 'selected' : '' }}>2 Anak</option>
                        <option value="3+" {{ request('children_count') == '3+' ? 'selected' : '' }}>3+ Anak</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status Anak</label>
                    <select name="child_status" class="form-control">
                        <option value="">Semua Status</option>
                        <option value="active" {{ request('child_status') == 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="completed" {{ request('child_status') == 'completed' ? 'selected' : '' }}>Lulus</option>
                        <option value="inactive" {{ request('child_status') == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i>Cari
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <i class="fas fa-users fa-2x mb-2"></i>
                <h4>{{ $totalParents }}</h4>
                <small>Total Orangtua</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <i class="fas fa-child fa-2x mb-2"></i>
                <h4>{{ $totalStudents }}</h4>
                <small>Total Siswa</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body text-center">
                <i class="fas fa-family fa-2x mb-2"></i>
                <h4>{{ $parentsWithMultipleChildren }}</h4>
                <small>Orangtua dengan 2+ Anak</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <i class="fas fa-user-times fa-2x mb-2"></i>
                <h4>{{ $parentsWithoutChildren }}</h4>
                <small>Orangtua Tanpa Anak</small>
            </div>
        </div>
    </div>
</div>

<!-- Parents List -->
<div class="card">
    <div class="card-header">
        <h6 class="mb-0">Daftar Orangtua & Anak-Anak Mereka</h6>
    </div>
    <div class="card-body">
        @if($parents->count() > 0)
            @foreach($parents as $parent)
            <div class="border rounded p-3 mb-3">
                <div class="row">
                    <!-- Parent Info -->
                    <div class="col-md-4">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" 
                                 style="width: 50px; height: 50px;">
                                <i class="fas fa-user text-white"></i>
                            </div>
                            <div>
                                <h6 class="mb-1">{{ $parent->name }}</h6>
                                <div class="text-muted small">
                                    <i class="fas fa-user me-1"></i>{{ $parent->username }}<br>
                                    <i class="fas fa-phone me-1"></i>{{ $parent->phone }}
                                </div>
                                <span class="badge bg-info">{{ $parent->students->count() }} Anak</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Children List -->
                    <div class="col-md-6">
                        @if($parent->students->count() > 0)
                            <div class="row">
                                @foreach($parent->students as $student)
                                <div class="col-md-6 mb-2">
                                    <div class="card card-body py-2 small">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong>{{ $student->name }}</strong><br>
                                                <span class="badge bg-{{ $student->level_badge_color }} badge-sm">{{ $student->level }}</span>
                                                <span class="badge bg-{{ $student->status_badge_color }} badge-sm">{{ $student->status_text }}</span>
                                            </div>
                                            <div class="text-end">
                                                <a href="{{ route('admin.students.show', $student) }}" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </div>
                                        @if($student->isActive())
                                            <div class="progress mt-2" style="height: 4px;">
                                                <div class="progress-bar bg-success" 
                                                     style="width: {{ $student->progress_percentage }}%"></div>
                                            </div>
                                            <small class="text-success">{{ number_format($student->progress_percentage, 1) }}%</small>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-info-circle me-2"></i>
                                Belum ada anak terdaftar
                            </div>
                        @endif
                    </div>
                    
                    <!-- Actions -->
                    <div class="col-md-2 text-end">
                        <div class="btn-group-vertical w-100">
                            <a href="{{ route('admin.students.create', ['parent_id' => $parent->id]) }}" 
                               class="btn btn-sm btn-success mb-1">
                                <i class="fas fa-plus me-1"></i>Tambah Anak
                            </a>
                            <a href="{{ route('admin.parents.show', $parent) }}" 
                               class="btn btn-sm btn-primary mb-1">
                                <i class="fas fa-eye me-1"></i>Detail
                            </a>
                            <button type="button" class="btn btn-sm btn-warning mb-1" 
                                    onclick="editParent({{ $parent->id }})">
                                <i class="fas fa-edit me-1"></i>Edit
                            </button>
                            @if($parent->students->count() == 0)
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteParent({{ $parent->id }})">
                                    <i class="fas fa-trash me-1"></i>Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
                
                <!-- Financial Summary for this parent -->
                @if($parent->students->count() > 0)
                <div class="row mt-3 pt-3 border-top">
                    <div class="col-md-12">
                        @php
                            $totalSpp = $parent->students->sum(function($student) {
                                return $student->sppPayments()->where('is_active', true)->count();
                            });
                            $paidSpp = $parent->students->sum(function($student) {
                                return $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->count();
                            });
                            $pendingSpp = $parent->students->sum(function($student) {
                                return $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->count();
                            });
                            $pendingAmount = $parent->students->sum(function($student) {
                                return $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->sum('amount');
                            });
                        @endphp
                        
                        <div class="row text-center">
                            <div class="col-3">
                                <div class="bg-light rounded p-2">
                                    <h6 class="mb-0 text-primary">{{ $totalSpp }}</h6>
                                    <small class="text-muted">Total SPP</small>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="bg-light rounded p-2">
                                    <h6 class="mb-0 text-success">{{ $paidSpp }}</h6>
                                    <small class="text-muted">Lunas</small>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="bg-light rounded p-2">
                                    <h6 class="mb-0 text-warning">{{ $pendingSpp }}</h6>
                                    <small class="text-muted">Pending</small>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="bg-light rounded p-2">
                                    <h6 class="mb-0 text-danger">Rp {{ number_format($pendingAmount, 0, ',', '.') }}</h6>
                                    <small class="text-muted">Tagihan</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            @endforeach
            
            <!-- Pagination -->
            <div class="d-flex justify-content-center">
                {{ $parents->appends(request()->query())->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <h5>Tidak ada data orangtua</h5>
                <p class="text-muted">Belum ada orangtua yang terdaftar dalam sistem.</p>
            </div>
        @endif
    </div>
</div>

<!-- Edit Parent Modal -->
<div class="modal fade" id="editParentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Data Orangtua</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editParentForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Orangtua</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. HP</label>
                        <input type="tel" name="phone" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru (kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function editParent(parentId) {
    // Fetch parent data and populate modal
    fetch(`/admin/parents/${parentId}/edit`)
        .then(response => response.json())
        .then(data => {
            const form = document.getElementById('editParentForm');
            form.action = `/admin/parents/${parentId}`;
            form.querySelector('[name="name"]').value = data.name;
            form.querySelector('[name="username"]').value = data.username;
            form.querySelector('[name="phone"]').value = data.phone;
            
            const modal = new bootstrap.Modal(document.getElementById('editParentModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengambil data orangtua');
        });
}

function deleteParent(parentId) {
    if (confirm('Yakin ingin menghapus orangtua ini? Pastikan tidak ada anak yang terdaftar.')) {
        fetch(`/admin/parents/${parentId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Gagal menghapus orangtua: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus orangtua');
        });
    }
}

// Auto-refresh setiap 2 menit untuk update data terbaru
setInterval(function() {
    // Optional: show indicator that data is being refreshed
}, 120000);
</script>
@endsection