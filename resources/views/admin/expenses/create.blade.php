{{-- resources/views/admin/expenses/create.blade.php - UPDATED WITH CATEGORIES --}}
@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <main class="col-12 px-3">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Tambah Pengeluaran</h1>
                <a href="{{ route('admin.expenses') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.expenses.store') }}">
                                @csrf
                                
                                <div class="mb-3">
                                    <label for="title" class="form-label">Judul Pengeluaran</label>
                                    <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                           id="title" name="title" value="{{ old('title') }}" required>
                                    @error('title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="category" class="form-label">Kategori Pengeluaran</label>
                                            <select class="form-control @error('category') is-invalid @enderror" 
                                                    id="category" name="category" required onchange="updateExpenseTypes()">
                                                <option value="">Pilih Kategori</option>
                                                <option value="wajib" {{ old('category') == 'wajib' ? 'selected' : '' }}>
                                                    Pengeluaran Wajib/Rutin
                                                </option>
                                                <option value="tidak_wajib" {{ old('category') == 'tidak_wajib' ? 'selected' : '' }}>
                                                    Pengeluaran Tidak Wajib
                                                </option>
                                            </select>
                                            @error('category')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="expense_type" class="form-label">Jenis Pengeluaran</label>
                                            <select class="form-control @error('expense_type') is-invalid @enderror" 
                                                    id="expense_type" name="expense_type" required>
                                                <option value="">Pilih Jenis</option>
                                            </select>
                                            @error('expense_type')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="amount" class="form-label">Jumlah</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control @error('amount') is-invalid @enderror" 
                                               id="amount" name="amount" value="{{ old('amount') }}" min="0" required>
                                    </div>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Keterangan</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" 
                                              id="description" name="description" rows="4" required 
                                              placeholder="Jelaskan detail pengeluaran ini...">{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="expense_date" class="form-label">Tanggal Pengeluaran</label>
                                    <input type="date" class="form-control @error('expense_date') is-invalid @enderror" 
                                           id="expense_date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required>
                                    @error('expense_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="{{ route('admin.expenses') }}" class="btn btn-secondary me-md-2">Batal</a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

@endsection

@section('scripts')
<script>
// Data jenis pengeluaran berdasarkan kategori
const expenseTypes = {
    'wajib': [
        'Gaji Ustadz',
        'Listrik',
        'Air/PDAM',
        'Kebersihan'
    ],
    'tidak_wajib': [
        'Alat Tulis',
        'Buku & Materi',
        'Konsumsi',
        'Perawatan Rumah',
        'Service AC',
        'Dekorasi',
        'Acara Tasmi',
        'Lain-lain'
    ]
};

function updateExpenseTypes() {
    const categorySelect = document.getElementById('category');
    const typeSelect = document.getElementById('expense_type');
    const category = categorySelect.value;
    
    // Clear existing options
    typeSelect.innerHTML = '<option value="">Pilih Jenis</option>';
    
    if (category && expenseTypes[category]) {
        expenseTypes[category].forEach(type => {
            const option = document.createElement('option');
            option.value = type;
            option.textContent = type;
            typeSelect.appendChild(option);
        });
    }
}

// Format input amount dengan separator ribuan
document.getElementById('amount').addEventListener('input', function() {
    let value = this.value.replace(/[^0-9]/g, '');
    if (value) {
        this.value = parseInt(value);
    }
});

// Set old value for expense_type if exists
document.addEventListener('DOMContentLoaded', function() {
    const oldCategory = '{{ old("category") }}';
    const oldExpenseType = '{{ old("expense_type") }}';
    
    if (oldCategory) {
        updateExpenseTypes();
        if (oldExpenseType) {
            document.getElementById('expense_type').value = oldExpenseType;
        }
    }
});
</script>
@endsection