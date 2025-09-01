<?php
// app/Http/Controllers/AdminController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Student;
use App\Models\SppPayment;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\StudentHistory;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');

        $this->middleware(function ($request, $next) {
            if (!auth()->check() || auth()->user()->role !== 'admin') {
                return redirect()->route('login')->with('error', 'Access denied. Admin only.');
            }
            return $next($request);
        });
    }

    // ==================== DASHBOARD ====================
    public function dashboard()
    {
        try {
            $totalActiveStudents = 0;
            $totalCompletedStudents = 0;
            $totalStudents = 0;
            $totalSppPaid = 0;
            $totalDonations = 0;
            $totalExpenses = 0;
            $totalRegistered = 0;
            $pendingSpp = 0;
            $overdueSpp = 0;

            // Cek apakah tabel ada dan bisa diakses
            try {
                $totalActiveStudents = Student::where('current_status', 'active')->count();
            } catch (\Exception $e) {
                $totalActiveStudents = Student::count();
            }

            try {
                $totalCompletedStudents = Student::where('current_status', 'completed')->count();
            } catch (\Exception $e) {
                $totalCompletedStudents = 0;
            }

            $totalStudents = $totalActiveStudents + $totalCompletedStudents;

            try {
                $totalSppPaid = SppPayment::where('payment_status', 'paid')
                    ->where('is_active', true)
                    ->sum('amount') ?? 0;
            } catch (\Exception $e) {
                $totalSppPaid = 0;
            }

            try {
                $totalDonations = Donation::sum('amount') ?? 0;
            } catch (\Exception $e) {
                $totalDonations = 0;
            }

            try {
                $totalExpenses = Expense::sum('amount') ?? 0;
            } catch (\Exception $e) {
                $totalExpenses = 0;
            }

            try {
                $totalRegistered = User::where('role', 'orangtua')->count() ?? 0;
            } catch (\Exception $e) {
                $totalRegistered = 0;
            }

            $totalCash = $totalSppPaid + $totalDonations - $totalExpenses;

            // Students by Level - dengan handling error
            $studentsByLevel = [
                'Iqro level1' => 0,
                'Iqro level2' => 0,
                'Kelas Tahsin' => 0,
                'Kelas Tahfidz' => 0
            ];

            try {
                $studentsCount = Student::selectRaw('level, COUNT(*) as count')
                    ->groupBy('level')
                    ->pluck('count', 'level')
                    ->toArray();

                $studentsByLevel = array_merge($studentsByLevel, $studentsCount);
            } catch (\Exception $e) {
                Log::warning('Error getting students by level: ' . $e->getMessage());
            }

            try {
                $pendingSpp = SppPayment::where('payment_status', 'pending')
                    ->where('is_active', true)
                    ->count() ?? 0;
                $overdueSpp = SppPayment::where('payment_status', 'pending')
                    ->where('due_date', '<', now())
                    ->where('is_active', true)
                    ->count() ?? 0;
            } catch (\Exception $e) {
                Log::warning('Error getting SPP stats: ' . $e->getMessage());
            }

            $monthlyIncome = array_fill(0, 12, 0);

            try {
                for ($i = 11; $i >= 0; $i--) {
                    $month = Carbon::now()->subMonths($i);
                    $income = SppPayment::where('payment_status', 'paid')
                        ->where('is_active', true)
                        ->whereMonth('payment_date', $month->month)
                        ->whereYear('payment_date', $month->year)
                        ->sum('amount') ?? 0;
                    $donation = Donation::whereMonth('donation_date', $month->month)
                        ->whereYear('donation_date', $month->year)
                        ->sum('amount') ?? 0;
                    $monthlyIncome[11 - $i] = $income + $donation;
                }
            } catch (\Exception $e) {
                Log::warning('Error calculating monthly income: ' . $e->getMessage());
                $monthlyIncome = array_fill(0, 12, 0);
            }

            // Recent Activities - dengan handling jika tabel tidak ada
            $recentHistories = collect();

            try {
                $recentHistories = StudentHistory::with(['student', 'recordedBy'])
                    ->orderBy('recorded_date', 'desc')
                    ->take(10)
                    ->get();
            } catch (\Exception $e) {
                Log::warning('Error getting recent histories: ' . $e->getMessage());
            }

            return view('admin.dashboard', compact(
                'totalStudents',
                'totalActiveStudents',
                'totalCompletedStudents',
                'totalSppPaid',
                'totalDonations',
                'totalExpenses',
                'totalRegistered',
                'totalCash',
                'studentsByLevel',
                'recentHistories',
                'pendingSpp',
                'overdueSpp',
                'monthlyIncome'
            ));

        } catch (\Exception $e) {
            Log::error('Dashboard Error: ' . $e->getMessage());

            // Return dengan semua variabel default jika terjadi error
            return view('admin.dashboard', [
                'totalStudents' => 0,
                'totalActiveStudents' => 0,
                'totalCompletedStudents' => 0,
                'totalSppPaid' => 0,
                'totalDonations' => 0,
                'totalExpenses' => 0,
                'totalRegistered' => 0,
                'totalCash' => 0,
                'studentsByLevel' => [
                    'Iqro level1' => 0,
                    'Iqro level2' => 0,
                    'Kelas Tahsin' => 0,
                    'Kelas Tahfidz' => 0
                ],
                'recentHistories' => collect(),
                'pendingSpp' => 0,
                'overdueSpp' => 0,
                'monthlyIncome' => array_fill(0, 12, 0)
            ])->with('error', 'Dashboard dimuat dengan data kosong. Error: ' . $e->getMessage());
        }
    }

    // ==================== REPORTS MANAGEMENT - FIXED ====================
    public function reports(Request $request)
    {
        try {
            $month = $request->get('month');
            $year = $request->get('year', date('Y'));
            $sppQuery = SppPayment::where('payment_status', 'paid')
                ->where('is_active', true);
            $donationQuery = Donation::query();
            $expenseQuery = Expense::query();

            if ($month) {
                $monthPadded = str_pad($month, 2, '0', STR_PAD_LEFT);
                $yearMonth = "{$year}-{$monthPadded}";

                $sppQuery->whereRaw("strftime('%Y-%m', payment_date) = ?", [$yearMonth]);
                $donationQuery->whereRaw("strftime('%Y-%m', donation_date) = ?", [$yearMonth]);
                $expenseQuery->whereRaw("strftime('%Y-%m', expense_date) = ?", [$yearMonth]);
            } else {
                $sppQuery->whereRaw("strftime('%Y', payment_date) = ?", [(string) $year]);
                $donationQuery->whereRaw("strftime('%Y', donation_date) = ?", [(string) $year]);
                $expenseQuery->whereRaw("strftime('%Y', expense_date) = ?", [(string) $year]);
            }

            $sppPayments = $sppQuery->with('student')->get();
            $donations = $donationQuery->get();
            $expenses = $expenseQuery->get();

            $totalIncome = $sppPayments->sum('amount') + $donations->sum('amount');
            $totalExpenses = $expenses->sum('amount');
            $cashBalance = $totalIncome - $totalExpenses;

            $periodText = $month ?
                "Bulan " . date('F', mktime(0, 0, 0, $month, 1)) . " " . $year :
                "Tahun " . $year;

            return view('admin.reports.index', compact(
                'totalIncome',
                'totalExpenses',
                'cashBalance',
                'sppPayments',
                'donations',
                'expenses',
                'month',
                'year',
                'periodText'
            ));

        } catch (\Exception $e) {
            Log::error('Reports Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat laporan: ' . $e->getMessage());
        }
    }

    // ==================== SPP STATUS UPDATE - FIXED ====================
    public function updateSppStatus(Request $request, SppPayment $sppPayment)
    {
        try {
            $validated = $request->validate([
                'payment_status' => 'required|in:pending,paid'
            ]);

            $oldStatus = $sppPayment->payment_status;

            Log::info('=== UPDATE SPP STATUS START ===', [
                'spp_id' => $sppPayment->id,
                'old_status' => $oldStatus,
                'new_status' => $validated['payment_status'],
                'student' => $sppPayment->student->name,
                'month_year' => $sppPayment->month_year
            ]);

            // Update status
            $updated = $sppPayment->update([
                'payment_status' => $validated['payment_status'],
                'status' => $validated['payment_status'] === 'paid' ? 'Lunas' : 'Belum Lunas',
                'payment_date' => $validated['payment_status'] === 'paid' ? now() : null,
            ]);

            Log::info('SPP status updated', [
                'updated' => $updated,
                'new_payment_status' => $sppPayment->fresh()->payment_status,
                'new_status' => $sppPayment->fresh()->status
            ]);

            // FIXED: Only generate next SPP when payment changes from pending to paid
            // AND student is still active
            if ($validated['payment_status'] === 'paid' && $oldStatus !== 'paid') {
                $student = $sppPayment->student;
                if ($student && $student->isActive()) {
                    Log::info('Payment completed for active student, checking if next SPP needed');

                    // Check if next month SPP already exists
                    $nextMonth = $sppPayment->due_date->copy()->addMonth();
                    $nextMonthYear = $nextMonth->format('F Y');

                    $nextSppExists = SppPayment::where('student_id', $student->id)
                        ->where('month_year', $nextMonthYear)
                        ->where('is_active', true)
                        ->exists();

                    if (!$nextSppExists) {
                        $this->generateNextMonthSpp($student, $sppPayment);
                    } else {
                        Log::info('Next month SPP already exists, skipping generation');
                    }
                }
            }

            $message = $validated['payment_status'] === 'paid' ?
                'SPP berhasil ditandai sebagai lunas!' :
                'SPP berhasil ditandai sebagai belum lunas!';

            Log::info('=== UPDATE SPP STATUS SUCCESS ===', ['message' => $message]);

            return redirect()->back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('=== UPDATE SPP STATUS ERROR ===', [
                'spp_id' => $sppPayment->id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui status SPP: ' . $e->getMessage());
        }
    }

    /**
     * Generate SPP untuk bulan BERIKUTNYA setelah SPP saat ini dibayar
     */
    private function generateNextMonthSpp(Student $student, SppPayment $currentSpp)
    {
        try {
            Log::info('=== GENERATE NEXT MONTH SPP START ===', [
                'student_id' => $student->id,
                'current_spp_id' => $currentSpp->id,
                'current_due_date' => $currentSpp->due_date->format('Y-m-d')
            ]);

            // Calculate next month due date
            $nextDueDate = $currentSpp->due_date->copy()->addMonth();
            $nextMonthYear = $nextDueDate->format('F Y');

            // Double check no existing SPP
            $existingSpp = SppPayment::where('student_id', $student->id)
                ->where('month_year', $nextMonthYear)
                ->where('is_active', true)
                ->first();

            if ($existingSpp) {
                Log::warning('Next month SPP already exists, aborting generation', [
                    'existing_spp_id' => $existingSpp->id
                ]);
                return;
            }

            // Calculate amount
            $amount = $this->calculateSppAmount($student->level);

            // Create next month SPP
            $newSpp = SppPayment::create([
                'student_id' => $student->id,
                'month_year' => $nextMonthYear,
                'amount' => $amount,
                'due_date' => $nextDueDate,
                'status' => 'Belum Lunas',
                'payment_status' => 'pending',
                'auto_generated' => true,
                'bill_generated_date' => now(),
                'is_active' => true
            ]);

            Log::info('=== GENERATE NEXT MONTH SPP SUCCESS ===', [
                'new_spp_id' => $newSpp->id,
                'month_year' => $nextMonthYear,
                'amount' => $amount,
                'due_date' => $nextDueDate->format('Y-m-d')
            ]);

        } catch (\Exception $e) {
            Log::error('=== GENERATE NEXT MONTH SPP ERROR ===', [
                'student_id' => $student->id ?? 'unknown',
                'current_spp_id' => $currentSpp->id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    // ==================== MISSING API METHODS - ADDED ====================
    public function updateSppStatusApi(Request $request, SppPayment $sppPayment)
    {
        try {
            $validated = $request->validate([
                'payment_status' => 'required|in:pending,paid'
            ]);

            $oldStatus = $sppPayment->payment_status;

            $updated = $sppPayment->update([
                'payment_status' => $validated['payment_status'],
                'status' => $validated['payment_status'] === 'paid' ? 'Lunas' : 'Belum Lunas',
                'payment_date' => $validated['payment_status'] === 'paid' ? now() : null,
            ]);

            // Generate next SPP if needed
            if ($validated['payment_status'] === 'paid' && $oldStatus !== 'paid') {
                $student = $sppPayment->student;
                if ($student && $student->isActive() && $student->shouldGenerateNextSpp()) {
                    $this->generateNextSpp($student);
                }
            }

            return response()->json([
                'success' => true,
                'message' => $validated['payment_status'] === 'paid' ?
                    'SPP berhasil ditandai sebagai lunas!' :
                    'SPP berhasil ditandai sebagai belum lunas!',
                'payment_status' => $sppPayment->fresh()->payment_status,
                'status' => $sppPayment->fresh()->status
            ]);

        } catch (\Exception $e) {
            Log::error('Update SPP Status API Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui status SPP: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate Auto SPP via API - ADDED
     */
    public function generateAutoSpp()
    {
        try {
            Artisan::call('spp:generate-auto');
            $output = Artisan::output();

            // Parse output for statistics
            preg_match('/Generated:\s*(\d+)/', $output, $generated);
            preg_match('/Skipped:\s*(\d+)/', $output, $skipped);
            preg_match('/Errors:\s*(\d+)/', $output, $errors);

            return response()->json([
                'success' => true,
                'message' => 'Auto SPP generation completed successfully!',
                'generated' => (int) ($generated[1] ?? 0),
                'skipped' => (int) ($skipped[1] ?? 0),
                'errors' => (int) ($errors[1] ?? 0),
                'output' => $output
            ]);
        } catch (\Exception $e) {
            Log::error('Generate Auto SPP API Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error generating auto SPP: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send SPP Reminders via API - ADDED
     */
    public function sendSppReminders(Request $request)
    {
        try {
            $service = $request->get('service', 'whatsapp'); // Default to WhatsApp Business

            // Validate service
            $validServices = ['whatsapp', 'twilio', 'woowa'];
            if (!in_array($service, $validServices)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid WhatsApp service selected'
                ], 400);
            }

            // Run the command with selected service
            Artisan::call('spp:reminder', ['--service' => $service]);
            $output = Artisan::output();

            // Parse output for statistics
            preg_match('/Success:\s*(\d+)/', $output, $success);
            preg_match('/Failed:\s*(\d+)/', $output, $failed);

            return response()->json([
                'success' => true,
                'message' => "WhatsApp reminders sent via {$service} service!",
                'sent' => (int) ($success[1] ?? 0),
                'failed' => (int) ($failed[1] ?? 0),
                'service_used' => $service,
                'output' => $output
            ]);
        } catch (\Exception $e) {
            Log::error('Send SPP Reminders API Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error sending reminders: ' . $e->getMessage()
            ], 500);
        }
    }

    public function testWhatsAppService(Request $request)
    {
        try {
            $validated = $request->validate([
                'phone' => 'required|string',
                'service' => 'required|in:whatsapp,twilio,woowa',
                'message' => 'nullable|string'
            ]);

            $phone = $validated['phone'];
            $service = $validated['service'];
            $message = $validated['message'] ?? 'Test message from Rumah Quran Al-Fajar system';

            // Get the appropriate service
            switch ($service) {
                case 'whatsapp':
                    $whatsappService = new \App\Services\WhatsAppBusinessService();
                    break;
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid service selected'
                    ], 400);
            }

            // Send test message
            $result = $whatsappService->sendMessage($phone, $message);

            return response()->json([
                'success' => $result['success'],
                'message' => $result['success'] ?
                    "Test message sent successfully via {$service}!" :
                    "Failed to send test message via {$service}",
                'service_used' => $service,
                'phone' => $phone,
                'details' => $result
            ]);

        } catch (\Exception $e) {
            Log::error('Test WhatsApp Service Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error testing WhatsApp service: ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Get Student Progress via API - ADDED
     */
    public function getStudentProgress(Student $student)
    {
        try {
            $progress = [
                'student_id' => $student->id,
                'name' => $student->name,
                'level' => $student->level,
                'progress_percentage' => $student->progress_percentage,
                'progress_description' => $student->progress_description,
                'current_status' => $student->current_status,
                'last_progress_update' => $student->last_progress_update,
                'completed_levels' => $student->completed_levels ?? [],
                'notes' => $student->notes
            ];

            switch ($student->level) {
                case 'Iqro level1':
                    $rules['iqro_page'] = 'required|integer|min:1|max:60';
                    break;
                case 'Iqro level2':
                    $rules['iqro_page'] = 'required|integer|min:61|max:155';
                    break;
                case 'Kelas Tahfidz':
                    $rules['juz_progress'] = 'required|integer|min:1|max:30';
                    $rules['surat_progress'] = 'required|string|max:255';
                    $rules['ayat_progress'] = 'required|integer|min:1';
                    break;
                case 'Kelas Tahsin':
                    $rules['surat_progress'] = 'required|string|max:255';
                    $rules['ayat_progress'] = 'required|integer|min:1';
                    break;
            }

            return response()->json([
                'success' => true,
                'data' => $progress
            ]);

        } catch (\Exception $e) {
            Log::error('Get Student Progress API Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching student progress: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==================== EXPORT EXCEL RINGKAS - FIXED ====================
    public function exportExcel(Request $request)
    {
        try {
            $month = $request->get('month');
            $year = $request->get('year', date('Y'));

            // Query data - FIXED: Use payment_status instead of status
            $sppQuery = SppPayment::where('payment_status', 'paid');
            $donationQuery = Donation::query();
            $expenseQuery = Expense::query();

            if ($month) {
                $monthPadded = str_pad($month, 2, '0', STR_PAD_LEFT);
                $yearMonth = "{$year}-{$monthPadded}";

                $sppQuery->whereRaw("strftime('%Y-%m', payment_date) = ?", [$yearMonth]);
                $donationQuery->whereRaw("strftime('%Y-%m', donation_date) = ?", [$yearMonth]);
                $expenseQuery->whereRaw("strftime('%Y-%m', expense_date) = ?", [$yearMonth]);
            } else {
                $sppQuery->whereRaw("strftime('%Y', payment_date) = ?", [(string) $year]);
                $donationQuery->whereRaw("strftime('%Y', donation_date) = ?", [(string) $year]);
                $expenseQuery->whereRaw("strftime('%Y', expense_date) = ?", [(string) $year]);
            }

            $sppPayments = $sppQuery->with([
                'student' => function ($query) {
                }
            ])->get();
            $donations = $donationQuery->get();
            $expenses = $expenseQuery->get();

            // Calculate totals
            $totalSpp = $sppPayments->sum('amount');
            $totalDonasi = $donations->sum('amount');
            $totalIncome = $totalSpp + $totalDonasi;
            $totalExpenses = $expenses->sum('amount');
            $balance = $totalIncome - $totalExpenses;

            // Period text
            $periodDisplay = $month ?
                date('F Y', mktime(0, 0, 0, $month, 1, $year)) :
                "Tahun " . $year;

            // Create new spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Keuangan');

            $currentRow = 1;

            // ==================== HEADER ====================
            $sheet->setCellValue('A' . $currentRow, 'LAPORAN KEUANGAN RUMAH QURAN AL-FAJAR');
            $sheet->mergeCells('A' . $currentRow . ':E' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '2E86AB']]
            ]);
            $currentRow++;

            $sheet->setCellValue('A' . $currentRow, "Periode: {$periodDisplay}");
            $sheet->mergeCells('A' . $currentRow . ':E' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E3F2FD']]
            ]);
            $currentRow++;

            $sheet->setCellValue('A' . $currentRow, "Tanggal Export: " . date('d F Y'));
            $sheet->mergeCells('A' . $currentRow . ':E' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F5F5F5']]
            ]);
            $currentRow += 2;

            // ==================== DETAIL SPP RINGKAS ====================
            $sheet->setCellValue('A' . $currentRow, 'PEMBAYARAN SPP');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow); // DIKURANGI JADI 3 KOLOM
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '17A2B8']]
            ]);
            $currentRow++;

            // Header SPP - HAPUS KOLOM KETERANGAN
            $sheet->setCellValue('A' . $currentRow, 'Periode');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah SPP');
            $sheet->setCellValue('C' . $currentRow, 'Total Bayar (Rp)');

            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'B3E5FC']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $currentRow++;

            // Group SPP by month - RINGKAS
            $sppByMonth = $sppPayments->groupBy(function ($payment) {
                if ($payment->payment_date) {
                    return $payment->payment_date->format('F Y');
                } elseif ($payment->due_date) {
                    return $payment->due_date->format('F Y');
                } else {
                    return 'Unknown';
                }
            })->sortKeys();

            foreach ($sppByMonth as $monthYear => $monthPayments) {
                $sheet->setCellValue('A' . $currentRow, $monthYear);
                $sheet->setCellValue('B' . $currentRow, $monthPayments->count() . ' SPP');
                $sheet->setCellValue('C' . $currentRow, $monthPayments->sum('amount'));

                $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
                ]);
                $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                $currentRow++;
            }

            // Subtotal SPP
            $sheet->setCellValue('A' . $currentRow, 'TOTAL SPP');
            $sheet->setCellValue('B' . $currentRow, $sppPayments->count() . ' SPP');
            $sheet->setCellValue('C' . $currentRow, $totalSpp);
            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E1F5FE']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $currentRow += 2;

            // ==================== DETAIL DONASI RINGKAS ====================
            $sheet->setCellValue('A' . $currentRow, 'DONASI');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow); // DIKURANGI JADI 3 KOLOM
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFC107']]
            ]);
            $currentRow++;

            // Header Donasi - HAPUS KOLOM JUMLAH DONATUR
            $sheet->setCellValue('A' . $currentRow, 'Periode');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah Donasi');
            $sheet->setCellValue('C' . $currentRow, 'Total Donasi (Rp)');

            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF8E1']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $currentRow++;

            // Group Donasi by month - RINGKAS
            $donationsByMonth = $donations->groupBy(function ($donation) {
                return $donation->donation_date ? $donation->donation_date->format('F Y') : 'Unknown';
            })->sortKeys();

            foreach ($donationsByMonth as $monthYear => $monthDonations) {
                $sheet->setCellValue('A' . $currentRow, $monthYear);
                $sheet->setCellValue('B' . $currentRow, $monthDonations->count());
                $sheet->setCellValue('C' . $currentRow, $monthDonations->sum('amount'));

                $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
                ]);
                $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                $currentRow++;
            }

            // Subtotal Donasi
            $sheet->setCellValue('A' . $currentRow, 'TOTAL DONASI');
            $sheet->setCellValue('B' . $currentRow, $donations->count());
            $sheet->setCellValue('C' . $currentRow, $totalDonasi);
            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF8E1']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $currentRow += 2;

            // ==================== DETAIL PENGELUARAN RINGKAS ====================
            $sheet->setCellValue('A' . $currentRow, 'PENGELUARAN');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow); // DIKURANGI JADI 3 KOLOM
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'DC3545']]
            ]);
            $currentRow++;

            // Header Pengeluaran - HAPUS KOLOM KATEGORI
            $sheet->setCellValue('A' . $currentRow, 'Periode');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah Transaksi');
            $sheet->setCellValue('C' . $currentRow, 'Total Pengeluaran (Rp)');

            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F8D7DA']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $currentRow++;

            // Group Pengeluaran by month - RINGKAS
            $expensesByMonth = $expenses->groupBy(function ($expense) {
                return $expense->expense_date ? $expense->expense_date->format('F Y') : 'Unknown';
            })->sortKeys();

            foreach ($expensesByMonth as $monthYear => $monthExpenses) {
                $sheet->setCellValue('A' . $currentRow, $monthYear);
                $sheet->setCellValue('B' . $currentRow, $monthExpenses->count());
                $sheet->setCellValue('C' . $currentRow, $monthExpenses->sum('amount'));

                $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
                ]);
                $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                $currentRow++;
            }

            // Subtotal Pengeluaran
            $sheet->setCellValue('A' . $currentRow, 'TOTAL PENGELUARAN');
            $sheet->setCellValue('B' . $currentRow, $expenses->count());
            $sheet->setCellValue('C' . $currentRow, $totalExpenses);
            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F8D7DA']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $currentRow += 3; // Tambah space sebelum ringkasan

            // ==================== RINGKASAN KEUANGAN - MOVED TO BOTTOM ====================
            $sheet->setCellValue('A' . $currentRow, 'RINGKASAN KEUANGAN');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow); // DISESUAIKAN JADI 3 KOLOM
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '28A745']]
            ]);
            $currentRow++;

            // Header ringkasan - HAPUS KOLOM PERSENTASE DAN STATUS
            $sheet->setCellValue('A' . $currentRow, 'Keterangan');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah (Rp)');
            $sheet->setCellValue('C' . $currentRow, 'Status');
            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'D4EDDA']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ]);
            $currentRow++;

            // Data ringkasan - DISESUAIKAN JADI 3 KOLOM
            $summaryData = [
                ['Total Pemasukan SPP', $totalSpp, 'Pemasukan'],
                ['Total Donasi', $totalDonasi, 'Pemasukan'],
                ['TOTAL PEMASUKAN', $totalIncome, 'Total'],
                ['TOTAL PENGELUARAN', $totalExpenses, 'Pengeluaran'],
                ['SALDO KAS', $balance, $balance >= 0 ? 'SURPLUS' : 'DEFISIT']
            ];

            foreach ($summaryData as $index => $row) {
                $sheet->setCellValue('A' . $currentRow, $row[0]);
                $sheet->setCellValue('B' . $currentRow, $row[1]);
                $sheet->setCellValue('C' . $currentRow, $row[2]);

                $style = [
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]
                ];

                if ($index >= 2) { // Total rows
                    $style['font'] = ['bold' => true];
                    if ($index == 4) { // Saldo kas row
                        $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => $balance >= 0 ? 'D1ECF1' : 'F8D7DA']];
                    } else {
                        $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF3CD']];
                    }
                }

                $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray($style);

                // Format kolom B sebagai number
                if ($index < 4) { // Semua kecuali baris terakhir
                    $sheet->getStyle('B' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                }

                $currentRow++;
            }

            // Auto-size columns - DISESUAIKAN JADI 3 KOLOM
            foreach (range('A', 'C') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            // Set filename
            $filename = "Laporan_Keuangan_Ringkas_{$periodDisplay}_" . date('dmY_His') . ".xlsx";

            // Create writer and download
            $writer = new Xlsx($spreadsheet);

            // Set headers for download
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            $writer->save('php://output');
            exit;

        } catch (\Exception $e) {
            Log::error('Export Excel Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error export: ' . $e->getMessage());
        }
    }

    // ==================== PRINT REPORT - FIXED ====================
    public function printReport(Request $request)
    {
        try {
            $month = $request->get('month');
            $year = $request->get('year', date('Y'));
            $sppQuery = SppPayment::where('payment_status', 'paid')
                ->where('is_active', true);
            $donationQuery = Donation::query();
            $expenseQuery = Expense::query();

            if ($month) {
                $monthPadded = str_pad($month, 2, '0', STR_PAD_LEFT);
                $yearMonth = "{$year}-{$monthPadded}";

                $sppQuery->whereRaw("strftime('%Y-%m', payment_date) = ?", [$yearMonth]);
                $donationQuery->whereRaw("strftime('%Y-%m', donation_date) = ?", [$yearMonth]);
                $expenseQuery->whereRaw("strftime('%Y-%m', expense_date) = ?", [$yearMonth]);
            } else {
                $sppQuery->whereRaw("strftime('%Y', payment_date) = ?", [(string) $year]);
                $donationQuery->whereRaw("strftime('%Y', donation_date) = ?", [(string) $year]);
                $expenseQuery->whereRaw("strftime('%Y', expense_date) = ?", [(string) $year]);
            }

            $sppPayments = $sppQuery->with('student')->get();
            $donations = $donationQuery->get();
            $expenses = $expenseQuery->get();

            $totalIncome = $sppPayments->sum('amount') + $donations->sum('amount');
            $totalExpenses = $expenses->sum('amount');
            $cashBalance = $totalIncome - $totalExpenses;

            $periodText = $month ?
                date('F', mktime(0, 0, 0, $month, 1)) . " " . $year :
                "Tahun " . $year;

            return view('admin.reports.print', compact(
                'totalIncome',
                'totalExpenses',
                'cashBalance',
                'sppPayments',
                'donations',
                'expenses',
                'month',
                'year',
                'periodText'
            ));

        } catch (\Exception $e) {
            Log::error('Print Reports Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error print: ' . $e->getMessage());
        }
    }

    // ==================== STUDENTS MANAGEMENT ====================
    public function students(Request $request)
    {
        try {
            $status = $request->get('status', 'active');
            $search = $request->get('search'); // Get search term
            $level = $request->get('level'); // Get level filter

            $studentsQuery = Student::with(['parent', 'histories'])
                ->when($status === 'active', function ($query) {
                    $query->where('current_status', Student::STATUS_ACTIVE);
                })
                ->when($status === 'completed', function ($query) {
                    $query->where('current_status', Student::STATUS_COMPLETED);
                })
                ->when($status === 'inactive', function ($query) {
                    $query->where('current_status', Student::STATUS_INACTIVE);
                })
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%')
                            ->orWhere('parent_name', 'like', '%' . $search . '%')
                            ->orWhere('parent_phone', 'like', '%' . $search . '%');
                    });
                })
                ->when($level, function ($query) use ($level) {
                    $query->where('level', $level);
                });

            $students = $studentsQuery->orderBy('created_at', 'desc')->paginate(15);

            $levels = Student::distinct()->pluck('level');

            // Statistics
            $totalActiveStudents = Student::where('current_status', Student::STATUS_ACTIVE)->count();
            $totalCompletedStudents = Student::where('current_status', Student::STATUS_COMPLETED)->count();
            $totalInactiveStudents = Student::where('current_status', Student::STATUS_INACTIVE)->count();

            // Check if this is a search with no results
            $isSearchWithNoResults = ($search || $level) && $students->isEmpty();


            return view('admin.students.index', compact(
                'students',
                'levels',
                'status',
                'totalActiveStudents',
                'totalCompletedStudents',
                'totalInactiveStudents',
                'search',
                'level',
                'isSearchWithNoResults'
            ));
        } catch (\Exception $e) {
            Log::error('Students Index Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat data siswa.');
        }
    }

    public function createStudent()
    {
        try {
            $existingParents = User::where('role', 'orangtua')->orderBy('name')->get();
            return view('admin.students.create', compact('existingParents'));
        } catch (\Exception $e) {
            Log::error('Create Student Error: ' . $e->getMessage());
            return redirect()->route('admin.students')->with('error', 'Terjadi kesalahan saat memuat form.');
        }
    }
    public function storeStudent(Request $request)
    {
        try {
            Log::info('=== STORE STUDENT START ===', $request->all());

            // Basic validation
            $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'required|string|max:500',
                'level' => 'required|in:Iqro level1,Iqro level2,Kelas Tahsin,Kelas Tahfidz',
                'birth_date' => 'required|date|before:today',
                'entry_date' => 'required|date',
                'parent_name' => 'required|string|max:255',
                'parent_phone' => User::getPhoneValidationRules(),
                'parent_option' => 'required|in:existing,new',
            ], User::getPhoneValidationMessages());

            // Conditional validation
            if ($request->parent_option === 'existing') {
                $request->validate([
                    'existing_parent_id' => 'required|exists:users,id'
                ]);
            } else {
                $request->validate([
                    'parent_username' => 'required|string|max:255|unique:users,username',
                    'parent_password' => 'required|string|min:3'
                ]);
            }

            DB::beginTransaction();

            // Handle parent user
            if ($request->parent_option === 'existing') {
                $user = User::find($request->existing_parent_id);
                $user->update([
                    'name' => $request->parent_name,
                    'phone' => $request->parent_phone
                ]);
            } else {
                $user = User::create([
                    'name' => $request->parent_name,
                    'username' => $request->parent_username,
                    'password' => Hash::make($request->parent_password),
                    'role' => 'orangtua',
                    'phone' => $request->parent_phone,
                ]);
            }

            // Create student - SIMPLIFIED
            $studentData = [
                'name' => $request->name,
                'phone' => $request->parent_phone, // Use parent phone for student phone
                'address' => $request->address,
                'level' => $request->level,
                'birth_date' => $request->birth_date,
                'entry_date' => $request->entry_date,
                'enrollment_date' => $request->entry_date,
                'parent_name' => $request->parent_name,
                'parent_phone' => $request->parent_phone,
                'user_id' => $user->id,
                'current_status' => 'active',
                'completed_levels' => '[]', // JSON string instead of array
            ];

            // Add level-specific progress
            switch ($request->level) {
                case 'Iqro level1':
                    $studentData['iqro_page'] = 1;
                    break;
                case 'Iqro level2':
                    $studentData['iqro_page'] = 61;
                    break;
                case 'Kelas Tahfidz':
                    $studentData['juz_progress'] = 1;
                    $studentData['ayat_progress'] = 1;
                    $studentData['surat_progress'] = 'Al-Fatihah';
                    break;
                case 'Kelas Tahsin':
                    $studentData['ayat_progress'] = 1;
                    $studentData['surat_progress'] = 'Al-Fatihah';
                    break;
            }

            $student = Student::create($studentData);

            // Record enrollment history
            StudentHistory::create([
                'student_id' => $student->id,
                'type' => 'enrollment',
                'title' => 'Pendaftaran Siswa Baru',
                'description' => "Siswa terdaftar di level {$request->level}",
                'to_level' => $request->level,
                'recorded_date' => $request->entry_date,
                'recorded_by' => auth()->id(),
            ]);

            // Generate first SPP
            $this->generateInitialSpp($student);

            DB::commit();

            $message = "Siswa {$student->name} berhasil ditambahkan";
            if ($request->parent_option === 'new') {
                $message .= " dan akun orangtua baru telah dibuat!";
            } else {
                $message .= " ke akun orangtua yang sudah ada!";
            }

            return redirect()->route('admin.students')->with('success', $message);

        } catch (ValidationException $e) {
            DB::rollBack();
            Log::error('Validation Error: ' . json_encode($e->errors()));
            return redirect()->back()->withErrors($e->errors())->withInput();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Store Student Error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function editStudent(Student $student)
    {
        try {
            $existingParents = User::where('role', 'orangtua')
                ->where('id', '!=', $student->user_id)
                ->orderBy('name')
                ->get();
            return view('admin.students.edit', compact('student', 'existingParents'));
        } catch (\Exception $e) {
            Log::error('Edit Student Error: ' . $e->getMessage());
            return redirect()->route('admin.students')->with('error', 'Siswa tidak ditemukan.');
        }
    }

    public function updateStudent(Request $request, Student $student)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'required|string|max:500',
                'level' => 'required|in:Iqro level1,Iqro level2,Kelas Tahsin,Kelas Tahfidz',
                'birth_date' => 'required|date|before:today',
                'entry_date' => 'required|date',
                'parent_name' => 'required|string|max:255',
                'parent_phone' => 'required|string|max:20',
                'current_status' => 'required|in:active,completed,inactive',
                'change_parent' => 'boolean',
                'new_parent_id' => 'required_if:change_parent,1|exists:users,id',
            ]);

            DB::beginTransaction();

            $oldLevel = $student->level;

            // Update student data
            $student->update([
                'name' => $validated['name'],
                'address' => $validated['address'],
                'level' => $validated['level'],
                'birth_date' => $validated['birth_date'],
                'entry_date' => $validated['entry_date'],
                'parent_name' => $validated['parent_name'],
                'parent_phone' => $validated['parent_phone'],
                'current_status' => $validated['current_status'],
            ]);

            // Handle parent change
            if ($request->has('change_parent') && $request->change_parent) {
                $student->update(['user_id' => $validated['new_parent_id']]);

                // Record history
                StudentHistory::create([
                    'student_id' => $student->id,
                    'type' => 'parent_change',
                    'title' => 'Perubahan Orangtua/Wali',
                    'description' => 'Siswa dipindahkan ke orangtua/wali baru',
                    'recorded_date' => now()->toDateString(),
                    'recorded_by' => auth()->id(),
                ]);
            }

            // Record level change if any
            if ($oldLevel !== $validated['level']) {
                StudentHistory::create([
                    'student_id' => $student->id,
                    'type' => 'level_change',
                    'title' => 'Perubahan Level',
                    'description' => "Level diubah dari {$oldLevel} ke {$validated['level']}",
                    'from_level' => $oldLevel,
                    'to_level' => $validated['level'],
                    'recorded_date' => now()->toDateString(),
                    'recorded_by' => auth()->id(),
                ]);
            }

            // Update parent info if exists
            if ($student->parent) {
                $student->parent->update([
                    'name' => $validated['parent_name'],
                    'phone' => $validated['parent_phone'],
                ]);
            }

            DB::commit();

            return redirect()->route('admin.students')->with('success', 'Data siswa berhasil diperbarui!');

        } catch (ValidationException $e) {
            DB::rollBack();
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Student Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui data siswa.')->withInput();
        }
    }

    public function deleteStudent(Student $student)
    {
        try {
            DB::beginTransaction();

            // Delete related SPP payments
            $student->sppPayments()->delete();

            // Delete related histories
            $student->histories()->delete();

            // Delete student
            $studentName = $student->name;
            $student->delete();

            DB::commit();

            return redirect()->route('admin.students')->with('success', "Siswa {$studentName} berhasil dihapus!");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Delete Student Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus siswa.');
        }
    }

    private function generateInitialSpp(Student $student)
    {
        try {
            $enrollmentDate = $student->enrollment_date;

            $firstDueDate = $enrollmentDate->copy()->addMonth();

            $dueDay = $enrollmentDate->day;
            $daysInNextMonth = $firstDueDate->daysInMonth;

            if ($dueDay > $daysInNextMonth) {
                $dueDay = $daysInNextMonth;
            }

            $firstDueDate->setDay($dueDay);

            $monthYear = $firstDueDate->format('F Y');
            $amount = $this->calculateSppAmount($student->level);

            $spp = SppPayment::create([
                'student_id' => $student->id,
                'month_year' => $monthYear,
                'amount' => $amount,
                'due_date' => $firstDueDate,
                'status' => 'Belum Lunas',
                'payment_status' => 'pending',
                'auto_generated' => true,
                'bill_generated_date' => now(),
                'is_active' => true
            ]);

            Log::info('Initial SPP generated for new student', [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'enrollment_date' => $enrollmentDate->format('Y-m-d'),
                'first_due_date' => $firstDueDate->format('Y-m-d'),
                'month_year' => $monthYear,
                'amount' => $amount
            ]);

        } catch (\Exception $e) {
            Log::error('Generate Initial SPP Error: ' . $e->getMessage(), [
                'student_id' => $student->id ?? 'unknown'
            ]);
        }
    }

    private function calculateSppAmount($level)
    {
        return match ($level) {
            'Iqro level1' => 100000,
            'Iqro level2' => 100000,
            'Kelas Tahsin' => 100000,
            'Kelas Tahfidz' => 100000,
            default => 100000
        };
    }
    // ==================== DONATIONS MANAGEMENT ====================
    public function donations()
    {
        try {
            $donations = Donation::orderBy('donation_date', 'desc')->paginate(15);
            return view('admin.donations.index', compact('donations'));
        } catch (\Exception $e) {
            Log::error('Donations Index Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat data donasi.');
        }
    }

    public function createDonation()
    {
        try {
            return view('admin.donations.create');
        } catch (\Exception $e) {
            Log::error('Create Donation Error: ' . $e->getMessage());
            return redirect()->route('admin.donations')->with('error', 'Terjadi kesalahan saat memuat form donasi.');
        }
    }

    public function storeDonation(Request $request)
    {
        try {
            $validated = $request->validate([
                'donor_name' => 'required|string|max:255',
                'amount' => 'required|numeric|min:0|max:100000000',
                'donation_date' => 'required|date',
                'address' => 'required|string|max:500',
                'phone' => 'required|string|max:20',
            ]);

            Donation::create($validated);

            return redirect()->route('admin.donations')->with('success', 'Donasi berhasil ditambahkan!');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Store Donation Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan donasi.')->withInput();
        }
    }

    public function editDonation(Donation $donation)
    {
        try {
            return view('admin.donations.edit', compact('donation'));
        } catch (\Exception $e) {
            Log::error('Edit Donation Error: ' . $e->getMessage());
            return redirect()->route('admin.donations')->with('error', 'Donasi tidak ditemukan.');
        }
    }

    public function updateDonation(Request $request, Donation $donation)
    {
        try {
            $validated = $request->validate([
                'donor_name' => 'required|string|max:255',
                'amount' => 'required|numeric|min:0|max:100000000',
                'donation_date' => 'required|date',
                'address' => 'required|string|max:500',
                'phone' => 'required|string|max:20',
            ]);

            $donation->update($validated);

            return redirect()->route('admin.donations')->with('success', 'Donasi berhasil diperbarui!');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Update Donation Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui donasi.')->withInput();
        }
    }

    public function deleteDonation(Donation $donation)
    {
        try {
            $donorName = $donation->donor_name;
            $donation->delete();

            return redirect()->route('admin.donations')->with('success', "Donasi dari {$donorName} berhasil dihapus!");

        } catch (\Exception $e) {
            Log::error('Delete Donation Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus donasi.');
        }
    }

    // ==================== EXPENSES MANAGEMENT ====================
    public function expenses()
    {
        try {
            $expenses = Expense::orderBy('expense_date', 'desc')->paginate(15);
            return view('admin.expenses.index', compact('expenses'));
        } catch (\Exception $e) {
            Log::error('Expenses Index Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat data pengeluaran.');
        }
    }

    public function createExpense()
    {
        try {
            return view('admin.expenses.create');
        } catch (\Exception $e) {
            Log::error('Create Expense Error: ' . $e->getMessage());
            return redirect()->route('admin.expenses')->with('error', 'Terjadi kesalahan saat memuat form pengeluaran.');
        }
    }

    public function storeExpense(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'amount' => 'required|numeric|min:0|max:100000000',
                'expense_date' => 'required|date',
                'description' => 'required|string|max:1000',
                'category' => 'nullable|in:wajib,tidak_wajib',
                'expense_type' => 'nullable|string|max:100',
            ]);

            Expense::create($validated);

            return redirect()->route('admin.expenses')->with('success', 'Pengeluaran berhasil ditambahkan!');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Store Expense Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan pengeluaran.')->withInput();
        }
    }

    public function editExpense(Expense $expense)
    {
        try {
            return view('admin.expenses.edit', compact('expense'));
        } catch (\Exception $e) {
            Log::error('Edit Expense Error: ' . $e->getMessage());
            return redirect()->route('admin.expenses')->with('error', 'Pengeluaran tidak ditemukan.');
        }
    }

    public function updateExpense(Request $request, Expense $expense)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'amount' => 'required|numeric|min:0|max:100000000',
                'expense_date' => 'required|date',
                'description' => 'required|string|max:1000',
                'category' => 'nullable|in:wajib,tidak_wajib',
                'expense_type' => 'nullable|string|max:100',
            ]);

            $expense->update($validated);

            return redirect()->route('admin.expenses')->with('success', 'Pengeluaran berhasil diperbarui!');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Update Expense Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui pengeluaran.')->withInput();
        }
    }

    public function deleteExpense(Expense $expense)
    {
        try {
            $expenseTitle = $expense->title;
            $expense->delete();

            return redirect()->route('admin.expenses')->with('success', "Pengeluaran {$expenseTitle} berhasil dihapus!");

        } catch (\Exception $e) {
            Log::error('Delete Expense Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus pengeluaran.');
        }
    }

    // ==================== SPP MANAGEMENT - TAMBAHAN ====================
    public function updateSpp(Request $request, SppPayment $sppPayment)
    {
        try {
            $validated = $request->validate([
                'student_id' => 'required|exists:students,id',
                'month_year' => 'required|string|max:50',
                'amount' => 'required|numeric|min:0|max:10000000',
                'due_date' => 'required|date',
            ]);

            $sppPayment->update($validated);

            return redirect()->route('admin.spp')->with('success', 'SPP berhasil diperbarui!');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Update SPP Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memperbarui SPP.')->withInput();
        }
    }

    public function deleteSpp(SppPayment $sppPayment)
    {
        try {
            $studentName = $sppPayment->student->name;
            $monthYear = $sppPayment->month_year;

            $sppPayment->delete();

            return redirect()->route('admin.spp')->with('success', "SPP {$studentName} bulan {$monthYear} berhasil dihapus!");

        } catch (\Exception $e) {
            Log::error('Delete SPP Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus SPP.');
        }
    }

    // ==================== PROGRESS TRACKING ====================
    public function updateProgress(Request $request, Student $student)
    {
        try {
            // DEBUG: Log semua input
            \Log::info('=== UPDATE PROGRESS DEBUG ===', [
                'student_id' => $student->id,
                'level' => $student->level,
                'all_input' => $request->all()
            ]);

            // Validate based on student level
            $rules = ['notes' => 'nullable|string|max:1000'];

            switch ($student->level) {
                case 'Iqro level1':
                    $rules['iqro_page'] = 'required|integer|min:1|max:60';
                    break;
                case 'Iqro level2':
                    $rules['iqro_page'] = 'required|integer|min:61|max:155';
                    break;
                case 'Kelas Tahfidz':
                    $rules['juz_progress'] = 'required|integer|min:1|max:30';
                    $rules['surat_progress_tahfidz'] = 'nullable|string|max:255';
                    $rules['ayat_progress_tahfidz'] = 'nullable|integer|min:1';
                    break;
                case 'Kelas Tahsin':
                    $rules['ayat_progress'] = 'required|integer|min:1';
                    $rules['surat_progress'] = 'required|string|max:255';
                    break;
            }

            $validated = $request->validate($rules);

            DB::beginTransaction();

            // Prepare update data
            $updateData = ['last_progress_update' => now()];

            if (isset($validated['iqro_page'])) {
                $updateData['iqro_page'] = $validated['iqro_page'];
            }

            if (isset($validated['juz_progress'])) {
                $updateData['juz_progress'] = $validated['juz_progress'];
            }

            // Handle Tahfidz specific fields
            if (isset($validated['surat_progress_tahfidz'])) {
                $updateData['surat_progress'] = $validated['surat_progress_tahfidz'];
            }

            if (isset($validated['ayat_progress_tahfidz'])) {
                $updateData['ayat_progress'] = $validated['ayat_progress_tahfidz'];
            }

            // Handle Tahsin fields
            if (isset($validated['surat_progress'])) {
                $updateData['surat_progress'] = $validated['surat_progress'];
            }

            if (isset($validated['ayat_progress'])) {
                $updateData['ayat_progress'] = $validated['ayat_progress'];
            }

            if (isset($validated['notes'])) {
                $updateData['notes'] = $validated['notes'];
            }

            \Log::info('Update data prepared:', $updateData);

            // Update student
            $student->update($updateData);

            // Force refresh
            $student = $student->fresh();
            $student->refreshProgressCalculation();

            \Log::info('Student updated successfully', [
                'new_juz' => $student->juz_progress,
                'new_surat' => $student->surat_progress,
                'new_ayat' => $student->ayat_progress,
                'new_progress_percentage' => $student->progress_percentage
            ]);

            // Record history
            StudentHistory::recordProgressUpdate($student, $validated);

            DB::commit();

            return redirect()->route('admin.students')
                ->with('success', "Progress {$student->name} berhasil diperbarui! Progress: {$student->progress_percentage}%");

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Update progress error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    private function checkLevelCompletion(Student $student)
    {
        $isLevelComplete = match ($student->level) {
            'Iqro level1' => $student->iqro_page >= 60,
            'Iqro level2' => $student->iqro_page >= 155,
            'Kelas Tahfidz' => $student->juz_progress >= 30,
            'Kelas Tahsin' => $student->surat_progress === 'An-Nas',
            default => false
        };

        Log::info('Level completion check', [
            'level' => $student->level,
            'is_complete' => $isLevelComplete,
            'current_progress' => [
                'iqro_page' => $student->iqro_page,
                'juz_progress' => $student->juz_progress,
                'surat_progress' => $student->surat_progress,
                'ayat_progress' => $student->ayat_progress
            ]
        ]);

        if ($isLevelComplete) {
            return $this->handleLevelUp($student);
        }

        return 'progress_updated';
    }
    private function generateNextSpp(Student $student)
    {
        try {
            Log::info('=== GENERATE NEXT SPP START ===', [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'current_level' => $student->level,
                'current_status' => $student->current_status
            ]);

            if (!$student->isActive()) {
                Log::info('Student is not active, skipping next SPP generation', [
                    'student_status' => $student->current_status
                ]);
                return;
            }

            $dueDate = $student->getNextSppDueDate();

            if (!$dueDate) {
                Log::info('No next SPP due date calculated, skipping generation');
                return;
            }

            $monthYear = $dueDate->format('F Y');

            // CRITICAL CHECK: Ensure no duplicate SPP exists
            $existingSpp = SppPayment::where('student_id', $student->id)
                ->where('month_year', $monthYear)
                ->where('is_active', true)
                ->first();

            if ($existingSpp) {
                Log::warning('SPP already exists for this period, skipping generation', [
                    'existing_spp_id' => $existingSpp->id,
                    'month_year' => $monthYear
                ]);
                return;
            }

            // Calculate amount based on current level
            $amount = $this->calculateSppAmount($student->level);

            // Create new SPP
            $newSpp = SppPayment::create([
                'student_id' => $student->id,
                'month_year' => $monthYear,
                'amount' => $amount,
                'due_date' => $dueDate,
                'status' => 'Belum Lunas',
                'payment_status' => 'pending',
                'auto_generated' => true,
                'bill_generated_date' => now(),
                'is_active' => true
            ]);

            Log::info('=== GENERATE NEXT SPP SUCCESS ===', [
                'new_spp_id' => $newSpp->id,
                'student_name' => $student->name,
                'month_year' => $monthYear,
                'amount' => $amount,
                'due_date' => $dueDate->format('Y-m-d')
            ]);

        } catch (\Exception $e) {
            Log::error('=== GENERATE NEXT SPP ERROR ===', [
                'student_id' => $student->id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    // ==================== STUDENT HISTORY ====================
    public function studentHistory(Student $student)
    {
        try {
            $histories = $student->histories()
                ->with('recordedBy')
                ->orderBy('recorded_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return view('admin.students.history', compact('student', 'histories'));
        } catch (\Exception $e) {
            Log::error('Student History Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat history siswa.');
        }
    }

    // ==================== SPP MANAGEMENT ====================
    public function spp(Request $request)
    {
        try {
            $year = $request->get('year');
            $month = $request->get('month');
            $status = $request->get('status');
            $search = $request->get('search');
            $perPage = 10;

            $studentsQuery = Student::whereIn('current_status', ['active', 'completed', 'inactive'])
                ->with([
                    'sppPayments' => function ($query) use ($year, $month) {
                        $query->where('is_active', true);
                        if ($year && $year !== '') {
                            $query->whereYear('due_date', $year);
                        }

                        if ($month && $month !== '') {
                            $query->whereMonth('due_date', $month);
                        }

                        $query->orderBy('due_date', 'desc');
                    }
                ])
                ->when($search, function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%');
                });

            $allStudents = $studentsQuery->get()->map(function ($student) use ($status) {
                $filteredSppPayments = $student->sppPayments;

                if ($status && $status !== '') {
                    $filteredSppPayments = $filteredSppPayments->filter(function ($spp) use ($status) {
                        switch ($status) {
                            case 'paid':
                                return $spp->payment_status === 'paid';
                            case 'pending':
                                return $spp->payment_status === 'pending';
                            case 'overdue':
                                return $spp->payment_status === 'pending' && $spp->due_date < now();
                            default:
                                return true;
                        }
                    });
                }

                $latestSpp = $filteredSppPayments->first();
                $pendingSppCount = $filteredSppPayments->where('payment_status', 'pending')->count();
                $overdueSppCount = $filteredSppPayments->filter(function ($spp) {
                    return $spp->payment_status === 'pending' && $spp->due_date < now();
                })->count();
                $pendingAmount = $filteredSppPayments->where('payment_status', 'pending')->sum('amount');

                return [
                    'student' => $student,
                    'latest_spp' => $latestSpp,
                    'pending_count' => $pendingSppCount,
                    'overdue_count' => $overdueSppCount,
                    'pending_amount' => $pendingAmount,
                    'total_spp' => $filteredSppPayments->count(),
                    'paid_spp' => $filteredSppPayments->where('payment_status', 'paid')->count(),
                    'has_filtered_spp' => $filteredSppPayments->count() > 0,
                ];
            });

            // PERBAIKAN: Hanya filter students jika ada filter aktif
            if ($year || $month || $status) {
                $allStudents = $allStudents->filter(function ($item) {
                    return $item['has_filtered_spp'];
                });
            }

            // Manual pagination
            $currentPage = request()->get('page', 1);
            $total = $allStudents->count();
            $studentsWithSpp = $allStudents->slice(($currentPage - 1) * $perPage, $perPage)->values();

            $lastPage = ceil($total / $perPage);
            $paginationInfo = [
                'current_page' => (int) $currentPage,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'from' => $total > 0 ? ($currentPage - 1) * $perPage + 1 : 0,
                'to' => min($currentPage * $perPage, $total),
                'has_pages' => $total > $perPage,
                'has_prev' => $currentPage > 1,
                'has_next' => $currentPage < $lastPage,
                'prev_page' => $currentPage > 1 ? $currentPage - 1 : null,
                'next_page' => $currentPage < $lastPage ? $currentPage + 1 : null,
            ];

            $isSearchWithNoResults = ($search || $status || $year || $month) && $studentsWithSpp->isEmpty();

            $statuses = ['pending', 'paid', 'overdue'];
            $years = $this->getAvailableYears();

            $months = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];

            return view('admin.spp.index', compact(
                'studentsWithSpp',
                'paginationInfo',
                'statuses',
                'years',
                'months',
                'year',
                'month',
                'status',
                'search',
                'isSearchWithNoResults'
            ));
        } catch (\Exception $e) {
            Log::error('SPP Index Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat data SPP.');
        }
    }

    private function getAvailableYears()
    {
        try {
            $years = SppPayment::where('is_active', true)
                ->selectRaw('DISTINCT strftime("%Y", due_date) as year')
                ->whereNotNull('due_date')
                ->orderBy('year', 'desc')
                ->pluck('year')
                ->filter()
                ->map(function ($year) {
                    return (int) $year;
                });

            // Jika tidak ada data, return default years
            if ($years->isEmpty()) {
                $currentYear = date('Y');
                $years = collect([$currentYear, $currentYear - 1, $currentYear - 2]);
            }

            return $years;

        } catch (\Exception $e) {
            Log::warning('Error getting available years: ' . $e->getMessage());
            $currentYear = date('Y');
            return collect([$currentYear, $currentYear - 1, $currentYear - 2]);
        }
    }
    // ==================== MARK ALL SPP AS PAID - NEW METHOD ====================
    public function markAllSppPaid(Student $student)
    {
        try {
            Log::info('=== MARK ALL SPP PAID START ===', [
                'student_id' => $student->id,
                'student_name' => $student->name
            ]);

            // Get all pending SPP for this student
            $pendingSppPayments = SppPayment::where('student_id', $student->id)
                ->where('payment_status', 'pending')
                ->where('is_active', true)
                ->orderBy('due_date', 'asc')
                ->get();

            if ($pendingSppPayments->isEmpty()) {
                return redirect()->back()->with('info', 'Tidak ada SPP yang perlu dilunasi untuk ' . $student->name);
            }

            $updatedCount = 0;
            $totalAmount = 0;

            DB::beginTransaction();

            foreach ($pendingSppPayments as $spp) {
                $updated = $spp->update([
                    'payment_status' => 'paid',
                    'status' => 'Lunas',
                    'payment_date' => now(),
                ]);

                if ($updated) {
                    $updatedCount++;
                    $totalAmount += $spp->amount;

                    Log::info('SPP marked as paid', [
                        'spp_id' => $spp->id,
                        'month_year' => $spp->month_year,
                        'amount' => $spp->amount
                    ]);
                }
            }

            DB::commit();

            Log::info('=== MARK ALL SPP PAID SUCCESS ===', [
                'student_name' => $student->name,
                'updated_count' => $updatedCount,
                'total_amount' => $totalAmount
            ]);

            $message = "Berhasil melunasi {$updatedCount} SPP untuk {$student->name}. Total: Rp " . number_format($totalAmount, 0, ',', '.');

            return redirect()->back()->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('=== MARK ALL SPP PAID ERROR ===', [
                'student_id' => $student->id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()->with('error', 'Terjadi kesalahan saat melunasi SPP: ' . $e->getMessage());
        }
    }

    public function createSpp()
    {
        try {
            $students = Student::where('current_status', 'active')->orderBy('name')->get();
            return view('admin.spp.create', compact('students'));
        } catch (\Exception $e) {
            Log::error('Create SPP Error: ' . $e->getMessage());
            return redirect()->route('admin.spp')->with('error', 'Terjadi kesalahan saat memuat form SPP.');
        }
    }

    public function storeSpp(Request $request)
    {
        try {
            $validated = $request->validate([
                'student_id' => 'required|exists:students,id',
                'month_year' => 'required|string|max:20',
                'amount' => 'required|numeric|min:0|max:10000000',
                'due_date' => 'required|date|after_or_equal:today',
            ]);

            // Check for duplicate SPP
            $existingSpp = SppPayment::where('student_id', $validated['student_id'])
                ->where('month_year', $validated['month_year'])
                ->where('is_active', true)
                ->first();

            if ($existingSpp) {
                return redirect()->back()
                    ->with('error', 'SPP untuk siswa ini pada periode tersebut sudah ada.')
                    ->withInput();
            }

            SppPayment::create([
                'student_id' => $validated['student_id'],
                'month_year' => $validated['month_year'],
                'amount' => $validated['amount'],
                'due_date' => $validated['due_date'],
                'status' => 'Belum Lunas',
                'payment_status' => 'pending',
                'payment_date' => null,
                'auto_generated' => false,
                'is_active' => true,
            ]);

            return redirect()->route('admin.spp')->with('success', 'SPP berhasil ditambahkan!');

        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Store SPP Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan SPP.')->withInput();
        }
    }

    public function editSpp(SppPayment $sppPayment)
    {
        try {
            $students = Student::orderBy('name')->get();
            return view('admin.spp.edit', compact('sppPayment', 'students'));
        } catch (\Exception $e) {
            Log::error('Edit SPP Error: ' . $e->getMessage());
            return redirect()->route('admin.spp')->with('error', 'SPP tidak ditemukan.');
        }
    }

    public function sppDetail(Request $request, Student $student)
    {
        try {
            $year = $request->get('year');
            $month = $request->get('month');
            $status = $request->get('status');

            $sppQuery = $student->sppPayments()
                ->where('is_active', true);

            if ($year) {
                $sppQuery->whereYear('due_date', $year);
            }

            if ($month) {
                $sppQuery->whereMonth('due_date', $month);
            }

            if ($status) {
                switch ($status) {
                    case 'paid':
                        $sppQuery->where('payment_status', 'paid');
                        break;
                    case 'pending':
                        $sppQuery->where('payment_status', 'pending');
                        break;
                    case 'overdue':
                        $sppQuery->where('payment_status', 'pending')
                            ->where('due_date', '<', now());
                        break;
                    case 'upcoming':
                        $sppQuery->where('payment_status', 'pending')
                            ->where('due_date', '>=', now());
                        break;
                }
            }

            $sppPayments = $sppQuery->orderBy('due_date', 'desc')
                ->orderBy('created_at', 'desc')
                ->paginate(12);

            $availableYears = $this->getAvailableYearsForStudent($student);

            $months = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];

            $statusOptions = [
                'all' => 'Semua Status',
                'paid' => 'Lunas',
                'pending' => 'Pending',
                'overdue' => 'Terlambat',
            ];

            $stats = [
                'total_spp' => $student->sppPayments()->where('is_active', true)->count(),
                'paid_spp' => $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->count(),
                'pending_spp' => $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->count(),
                'overdue_spp' => $student->sppPayments()->where('payment_status', 'pending')->where('due_date', '<', now())->where('is_active', true)->count(),
                'upcoming_spp' => $student->sppPayments()->where('payment_status', 'pending')->where('due_date', '>=', now())->where('is_active', true)->count(),
                'pending_amount' => $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->sum('amount'),
                'paid_amount' => $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->sum('amount'),
            ];

            return view('admin.spp.detail', compact(
                'student',
                'sppPayments',
                'stats',
                'months',
                'statusOptions',
                'year',
                'month',
                'status'
            ))->with('years', $availableYears);
        } catch (\Exception $e) {
            Log::error('SPP Detail Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat detail SPP.');
        }
    }

    private function getAvailableYearsForStudent(Student $student)
    {
        try {
            // Check database driver
            $driver = config('database.default');
            $connection = config("database.connections.{$driver}.driver");

            if ($connection === 'sqlite') {
                // SQLite compatible query
                $years = $student->sppPayments()
                    ->where('is_active', true)
                    ->selectRaw("strftime('%Y', due_date) as year")
                    ->distinct()
                    ->orderBy('year', 'desc')
                    ->pluck('year')
                    ->filter() // Remove null values
                    ->map(function ($year) {
                        return (int) $year; // Convert to integer
                    });
            } else {
                // MySQL compatible query
                $years = $student->sppPayments()
                    ->where('is_active', true)
                    ->selectRaw('YEAR(due_date) as year')
                    ->distinct()
                    ->orderBy('year', 'desc')
                    ->pluck('year')
                    ->filter(); // Remove null values
            }

            // Jika tidak ada data SPP, tambahkan tahun sekarang
            if ($years->isEmpty()) {
                $years = collect([date('Y')]);
            }

            return $years;

        } catch (\Exception $e) {
            Log::warning('Error getting available years: ' . $e->getMessage());
            // Return default years jika ada error
            return collect([date('Y'), date('Y') - 1, date('Y') - 2]);
        }
    }
    public function getSuratByJuz($juz)
    {
        try {
            Log::info('=== GET SURAT BY JUZ START ===', ['juz' => $juz]);

            if (!$juz || !is_numeric($juz) || $juz < 1 || $juz > 30) {
                return response()->json([
                    'success' => false,
                    'message' => 'Juz tidak valid',
                    'data' => []
                ], 400);
            }

            $suratList = Student::getSuratByJuz((int) $juz);

            Log::info('Surat list retrieved', [
                'juz' => $juz,
                'surat_count' => count($suratList),
                'surat_list' => $suratList
            ]);

            return response()->json([
                'success' => true,
                'data' => $suratList,
                'juz' => (int) $juz
            ]);

        } catch (\Exception $e) {
            Log::error('Get Surat by Juz Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data surat',
                'data' => []
            ], 500);
        }
    }

    /**
     * API: Get Ayat list berdasarkan Juz dan Surat
     */
    public function getAyatBySurat(Request $request)
    {
        try {
            $juz = $request->get('juz');
            $surat = $request->get('surat');

            Log::info('=== GET AYAT BY SURAT START ===', [
                'juz' => $juz,
                'surat' => $surat
            ]);

            if (!$juz || !is_numeric($juz) || $juz < 1 || $juz > 30) {
                return response()->json([
                    'success' => false,
                    'message' => 'Juz tidak valid',
                    'data' => []
                ], 400);
            }

            if (!$surat) {
                return response()->json([
                    'success' => false,
                    'message' => 'Surat tidak valid',
                    'data' => []
                ], 400);
            }

            $ayatList = Student::getAyatBySurat((int) $juz, $surat);

            Log::info('Ayat list retrieved', [
                'juz' => $juz,
                'surat' => $surat,
                'ayat_count' => count($ayatList),
                'ayat_list' => array_slice($ayatList, 0, 5, true) // Show first 5 for debugging
            ]);

            return response()->json([
                'success' => true,
                'data' => $ayatList,
                'juz' => (int) $juz,
                'surat' => $surat
            ]);

        } catch (\Exception $e) {
            Log::error('Get Ayat by Surat Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data ayat',
                'data' => []
            ], 500);
        }
    }

    /**
     * API: Get semua data Tahfidz untuk JavaScript
     */
    public function getTahfidzData()
    {
        try {
            return response()->json([
                'success' => true,
                'data' => Student::TAHFIDZ_DATA,
                'juz_list' => Student::getJuzList()
            ]);

        } catch (\Exception $e) {
            Log::error('Get Tahfidz Data Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data tahfidz'
            ], 500);
        }
    }
}