<?php
// database/migrations/2024_01_01_000005_create_expenses_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->text('description')->nullable();

            $table->enum('category', ['wajib', 'tidak_wajib'])->default('tidak_wajib');
            $table->string('expense_type')->nullable(); 
            
            $table->timestamps();

            $table->index('category');
            $table->index('expense_type');
            $table->index('expense_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('expenses');
    }
};