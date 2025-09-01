<?php
// app/Http/Controllers/OrangtuaController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\SppPayment;
use App\Models\StudentHistory;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class OrangtuaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');

        $this->middleware(function ($request, $next) {
            if (!auth()->check() || auth()->user()->role !== 'orangtua') {
                return redirect()->route('login')->with('error', 'Access denied. Parent only.');
            }
            return $next($request);
        });
    }

    public function spp(Request $request)
    {
        $user = auth()->user();
        $students = Student::where('user_id', $user->id)->get();
        $studentIds = $students->pluck('id');

        $selectedStudentId = $request->get('student_id');

        if ($selectedStudentId && in_array($selectedStudentId, $studentIds->toArray())) {
            $studentIds = collect([$selectedStudentId]);
            $selectedStudent = Student::find($selectedStudentId);
        } else {
            $selectedStudent = null;
        }

        $sppPayments = SppPayment::whereIn('student_id', $studentIds)
            ->where('is_active', true)
            ->with('student')
            ->when($request->get('status'), function ($query) use ($request) {
                $query->where('payment_status', $request->get('status'));
            })
            ->when($request->get('year'), function ($query) use ($request) {
                $year = $request->get('year');
                $query->whereBetween('due_date', [
                    "{$year}-01-01",
                    "{$year}-12-31"
                ]);
            })
            ->orderBy('due_date', 'desc')
            ->paginate(15);

        // Statistics
        $sppPaidCount = SppPayment::whereIn('student_id', $studentIds)
            ->where('payment_status', 'paid')
            ->where('is_active', true)
            ->count();

        $sppPendingCount = SppPayment::whereIn('student_id', $studentIds)
            ->where('payment_status', 'pending')
            ->where('is_active', true)
            ->count();

        $totalSppAmount = SppPayment::whereIn('student_id', $studentIds)
            ->where('is_active', true)
            ->sum('amount');

        $totalPaidAmount = SppPayment::whereIn('student_id', $studentIds)
            ->where('payment_status', 'paid')
            ->where('is_active', true)
            ->sum('amount');

        // Group SPP by student for better display
        $sppByStudent = $sppPayments->groupBy('student_id');

        // FIXED: Get years compatible with both MySQL and SQLite
        $years = $this->getAvailableYears($studentIds);

        return view('orangtua.spp', compact(
            'students',
            'selectedStudent',
            'sppPayments',
            'sppByStudent',
            'sppPaidCount',
            'sppPendingCount',
            'totalSppAmount',
            'totalPaidAmount',
            'years'
        ));
    }

    /**
     * FIXED: Get available years compatible with SQLite and MySQL
     */
    private function getAvailableYears($studentIds)
    {
        // Check database driver
        $driver = config('database.default');
        $connection = config("database.connections.{$driver}.driver");

        if ($connection === 'sqlite') {
            // SQLite compatible query
            $years = SppPayment::whereIn('student_id', $studentIds)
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
            $years = SppPayment::whereIn('student_id', $studentIds)
                ->selectRaw('YEAR(due_date) as year')
                ->distinct()
                ->orderBy('year', 'desc')
                ->pluck('year')
                ->filter(); // Remove null values
        }

        return $years;
    }

    public function progress(Request $request)
    {
        $user = auth()->user();
        $students = Student::where('user_id', $user->id)->with('histories')->get();

        $selectedStudentId = $request->get('student_id');

        // If specific student selected, get detailed history
        $selectedStudent = null;
        $studentHistories = collect();

        if ($selectedStudentId) {
            $selectedStudent = $students->where('id', $selectedStudentId)->first();
            if ($selectedStudent) {
                $studentHistories = $selectedStudent->histories()
                    ->with('recordedBy')
                    ->orderByRecent()
                    ->paginate(20);
            }
        }

        return view('orangtua.progress', compact(
            'students',
            'selectedStudent',
            'studentHistories'
        ));
    }

    public function studentDetail(Student $student)
    {
        $user = auth()->user();

        // Check if this student belongs to the authenticated parent
        if ($student->user_id !== $user->id) {
            abort(403, 'Unauthorized access to student data');
        }

        // Get student's SPP payments
        $sppPayments = $student->sppPayments()
            ->where('is_active', true)
            ->orderBy('due_date', 'desc')
            ->take(12) // Last 12 months
            ->get();

        // Get student's learning history
        $histories = $student->histories()
            ->with('recordedBy')
            ->orderByRecent()
            ->take(20)
            ->get();

        // Statistics for this student
        $stats = [
            'total_spp' => $student->sppPayments()->where('is_active', true)->count(),
            'paid_spp' => $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->count(),
            'pending_spp' => $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->count(),
            'overdue_spp' => $student->sppPayments()->where('payment_status', 'pending')->where('due_date', '<', now())->where('is_active', true)->count(),
            'total_amount' => $student->sppPayments()->where('is_active', true)->sum('amount'),
            'paid_amount' => $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->sum('amount'),
            'pending_amount' => $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->sum('amount'),
        ];

        return view('orangtua.student-detail', compact(
            'student',
            'sppPayments',
            'histories',
            'stats'
        ));
    }
}