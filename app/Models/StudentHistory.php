<?php
// app/Models/StudentHistory.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class StudentHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'type',
        'title',
        'description',
        'from_level',
        'to_level',
        'progress_data',
        'recorded_date',
        'recorded_by'
    ];

    protected $casts = [
        'recorded_date' => 'date',
        'progress_data' => 'array'
    ];

    // Constants for history types
    const TYPE_LEVEL_UP = 'level_up';
    const TYPE_PROGRESS_UPDATE = 'progress_update';
    const TYPE_CLASS_COMPLETION = 'class_completion';
    const TYPE_ENROLLMENT = 'enrollment';

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    // Get formatted type
    public function getFormattedTypeAttribute()
    {
        return match ($this->type) {
            self::TYPE_LEVEL_UP => 'Naik Level',
            self::TYPE_PROGRESS_UPDATE => 'Update Progress',
            self::TYPE_CLASS_COMPLETION => 'Selesai Kelas',
            self::TYPE_ENROLLMENT => 'Pendaftaran',
            default => 'Unknown'
        };
    }

    // Get icon for type
    public function getTypeIconAttribute()
    {
        return match ($this->type) {
            self::TYPE_LEVEL_UP => 'fas fa-arrow-up text-success',
            self::TYPE_PROGRESS_UPDATE => 'fas fa-edit text-info',
            self::TYPE_CLASS_COMPLETION => 'fas fa-check-circle text-success',
            self::TYPE_ENROLLMENT => 'fas fa-user-plus text-primary',
            default => 'fas fa-circle text-muted'
        };
    }

    // Get badge color for type
    public function getTypeBadgeColorAttribute()
    {
        return match ($this->type) {
            self::TYPE_LEVEL_UP => 'success',
            self::TYPE_PROGRESS_UPDATE => 'info',
            self::TYPE_CLASS_COMPLETION => 'primary',
            self::TYPE_ENROLLMENT => 'secondary',
            default => 'light'
        };
    }

    // Scope filters
    public function scopeForStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('recorded_date', '>=', Carbon::now()->subDays($days));
    }

    public function scopeOrderByRecent($query)
    {
        return $query->orderBy('recorded_date', 'desc')->orderBy('created_at', 'desc');
    }

    // Static methods to create history entries
    public static function recordEnrollment(Student $student, User $recordedBy = null)
    {
        return self::create([
            'student_id' => $student->id,
            'type' => self::TYPE_ENROLLMENT,
            'title' => 'Pendaftaran Siswa Baru',
            'description' => "Mendaftar sebagai siswa dengan level {$student->level}",
            'to_level' => $student->level,
            'progress_data' => [
                'level' => $student->level,
                'enrollment_date' => $student->entry_date->format('Y-m-d')
            ],
            'recorded_date' => $student->entry_date,
            'recorded_by' => $recordedBy?->id ?? auth()->id()
        ]);
    }

    public static function recordLevelUp(Student $student, $fromLevel, $toLevel, User $recordedBy = null)
    {
        return self::create([
            'student_id' => $student->id,
            'type' => self::TYPE_LEVEL_UP,
            'title' => "Naik dari {$fromLevel} ke {$toLevel}",
            'description' => "Siswa berhasil menyelesaikan {$fromLevel} dan naik ke {$toLevel}",
            'from_level' => $fromLevel,
            'to_level' => $toLevel,
            'progress_data' => [
                'previous_level' => $fromLevel,
                'new_level' => $toLevel,
                'date' => now()->format('Y-m-d')
            ],
            'recorded_date' => now(),
            'recorded_by' => $recordedBy?->id ?? auth()->id()
        ]);
    }

    public static function recordProgressUpdate(Student $student, $progressData, User $recordedBy = null)
    {
        $title = "Update Progress";
        $description = "Progress diperbarui";

        // Create specific description based on level and current progress
        if ($student->level === 'Iqro level1' || $student->level === 'Iqro level2') {
            $iqroNumber = $student->getCurrentIqroNumber();
            $title = "Progress Iqro {$iqroNumber}";
            $description = "Mencapai halaman {$student->iqro_page} (Iqro {$iqroNumber})";
        } elseif ($student->level === 'Kelas Tahfidz') {
            $title = "Progress Tahfidz";
            if ($student->juz_progress && $student->surat_progress && $student->ayat_progress) {
                $title = "Progress Tahfidz Juz {$student->juz_progress}";
                $description = "Hafalan {$student->surat_progress} ayat {$student->ayat_progress} (Juz {$student->juz_progress})";
            } elseif ($student->juz_progress) {
                $description = "Progress Juz {$student->juz_progress}";
            }
        } elseif ($student->level === 'Kelas Tahsin') {
            $title = "Progress Tahsin";
            if ($student->surat_progress && $student->ayat_progress) {
                $description = "Belajar {$student->surat_progress} ayat {$student->ayat_progress}";
            } elseif ($student->surat_progress) {
                $description = "Belajar surat {$student->surat_progress}";
            }
        }

        return self::create([
            'student_id' => $student->id,
            'type' => self::TYPE_PROGRESS_UPDATE,
            'title' => $title,
            'description' => $description,
            'progress_data' => array_merge($progressData, [
                'level' => $student->level,
                'progress_percentage' => $student->progress_percentage,
                'progress_description' => $student->progress_description,
                'update_date' => now()->format('Y-m-d H:i:s')
            ]),
            'recorded_date' => now(),
            'recorded_by' => $recordedBy?->id ?? auth()->id()
        ]);
    }

    public static function recordClassCompletion(Student $student, $completedLevel, User $recordedBy = null)
    {
        return self::create([
            'student_id' => $student->id,
            'type' => self::TYPE_CLASS_COMPLETION,
            'title' => "Selesai {$completedLevel}",
            'description' => "Berhasil menyelesaikan seluruh materi {$completedLevel}",
            'from_level' => $completedLevel,
            'progress_data' => [
                'completed_level' => $completedLevel,
                'completion_date' => now()->format('Y-m-d'),
                'final_progress' => $student->progress_percentage
            ],
            'recorded_date' => now(),
            'recorded_by' => $recordedBy?->id ?? auth()->id()
        ]);
    }
}