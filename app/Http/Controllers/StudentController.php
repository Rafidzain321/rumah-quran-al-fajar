<?php
// app/Http/Controllers/StudentController.php - FIXED VERSION
namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::with('parent')
            ->orderBy('created_at', 'desc')
            ->paginate(15);
            
        return view('admin.students.index', compact('students'));
    }

    public function create()
    {
        // Get existing orangtua users for dropdown
        $existingParents = User::where('role', 'orangtua')
            ->orderBy('name')
            ->get();
            
        return view('admin.students.create', compact('existingParents'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Student data
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'level' => 'required|in:Iqro level1,Iqro level2,Kelas Tahsin,Kelas Tahfidz',
            'birth_date' => 'required|date',
            'entry_date' => 'required|date',
            
            // Parent data
            'parent_name' => 'required|string|max:255',
            'parent_phone' => 'required|string|max:20',
            
            // Parent account options
            'parent_option' => 'required|in:existing,new',
            'existing_parent_id' => 'required_if:parent_option,existing|exists:users,id',
            'parent_username' => 'required_if:parent_option,new|string|max:255|unique:users,username',
            'parent_password' => 'required_if:parent_option,new|string|min:6',
        ]);

        DB::beginTransaction();
        
        try {
            // Handle parent user
            if ($validated['parent_option'] === 'existing') {
                // Use existing parent
                $parentUser = User::find($validated['existing_parent_id']);
                
                // Update parent phone if different
                if ($parentUser->phone !== $validated['parent_phone']) {
                    $parentUser->update(['phone' => $validated['parent_phone']]);
                }
            } else {
                // Create new parent user
                $parentUser = User::create([
                    'name' => $validated['parent_name'],
                    'username' => $validated['parent_username'],
                    'password' => Hash::make($validated['parent_password']),
                    'role' => 'orangtua',
                    'phone' => $validated['parent_phone'],
                ]);
            }

            // Create student
            $student = Student::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'level' => $validated['level'],
                'birth_date' => $validated['birth_date'],
                'entry_date' => $validated['entry_date'],
                'parent_name' => $validated['parent_name'],
                'parent_phone' => $validated['parent_phone'],
                'user_id' => $parentUser->id,
                'enrollment_date' => $validated['entry_date'],
                'current_status' => 'active',
                // Set initial progress based on level
                'iqro_page' => in_array($validated['level'], ['Iqro level1', 'Iqro level2']) ? 1 : null,
                'juz_progress' => $validated['level'] === 'Kelas Tahfidz' ? 1 : null,
                'ayat_progress' => in_array($validated['level'], ['Kelas Tahsin', 'Kelas Tahfidz']) ? 1 : null,
                'surat_progress' => in_array($validated['level'], ['Kelas Tahsin', 'Kelas Tahfidz']) ? 'Al-Fatihah' : null,
            ]);

            // Record enrollment history
            \App\Models\StudentHistory::create([
                'student_id' => $student->id,
                'type' => 'enrollment',
                'title' => 'Pendaftaran Siswa Baru',
                'description' => "Siswa terdaftar di level {$validated['level']}",
                'to_level' => $validated['level'],
                'recorded_date' => $validated['entry_date'],
                'recorded_by' => auth()->id(),
            ]);

            // Generate first SPP
            $this->generateInitialSpp($student);

            DB::commit();

            $message = "Siswa {$student->name} berhasil ditambahkan!";
            if ($validated['parent_option'] === 'new') {
                $message .= " Akun orangtua baru juga telah dibuat.";
            } else {
                $message .= " Ditambahkan ke akun orangtua yang sudah ada.";
            }

            return redirect()->route('admin.students')
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show(Student $student)
    {
        $student->load(['parent', 'sppPayments', 'histories.recordedBy']);
        
        return view('admin.students.show', compact('student'));
    }

    public function edit(Student $student)
    {
        $existingParents = User::where('role', 'orangtua')
            ->where('id', '!=', $student->user_id)
            ->orderBy('name')
            ->get();
            
        return view('admin.students.edit', compact('student', 'existingParents'));
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'level' => 'required|in:Iqro level1,Iqro level2,Kelas Tahsin,Kelas Tahfidz',
            'birth_date' => 'required|date',
            'entry_date' => 'required|date',
            'parent_name' => 'required|string|max:255',
            'parent_phone' => 'required|string|max:20',
            'current_status' => 'required|in:active,completed,inactive',
            
            // Optional: change parent
            'change_parent' => 'boolean',
            'new_parent_id' => 'required_if:change_parent,1|exists:users,id',
        ]);

        DB::beginTransaction();
        
        try {
            $oldLevel = $student->level;
            
            // Update student data
            $student->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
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
                \App\Models\StudentHistory::create([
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
                \App\Models\StudentHistory::create([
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

            DB::commit();

            return redirect()->route('admin.students')
                ->with('success', "Data siswa {$student->name} berhasil diperbarui!");

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function destroy(Student $student)
    {
        try {
            $studentName = $student->name;
            
            // Soft delete or hard delete based on your preference
            $student->delete();
            
            return redirect()->route('admin.students')
                ->with('success', "Siswa {$studentName} berhasil dihapus!");
                
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Generate initial SPP for new student
     */
    private function generateInitialSpp(Student $student)
    {
        $entryDate = $student->entry_date;
        $sppAmount = 100000; // Default SPP amount - you can make this configurable
        
        // Generate SPP for entry month
        \App\Models\SppPayment::create([
            'student_id' => $student->id,
            'amount' => $sppAmount,
            'due_date' => $entryDate->addDays(7), // Due 7 days after entry
            'month_year' => $entryDate->format('Y-m'),
            'payment_status' => 'pending',
            'status' => 'Belum Lunas',
            'auto_generated' => true,
            'bill_generated_date' => now(),
            'is_active' => true,
        ]);
    }

    /**
     * API endpoint to get parent's children (for AJAX)
     */
    public function getParentChildren(User $parent)
    {
        if ($parent->role !== 'orangtua') {
            return response()->json(['error' => 'User is not a parent'], 400);
        }
        
        $children = $parent->students()->select('id', 'name', 'level', 'current_status')->get();
        
        return response()->json($children);
    }

    /**
     * Bulk actions for students
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,graduate,delete',
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        $students = Student::whereIn('id', $validated['student_ids'])->get();
        $count = 0;

        DB::beginTransaction();
        
        try {
            foreach ($students as $student) {
                switch ($validated['action']) {
                    case 'activate':
                        $student->update(['current_status' => 'active']);
                        break;
                    case 'deactivate':
                        $student->update(['current_status' => 'inactive']);
                        break;
                    case 'graduate':
                        $student->update(['current_status' => 'completed']);
                        break;
                    case 'delete':
                        $student->delete();
                        break;
                }
                $count++;
            }

            DB::commit();
            
            return back()->with('success', "{$count} siswa berhasil diproses!");
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}