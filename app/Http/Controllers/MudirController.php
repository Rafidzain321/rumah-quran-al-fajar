<?php
// app/Http/Controllers/MudirController.php - FIXED FOR DATA LOADING
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\SppPayment;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Routing\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;

class MudirController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');

        $this->middleware(function ($request, $next) {
            if (!auth()->check() || auth()->user()->role !== 'mudir') {
                return redirect()->route('login')->with('error', 'Access denied. Mudir only.');
            }
            return $next($request);
        });
    }

    public function dashboard()
    {
        try {
            // FIXED: Use exact same logic as AdminController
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

            // Total dari tabel lain - FIXED: Use payment_status instead of status
            try {
                $totalSppPaid = SppPayment::where('payment_status', 'paid')->sum('amount') ?? 0;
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

            // Students by Level - FIXED: Same as admin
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

            // SPP Statistics - FIXED: Use payment_status consistently
            try {
                $sppLunas = SppPayment::where('payment_status', 'paid')->count() ?? 0;
                $sppBelumBayar = SppPayment::where('payment_status', 'pending')->count() ?? 0;
            } catch (\Exception $e) {
                Log::warning('Error getting SPP stats: ' . $e->getMessage());
                $sppLunas = 0;
                $sppBelumBayar = 0;
            }

            // Monthly Income for Chart (12 months) - FIXED: Use payment_status
            $monthlyIncome = array_fill(0, 12, 0);

            try {
                for ($i = 11; $i >= 0; $i--) {
                    $month = Carbon::now()->subMonths($i);
                    $income = SppPayment::where('payment_status', 'paid')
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

            // Recent Students and Donations
            $recentStudents = collect();
            $recentDonations = collect();

            try {
                $recentStudents = Student::latest()->take(5)->get();
            } catch (\Exception $e) {
                Log::warning('Error getting recent students: ' . $e->getMessage());
            }

            try {
                $recentDonations = Donation::latest()->take(5)->get();
            } catch (\Exception $e) {
                Log::warning('Error getting recent donations: ' . $e->getMessage());
            }

            return view('mudir.dashboard', compact(
                'totalStudents',
                'totalActiveStudents',
                'totalCompletedStudents',
                'totalSppPaid',
                'totalDonations',
                'totalExpenses',
                'totalRegistered',
                'totalCash',
                'studentsByLevel',
                'monthlyIncome',
                'sppLunas',
                'sppBelumBayar',
                'recentStudents',
                'recentDonations'
            ));

        } catch (\Exception $e) {
            Log::error('Mudir Dashboard Error: ' . $e->getMessage());

            // Return dengan semua variabel default jika terjadi error
            return view('mudir.dashboard', [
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
                'monthlyIncome' => array_fill(0, 12, 0),
                'sppLunas' => 0,
                'sppBelumBayar' => 0,
                'recentStudents' => collect(),
                'recentDonations' => collect()
            ])->with('error', 'Dashboard dimuat dengan data kosong. Error: ' . $e->getMessage());
        }
    }

    public function students(Request $request)
    {
        try {
            $status = $request->get('status', 'active');

            $students = Student::with(['parent', 'histories'])
                ->when($status === 'active', function ($query) {
                    $query->where('current_status', Student::STATUS_ACTIVE);
                })
                ->when($status === 'completed', function ($query) {
                    $query->where('current_status', Student::STATUS_COMPLETED);
                })
                ->when($status === 'inactive', function ($query) {
                    $query->where('current_status', Student::STATUS_INACTIVE);
                })
                ->when($request->get('search'), function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->get('search') . '%')
                        ->orWhere('level', 'like', '%' . $request->get('search') . '%');
                })
                ->when($request->get('level'), function ($query) use ($request) {
                    $query->where('level', $request->get('level'));
                })
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            $isSearchWithNoResults = (request('search') || request('level')) && $students->isEmpty();
            $totalActiveStudents = Student::where('current_status', Student::STATUS_ACTIVE)->count();
            $totalCompletedStudents = Student::where('current_status', Student::STATUS_COMPLETED)->count();
            $totalInactiveStudents = Student::where('current_status', Student::STATUS_INACTIVE)->count();

            return view('mudir.students', compact(
                'students',
                'status',
                'totalActiveStudents',
                'totalCompletedStudents',
                'totalInactiveStudents',
                'isSearchWithNoResults'
            ));
        } catch (\Exception $e) {
            Log::error('Mudir Students Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat data siswa.');
        }
    }

    public function reports(Request $request)
    {
        try {
            $month = $request->get('month');
            $year = $request->get('year', date('Y'));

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

            $sppPayments = $sppQuery->with('student')->get();
            $donations = $donationQuery->get();
            $expenses = $expenseQuery->get();

            // Calculate totals
            $totalIncome = $sppPayments->sum('amount') + $donations->sum('amount');
            $totalExpenses = $expenses->sum('amount');
            $cashBalance = $totalIncome - $totalExpenses;

            // Period text for display
            $periodText = $month ?
                "Bulan " . date('F', mktime(0, 0, 0, $month, 1)) . " " . $year :
                "Tahun " . $year;

            $totalStudents = Student::count();

            // SPP Stats
            $sppStats = [
                'paid' => SppPayment::where('payment_status', 'paid')->count(),
                'pending' => SppPayment::where('payment_status', 'pending')->count(),
            ];

            // Data untuk chart bulanan
            $monthlyDonations = [];
            $monthlySpp = [];

            for ($i = 1; $i <= 12; $i++) {
                $monthPadded = str_pad($i, 2, '0', STR_PAD_LEFT);

                $donationAmount = Donation::whereRaw("strftime('%Y-%m', donation_date) = ?", ["{$year}-{$monthPadded}"])
                    ->sum('amount');
                $monthlyDonations[$i] = $donationAmount;

                $sppAmount = SppPayment::where('payment_status', 'paid')
                    ->whereRaw("strftime('%Y-%m', payment_date) = ?", ["{$year}-{$monthPadded}"])
                    ->sum('amount');
                $monthlySpp[$i] = $sppAmount;
            }

            // Data untuk chart
            $monthlyData = [];
            for ($i = 1; $i <= 12; $i++) {
                $monthPadded = str_pad($i, 2, '0', STR_PAD_LEFT);

                $monthlyIncome = SppPayment::where('payment_status', 'paid')
                    ->where('is_active', true)
                    ->whereRaw("strftime('%Y-%m', payment_date) = ?", ["{$year}-{$monthPadded}"])
                    ->sum('amount') +
                    Donation::whereRaw("strftime('%Y-%m', donation_date) = ?", ["{$year}-{$monthPadded}"])
                        ->sum('amount');

                $monthlyExpense = Expense::whereRaw("strftime('%Y-%m', expense_date) = ?", ["{$year}-{$monthPadded}"])
                    ->sum('amount');

                $monthlyData[] = [
                    'month' => Carbon::create()->month($i)->format('M'),
                    'income' => $monthlyIncome,
                    'expense' => $monthlyExpense,
                    'balance' => $monthlyIncome - $monthlyExpense
                ];
            }

            return view('mudir.reports', compact(
                'totalStudents',
                'totalIncome',
                'totalExpenses',
                'cashBalance',
                'sppStats',
                'monthlyDonations',
                'monthlySpp',
                'monthlyData',
                'sppPayments',
                'donations',
                'expenses',
                'month',
                'year',
                'periodText'
            ));
        } catch (\Exception $e) {
            Log::error('Mudir Reports Error: ' . $e->getMessage());
            return view('mudir.reports')->with('error', 'Terjadi kesalahan saat memuat laporan.');
        }
    }

    // Export Excel - FIXED FOR SQLITE
    public function exportExcel(Request $request)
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
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Keuangan Mudir');

            $currentRow = 1;

            // ==================== HEADER ====================
            $sheet->setCellValue('A' . $currentRow, 'LAPORAN KEUANGAN RUMAH QURAN AL-FAJAR (MUDIR)');
            $sheet->mergeCells('A' . $currentRow . ':E' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => '28A745']]
            ]);
            $currentRow++;

            $sheet->setCellValue('A' . $currentRow, "Periode: {$periodDisplay}");
            $sheet->mergeCells('A' . $currentRow . ':E' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'D4EDDA']]
            ]);
            $currentRow++;

            $sheet->setCellValue('A' . $currentRow, "Tanggal Export: " . date('d F Y'));
            $sheet->mergeCells('A' . $currentRow . ':E' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'F5F5F5']]
            ]);
            $currentRow += 2;

            // ==================== DETAIL SPP RINGKAS ====================
            $sheet->setCellValue('A' . $currentRow, 'PEMBAYARAN SPP');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => '17A2B8']]
            ]);
            $currentRow++;

            // Header SPP
            $sheet->setCellValue('A' . $currentRow, 'Periode');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah SPP');
            $sheet->setCellValue('C' . $currentRow, 'Total Bayar (Rp)');

            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'B3E5FC']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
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
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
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
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'E1F5FE']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
            ]);
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $currentRow += 2;

            // ==================== DETAIL DONASI RINGKAS ====================
            $sheet->setCellValue('A' . $currentRow, 'DONASI');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'FFC107']]
            ]);
            $currentRow++;

            // Header Donasi
            $sheet->setCellValue('A' . $currentRow, 'Periode');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah Donasi');
            $sheet->setCellValue('C' . $currentRow, 'Total Donasi (Rp)');

            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF8E1']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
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
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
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
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF8E1']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
            ]);
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $currentRow += 2;

            // ==================== DETAIL PENGELUARAN RINGKAS ====================
            $sheet->setCellValue('A' . $currentRow, 'PENGELUARAN');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'DC3545']]
            ]);
            $currentRow++;

            // Header Pengeluaran
            $sheet->setCellValue('A' . $currentRow, 'Periode');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah Transaksi');
            $sheet->setCellValue('C' . $currentRow, 'Total Pengeluaran (Rp)');

            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'F8D7DA']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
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
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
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
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'F8D7DA']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
            ]);
            $sheet->getStyle('C' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
            $currentRow += 3;

            // ==================== RINGKASAN KEUANGAN ====================
            $sheet->setCellValue('A' . $currentRow, 'RINGKASAN KEUANGAN');
            $sheet->mergeCells('A' . $currentRow . ':C' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => '28A745']]
            ]);
            $currentRow++;

            // Header ringkasan
            $sheet->setCellValue('A' . $currentRow, 'Keterangan');
            $sheet->setCellValue('B' . $currentRow, 'Jumlah (Rp)');
            $sheet->setCellValue('C' . $currentRow, 'Status');
            $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'D4EDDA']],
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]]
            ]);
            $currentRow++;

            // Data ringkasan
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
                    'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
                    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT]
                ];

                if ($index >= 2) { // Total rows
                    $style['font'] = ['bold' => true];
                    if ($index == 4) { // Saldo kas row
                        $style['fill'] = ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => $balance >= 0 ? 'D1ECF1' : 'F8D7DA']];
                    } else {
                        $style['fill'] = ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF3CD']];
                    }
                }

                $sheet->getStyle('A' . $currentRow . ':C' . $currentRow)->applyFromArray($style);

                // Format kolom B sebagai number
                if ($index < 4) {
                    $sheet->getStyle('B' . $currentRow)->getNumberFormat()->setFormatCode('#,##0');
                }

                $currentRow++;
            }

            // Auto-size columns
            foreach (range('A', 'C') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            // Set filename
            $filename = "Laporan_Keuangan_Mudir_Ringkas_{$periodDisplay}_" . date('dmY_His') . ".xlsx";

            // Create writer and download
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

            // Set headers for download
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            $writer->save('php://output');
            exit;

        } catch (\Exception $e) {
            Log::error('Mudir Export Excel Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error export: ' . $e->getMessage());
        }
    }

    // Print Report - FIXED FOR SQLITE
    public function printReport(Request $request)
    {
        try {
            $month = $request->get('month');
            $year = $request->get('year');

            // Handle "all years" option
            $isAllYears = ($year === 'all');
            if ($isAllYears) {
                $year = null; // Set null untuk semua tahun
            } else {
                $year = $year ?: date('Y'); // Default ke tahun ini jika kosong
            }

            $sppQuery = SppPayment::where('payment_status', 'paid');
            $donationQuery = Donation::query();
            $expenseQuery = Expense::query();

            if (!$isAllYears && $year) {
                if ($month) {
                    // Filter bulanan
                    $monthPadded = str_pad($month, 2, '0', STR_PAD_LEFT);
                    $sppQuery->whereRaw("strftime('%Y-%m', payment_date) = ?", ["{$year}-{$monthPadded}"]);
                    $donationQuery->whereRaw("strftime('%Y-%m', donation_date) = ?", ["{$year}-{$monthPadded}"]);
                    $expenseQuery->whereRaw("strftime('%Y-%m', expense_date) = ?", ["{$year}-{$monthPadded}"]);
                } else {
                    // Filter tahunan
                    $sppQuery->whereRaw("strftime('%Y', payment_date) = ?", [$year]);
                    $donationQuery->whereRaw("strftime('%Y', donation_date) = ?", [$year]);
                    $expenseQuery->whereRaw("strftime('%Y', expense_date) = ?", [$year]);
                }
            }
            // Jika $isAllYears = true, tidak ada filter (ambil semua data)

            $sppPayments = $sppQuery->with('student')->get();
            $donations = $donationQuery->get();
            $expenses = $expenseQuery->get();

            $totalIncome = $sppPayments->sum('amount') + $donations->sum('amount');
            $totalExpenses = $expenses->sum('amount');
            $cashBalance = $totalIncome - $totalExpenses;

            // Generate period text
            if ($isAllYears) {
                $periodText = 'Semua Periode (Laporan Lengkap)';
            } elseif ($month) {
                $periodText = Carbon::create()->month($month)->format('F') . ' ' . $year;
            } else {
                $periodText = 'Tahun ' . $year;
            }

            return view('mudir.reports.print', compact(
                'sppPayments',
                'donations',
                'expenses',
                'totalIncome',
                'totalExpenses',
                'cashBalance',
                'periodText',
                'year',
                'month',
                'isAllYears'
            ));
        } catch (\Exception $e) {
            Log::error('Mudir Print Report Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat halaman print.');
        }
    }
}