{{-- resources/views/admin/expenses/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        
        <main class="col-12 px-3">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Data Pengeluaran</h1>
                <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Pengeluaran
                </a>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($expenses->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-money-bill-wave fa-4x text-muted mb-3"></i>
                    <h4>Belum ada data pengeluaran</h4>
                    <p class="text-muted">Mulai tambahkan data pengeluaran pertama Anda</p>
                    <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Pengeluaran
                    </a>
                </div>
            @else
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul</th>
                                        <th>Jumlah</th>
                                        <th>Keterangan</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($expenses as $index => $expense)
                                    <tr>
                                        <td>{{ $expenses->firstItem() + $index }}</td>
                                        <td>{{ $expense->title }}</td>
                                        <td>Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                                        <td>{{ Str::limit($expense->description, 50) }}</td>
                                        <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                                        <td>
                                            <a href="{{ route('admin.expenses.edit', $expense) }}" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                        onclick="return confirm('Yakin ingin menghapus?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        {{ $expenses->links() }}
                    </div>
                </div>
            @endif
        </main>
    </div>
</div>
@endsection