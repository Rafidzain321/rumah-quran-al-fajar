<?php
// database/migrations/2024_01_01_000002_create_students_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            $table->string('phone');
            $table->enum('level', ['Iqro level1', 'Iqro level2', 'Kelas Tahsin', 'Kelas Tahfidz'])->default('Iqro level1');
            $table->string('progress')->default('Al-Imran : 12');
            $table->date('birth_date');
            $table->date('entry_date');
            $table->string('parent_name');
            $table->string('parent_phone');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Relasi ke users (orangtua)
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('students');
    }
};