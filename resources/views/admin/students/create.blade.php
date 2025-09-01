{{-- resources/views/admin/students/create.blade.php - FIXED VERSION WITH PHONE VALIDATION --}}
@extends('layouts.app')

@section('title', 'Tambah Siswa')
@section('page-title', 'Tambah Siswa')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Form Tambah Siswa</h5>
            </div>
            <div class="card-body">
                <!-- Tampilkan Error Validasi -->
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

                <form method="POST" action="{{ route('admin.students.store') }}" id="studentForm">
                    @csrf
                    
                    <!-- Student Data Section -->
                    <h6 class="text-primary">Data Siswa</h6>
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nama Siswa <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                   id="name" name="name" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="level" class="form-label">Level Belajar <span class="text-danger">*</span></label>
                            <select class="form-control @error('level') is-invalid @enderror" 
                                    id="level" name="level" required>
                                <option value="">Pilih Level</option>
                                <option value="Iqro level1" {{ old('level') == 'Iqro level1' ? 'selected' : '' }}>Iqro Level 1</option>
                                <option value="Iqro level2" {{ old('level') == 'Iqro level2' ? 'selected' : '' }}>Iqro Level 2</option>
                                <option value="Kelas Tahsin" {{ old('level') == 'Kelas Tahsin' ? 'selected' : '' }}>Kelas Tahsin</option>
                                <option value="Kelas Tahfidz" {{ old('level') == 'Kelas Tahfidz' ? 'selected' : '' }}>Kelas Tahfidz</option>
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
                                   id="entry_date" name="entry_date" value="{{ old('entry_date', date('Y-m-d')) }}" required>
                            @error('entry_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="birth_date" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('birth_date') is-invalid @enderror" 
                                   id="birth_date" name="birth_date" value="{{ old('birth_date') }}" required>
                            @error('birth_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="address" class="form-label">Alamat <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('address') is-invalid @enderror" 
                                      id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <!-- Parent Account Section -->
                    <h6 class="text-primary mt-4">Akun Orangtua/Wali</h6>
                    <hr>
                    
                    <!-- Parent Option Selection -->
                    <div class="mb-4">
                        <label class="form-label">Pilih Opsi Orangtua <span class="text-danger">*</span></label>
                        @error('parent_option')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        <input type="radio" class="form-check-input" id="parent_new" 
                                               name="parent_option" value="new" 
                                               {{ old('parent_option', 'new') == 'new' ? 'checked' : '' }}
                                               onchange="toggleParentSections()">
                                        <label for="parent_new" class="form-check-label ms-2 w-100" style="cursor: pointer;">
                                            <i class="fas fa-user-plus fa-2x text-primary d-block mb-2"></i>
                                            <strong>Buat Akun Baru</strong>
                                            <br><small class="text-muted">Orangtua belum punya akun</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border-success">
                                    <div class="card-body text-center">
                                        <input type="radio" class="form-check-input" id="parent_existing" 
                                               name="parent_option" value="existing" 
                                               {{ old('parent_option') == 'existing' ? 'checked' : '' }}
                                               onchange="toggleParentSections()">
                                        <label for="parent_existing" class="form-check-label ms-2 w-100" style="cursor: pointer;">
                                            <i class="fas fa-users fa-2x text-success d-block mb-2"></i>
                                            <strong>Gunakan Akun yang Ada</strong>
                                            <br><small class="text-muted">Orangtua sudah punya akun (anak ke-2, ke-3, dst)</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Existing Parent Selection -->
                    <div id="existing-parent-section" style="display: none;">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Gunakan Akun Orangtua yang Sudah Ada</strong><br>
                            Pilih orangtua yang sudah terdaftar untuk menambahkan anak ke-2, ke-3, dst.
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="existing_parent_id" class="form-label">Pilih Orangtua <span class="text-danger">*</span></label>
                                <select class="form-control @error('existing_parent_id') is-invalid @enderror" 
                                        id="existing_parent_id" name="existing_parent_id" onchange="updateParentInfo()">
                                    <option value="">-- Pilih Orangtua --</option>
                                    @foreach($existingParents as $parent)
                                        <option value="{{ $parent->id }}" 
                                                data-name="{{ $parent->name }}" 
                                                data-phone="{{ $parent->phone }}"
                                                data-children="{{ $parent->students->count() }}"
                                                {{ old('existing_parent_id') == $parent->id ? 'selected' : '' }}>
                                            {{ $parent->name }} ({{ $parent->username }}) - {{ $parent->students->count() }} anak
                                        </option>
                                    @endforeach
                                </select>
                                @error('existing_parent_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Info Orangtua</label>
                                <div id="parent-info" class="p-3 bg-light rounded">
                                    <small class="text-muted">Pilih orangtua untuk melihat info</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- New Parent Data -->
                    <div id="new-parent-section">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Buat Akun Orangtua Baru</strong><br>
                            Data di bawah akan digunakan untuk membuat akun login orangtua.
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="parent_name" class="form-label">Nama Orangtua <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('parent_name') is-invalid @enderror" 
                                       id="parent_name" name="parent_name" value="{{ old('parent_name') }}">
                                @error('parent_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <!-- UPDATED PHONE INPUT WITH VALIDATION -->
                            <div class="col-md-6 mb-3">
                                <label for="parent_phone" class="form-label">Telepon Orangtua <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                    <input type="tel" class="form-control @error('parent_phone') is-invalid @enderror" 
                                           id="parent_phone" name="parent_phone" value="{{ old('parent_phone') }}"
                                           placeholder="Contoh: 081234567890 atau +6281234567890"
                                           pattern="[0-9+\-\s()]+"
                                           minlength="10"
                                           maxlength="15">
                                </div>
                                @error('parent_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                </div>
                                <!-- Real-time validation feedback -->
                                <div id="phone-feedback" class="mt-1" style="display: none;">
                                    <small class="text-success"><i class="fas fa-check-circle me-1"></i>Format nomor telepon valid</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="parent_username" class="form-label">Username Orangtua <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('parent_username') is-invalid @enderror" 
                                       id="parent_username" name="parent_username" value="{{ old('parent_username') }}">
                                @error('parent_username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Username untuk login orangtua ke sistem</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="parent_password" class="form-label">Password Orangtua <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control @error('parent_password') is-invalid @enderror" 
                                           id="parent_password" name="parent_password" value="">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('parent_password')">
                                        <i class="fas fa-eye" id="parent_password_icon"></i>
                                    </button>
                                </div>
                                @error('parent_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Password untuk login orangtua (minimal 3 karakter)</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('admin.students') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Kembali
                        </a>
                        <button type="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-save me-2"></i>Simpan Siswa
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
// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, initializing form...');
    toggleParentSections();
    
    // Initialize phone validation
    initPhoneValidation();
    
    // Handle form submission with loading state
    document.getElementById('studentForm').addEventListener('submit', function(e) {
        console.log('Form submit triggered');
        
        const parentOption = document.querySelector('input[name="parent_option"]:checked');
        console.log('Parent option:', parentOption ? parentOption.value : 'none');
        
        if (!parentOption) {
            e.preventDefault();
            alert('Pilih opsi orangtua terlebih dahulu!');
            return false;
        }
        
        // Phone validation before submit
        if (!validatePhoneBeforeSubmit()) {
            e.preventDefault();
            return false;
        }
        
        // PERBAIKAN: Validasi dan clear field sebelum submit
        if (parentOption.value === 'existing') {
            const existingParentId = document.getElementById('existing_parent_id').value;
            console.log('Existing parent ID:', existingParentId);
            
            if (!existingParentId) {
                e.preventDefault();
                alert('Silakan pilih orangtua yang sudah ada!');
                return false;
            }
            
            // PERBAIKAN: Clear field yang tidak diperlukan HANYA saat submit
            document.getElementById('parent_username').value = '';
            document.getElementById('parent_password').value = '';
            
        } else if (parentOption.value === 'new') {
            const username = document.getElementById('parent_username').value;
            const password = document.getElementById('parent_password').value;
            
            console.log('Username:', username, 'Password:', password ? '[SET]' : '[EMPTY]');
            
            if (!username || !password) {
                e.preventDefault();
                alert('Silakan lengkapi username dan password untuk orangtua baru!');
                return false;
            }
            
            // PERBAIKAN: Clear field yang tidak diperlukan HANYA saat submit
            document.getElementById('existing_parent_id').value = '';
        }
        
        // Set loading state
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';
    });
});

// PHONE VALIDATION FUNCTIONS
function initPhoneValidation() {
    const phoneInput = document.getElementById('parent_phone');
    const phoneFeedback = document.getElementById('phone-feedback');
    
    // Real-time validation
    phoneInput.addEventListener('input', function() {
        validatePhoneRealtime();
    });
    
    // Format on blur
    phoneInput.addEventListener('blur', function() {
        formatPhoneNumber();
    });
    
    // Prevent invalid characters
    phoneInput.addEventListener('keypress', function(e) {
        const allowedChars = /[0-9+\-\s()]/;
        if (!allowedChars.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter', 'ArrowLeft', 'ArrowRight'].includes(e.key)) {
            e.preventDefault();
        }
    });
}

function validatePhoneRealtime() {
    const phoneInput = document.getElementById('parent_phone');
    const phoneFeedback = document.getElementById('phone-feedback');
    const phone = phoneInput.value;
    const phonePattern = /^[0-9+\-\s()]+$/;
    const minLength = 10;
    const maxLength = 15;
    
    // Remove non-numeric for length check
    const numericOnly = phone.replace(/[^0-9]/g, '');
    
    // Reset custom validity
    phoneInput.setCustomValidity('');
    phoneFeedback.style.display = 'none';
    
    if (!phone) return;
    
    // Check pattern
    if (!phonePattern.test(phone)) {
        phoneInput.setCustomValidity('Hanya boleh menggunakan angka, +, -, spasi, atau tanda kurung');
        showPhoneError('Format tidak valid. Gunakan angka, +, -, spasi, atau ()');
        return false;
    }
    
    // Check length
    if (numericOnly.length > 0 && numericOnly.length < minLength) {
        phoneInput.setCustomValidity(`Nomor telepon minimal ${minLength} digit`);
        showPhoneError(`Minimal ${minLength} digit (saat ini: ${numericOnly.length} digit)`);
        return false;
    }
    
    if (numericOnly.length > maxLength) {
        phoneInput.setCustomValidity(`Nomor telepon maksimal ${maxLength} digit`);
        showPhoneError(`Maksimal ${maxLength} digit (saat ini: ${numericOnly.length} digit)`);
        return false;
    }
    
    // Indonesian phone validation
    if (numericOnly.length >= minLength) {
        const isIndonesian = numericOnly.startsWith('62') || numericOnly.startsWith('08') || numericOnly.startsWith('0');
        if (!isIndonesian) {
            phoneInput.setCustomValidity('Gunakan format Indonesia: 08xx, +628xx, atau 628xx');
            showPhoneError('Gunakan format Indonesia: 08xx, +628xx, atau 628xx');
            return false;
        }
    }
    
    // All good
    phoneInput.setCustomValidity('');
    showPhoneSuccess();
    return true;
}

function validatePhoneBeforeSubmit() {
    const parentOption = document.querySelector('input[name="parent_option"]:checked');
    
    // Only validate if creating new parent
    if (parentOption && parentOption.value === 'new') {
        const phoneInput = document.getElementById('parent_phone');
        const phone = phoneInput.value;
        
        if (!phone) {
            alert('Nomor telepon orangtua harus diisi!');
            phoneInput.focus();
            return false;
        }
        
        const numericOnly = phone.replace(/[^0-9]/g, '');
        
        if (numericOnly.length < 10) {
            alert('Nomor telepon minimal 10 digit!');
            phoneInput.focus();
            return false;
        }
        
        if (numericOnly.length > 15) {
            alert('Nomor telepon maksimal 15 digit!');
            phoneInput.focus();
            return false;
        }
        
        const isIndonesian = numericOnly.startsWith('62') || numericOnly.startsWith('08') || numericOnly.startsWith('0');
        if (!isIndonesian) {
            alert('Gunakan format Indonesia: 08xx, +628xx, atau 628xx');
            phoneInput.focus();
            return false;
        }
    }
    
    return true;
}

function formatPhoneNumber() {
    const phoneInput = document.getElementById('parent_phone');
    let phone = phoneInput.value.replace(/[^0-9+]/g, '');
    
    // Auto-format Indonesian numbers
    if (phone.startsWith('8') && phone.length >= 10) {
        phone = '0' + phone;
    } else if (phone.startsWith('628') && phone.length >= 12) {
        phone = '+' + phone;
    }
    
    phoneInput.value = phone;
    validatePhoneRealtime();
}

function showPhoneError(message) {
    const phoneFeedback = document.getElementById('phone-feedback');
    phoneFeedback.innerHTML = `<small class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>${message}</small>`;
    phoneFeedback.style.display = 'block';
}

function showPhoneSuccess() {
    const phoneFeedback = document.getElementById('phone-feedback');
    phoneFeedback.innerHTML = '<small class="text-success"><i class="fas fa-check-circle me-1"></i>Format nomor telepon valid</small>';
    phoneFeedback.style.display = 'block';
}

// PERBAIKAN: Handle parent option change - TANPA clear fields
function toggleParentSections() {
    const selectedOption = document.querySelector('input[name="parent_option"]:checked');
    console.log('Toggle parent sections, option:', selectedOption ? selectedOption.value : 'none');
    
    if (!selectedOption) return;
    
    if (selectedOption.value === 'existing') {
        document.getElementById('existing-parent-section').style.display = 'block';
        document.getElementById('new-parent-section').style.display = 'none';
        
        // Set required attributes
        document.getElementById('existing_parent_id').setAttribute('required', 'required');
        document.getElementById('parent_username').removeAttribute('required');
        document.getElementById('parent_password').removeAttribute('required');
        document.getElementById('parent_phone').removeAttribute('required');
        
        console.log('Switched to existing parent mode');
        
    } else {
        document.getElementById('existing-parent-section').style.display = 'none';
        document.getElementById('new-parent-section').style.display = 'block';
        
        // Set required attributes
        document.getElementById('parent_username').setAttribute('required', 'required');
        document.getElementById('parent_password').setAttribute('required', 'required');
        document.getElementById('parent_phone').setAttribute('required', 'required');
        document.getElementById('existing_parent_id').removeAttribute('required');
        
        console.log('Switched to new parent mode');
    }
}

// Handle existing parent selection
function updateParentInfo() {
    const selectedOption = document.getElementById('existing_parent_id');
    const selected = selectedOption.options[selectedOption.selectedIndex];
    const parentInfo = document.getElementById('parent-info');
    
    console.log('Update parent info, selected:', selected.value);
    
    if (selected.value) {
        const parentName = selected.dataset.name;
        const parentPhone = selected.dataset.phone;
        const childrenCount = selected.dataset.children;
        
        parentInfo.innerHTML = `
            <strong>${parentName}</strong><br>
            <small class="text-muted">
                <i class="fas fa-phone me-1"></i>${parentPhone}<br>
                <i class="fas fa-users me-1"></i>${childrenCount} anak terdaftar
            </small>
        `;
        
        // PERBAIKAN: Update parent name and phone untuk display saja
        document.getElementById('parent_name').value = parentName;
        document.getElementById('parent_phone').value = parentPhone;
        
        console.log('Parent info updated:', parentName, parentPhone);
        
    } else {
        parentInfo.innerHTML = '<small class="text-muted">Pilih orangtua untuk melihat info</small>';
        
        // Clear display fields
        document.getElementById('parent_name').value = '';
        document.getElementById('parent_phone').value = '';
    }
}

// Auto-generate username suggestion
document.getElementById('parent_name').addEventListener('input', function() {
    const parentOption = document.querySelector('input[name="parent_option"]:checked');
    if (parentOption && parentOption.value === 'new') {
        const name = this.value.toLowerCase()
            .replace(/\s+/g, '')
            .replace(/[^a-z0-9]/g, '');
        if (name) {
            const suggestion = name + Math.floor(Math.random() * 100);
            document.getElementById('parent_username').setAttribute('placeholder', `Contoh: ${suggestion}`);
        }
    }
});

// Toggle password visibility
function togglePassword(fieldId) {
    const passwordInput = document.getElementById(fieldId);
    const passwordIcon = document.getElementById(fieldId + '_icon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        passwordIcon.classList.remove('fa-eye');
        passwordIcon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        passwordIcon.classList.remove('fa-eye-slash');
        passwordIcon.classList.add('fa-eye');
    }
}

// Handle radio button changes
document.querySelectorAll('input[name="parent_option"]').forEach(radio => {
    radio.addEventListener('change', function() {
        console.log('Parent option changed to:', this.value);
        toggleParentSections();
    });
});

// Prevent form submission on Enter key in certain fields
document.querySelectorAll('input[type="text"], input[type="tel"], input[type="date"]').forEach(input => {
    input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });
});

// Debug function - hapus setelah testing
function debugFormData() {
    const formData = new FormData(document.getElementById('studentForm'));
    console.log('=== FORM DATA DEBUG ===');
    for (let [key, value] of formData.entries()) {
        console.log(key + ':', value);
    }
    console.log('======================');
}

// Panggil debug sebelum submit (hapus setelah testing)
document.getElementById('studentForm').addEventListener('submit', function() {
    debugFormData();
});
</script>
@endsection