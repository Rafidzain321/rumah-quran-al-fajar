<?php
// database/migrations/2025_06_01_113914_add_progress_tracking_to_students_table.php
// FIXED VERSION - Semua kolom dibuat NULLABLE untuk menghindari constraint error

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->integer('iqro_page')->nullable()->comment('Halaman terakhir untuk Iqro level1 & level2');
            $table->integer('juz_progress')->nullable()->comment('Juz terakhir untuk Kelas Tahfidz');
            $table->integer('ayat_progress')->nullable()->comment('Ayat terakhir untuk Kelas Tahfidz & Tahsin');
            $table->string('surat_progress')->nullable()->comment('Surat terakhir untuk Kelas Tahfidz & Tahsin');

            $table->text('notes')->nullable()->comment('Catatan progress dari ustadz');
            $table->date('last_progress_update')->nullable()->comment('Tanggal terakhir update progress');
            
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'iqro_page', 
                'juz_progress', 
                'ayat_progress', 
                'surat_progress',
                'notes',
                'last_progress_update'
            ]);
        });
    }
};