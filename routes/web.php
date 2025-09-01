<?php
// routes/web.php - WITHOUT REGISTRATION ROUTES
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\MudirController;
use App\Http\Controllers\OrangtuaController;

/*
|--------------------------------------------------------------------------
| Web Routes 
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        switch ($user->role) {
            case 'admin':
                return redirect()->route('admin.dashboard');
            case 'mudir':
                return redirect()->route('mudir.dashboard');
            case 'orangtua':
                return redirect()->route('orangtua.spp');
        }
    }
    return redirect()->route('login');
});

// ==================== AUTH ROUTES (NO REGISTRATION) ====================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// REGISTRATION ROUTES REMOVED - Admin will create accounts

// ==================== ADMIN ROUTES ====================
Route::prefix('admin')->middleware(['auth'])->name('admin.')->group(function () {

    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // ========== STUDENTS MANAGEMENT ==========
    Route::get('/students', [AdminController::class, 'students'])->name('students');
    Route::get('/students/create', [AdminController::class, 'createStudent'])->name('students.create');
    Route::post('/students', [AdminController::class, 'storeStudent'])->name('students.store');
    Route::get('/students/{student}/edit', [AdminController::class, 'editStudent'])->name('students.edit');
    Route::put('/students/{student}', [AdminController::class, 'updateStudent'])->name('students.update');
    Route::delete('/students/{student}', [AdminController::class, 'deleteStudent'])->name('students.destroy');

    // Student History & Progress
    Route::get('/students/{student}/history', [AdminController::class, 'studentHistory'])->name('students.history');
    Route::post('/students/{student}/progress', [AdminController::class, 'updateProgress'])->name('students.update-progress');

    // ========== PARENT MANAGEMENT ==========
    Route::get('/parents', [ParentController::class, 'index'])->name('parents');
    Route::get('/parents/{parent}', [ParentController::class, 'show'])->name('parents.show');
    Route::get('/parents/{parent}/edit', [ParentController::class, 'edit'])->name('parents.edit');
    Route::put('/parents/{parent}', [ParentController::class, 'update'])->name('parents.update');
    Route::delete('/parents/{parent}', [ParentController::class, 'destroy'])->name('parents.destroy');

    // ========== SPP MANAGEMENT - UPDATED ==========
    Route::get('/spp', [AdminController::class, 'spp'])->name('spp');

    // SPP Detail dengan nama yang lebih unik
    Route::get('/spp/detail/{student}', [AdminController::class, 'sppDetail'])->name('spp.detail');

    // SPP Status Updates
    Route::patch('/spp/{sppPayment}/status', [AdminController::class, 'updateSppStatus'])->name('spp.update-status');

    // PERBAIKAN: Route baru untuk mark all SPP as paid
    Route::patch('/spp/{student}/mark-all-paid', [AdminController::class, 'markAllSppPaid'])->name('spp.mark-all-paid');

    // ========== DONATIONS MANAGEMENT ==========
    Route::get('/donations', [AdminController::class, 'donations'])->name('donations');
    Route::get('/donations/create', [AdminController::class, 'createDonation'])->name('donations.create');
    Route::post('/donations', [AdminController::class, 'storeDonation'])->name('donations.store');
    Route::get('/donations/{donation}/edit', [AdminController::class, 'editDonation'])->name('donations.edit');
    Route::put('/donations/{donation}', [AdminController::class, 'updateDonation'])->name('donations.update');
    Route::delete('/donations/{donation}', [AdminController::class, 'deleteDonation'])->name('donations.destroy');

    // ========== EXPENSES MANAGEMENT ==========
    Route::get('/expenses', [AdminController::class, 'expenses'])->name('expenses');
    Route::get('/expenses/create', [AdminController::class, 'createExpense'])->name('expenses.create');
    Route::post('/expenses', [AdminController::class, 'storeExpense'])->name('expenses.store');
    Route::get('/expenses/{expense}/edit', [AdminController::class, 'editExpense'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [AdminController::class, 'updateExpense'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [AdminController::class, 'deleteExpense'])->name('expenses.destroy');

    // ========== REPORTS MANAGEMENT ==========
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [AdminController::class, 'exportExcel'])->name('reports.export');
    Route::get('/reports/print', [AdminController::class, 'printReport'])->name('reports.print');
});

// ==================== ADMIN API ROUTES (AJAX) ====================
Route::prefix('admin/api')->middleware(['auth'])->name('admin.')->group(function () {

    // SPP Management APIs
    Route::post('/spp/generate-auto', [AdminController::class, 'generateAutoSpp'])->name('spp.generate-auto-api');
    Route::post('/spp/send-reminders', [AdminController::class, 'sendSppReminders'])->name('spp.send-reminders-api');
    Route::post('/spp', [AdminController::class, 'storeSpp'])->name('spp.store');
    Route::get('/spp/{sppPayment}/edit', [AdminController::class, 'editSpp'])->name('spp.edit');
    Route::put('/spp/{sppPayment}', [AdminController::class, 'updateSpp'])->name('spp.update');
    Route::delete('/spp/{sppPayment}', [AdminController::class, 'deleteSpp'])->name('spp.destroy');
    Route::post('/spp/{sppPayment}/update-status', [AdminController::class, 'updateSppStatusApi'])->name('spp.update-status-api');

    // Student Management APIs
    Route::get('/students/{student}/progress', [AdminController::class, 'getStudentProgress'])->name('student.progress-api');

    Route::get('/tahfidz/data', [AdminController::class, 'getTahfidzData'])->name('tahfidz.data');

    // WhatsApp Testing
    Route::post('/test-whatsapp-fonnte', [AdminController::class, 'testWhatsAppFonnte'])->name('test-whatsapp-fonnte');
});

// ==================== MUDIR ROUTES ====================
Route::prefix('mudir')->middleware(['auth'])->name('mudir.')->group(function () {

    // Dashboard
    Route::get('/dashboard', [MudirController::class, 'dashboard'])->name('dashboard');
    Route::get('/students', [MudirController::class, 'students'])->name('students');

    // Reports
    Route::get('/reports', [MudirController::class, 'reports'])->name('reports');
    Route::get('/reports/export', [MudirController::class, 'exportExcel'])->name('reports.export');
    Route::get('/reports/print', [MudirController::class, 'printReport'])->name('reports.print');
});

// ==================== ORANGTUA ROUTES ====================
Route::prefix('orangtua')->middleware(['auth'])->name('orangtua.')->group(function () {

    Route::get('/spp', [OrangtuaController::class, 'spp'])->name('spp');
    Route::get('/progress', [OrangtuaController::class, 'progress'])->name('progress');

    // Multiple Children Support
    Route::get('/student/{student}', [OrangtuaController::class, 'studentDetail'])->name('student-detail');
});

// ==================== ERROR HANDLING ====================
Route::fallback(function () {
    if (auth()->check()) {
        $user = auth()->user();
        $dashboardRoute = match ($user->role) {
            'admin' => 'admin.dashboard',
            'mudir' => 'mudir.dashboard',
            'orangtua' => 'orangtua.spp',
            default => 'login'
        };

        return redirect()->route($dashboardRoute)->with('warning', 'Halaman yang Anda cari tidak ditemukan.');
    }

    return redirect()->route('login')->with('error', 'Halaman tidak ditemukan.');
});

// ==================== DEBUG ROUTES (Development only) ====================
if (app()->environment('local', 'development')) {
    Route::get('/debug/routes', function () {
        $routes = collect(Route::getRoutes())->map(function ($route) {
            return [
                'method' => implode('|', $route->methods()),
                'uri' => $route->uri(),
                'name' => $route->getName(),
                'action' => $route->getActionName(),
            ];
        });

        return response()->json($routes);
    });

    Route::get('/debug/session', function () {
        return response()->json([
            'session_data' => session()->all(),
            'csrf_token' => csrf_token(),
            'user' => auth()->user(),
        ]);
    });

    Route::get('/debug/test-progress/{student}', function (\App\Models\Student $student) {
        // Test manual update progress
        $student->update([
            'juz_progress' => 12,
            'surat_progress' => 'Hud',
            'ayat_progress' => 15,
            'last_progress_update' => now()
        ]);

        // Force fresh dari database
        $student = $student->fresh();

        // Manual calculation
        $calculatedProgress = $student->getProgressPercentageAttribute();
        $description = $student->getProgressDescriptionAttribute();

        return response()->json([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'level' => $student->level,
            'raw_data_from_db' => [
                'juz_progress' => $student->juz_progress,
                'surat_progress' => $student->surat_progress,
                'ayat_progress' => $student->ayat_progress,
            ],
            'calculated_progress_percentage' => $calculatedProgress,
            'progress_description' => $description,
            'attribute_access' => [
                'progress_percentage' => $student->progress_percentage,
                'progress_description' => $student->progress_description
            ],
            'calculation_debug' => $student->debugTahfidzProgress(),
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    })->name('debug.test-progress');

    Route::get('/debug/refresh-all-progress', function () {
        $students = \App\Models\Student::where('current_status', 'active')->get();
        $results = [];

        foreach ($students as $student) {
            $oldProgress = $student->progress_percentage;
            $refreshResult = $student->refreshProgressCalculation();

            $results[] = [
                'id' => $student->id,
                'name' => $student->name,
                'level' => $student->level,
                'old_progress' => $oldProgress,
                'new_progress' => $refreshResult['progress_percentage'],
                'description' => $refreshResult['progress_description'],
                'changed' => $oldProgress != $refreshResult['progress_percentage']
            ];
        }

        return response()->json([
            'total_students' => count($results),
            'results' => $results,
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    })->name('debug.refresh-all');
}