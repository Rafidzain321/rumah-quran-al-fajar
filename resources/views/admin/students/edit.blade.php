{{-- resources/views/admin/students/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Edit Siswa')
@section('page-title', 'Edit Siswa')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Form Edit Siswa - {{ $student->name }}</h5>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Terjadi kesalahan:</h6>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.students.update', $student) }}" id="editStudentForm">
                    @csrf
                    @method('PUT')
                    
                    <!-- Student Data Section -->
                    <h6 class="text-primary">Data Siswa</h6>
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Siswa <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                   id="name" name="name" value="{{ old('name', $student->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="level" class="form-label">Level Belajar <span class="text-danger">*</span></label>
                            <select class="form-control @error('level') is-invalid @enderror" 
                                    id="level" name="level" required>
                                <option value="">Pilih Level</option>
                                <option value="Iqro level1" {{ old('level', $student->level) == 'Iqro level1' ? 'selected' : '' }}>Iqro Level 1</option>
                                <option value="Iqro level2" {{ old('level', $student->level) == 'Iqro level2' ? 'selected' : '' }}>Iqro Level 2</option>
                                <option value="Kelas Tahsin" {{ old('level', $student->level) == 'Kelas Tahsin' ? 'selected' : '' }}>Kelas Tahsin</option>
                                <option value="Kelas Tahfidz" {{ old('level', $student->level) == 'Kelas Tahfidz' ? 'selected' : '' }}>Kelas Tahfidz</option>
                            </select>
                            @error('level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="entry_date" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('entry_date') is-invalid @enderror" 
                                   id="entry_date" name="entry_date" value="{{ old('entry_date', $student->entry_date->format('Y-m-d')) }}" required>
                            @error('entry_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="birth_date" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('birth_date') is-invalid @enderror" 
                                   id="birth_date" name="birth_date" value="{{ old('birth_date', $student->birth_date->format('Y-m-d')) }}" required>
                            @error('birth_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="address" class="form-label">Alamat <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('address') is-invalid @enderror" 
                                      id="address" name="address" rows="3" required>{{ old('address', $student->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="current_status" class="form-label">Status Siswa <span class="text-danger">*</span></label>
                            <select class="form-control @error('current_status') is-invalid @enderror" 
                                    id="current_status" name="current_status" required>
                                <option value="">Pilih Status</option>
                                <option value="active" {{ old('current_status', $student->current_status) == 'active' ? 'selected' : '' }}>Aktif</option>
                                <option value="completed" {{ old('current_status', $student->current_status) == 'completed' ? 'selected' : '' }}>Lulus</option>
                                <option value="inactive" {{ old('current_status', $student->current_status) == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                            </select>
                            @error('current_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <!-- Parent Data Section -->
                    <h6 class="text-primary mt-4">Data Orangtua/Wali</h6>
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="parent_name" class="form-label">Nama Orangtua <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('parent_name') is-invalid @enderror" 
                                   id="parent_name" name="parent_name" value="{{ old('parent_name', $student->parent_name) }}" required>
                            @error('parent_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="parent_phone" class="form-label">Telepon Orangtua <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control @error('parent_phone') is-invalid @enderror" 
                                   id="parent_phone" name="parent_phone" value="{{ old('parent_phone', $student->parent_phone) }}" required>
                            @error('parent_phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('admin.students') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Kembali
                        </a>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save me-2"></i>Update Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function toggleParentChange() {
    const checkbox = document.getElementById('change_parent');
    const section = document.getElementById('parent_change_section');
    const selectField = document.getElementById('new_parent_id');
    
    if (checkbox.checked) {
        section.style.display = 'block';
        selectField.setAttribute('required', 'required');
    } else {
        section.style.display = 'none';
        selectField.removeAttribute('required');
    }
}

// Handle form submission dengan loading state
document.getElementById('editStudentForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengupdate...';
    
    // Reset setelah 10 detik jika belum redirect (untuk safety)
    setTimeout(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Data';
    }, 10000);
});
</script>
@endsection