{{-- resources/views/orangtua/progress.blade.php - UPDATED DENGAN DATA REAL --}}
@extends('layouts.app')

@section('title', 'Progress Anak')
@section('page-title', 'Progress Belajar Anak')

@section('content')
<!-- Welcome Message -->
<div class="alert alert-info border-0 shadow-sm mb-4">
    <div class="d-flex align-items-center">
        <i class="fas fa-chart-line fa-2x text-info me-3"></i>
        <div>
            <h5 class="mb-1">Progress Belajar Anak</h5>
            <p class="mb-0">Pantau perkembangan belajar Al-Quran putra/putri Anda di Rumah Quran Al-Fajar</p>
        </div>
    </div>
</div>

@if($students->count() > 0)
    @foreach($students as $student)
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-0">
                        <i class="fas fa-user-graduate me-2"></i>{{ $student->name }}
                    </h5>
                    <small>Level: {{ $student->level }}</small>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-light text-dark">
                        Progress: {{ number_format($student->progress_percentage, 1) }}%
                    </span>
                </div>
            </div>
        </div>
        
        <div class="card-body">
            <div class="row">
                <!-- Progress Section -->
                <div class="col-lg-8">
                    <h6 class="mb-3">
                        <i class="fas fa-book-open me-2 text-primary"></i>Detail Progress Belajar
                    </h6>
                    
                    <!-- Progress Bar -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Progress Keseluruhan</span>
                            <span class="text-success font-weight-bold">{{ number_format($student->progress_percentage, 1) }}%</span>
                        </div>
                        <div class="progress" style="height: 15px;">
                            <div class="progress-bar bg-gradient bg-success" 
                                 role="progressbar" 
                                 style="width: {{ $student->progress_percentage }}%"
                                 aria-valuenow="{{ $student->progress_percentage }}" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                    </div>

                    <!-- Progress Details berdasarkan Level -->
                    @if(in_array($student->level, ['Iqro level1', 'Iqro level2']))
                        <div class="alert alert-success">
                            <h6><i class="fas fa-book me-2"></i>Progress Iqro</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Iqro Saat Ini:</strong> Iqro {{ $student->getCurrentIqroNumber() }}
                                </div>
                                <div class="col-md-6">
                                    <strong>Halaman Terakhir:</strong> {{ $student->iqro_page ?? 'Belum dimulai' }}
                                </div>
                            </div>
                            @if($student->level === 'Iqro level1')
                                <small class="text-muted d-block mt-2">
                                    <strong>Target Level 1:</strong> Menyelesaikan Iqro 1-3 (Total 60 halaman)
                                </small>
                            @else
                                <small class="text-muted d-block mt-2">
                                    <strong>Target Level 2:</strong> Menyelesaikan Iqro 4-6 (Total 95 halaman)
                                </small>
                            @endif
                        </div>
                        
                    @elseif($student->level === 'Kelas Tahfidz')
                        <div class="alert alert-primary">
                            <h6><i class="fas fa-book-quran me-2"></i>Progress Tahfidz</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Juz:</strong> {{ $student->juz_progress ?? 'Belum dimulai' }}/30
                                </div>
                                <div class="col-md-4">
                                    <strong>Surat:</strong> {{ $student->surat_progress ?? '-' }}
                                </div>
                                <div class="col-md-4">
                                    <strong>Ayat:</strong> {{ $student->ayat_progress ?? '-' }}
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                <strong>Target:</strong> Menghafal Al-Quran 30 Juz dengan lancar dan benar
                            </small>
                        </div>
                        
                    @elseif($student->level === 'Kelas Tahsin')
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-microphone me-2"></i>Progress Tahsin</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Surat:</strong> {{ $student->surat_progress ?? 'Belum dimulai' }}
                                </div>
                                <div class="col-md-6">
                                    <strong>Ayat:</strong> {{ $student->ayat_progress ?? '-' }}
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                <strong>Target:</strong> Memperbaiki bacaan Al-Quran sesuai kaidah tajwid
                            </small>
                        </div>
                    @endif

                    <!-- Catatan Ustadz -->
                    @if($student->notes)
                        <div class="alert alert-info">
                            <h6><i class="fas fa-comment-alt me-2"></i>Catatan Ustadz</h6>
                            <p class="mb-0">{{ $student->notes }}</p>
                            @if($student->last_progress_update)
                                <small class="text-muted">Update terakhir: {{ $student->last_progress_update->format('d F Y') }}</small>
                            @endif
                        </div>
                    @endif
                </div>
                
                <!-- Info Section -->
                <div class="col-lg-4">
                    <h6 class="mb-3">
                        <i class="fas fa-info-circle me-2 text-info"></i>Informasi Siswa
                    </h6>
                    
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>Nama:</strong><br>
                                <span class="text-muted">{{ $student->name }}</span>
                            </div>
                            <div class="mb-3">
                                <strong>Level:</strong><br>
                                <span class="badge bg-{{ $student->level_badge_color }}">{{ $student->level }}</span>
                            </div>
                            <div class="mb-3">
                                <strong>Tanggal Masuk:</strong><br>
                                <span class="text-muted">{{ $student->entry_date->format('d F Y') }}</span>
                            </div>
                            <div class="mb-3">
                                <strong>Lama Belajar:</strong><br>
                                <span class="text-muted">{{ $student->entry_date->diffForHumans(null, true) }}</span>
                            </div>
                            @if($student->last_progress_update)
                                <div>
                                    <strong>Update Terakhir:</strong><br>
                                    <span class="text-success">{{ $student->last_progress_update->format('d F Y') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Achievement Badge -->
                    @if($student->progress_percentage >= 75)
                        <div class="card bg-success text-white mt-3">
                            <div class="card-body text-center">
                                <i class="fas fa-trophy fa-2x mb-2"></i>
                                <h6>Prestasi Luar Biasa!</h6>
                                <small>Progress sudah mencapai {{ number_format($student->progress_percentage, 1) }}%</small>
                            </div>
                        </div>
                    @elseif($student->progress_percentage >= 50)
                        <div class="card bg-primary text-white mt-3">
                            <div class="card-body text-center">
                                <i class="fas fa-star fa-2x mb-2"></i>
                                <h6>Progress Baik!</h6>
                                <small>Terus semangat belajar!</small>
                            </div>
                        </div>
                    @elseif($student->progress_percentage >= 25)
                        <div class="card bg-warning text-white mt-3">
                            <div class="card-body text-center">
                                <i class="fas fa-seedling fa-2x mb-2"></i>
                                <h6>Terus Berlatih!</h6>
                                <small>Progress sudah {{ number_format($student->progress_percentage, 1) }}%</small>
                            </div>
                        </div>
                    @else
                        <div class="card bg-info text-white mt-3">
                            <div class="card-body text-center">
                                <i class="fas fa-rocket fa-2x mb-2"></i>
                                <h6>Semangat Memulai!</h6>
                                <small>Setiap perjalanan dimulai dari langkah pertama</small>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endforeach
    
    <!-- Tips dan Motivasi -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-lightbulb me-2"></i>Tips untuk Orangtua</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Dampingi anak saat belajar di rumah</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Buat jadwal muroja'ah harian</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Berikan apresiasi atas pencapaian anak</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-quote-left me-2"></i>Motivasi</h6>
                </div>
                <div class="card-body">
                    <blockquote class="blockquote mb-0">
                        <p class="mb-2">"Barangsiapa yang membaca satu huruf dari Al-Quran, maka dia akan mendapat satu kebaikan. Dan satu kebaikan itu dibalas dengan sepuluh kali lipatnya."</p>
                        <footer class="blockquote-footer">
                            <small class="text-muted">HR. Tirmidzi</small>
                        </footer>
                    </blockquote>
                </div>
            </div>
        </div>
    </div>
@else
    <!-- Jika tidak ada anak terdaftar -->
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-info-circle fa-3x text-muted mb-3"></i>
            <h5>Belum Ada Anak Terdaftar</h5>
            <p class="text-muted">Silakan hubungi admin untuk mendaftarkan anak Anda sebagai siswa di Rumah Quran Al-Fajar.</p>
            
            <div class="alert alert-warning mt-4">
                <strong>Kontak Admin:</strong><br>
                <i class="fas fa-phone me-1"></i> 081234567890<br>
                <i class="fas fa-envelope me-1"></i> admin@alfajar.com<br>
                <i class="fas fa-map-marker-alt me-1"></i> Jl. Contoh No. 123, Pekanbaru
            </div>
        </div>
    </div>
@endif
@endsection

@section('scripts')
<script>
// Progress Animation
document.addEventListener('DOMContentLoaded', function() {
    const progressBars = document.querySelectorAll('.progress-bar');
    
    progressBars.forEach(bar => {
        const targetWidth = bar.style.width;
        bar.style.width = '0%';
        
        setTimeout(() => {
            bar.style.transition = 'width 2s ease-in-out';
            bar.style.width = targetWidth;
        }, 500);
    });
});

// Refresh data setiap 5 menit
setTimeout(function() {
    location.reload();
}, 300000); // 5 minutes
</script>
@endsection