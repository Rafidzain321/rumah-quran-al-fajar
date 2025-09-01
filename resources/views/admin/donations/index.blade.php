{{-- resources/views/admin/donations/index.blade.php - PERBAIKAN --}}
@extends('layouts.app')

@section('page-title')

@section('content')
    <main class="col-12 px-3">
        <div
            class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Data Donasi</h1>
            <a href="{{ route('admin.donations.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Donasi
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($donations->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-hand-holding-heart fa-4x text-muted mb-3"></i>
                <h4>Belum ada data donasi</h4>
                <p class="text-muted">Mulai tambahkan data donasi pertama</p>
                <a href="{{ route('admin.donations.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Donasi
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
                                    <th>Nama Donatur</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal Donasi</th>
                                    <th>Alamat</th>
                                    <th>Telepon</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($donations as $index => $donation)
                                    <tr>
                                        <td>{{ $donations->firstItem() + $index }}</td>
                                        <td>
                                            <strong>{{ $donation->donor_name }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                Rp {{ number_format($donation->amount, 0, ',', '.') }}
                                            </span>
                                        </td>
                                        <td>{{ $donation->donation_date->format('d/m/Y') }}</td>
                                        <td>
                                            <small class="text-muted">
                                                {{ Str::limit($donation->address, 50) }}
                                            </small>
                                        </td>
                                        <td>{{ $donation->phone }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('admin.donations.edit', $donation) }}"
                                                    class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" action="{{ route('admin.donations.destroy', $donation) }}"
                                                    class="d-inline" onsubmit="return confirm('Yakin ingin menghapus donasi ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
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

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center">
                        {{ $donations->links() }}
                    </div>
                </div>
            </div>
        @endif
@endsection