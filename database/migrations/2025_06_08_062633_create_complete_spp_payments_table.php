<?php
// database/migrations/2025_06_02_create_complete_spp_payments_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Backup existing data if table exists
        $existingData = collect();
        if (Schema::hasTable('spp_payments')) {
            $existingData = DB::table('spp_payments')->get();
            Schema::dropIfExists('spp_payments');
        }
        
        // Create complete SPP payments table
        Schema::create('spp_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->date('payment_date')->nullable();
            $table->date('due_date');
            
            // Status fields - CONSISTENT
            $table->enum('status', ['Belum Lunas', 'Lunas'])->default('Belum Lunas');
            $table->enum('payment_status', ['pending', 'paid', 'overdue'])->default('pending');
            
            // SPP details
            $table->string('month_year', 50);
            $table->text('notes')->nullable();
            
            // Auto generation tracking
            $table->boolean('auto_generated')->default(false);
            $table->date('bill_generated_date')->nullable();
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['student_id', 'month_year'], 'spp_student_month_index');
            $table->index(['status', 'payment_status']);
            $table->index(['due_date', 'is_active']);
            $table->index('auto_generated');
        });
        
        // Restore data with proper status conversion
        foreach ($existingData as $record) {
            // Convert old status to new format
            $status = 'Belum Lunas';
            $paymentStatus = 'pending';
            
            if (isset($record->status)) {
                if (in_array($record->status, ['Lunas', 'paid'])) {
                    $status = 'Lunas';
                    $paymentStatus = 'paid';
                } elseif (in_array($record->status, ['Belum Bayar', 'Belum Lunas', 'pending'])) {
                    $status = 'Belum Lunas';
                    $paymentStatus = 'pending';
                }
            }
            
            DB::table('spp_payments')->insert([
                'id' => $record->id,
                'student_id' => $record->student_id,
                'amount' => $record->amount,
                'payment_date' => $record->payment_date,
                'due_date' => $record->due_date,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'month_year' => $record->month_year,
                'notes' => $record->notes ?? null,
                'auto_generated' => $record->auto_generated ?? false,
                'bill_generated_date' => $record->bill_generated_date ?? $record->created_at,
                'is_active' => $record->is_active ?? true,
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('spp_payments');
    }
};