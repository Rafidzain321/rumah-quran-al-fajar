<?php
// database/migrations/2025_07_16_000001_fix_students_phone_nullable.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::table('students')
            ->whereNull('phone')
            ->orWhere('phone', '')
            ->update(['phone' => DB::raw('parent_phone')]);

        Schema::table('students', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('phone')->nullable(false)->change();
        });
    }
};