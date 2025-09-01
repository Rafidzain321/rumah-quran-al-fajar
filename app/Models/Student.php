<?php
// app/Models/Student.php - COMPLETE FIXED VERSION

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'level',
        'birth_date',
        'entry_date',
        'enrollment_date',
        'parent_name',
        'parent_phone',
        'user_id',
        'iqro_page',
        'juz_progress',
        'ayat_progress',
        'surat_progress',
        'notes',
        'last_progress_update',
        'last_level_change',
        'current_status',
        'completed_levels'
    ];

    protected $casts = [
        'birth_date' => 'date',
        'entry_date' => 'date',
        'enrollment_date' => 'date',
        'last_progress_update' => 'date',
        'last_level_change' => 'date',
        'iqro_page' => 'integer',
        'juz_progress' => 'integer',
        'ayat_progress' => 'integer'
    ];

    // STATUS
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_INACTIVE = 'inactive';

    const LEVEL_PROGRESSION = [
        'Iqro level1' => 'Iqro level2',
        'Iqro level2' => 'Kelas Tahsin',
        'Kelas Tahsin' => 'Kelas Tahfidz',
        'Kelas Tahfidz' => null
    ];

    // TAHFIDZ DATA - JUZ, SURAT, DAN AYAT
    const TAHFIDZ_DATA = [
        1 => [
            'name' => 'Juz 1',
            'surat' => [
                'Al-Fatihah' => 7,
                'Al-Baqarah' => 141  // ayat 1-141
            ]
        ],
        2 => [
            'name' => 'Juz 2',
            'surat' => [
                'Al-Baqarah' => 111  // ayat 142-252
            ]
        ],
        3 => [
            'name' => 'Juz 3',
            'surat' => [
                'Al-Baqarah' => 34,  // ayat 253-286
                'Ali-Imran' => 92    // ayat 1-92
            ]
        ],
        4 => [
            'name' => 'Juz 4',
            'surat' => [
                'Ali-Imran' => 108,  // ayat 93-200
                'An-Nisa' => 23      // ayat 1-23
            ]
        ],
        5 => [
            'name' => 'Juz 5',
            'surat' => [
                'An-Nisa' => 124     // ayat 24-147
            ]
        ],
        6 => [
            'name' => 'Juz 6',
            'surat' => [
                'An-Nisa' => 29,     // ayat 148-176
                'Al-Maidah' => 81    // ayat 1-81
            ]
        ],
        7 => [
            'name' => 'Juz 7',
            'surat' => [
                'Al-Maidah' => 39,   // ayat 82-120
                'Al-An\'am' => 110   // ayat 1-110
            ]
        ],
        8 => [
            'name' => 'Juz 8',
            'surat' => [
                'Al-An\'am' => 55,   // ayat 111-165
                'Al-A\'raf' => 87    // ayat 1-87
            ]
        ],
        9 => [
            'name' => 'Juz 9',
            'surat' => [
                'Al-A\'raf' => 119,  // ayat 88-206
                'Al-Anfal' => 40     // ayat 1-40
            ]
        ],
        10 => [
            'name' => 'Juz 10',
            'surat' => [
                'Al-Anfal' => 35,    // ayat 41-75
                'At-Taubah' => 92    // ayat 1-92
            ]
        ],
        11 => [
            'name' => 'Juz 11',
            'surat' => [
                'At-Taubah' => 37,   // ayat 93-129
                'Yunus' => 109,
                'Hud' => 5           // ayat 1-5
            ]
        ],
        12 => [
            'name' => 'Juz 12',
            'surat' => [
                'Hud' => 118,        // ayat 6-123
                'Yusuf' => 52        // ayat 1-52
            ]
        ],
        13 => [
            'name' => 'Juz 13',
            'surat' => [
                'Yusuf' => 59,       // ayat 53-111
                'Ar-Ra\'d' => 43,
                'Ibrahim' => 52
            ]
        ],
        14 => [
            'name' => 'Juz 14',
            'surat' => [
                'Al-Hijr' => 99,
                'An-Nahl' => 128
            ]
        ],
        15 => [
            'name' => 'Juz 15',
            'surat' => [
                'Al-Isra' => 111,
                'Al-Kahf' => 74      // ayat 1-74
            ]
        ],
        16 => [
            'name' => 'Juz 16',
            'surat' => [
                'Al-Kahf' => 36,     // ayat 75-110
                'Maryam' => 98,
                'Ta-Ha' => 135
            ]
        ],
        17 => [
            'name' => 'Juz 17',
            'surat' => [
                'Al-Anbiya' => 112,
                'Al-Hajj' => 78
            ]
        ],
        18 => [
            'name' => 'Juz 18',
            'surat' => [
                'Al-Mu\'minun' => 118,
                'An-Nur' => 20       // ayat 1-20
            ]
        ],
        19 => [
            'name' => 'Juz 19',
            'surat' => [
                'An-Nur' => 44,      // ayat 21-64
                'Al-Furqan' => 77,
                'Ash-Shu\'ara' => 110 // ayat 1-110
            ]
        ],
        20 => [
            'name' => 'Juz 20',
            'surat' => [
                'Ash-Shu\'ara' => 117, // ayat 111-227
                'An-Naml' => 93,
                'Al-Qasas' => 50       // ayat 1-50
            ]
        ],
        21 => [
            'name' => 'Juz 21',
            'surat' => [
                'Al-Qasas' => 38,      // ayat 51-88
                'Al-Ankabut' => 69,
                'Ar-Rum' => 60,
                'Luqman' => 34,
                'As-Sajdah' => 30
            ]
        ],
        22 => [
            'name' => 'Juz 22',
            'surat' => [
                'Al-Ahzab' => 73,
                'Saba' => 54,
                'Fatir' => 45,
                'Ya-Sin' => 27       // ayat 1-27
            ]
        ],
        23 => [
            'name' => 'Juz 23',
            'surat' => [
                'Ya-Sin' => 56,      // ayat 28-83
                'As-Saffat' => 182,
                'Sad' => 88,
                'Az-Zumar' => 31     // ayat 1-31
            ]
        ],
        24 => [
            'name' => 'Juz 24',
            'surat' => [
                'Az-Zumar' => 44,    // ayat 32-75
                'Ghafir' => 85,
                'Fussilat' => 46     // ayat 1-46
            ]
        ],
        25 => [
            'name' => 'Juz 25',
            'surat' => [
                'Fussilat' => 8,     // ayat 47-54
                'Ash-Shura' => 53,
                'Az-Zukhruf' => 89,
                'Ad-Dukhan' => 59,
                'Al-Jathiyah' => 37
            ]
        ],
        26 => [
            'name' => 'Juz 26',
            'surat' => [
                'Al-Ahqaf' => 35,
                'Muhammad' => 38,
                'Al-Fath' => 29,
                'Al-Hujurat' => 18,
                'Qaf' => 45,
                'Adh-Dhariyat' => 30 // ayat 1-30
            ]
        ],
        27 => [
            'name' => 'Juz 27',
            'surat' => [
                'Adh-Dhariyat' => 30, // ayat 31-60
                'At-Tur' => 49,
                'An-Najm' => 62,
                'Al-Qamar' => 55,
                'Ar-Rahman' => 78,
                'Al-Waqi\'ah' => 96,
                'Al-Hadid' => 29
            ]
        ],
        28 => [
            'name' => 'Juz 28',
            'surat' => [
                'Al-Mujadilah' => 22,
                'Al-Hashr' => 24,
                'Al-Mumtahanah' => 13,
                'As-Saff' => 14,
                'Al-Jumu\'ah' => 11,
                'Al-Munafiqun' => 11,
                'At-Taghabun' => 18,
                'At-Talaq' => 12,
                'At-Tahrim' => 12,
                'Al-Mulk' => 30,
                'Al-Qalam' => 52,
                'Al-Haqqah' => 52,
                'Al-Ma\'arij' => 44,
                'Nuh' => 28,
                'Al-Jinn' => 28,
                'Al-Muzzammil' => 20,
                'Al-Muddaththir' => 56,
                'Al-Qiyamah' => 40,
                'Al-Insan' => 31,
                'Al-Mursalat' => 50
            ]
        ],
        29 => [
            'name' => 'Juz 29',
            'surat' => [
                'An-Naba' => 40,
                'An-Nazi\'at' => 46,
                'Abasa' => 42,
                'At-Takwir' => 29,
                'Al-Infitar' => 19,
                'Al-Mutaffifin' => 36,
                'Al-Inshiqaq' => 25,
                'Al-Buruj' => 22,
                'At-Tariq' => 17,
                'Al-A\'la' => 19,
                'Al-Ghashiyah' => 26,
                'Al-Fajr' => 30,
                'Al-Balad' => 20,
                'Ash-Shams' => 15,
                'Al-Layl' => 21,
                'Ad-Duha' => 11,
                'Ash-Sharh' => 8,
                'At-Tin' => 8,
                'Al-Alaq' => 19,
                'Al-Qadr' => 5,
                'Al-Bayyinah' => 8,
                'Az-Zalzalah' => 8,
                'Al-Adiyat' => 11,
                'Al-Qari\'ah' => 11,
                'At-Takathur' => 8,
                'Al-Asr' => 3,
                'Al-Humazah' => 9,
                'Al-Fil' => 5,
                'Quraysh' => 4,
                'Al-Ma\'un' => 7,
                'Al-Kawthar' => 3,
                'Al-Kafirun' => 6,
                'An-Nasr' => 3,
                'Al-Masad' => 5,
                'Al-Ikhlas' => 4,
                'Al-Falaq' => 5,
                'An-Nas' => 6
            ]
        ],
        30 => [
            'name' => 'Juz 30 (Juz Amma)',
            'surat' => [
                'An-Naba' => 40,
                'An-Nazi\'at' => 46,
                'Abasa' => 42,
                'At-Takwir' => 29,
                'Al-Infitar' => 19,
                'Al-Mutaffifin' => 36,
                'Al-Inshiqaq' => 25,
                'Al-Buruj' => 22,
                'At-Tariq' => 17,
                'Al-A\'la' => 19,
                'Al-Ghashiyah' => 26,
                'Al-Fajr' => 30,
                'Al-Balad' => 20,
                'Ash-Shams' => 15,
                'Al-Layl' => 21,
                'Ad-Duha' => 11,
                'Ash-Sharh' => 8,
                'At-Tin' => 8,
                'Al-Alaq' => 19,
                'Al-Qadr' => 5,
                'Al-Bayyinah' => 8,
                'Az-Zalzalah' => 8,
                'Al-Adiyat' => 11,
                'Al-Qari\'ah' => 11,
                'At-Takathur' => 8,
                'Al-Asr' => 3,
                'Al-Humazah' => 9,
                'Al-Fil' => 5,
                'Quraysh' => 4,
                'Al-Ma\'un' => 7,
                'Al-Kawthar' => 3,
                'Al-Kafirun' => 6,
                'An-Nasr' => 3,
                'Al-Masad' => 5,
                'Al-Ikhlas' => 4,
                'Al-Falaq' => 5,
                'An-Nas' => 6
            ]
        ]
    ];

    // =================== RELATIONSHIPS ===================
    public function parent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sppPayments()
    {
        return $this->hasMany(SppPayment::class);
    }

    public function activeSppPayments()
    {
        return $this->hasMany(SppPayment::class)->where('is_active', true);
    }

    public function paidSppPayments()
    {
        return $this->hasMany(SppPayment::class)
            ->where('payment_status', 'paid')
            ->where('is_active', true);
    }

    public function histories()
    {
        return $this->hasMany(StudentHistory::class)->orderBy('recorded_date', 'desc');
    }

    // =================== PROGRESS CALCULATION - FIXED ===================

    public function getProgressPercentageAttribute()
    {
        \Log::debug('=== CALCULATING PROGRESS PERCENTAGE ===', [
            'student_id' => $this->id,
            'level' => $this->level,
            'iqro_page' => $this->iqro_page,
            'juz_progress' => $this->juz_progress,
            'surat_progress' => $this->surat_progress,
            'ayat_progress' => $this->ayat_progress
        ]);

        $percentage = match ($this->level) {
            'Iqro level1' => $this->iqro_page ? min(($this->iqro_page / 60) * 100, 100) : 0,
            'Iqro level2' => $this->iqro_page ? min((($this->iqro_page - 60) / 95) * 100, 100) : 0,
            // UBAH INI: Gunakan calculation yang sama dengan Tahsin
            'Kelas Tahfidz' => $this->calculateTahfidzLikeTahsin(),
            'Kelas Tahsin' => $this->surat_progress ? $this->calculateTahsinProgress() : 0,
            default => 0
        };

        $finalPercentage = max($percentage, 0);

        if ($finalPercentage > 0 && $finalPercentage < 0.1) {
            $finalPercentage = 0.1;
        }

        $rounded = round($finalPercentage, 1);

        \Log::debug('Progress percentage calculated', [
            'level' => $this->level,
            'raw_percentage' => $percentage,
            'final_percentage' => $finalPercentage,
            'rounded' => $rounded
        ]);

        return $rounded;
    }

    private function calculateTahfidzLikeTahsin()
    {
        if (!$this->juz_progress) {
            return 0;
        }

        // CALCULATION SUPER SIMPLE: (Juz / 30) * 100
        $percentage = ($this->juz_progress / 30) * 100;

        return min(round($percentage, 1), 100);
    }
    private function calculateTahsinProgress()
    {
        if (!$this->surat_progress) {
            return 0;
        }

        $suratList = [
            'Al-Fatihah',
            'Al-Baqarah',
            'Ali-Imran',
            'An-Nisa',
            'Al-Maidah',
            'Al-An\'am',
            'Al-A\'raf',
            'Al-Anfal',
            'At-Taubah',
            'Yunus',
            'Hud',
            'Yusuf',
            'Ar-Ra\'d',
            'Ibrahim',
            'Al-Hijr',
            'An-Nahl',
            'Al-Isra',
            'Al-Kahf',
            'Maryam',
            'Ta-Ha',
            'Al-Anbiya',
            'Al-Hajj',
            'Al-Mu\'minun',
            'An-Nur',
            'Al-Furqan',
            'Ash-Shu\'ara',
            'An-Naml',
            'Al-Qasas',
            'Al-Ankabut',
            'Ar-Rum',
            'Luqman',
            'As-Sajdah',
            'Al-Ahzab',
            'Saba',
            'Fatir',
            'Ya-Sin',
            'As-Saffat',
            'Sad',
            'Az-Zumar',
            'Ghafir',
            'Fussilat',
            'Ash-Shura',
            'Az-Zukhruf',
            'Ad-Dukhan',
            'Al-Jathiyah',
            'Al-Ahqaf',
            'Muhammad',
            'Al-Fath',
            'Al-Hujurat',
            'Qaf',
            'Adh-Dhariyat',
            'At-Tur',
            'An-Najm',
            'Al-Qamar',
            'Ar-Rahman',
            'Al-Waqi\'ah',
            'Al-Hadid',
            'Al-Mujadilah',
            'Al-Hashr',
            'Al-Mumtahanah',
            'As-Saff',
            'Al-Jumu\'ah',
            'Al-Munafiqun',
            'At-Taghabun',
            'At-Talaq',
            'At-Tahrim',
            'Al-Mulk',
            'Al-Qalam',
            'Al-Haqqah',
            'Al-Ma\'arij',
            'Nuh',
            'Al-Jinn',
            'Al-Muzzammil',
            'Al-Muddaththir',
            'Al-Qiyamah',
            'Al-Insan',
            'Al-Mursalat',
            'An-Naba',
            'An-Nazi\'at',
            'Abasa',
            'At-Takwir',
            'Al-Infitar',
            'Al-Mutaffifin',
            'Al-Inshiqaq',
            'Al-Buruj',
            'At-Tariq',
            'Al-A\'la',
            'Al-Ghashiyah',
            'Al-Fajr',
            'Al-Balad',
            'Ash-Shams',
            'Al-Layl',
            'Ad-Duha',
            'Ash-Sharh',
            'At-Tin',
            'Al-Alaq',
            'Al-Qadr',
            'Al-Bayyinah',
            'Az-Zalzalah',
            'Al-Adiyat',
            'Al-Qari\'ah',
            'At-Takathur',
            'Al-Asr',
            'Al-Humazah',
            'Al-Fil',
            'Quraysh',
            'Al-Ma\'un',
            'Al-Kawthar',
            'Al-Kafirun',
            'An-Nasr',
            'Al-Masad',
            'Al-Ikhlas',
            'Al-Falaq',
            'An-Nas'
        ];

        $suratPosition = array_search($this->surat_progress, $suratList, true);
        if ($suratPosition === false) {
            return 0;
        }

        $progress = (($suratPosition + 1) / count($suratList)) * 100;

        return round(min($progress, 100), 1);
    }

    public function getProgressDescriptionAttribute()
    {
        return match ($this->level) {
            'Iqro level1', 'Iqro level2' => $this->iqro_page ? "Halaman {$this->iqro_page}" : "Belum dimulai",
            'Kelas Tahfidz' => $this->getTahfidzDescription(),
            'Kelas Tahsin' => $this->getTahsinDescription(),
            default => 'Belum ada progress'
        };
    }

    private function getTahfidzDescription()
    {
        if (!$this->juz_progress) {
            return "Belum dimulai";
        }

        $description = "Juz {$this->juz_progress}";
        if ($this->surat_progress) {
            $description .= " - {$this->surat_progress}";
            if ($this->ayat_progress) {
                $description .= " ayat {$this->ayat_progress}";
            }
        }
        return $description;
    }

    private function getTahsinDescription()
    {
        if (!$this->surat_progress) {
            return "Belum dimulai";
        }
        $description = "Surat {$this->surat_progress}";
        if ($this->ayat_progress) {
            $description .= ", Ayat {$this->ayat_progress}";
        }
        return $description;
    }

    // =================== STATIC METHODS FOR DROPDOWNS ===================

    public static function getJuzList()
    {
        $juzList = [];
        for ($i = 1; $i <= 30; $i++) {
            $juzList[$i] = "Juz {$i}" . ($i == 30 ? ' (Juz Amma)' : '');
        }
        return $juzList;
    }

    public static function getSuratByJuz($juz)
    {
        if (!isset(self::TAHFIDZ_DATA[$juz])) {
            return [];
        }

        return array_keys(self::TAHFIDZ_DATA[$juz]['surat']);
    }

    public static function getAyatBySurat($juz, $surat)
    {
        if (!isset(self::TAHFIDZ_DATA[$juz]['surat'][$surat])) {
            return [];
        }

        $maxAyat = self::TAHFIDZ_DATA[$juz]['surat'][$surat];
        $ayatList = [];

        for ($i = 1; $i <= $maxAyat; $i++) {
            $ayatList[$i] = "Ayat {$i}";
        }

        return $ayatList;
    }

    public static function getTahfidzDataJson()
    {
        return json_encode(self::TAHFIDZ_DATA);
    }

    // =================== STATUS AND UTILITY METHODS ===================

    public function getStatusBadgeColorAttribute()
    {
        return match ($this->current_status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_COMPLETED => 'primary',
            self::STATUS_INACTIVE => 'secondary',
            default => 'light'
        };
    }

    public function getStatusTextAttribute()
    {
        return match ($this->current_status) {
            self::STATUS_ACTIVE => 'Sedang Belajar',
            self::STATUS_COMPLETED => 'Lulus',
            self::STATUS_INACTIVE => 'Tidak Aktif',
            default => 'Unknown'
        };
    }

    public function getLevelBadgeColorAttribute()
    {
        return match ($this->level) {
            'Iqro level1' => 'success',
            'Iqro level2' => 'info',
            'Kelas Tahsin' => 'warning',
            'Kelas Tahfidz' => 'primary',
            default => 'secondary'
        };
    }

    public function getCompletedLevelsAttribute($value)
    {
        if (is_array($value))
            return $value;

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    public function setCompletedLevelsAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['completed_levels'] = json_encode($value);
        } elseif (is_string($value)) {
            $this->attributes['completed_levels'] = $value;
        } else {
            $this->attributes['completed_levels'] = json_encode([]);
        }
    }

    public function isActive()
    {
        return $this->current_status === self::STATUS_ACTIVE;
    }

    public function isCompleted()
    {
        return $this->current_status === self::STATUS_COMPLETED;
    }

    public function getCurrentIqroNumber()
    {
        $page = $this->iqro_page ?? 1;

        return match (true) {
            $page <= 17 => 1,
            $page <= 37 => 2,
            $page <= 60 => 3,
            $page <= 88 => 4,
            $page <= 120 => 5,
            default => 6,
        };
    }

    // =================== PROGRESS UPDATE WITH HISTORY ===================

    public function updateProgressWithHistory($progressData)
    {
        \Log::info('=== UPDATE PROGRESS WITH HISTORY START ===', [
            'student_id' => $this->id,
            'student_name' => $this->name,
            'old_level' => $this->level,
            'progress_data' => $progressData,
            'old_progress' => [
                'iqro_page' => $this->iqro_page,
                'juz_progress' => $this->juz_progress,
                'ayat_progress' => $this->ayat_progress,
                'surat_progress' => $this->surat_progress
            ]
        ]);

        $updateData = array_merge($progressData, [
            'last_progress_update' => now()
        ]);

        $this->update($updateData);

        $this->refresh();

        \Log::info('Progress updated, new values:', [
            'new_progress' => [
                'iqro_page' => $this->iqro_page,
                'juz_progress' => $this->juz_progress,
                'ayat_progress' => $this->ayat_progress,
                'surat_progress' => $this->surat_progress
            ],
            'new_progress_percentage' => $this->progress_percentage,
            'new_progress_description' => $this->progress_description
        ]);

        StudentHistory::recordProgressUpdate($this, $progressData);

        $result = $this->checkLevelCompletion();

        \Log::info('Level completion check result', [
            'result' => $result,
            'current_level' => $this->level,
            'current_status' => $this->current_status
        ]);

        return $result;
    }

    public function refreshProgressCalculation()
    {
        // Clear any cached attributes
        unset($this->attributes['progress_percentage']);
        unset($this->attributes['progress_description']);

        // Force recalculation
        $newPercentage = $this->getProgressPercentageAttribute();
        $newDescription = $this->getProgressDescriptionAttribute();

        \Log::info('Force refresh progress calculation', [
            'student_id' => $this->id,
            'level' => $this->level,
            'new_percentage' => $newPercentage,
            'new_description' => $newDescription
        ]);

        return [
            'progress_percentage' => $newPercentage,
            'progress_description' => $newDescription
        ];
    }
    public function update(array $attributes = [], array $options = [])
    {
        $result = parent::update($attributes, $options);

        // If progress-related fields updated, clear cache
        $progressFields = ['iqro_page', 'juz_progress', 'surat_progress', 'ayat_progress'];
        if (array_intersect_key($attributes, array_flip($progressFields))) {
            $this->refreshProgressCalculation();
        }

        return $result;
    }
    private function checkLevelCompletion()
    {
        $isLevelComplete = match ($this->level) {
            'Iqro level1' => $this->iqro_page >= 60,
            'Iqro level2' => $this->iqro_page >= 155,
            'Kelas Tahfidz' => $this->isKhtamQuran(),
            'Kelas Tahsin' => $this->surat_progress === 'An-Nas',
            default => false
        };

        \Log::info('Level completion check', [
            'level' => $this->level,
            'is_complete' => $isLevelComplete,
            'current_progress' => [
                'iqro_page' => $this->iqro_page,
                'juz_progress' => $this->juz_progress,
                'surat_progress' => $this->surat_progress,
                'ayat_progress' => $this->ayat_progress
            ]
        ]);

        if ($isLevelComplete) {
            return $this->handleLevelUp();
        }

        return 'progress_updated';
    }

    private function isKhtamQuran()
    {
        return $this->juz_progress >= 30 &&
            $this->surat_progress === 'An-Nas' &&
            $this->ayat_progress >= 6;
    }

    private function handleLevelUp(Student $student)
    {
        $oldLevel = $student->level;
        $nextLevel = self::LEVEL_PROGRESSION[$oldLevel] ?? null;

        Log::info('Handling level up', [
            'old_level' => $oldLevel,
            'next_level' => $nextLevel
        ]);

        $completedLevels = $student->completed_levels;
        $completedLevels[] = $oldLevel;

        StudentHistory::recordClassCompletion($student, $oldLevel);

        if ($nextLevel) {
            $this->moveToNextLevel($student, $nextLevel, $completedLevels);
            StudentHistory::recordLevelUp($student, $oldLevel, $nextLevel);
            return 'level_up';
        } else {
            if ($oldLevel === 'Kelas Tahfidz') {
                $student->update([
                    'current_status' => Student::STATUS_COMPLETED,
                    'completed_levels' => $completedLevels,
                    'last_level_change' => now(),
                ]);

                StudentHistory::create([
                    'student_id' => $student->id,
                    'type' => 'graduation',
                    'title' => 'Lulus - Khatam Al-Quran',
                    'description' => "Telah menyelesaikan hafalan 30 Juz Al-Quran",
                    'recorded_date' => now()->toDateString(),
                    'recorded_by' => auth()->id(),
                ]);

                Log::info('Student graduated - Khatam Al-Quran');
                return 'completed_all';
            }

            // For other levels, mark as completed
            $student->update([
                'current_status' => Student::STATUS_COMPLETED,
                'completed_levels' => $completedLevels,
                'last_level_change' => now(),
            ]);

            return 'completed_all';
        }
    }

    // =================== SPP RELATED METHODS ===================

    public function shouldGenerateNextSpp()
    {
        if (!$this->isActive()) {
            \Log::info('Student not active, no SPP needed', [
                'student_id' => $this->id,
                'status' => $this->current_status
            ]);
            return false;
        }

        $nextMonth = now()->addMonth();
        $nextMonthYear = $nextMonth->format('F Y');

        $exists = $this->sppPayments()
            ->where('month_year', $nextMonthYear)
            ->where('is_active', true)
            ->exists();

        \Log::info('SPP generation check', [
            'student_id' => $this->id,
            'next_month_year' => $nextMonthYear,
            'spp_exists' => $exists,
            'should_generate' => !$exists
        ]);

        return !$exists;
    }

    public function getNextSppDueDate()
    {
        if (!$this->isActive())
            return null;

        $enrollmentDate = $this->enrollment_date ?? $this->entry_date;
        $nextMonth = now()->addMonth();

        $targetDay = min($enrollmentDate->day, $nextMonth->daysInMonth);

        return $nextMonth->setDay($targetDay);
    }

    // =================== SCOPES ===================

    public function scopeActive($query)
    {
        return $query->where('current_status', self::STATUS_ACTIVE);
    }

    public function scopeCompleted($query)
    {
        return $query->where('current_status', self::STATUS_COMPLETED);
    }

    public function scopeByLevel($query, $level)
    {
        return $query->where('level', $level);
    }
}