<?php
// database/migrations/2025_07_15_fix_students_phone_column.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        try {
            if (Schema::hasColumn('students', 'phone')) {
                DB::statement("UPDATE students SET phone = parent_phone WHERE phone IS NULL OR phone = ''");

                Schema::table('students', function (Blueprint $table) {
                    $table->string('phone')->nullable()->change();
                });
            }
        } catch (\Exception $e) {
            Schema::table('students', function (Blueprint $table) {
                if (Schema::hasColumn('students', 'phone')) {
                    $table->dropColumn('phone');
                }
            });

            Schema::table('students', function (Blueprint $table) {
                $table->string('phone')->nullable()->after('name');
            });

            DB::statement("UPDATE students SET phone = parent_phone WHERE phone IS NULL");
        }
    }

    public function down()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('phone')->nullable(false)->change();
        });
    }
};