<?php
// database/migrations/2025_09_01_023619_add_is_active_to_spp_payments_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::table('spp_payments', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('notes');
        });

        DB::table('spp_payments')->update(['is_active' => true]);
    }

    public function down()
    {
        Schema::table('spp_payments', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
