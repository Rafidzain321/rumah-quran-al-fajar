{{-- resources/views/admin/students/history.blade.php --}}
@extends('layouts.app')

@section('page-title', 'History Siswa')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>History - {{ $student->name }}</h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.students') }}">Data Siswa</a></li>
                    <li class="breadcrumb-item active">History {{ $student->name }}</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('admin.students') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <!-- Student Info Card -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                            style="width: 80px; height: 80px;">
                            <i class="fas fa-user-graduate fa-3x text-white"></i>
                        </div>
                        <h5>{{ $student->name }}</h5>
                        <span class="badge bg-{{ $student->status_badge_color }} fs-6">{{ $student->status_text }}</span>
                    </div>
                </div>
                <div class="col-md-9">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Level Saat Ini:</strong><br>
                            <span class="badge bg-{{ $student->level_badge_color }} mb-2">{{ $student->level }}</span>

                            @php
                                $completedLevels = $student->completed_levels;

                                if (is_string($completedLevels)) {
                                    $completedLevels = json_decode($completedLevels, true) ?: [];
                                }

                                if (!is_array($completedLevels)) {
                                    $completedLevels = [];
                                }
                            @endphp

                            @if(!empty($completedLevels))
                                <br><strong>Level Selesai:</strong><br>
                                @foreach($completedLevels as $level)
                                    <span class="badge bg-success me-1">{{ $level }}</span>
                                @endforeach
                            @endif
                        </div>
                        <div class="col-md-4">
                            <strong>Tanggal Masuk:</strong><br>
                            <span class="text-muted">{{ $student->entry_date->format('d F Y') }}</span><br>

                            @if($student->last_level_change)
                                <strong>Update Level Terakhir:</strong><br>
                                <span class="text-info">{{ $student->last_level_change->format('d F Y') }}</span>
                            @endif
                        </div>
                        <div class="col-md-4">
                            @if($student->isActive())
                                <strong>Progress Saat Ini:</strong><br>
                                <div class="progress mb-2" style="height: 10px;">
                                    <div class="progress-bar bg-success" style="width: {{ $student->progress_percentage }}%">
                                    </div>
                                </div>
                                <small class="text-success">{{ number_format($student->progress_percentage, 1) }}%</small><br>
                                <small class="text-muted">{{ $student->progress_description }}</small>
                            @else
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> Telah menyelesaikan semua level
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline History -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-history me-2"></i>Timeline Pembelajaran
                <span class="badge bg-secondary ms-2">{{ $histories->total() }} Aktivitas</span>
            </h5>
        </div>
        <div class="card-body">
            @if($histories->count() > 0)
                @foreach($histories as $history)
                    <div class="card border-0 shadow-lg mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="{{ $history->type_icon }} text-{{ $history->type_badge_color }}"></i>
                                    <h6 class="mb-0">{{ $history->title }}</h6>
                                    <span class="badge bg-soft-{{ $history->type_badge_color }}">
                                        {{ $history->formatted_type }}
                                    </span>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-calendar-alt"></i> {{ $history->recorded_date->format('d F Y') }}
                                </small>
                            </div>

                            @if($history->description)
                                <p class="text-muted mb-2">{{ $history->description }}</p>
                            @endif

                            @if($history->from_level && $history->to_level)
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge bg-secondary me-2">{{ $history->from_level }}</span>
                                    <i class="fas fa-arrow-right text-muted me-2"></i>
                                    <span class="badge bg-primary-subtle">{{ $history->to_level }}</span>
                                </div>
                            @endif

                            @if($history->progress_data)
                                <div class="mt-3">
                                    <details>
                                        <summary class="text-primary" style="cursor: pointer;">
                                            <small><i class="fas fa-info-circle"></i> Detail Progress</small>
                                        </summary>
                                        <div class="mt-2 p-2 bg-light-subtle rounded">
                                            @foreach($history->progress_data as $key => $value)
                                                @if($key !== 'update_date')
                                                    <small class="d-block">
                                                        <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $value }}
                                                    </small>
                                                @endif
                                            @endforeach
                                        </div>
                                    </details>
                                </div>
                            @endif

                            @if($history->recordedBy)
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="fas fa-user"></i> Diupdate oleh: {{ $history->recordedBy->name }}
                                    </small>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                <!-- Pagination -->
                <div class="d-flex justify-content-center mt-4">
                    {{ $histories->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-history fa-4x text-muted mb-3"></i>
                    <h5>Belum Ada History</h5>
                    <p class="text-muted">History pembelajaran siswa akan ditampilkan di sini</p>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }

        .timeline-marker {
            position: absolute;
            left: -22px;
            top: 10px;
        }

        .timeline-marker-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            border: 3px solid #fff;
            color: #333;
            background-color: #f0f0f0;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        }

        .shadow-lg {
            box-shadow: 0 0.7rem 1.5rem rgba(0, 0, 0, 0.15) !important;
        }

        .bg-soft-info {
            background-color: #d0ebff;
            color: #084298;
        }

        .bg-soft-success {
            background-color: #d3f9d8;
            color: #2b8a3e;
        }

        .bg-soft-warning {
            background-color: #fff3bf;
            color: #997404;
        }

        .bg-soft-secondary {
            background-color: #e2e3e5;
            color: #41464b;
        }

        .bg-soft-primary {
            background-color: #cfe2ff;
            color: #084298;
        }

        .bg-light-subtle {
            background-color: #f8f9fa;
        }

        details summary::-webkit-details-marker {
            display: none;
        }

        details summary {
            list-style: none;
        }

        details summary::before {
            content: '▶ ';
            transition: transform 0.2s;
        }

        details[open] summary::before {
            transform: rotate(90deg);
        }
    </style>
@endsection