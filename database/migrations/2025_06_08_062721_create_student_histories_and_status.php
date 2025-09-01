<?php
// database/migrations/2025_06_08_062721_create_student_histories_and_status.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::create('student_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->enum('type', ['level_up', 'progress_update', 'class_completion', 'enrollment', 'parent_change', 'parent_update', 'parent_transfer'])->default('progress_update');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('from_level')->nullable();
            $table->string('to_level')->nullable();
            $table->json('progress_data')->nullable();
            $table->date('recorded_date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            $table->index(['student_id', 'recorded_date']);
            $table->index('type');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->enum('current_status', ['active', 'completed', 'inactive'])->nullable()->default('active');
            $table->date('last_level_change')->nullable();
            $table->json('completed_levels')->nullable();
            $table->date('enrollment_date')->nullable();
            
            $table->index(['current_status', 'level']);
        });

        try {
            DB::statement("UPDATE students SET enrollment_date = entry_date WHERE enrollment_date IS NULL");
            DB::statement("UPDATE students SET current_status = 'active' WHERE current_status IS NULL");
            DB::statement("UPDATE students SET completed_levels = '[]' WHERE completed_levels IS NULL");
        } catch (\Exception $e) {
            \Log::warning('Could not update existing student data: ' . $e->getMessage());
        }
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['current_status', 'last_level_change', 'completed_levels', 'enrollment_date']);
        });

        Schema::dropIfExists('student_histories');
    }
};