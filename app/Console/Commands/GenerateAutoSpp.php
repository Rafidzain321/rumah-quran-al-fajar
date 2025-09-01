<?php
// app/Console/Commands/GenerateAutoSpp.php - FIXED VERSION
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Student;
use App\Models\SppPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GenerateAutoSpp extends Command
{
    protected $signature = 'spp:generate-auto {--dry-run : Show what would be generated without actually creating}';
    protected $description = 'Automatically generate SPP payments for active students based on their enrollment date';

    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        
        $this->info('🔄 Starting automatic SPP generation...');
        
        if ($isDryRun) {
            $this->warn('🧪 DRY RUN MODE - No SPP will actually be created');
        }
        
        // Get all active students
        $activeStudents = Student::where('current_status', Student::STATUS_ACTIVE)->get();
        
        $this->info("📊 Found {$activeStudents->count()} active students");
        
        $generated = 0;
        $skipped = 0;
        $errors = 0;
        
        foreach ($activeStudents as $student) {
            try {
                $result = $this->processStudentSpp($student, $isDryRun);
                
                if ($result['generated']) {
                    $generated++;
                    $this->line("✅ {$student->name}: {$result['message']}");
                } else {
                    $skipped++;
                    $this->line("⏭️  {$student->name}: {$result['message']}");
                }
                
            } catch (\Exception $e) {
                $errors++;
                $this->error("❌ {$student->name}: " . $e->getMessage());
                Log::error("Auto SPP generation failed for student {$student->id}", [
                    'error' => $e->getMessage(),
                    'student' => $student->name
                ]);
            }
        }
        
        $this->newLine();
        $this->info("📈 SPP Generation Summary:");
        $this->table(
            ['Status', 'Count'],
            [
                ['Generated', $generated],
                ['Skipped', $skipped],
                ['Errors', $errors],
                ['Total Processed', $activeStudents->count()]
            ]
        );
        
        if (!$isDryRun && $generated > 0) {
            $this->info("💾 {$generated} SPP payments have been created successfully!");
        }
        
        return Command::SUCCESS;
    }
    
    private function processStudentSpp(Student $student, bool $isDryRun = false)
    {
        // Calculate the next SPP due date based on enrollment
        $enrollmentDate = $student->enrollment_date ?? $student->entry_date;
        
        if (!$enrollmentDate) {
            return [
                'generated' => false,
                'message' => 'No enrollment date found'
            ];
        }
        
        // Get the day of enrollment (e.g., if enrolled on 15th, SPP due on 15th every month)
        $dayOfMonth = $enrollmentDate->day;
        
        // Find the next month that needs SPP
        $nextSppDate = $this->calculateNextSppDate($student, $dayOfMonth);
        
        if (!$nextSppDate) {
            return [
                'generated' => false,
                'message' => 'No SPP needed for next month'
            ];
        }
        
        $monthYear = $nextSppDate->format('F Y');
        
        // Check if SPP for this month already exists
        $existingSpp = SppPayment::where('student_id', $student->id)
            ->where('month_year', $monthYear)
            ->where('is_active', true)
            ->first();
            
        if ($existingSpp) {
            return [
                'generated' => false,
                'message' => "SPP for {$monthYear} already exists"
            ];
        }
        
        // Calculate SPP amount based on level
        $amount = $this->calculateSppAmount($student->level);
        
        if (!$isDryRun) {
            // Create the SPP payment
            SppPayment::create([
                'student_id' => $student->id,
                'month_year' => $monthYear,
                'amount' => $amount,
                'due_date' => $nextSppDate,
                'status' => 'Belum Lunas',
                'payment_status' => 'pending',
                'auto_generated' => true,
                'bill_generated_date' => now(),
                'is_active' => true
            ]);
        }
        
        return [
            'generated' => true,
            'message' => "Generated SPP for {$monthYear} - Rp " . number_format($amount, 0, ',', '.')
        ];
    }
    
    /**
     * Calculate next SPP due date for a student
     */
    private function calculateNextSppDate(Student $student, int $dayOfMonth)
    {
        // Get current date
        $now = now();
        
        // Find the latest SPP for this student
        $latestSpp = SppPayment::where('student_id', $student->id)
            ->where('is_active', true)
            ->orderBy('due_date', 'desc')
            ->first();
        
        if ($latestSpp) {
            // If there's a latest SPP, next SPP should be for the month after
            $baseDate = $latestSpp->due_date->copy()->addMonth();
        } else {
            // If no SPP exists, start from next month after enrollment
            $enrollmentDate = $student->enrollment_date ?? $student->entry_date;
            $baseDate = $enrollmentDate->copy()->addMonth();
        }
        
        // Ensure we're not generating SPP for past months
        if ($baseDate->isPast()) {
            // Find the next month from current date
            $baseDate = $now->copy()->addMonth()->startOfMonth();
        }
        
        // Handle edge case where enrollment day doesn't exist in target month
        $daysInMonth = $baseDate->daysInMonth;
        $targetDay = min($dayOfMonth, $daysInMonth);
        
        $nextSppDate = $baseDate->setDay($targetDay);
        
        // Make sure the date is in the future
        if ($nextSppDate->isPast()) {
            $nextSppDate = $nextSppDate->addMonth();
            $daysInNextMonth = $nextSppDate->daysInMonth;
            $targetDay = min($dayOfMonth, $daysInNextMonth);
            $nextSppDate->setDay($targetDay);
        }
        
        return $nextSppDate;
    }
    
    private function calculateSppAmount($level)
    {
        // SPP amount based on level - you can adjust these amounts
        return match($level) {
            'Iqro level1' => 10000,
            'Iqro level2' => 10000,
            'Kelas Tahsin' => 100000,
            'Kelas Tahfidz' => 10000,
            default => 100000
        };
    }
}