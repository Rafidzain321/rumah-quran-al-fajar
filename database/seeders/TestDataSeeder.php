<?php
// database/seeders/TestDataSeeder.php - BUAT FILE INI UNTUK TESTING

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SppPayment;
use App\Models\Donation;
use App\Models\Expense;
use App\Models\Student;
use Carbon\Carbon;

class TestDataSeeder extends Seeder
{
    public function run()
    {
        // Ambil siswa pertama untuk testing
        $student = Student::first();
        
        if (!$student) {
            $this->command->info('Tidak ada siswa. Buat siswa dulu.');
            return;
        }

        // Buat data SPP untuk tahun 2024, 2023, 2022
        $years = [2024, 2023, 2022];
        
        foreach ($years as $year) {
            for ($month = 1; $month <= 12; $month++) {
                SppPayment::create([
                    'student_id' => $student->id,
                    'amount' => 100000,
                    'payment_date' => Carbon::create($year, $month, 15),
                    'due_date' => Carbon::create($year, $month, 10),
                    'status' => 'Lunas',
                    'payment_status' => 'paid',
                    'month_year' => Carbon::create($year, $month, 1)->format('F Y'),
                    'auto_generated' => false,
                    'is_active' => true,
                    'created_at' => Carbon::create($year, $month, 15),
                    'updated_at' => Carbon::create($year, $month, 15),
                ]);
            }

            // Buat donasi untuk setiap tahun
            for ($i = 1; $i <= 5; $i++) {
                Donation::create([
                    'donor_name' => "Donatur Test $i",
                    'amount' => rand(50000, 500000),
                    'donation_date' => Carbon::create($year, rand(1, 12), rand(1, 28)),
                    'phone' => '08123456789',
                    'address' => 'Alamat Test',
                    'created_at' => Carbon::create($year, rand(1, 12), rand(1, 28)),
                    'updated_at' => Carbon::create($year, rand(1, 12), rand(1, 28)),
                ]);
            }

            // Buat pengeluaran untuk setiap tahun
            for ($i = 1; $i <= 3; $i++) {
                Expense::create([
                    'title' => "Pengeluaran Test $i Tahun $year",
                    'amount' => rand(25000, 200000),
                    'expense_date' => Carbon::create($year, rand(1, 12), rand(1, 28)),
                    'description' => "Pengeluaran testing untuk tahun $year",
                    'created_at' => Carbon::create($year, rand(1, 12), rand(1, 28)),
                    'updated_at' => Carbon::create($year, rand(1, 12), rand(1, 28)),
                ]);
            }
        }

        $this->command->info('Test data untuk tahun 2022, 2023, 2024 berhasil dibuat!');
    }
}