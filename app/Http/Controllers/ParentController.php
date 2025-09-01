<?php
// app/Http/Controllers/ParentController.php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Student;
use App\Models\SppPayment;
use App\Models\StudentHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Routing\Controller;

class ParentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin')->except(['index', 'show', 'getSummary', 'export']);
    }

    /**
     * Display listing of parents with their children
     */
    public function index(Request $request)
    {
        try {
            $query = User::where('role', 'orangtua')
                ->withCount('students');

            // Search filter
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('username', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            // Children count filter
            if ($request->filled('children_count')) {
                $count = $request->children_count;
                if ($count === '0') {
                    $query->has('students', '=', 0);
                } elseif ($count === '1') {
                    $query->has('students', '=', 1);
                } elseif ($count === '2') {
                    $query->has('students', '=', 2);
                } elseif ($count === '3+') {
                    $query->has('students', '>=', 3);
                }
            }

            // Child status filter
            if ($request->filled('child_status')) {
                $status = $request->child_status;
                $query->whereHas('students', function($q) use ($status) {
                    $q->where('current_status', $status);
                });
            }

            $parents = $query->with(['students' => function($q) {
                $q->with('sppPayments')->orderBy('created_at', 'desc');
            }])->paginate(10);

            // Statistics
            $totalParents = User::where('role', 'orangtua')->count();
            $totalStudents = Student::count();
            $parentsWithMultipleChildren = User::where('role', 'orangtua')
                ->has('students', '>=', 2)
                ->count();
            $parentsWithoutChildren = User::where('role', 'orangtua')
                ->has('students', '=', 0)
                ->count();

            return view('admin.parents.index', compact(
                'parents',
                'totalParents',
                'totalStudents',
                'parentsWithMultipleChildren',
                'parentsWithoutChildren'
            ));

        } catch (\Exception $e) {
            Log::error('Parent Index Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memuat data orangtua.');
        }
    }

    /**
     * Display the specified parent with detailed information
     */
    public function show(User $parent)
    {
        try {
            if ($parent->role !== 'orangtua') {
                abort(404, 'Parent not found');
            }

            $parent->load([
                'students.sppPayments' => function($q) {
                    $q->where('is_active', true)->orderBy('due_date', 'desc');
                },
                'students.histories' => function($q) {
                    $q->with('recordedBy')->latest()->take(10);
                }
            ]);

            // Calculate family statistics
            $familyStats = [
                'total_children' => $parent->students->count(),
                'active_children' => $parent->students->where('current_status', 'active')->count(),
                'completed_children' => $parent->students->where('current_status', 'completed')->count(),
                'total_spp' => $parent->students->sum(function($student) {
                    return $student->sppPayments()->where('is_active', true)->count();
                }),
                'paid_spp' => $parent->students->sum(function($student) {
                    return $student->sppPayments()->where('payment_status', 'paid')->where('is_active', true)->count();
                }),
                'pending_amount' => $parent->students->sum(function($student) {
                    return $student->sppPayments()->where('payment_status', 'pending')->where('is_active', true)->sum('amount');
                }),
            ];

            // Payment rate calculation
            $familyStats['payment_rate'] = $familyStats['total_spp'] > 0 
                ? round(($familyStats['paid_spp'] / $familyStats['total_spp']) * 100, 1)
                : 100;

            return view('admin.parents.show', compact('parent', 'familyStats'));

        } catch (\Exception $e) {
            Log::error('Parent Show Error: ' . $e->getMessage());
            return redirect()->route('admin.parents')->with('error', 'Orangtua tidak ditemukan.');
        }
    }

    /**
     * Get parent data for editing
     */
    public function edit(User $parent)
    {
        try {
            if ($parent->role !== 'orangtua') {
                return response()->json(['error' => 'Parent not found'], 404);
            }

            return response()->json([
                'id' => $parent->id,
                'name' => $parent->name,
                'username' => $parent->username,
                'phone' => $parent->phone,
            ]);

        } catch (\Exception $e) {
            Log::error('Parent Edit Error: ' . $e->getMessage());
            return response()->json(['error' => 'Terjadi kesalahan'], 500);
        }
    }

    /**
     * Update the specified parent
     */
    public function update(Request $request, User $parent)
    {
        try {
            if ($parent->role !== 'orangtua') {
                return response()->json(['error' => 'Parent not found'], 404);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'username' => [
                    'required', 
                    'string', 
                    'max:255',
                    Rule::unique('users')->ignore($parent->id)
                ],
                'phone' => User::getPhoneValidationRules(),
                'password' => 'nullable|string|min:6',
            ], User::getPhoneValidationMessages());

            DB::beginTransaction();

            $updateData = [
                'name' => $validated['name'],
                'username' => $validated['username'],
                'phone' => $validated['phone'],
            ];

            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $parent->update($updateData);

            // Update parent info in all children records
            $parent->students()->update([
                'parent_name' => $validated['name'],
                'parent_phone' => $validated['phone'],
            ]);

            // Record history for each child
            foreach ($parent->students as $student) {
                StudentHistory::create([
                    'student_id' => $student->id,
                    'type' => 'parent_update',
                    'title' => 'Update Data Orangtua',
                    'description' => "Data orangtua diperbarui: {$validated['name']} ({$validated['phone']})",
                    'recorded_date' => now()->toDateString(),
                    'recorded_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data orangtua berhasil diperbarui'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Parent Update Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data orangtua'
            ], 500);
        }
    }

    /**
     * Remove the specified parent
     */
    public function destroy(User $parent)
    {
        try {
            if ($parent->role !== 'orangtua') {
                return response()->json(['error' => 'Parent not found'], 404);
            }

            // Check if parent has children
            if ($parent->students()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menghapus orangtua yang masih memiliki anak terdaftar'
                ], 400);
            }

            $parent->delete();

            return response()->json([
                'success' => true,
                'message' => 'Orangtua berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            Log::error('Parent Delete Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus orangtua'
            ], 500);
        }
    }

    /**
     * Transfer child to another parent
     */
    public function transferChild(Request $request)
    {
        try {
            $validated = $request->validate([
                'student_id' => 'required|exists:students,id',
                'new_parent_id' => 'required|exists:users,id',
            ]);

            $student = Student::find($validated['student_id']);
            $newParent = User::find($validated['new_parent_id']);

            if ($newParent->role !== 'orangtua') {
                return response()->json([
                    'success' => false,
                    'message' => 'User yang dipilih bukan orangtua'
                ], 400);
            }

            DB::beginTransaction();

            $oldParent = $student->parent;
            $oldParentName = $oldParent ? $oldParent->name : 'Unknown';
            
            // Update student's parent
            $student->update([
                'user_id' => $newParent->id,
                'parent_name' => $newParent->name,
                'parent_phone' => $newParent->phone,
            ]);

            // Record history
            StudentHistory::create([
                'student_id' => $student->id,
                'type' => 'parent_transfer',
                'title' => 'Transfer Orangtua',
                'description' => "Siswa dipindahkan dari {$oldParentName} ke {$newParent->name}",
                'recorded_date' => now()->toDateString(),
                'recorded_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Siswa {$student->name} berhasil dipindahkan ke orangtua {$newParent->name}"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Transfer Child Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mentransfer siswa'
            ], 500);
        }
    }

    /**
     * Bulk create parent accounts
     */
    public function bulkCreateParents(Request $request)
    {
        try {
            $validated = $request->validate([
                'parents' => 'required|array|min:1',
                'parents.*.name' => 'required|string|max:255',
                'parents.*.username' => 'required|string|max:255|unique:users,username',
                'parents.*.phone' => 'required|string|max:20',
                'parents.*.password' => 'required|string|min:6',
            ]);

            DB::beginTransaction();

            $created = 0;
            $errors = [];

            foreach ($validated['parents'] as $index => $parentData) {
                try {
                    User::create([
                        'name' => $parentData['name'],
                        'username' => $parentData['username'],
                        'password' => Hash::make($parentData['password']),
                        'role' => 'orangtua',
                        'phone' => $parentData['phone'],
                    ]);
                    $created++;
                } catch (\Exception $e) {
                    $errors[] = "Baris " . ($index + 1) . ": " . $e->getMessage();
                }
            }

            DB::commit();

            $message = "{$created} orangtua berhasil dibuat.";
            if (count($errors) > 0) {
                $message .= " Errors: " . implode(', ', $errors);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'created_count' => $created,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk Create Parents Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat akun orangtua'
            ], 500);
        }
    }

    /**
     * Get parent summary for reports
     */
    public function getSummary()
    {
        try {
            $totalParents = User::where('role', 'orangtua')->count();
            $totalStudents = Student::count();

            $summary = [
                'total_parents' => $totalParents,
                'parents_with_children' => User::where('role', 'orangtua')->has('students')->count(),
                'parents_without_children' => User::where('role', 'orangtua')->doesntHave('students')->count(),
                'average_children_per_parent' => $totalParents > 0 
                    ? round($totalStudents / $totalParents, 2) 
                    : 0,
                'by_children_count' => [
                    '1_child' => User::where('role', 'orangtua')->has('students', '=', 1)->count(),
                    '2_children' => User::where('role', 'orangtua')->has('students', '=', 2)->count(),
                    '3_children' => User::where('role', 'orangtua')->has('students', '=', 3)->count(),
                    '4_plus_children' => User::where('role', 'orangtua')->has('students', '>=', 4)->count(),
                ],
                'total_families' => User::where('role', 'orangtua')->has('students')->count(),
                'largest_family_size' => $this->getLargestFamilySize(),
                'newest_families' => $this->getNewestFamilies(),
                'family_payment_stats' => $this->getFamilyPaymentStats(),
            ];

            return response()->json($summary);

        } catch (\Exception $e) {
            Log::error('Parent Summary Error: ' . $e->getMessage());
            return response()->json(['error' => 'Terjadi kesalahan'], 500);
        }
    }

    /**
     * Export parent-children relationship
     */
    public function export(Request $request)
    {
        try {
            $format = $request->get('format', 'json');
            
            $parents = User::where('role', 'orangtua')
                ->with(['students.sppPayments' => function($q) {
                    $q->where('is_active', true);
                }])
                ->orderBy('name')
                ->get();

            $exportData = $parents->map(function($parent) {
                return [
                    'parent_name' => $parent->name,
                    'parent_username' => $parent->username,
                    'parent_phone' => $parent->phone,
                    'parent_created_at' => $parent->created_at->format('d/m/Y'),
                    'children_count' => $parent->students->count(),
                    'children_names' => $parent->students->pluck('name')->join(', '),
                    'children_levels' => $parent->students->pluck('level')->unique()->join(', '),
                    'total_spp_pending' => $parent->students->sum(function($student) {
                        return $student->sppPayments
                            ->where('payment_status', 'pending')
                            ->sum('amount');
                    }),
                    'total_spp_paid' => $parent->students->sum(function($student) {
                        return $student->sppPayments
                            ->where('payment_status', 'paid')
                            ->sum('amount');
                    }),
                    'active_children' => $parent->students->where('current_status', 'active')->count(),
                    'completed_children' => $parent->students->where('current_status', 'completed')->count(),
                    'inactive_children' => $parent->students->where('current_status', 'inactive')->count(),
                    'family_join_date' => $parent->students->min('created_at') 
                        ? $parent->students->min('created_at')->format('d/m/Y') 
                        : null,
                    'last_activity' => $parent->students->max('updated_at')
                        ? $parent->students->max('updated_at')->format('d/m/Y')
                        : null,
                ];
            });

            if ($format === 'excel') {
                // Here you would implement Excel export logic
                // For now, return JSON with Excel headers
                return response()->json($exportData, 200, [
                    'Content-Disposition' => 'attachment; filename="parent_export_' . date('Y-m-d') . '.json"'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $exportData,
                'total_records' => $exportData->count(),
                'export_date' => now()->format('d/m/Y H:i:s'),
                'summary' => [
                    'total_parents' => $parents->count(),
                    'total_children' => $parents->sum(function($p) { return $p->students->count(); }),
                    'parents_with_children' => $parents->filter(function($p) { return $p->students->count() > 0; })->count(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Parent Export Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat export data'
            ], 500);
        }
    }

    /**
     * Search parents for AJAX autocomplete
     */
    public function searchParents(Request $request)
    {
        try {
            $search = $request->get('q', '');
            
            $parents = User::where('role', 'orangtua')
                ->where(function($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                          ->orWhere('username', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%");
                })
                ->limit(10)
                ->get(['id', 'name', 'username', 'phone']);

            return response()->json([
                'success' => true,
                'data' => $parents->map(function($parent) {
                    return [
                        'id' => $parent->id,
                        'text' => "{$parent->name} ({$parent->username})",
                        'name' => $parent->name,
                        'username' => $parent->username,
                        'phone' => $parent->phone,
                    ];
                })
            ]);

        } catch (\Exception $e) {
            Log::error('Search Parents Error: ' . $e->getMessage());
            return response()->json(['success' => false], 500);
        }
    }

    /**
     * Get children of a specific parent
     */
    public function getChildren(User $parent)
    {
        try {
            if ($parent->role !== 'orangtua') {
                return response()->json(['error' => 'Not a parent'], 404);
            }

            $children = $parent->students()
                ->with(['sppPayments' => function($q) {
                    $q->where('is_active', true)->orderBy('due_date', 'desc');
                }])
                ->get();

            return response()->json([
                'success' => true,
                'data' => $children,
                'parent' => [
                    'id' => $parent->id,
                    'name' => $parent->name,
                    'phone' => $parent->phone,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get Children Error: ' . $e->getMessage());
            return response()->json(['success' => false], 500);
        }
    }

    // ==================== PRIVATE HELPER METHODS ====================

    private function getLargestFamilySize()
    {
        $largest = User::where('role', 'orangtua')
            ->withCount('students')
            ->orderBy('students_count', 'desc')
            ->first();

        return $largest ? $largest->students_count : 0;
    }

    private function getNewestFamilies()
    {
        return User::where('role', 'orangtua')
            ->has('students')
            ->withCount('students')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get(['id', 'name', 'created_at'])
            ->map(function($family) {
                return [
                    'name' => $family->name,
                    'children_count' => $family->students_count,
                    'joined' => $family->created_at->diffForHumans(),
                ];
            });
    }

    private function getFamilyPaymentStats()
    {
        $families = User::where('role', 'orangtua')
            ->has('students')
            ->withCount('students')
            ->get();

        $totalFamilies = $families->count();
        $familiesWithPendingPayments = 0;
        $totalPendingAmount = 0;

        foreach ($families as $family) {
            $pendingAmount = $family->students->sum(function($student) {
                return $student->sppPayments()
                    ->where('payment_status', 'pending')
                    ->where('is_active', true)
                    ->sum('amount');
            });

            if ($pendingAmount > 0) {
                $familiesWithPendingPayments++;
                $totalPendingAmount += $pendingAmount;
            }
        }

        return [
            'total_families' => $totalFamilies,
            'families_with_pending' => $familiesWithPendingPayments,
            'families_up_to_date' => $totalFamilies - $familiesWithPendingPayments,
            'total_pending_amount' => $totalPendingAmount,
            'average_pending_per_family' => $familiesWithPendingPayments > 0 
                ? round($totalPendingAmount / $familiesWithPendingPayments, 0)
                : 0,
        ];
    }
}