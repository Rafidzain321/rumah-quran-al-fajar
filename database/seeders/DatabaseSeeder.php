<?php
// database/seeders/DatabaseSeeder.php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Seeding essential data for Rumah Quran Al-Fajar...');

        // Create Admin User
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Al-Fajar',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'phone' => '081234567890',
            ]
        );

        // Create Mudir User  
        $mudir = User::updateOrCreate(
            ['username' => 'mudir'],
            [
                'name' => 'Mudir Al-Fajar',
                'password' => Hash::make('mudir123'),
                'role' => 'mudir',
                'phone' => '081234567891',
            ]
        );

        $this->command->info('✅ Essential users created successfully!');
        $this->command->newLine();
        $this->command->info('📋 Login Credentials:');
        $this->command->info('👨‍💼 Admin: admin / admin123');
        $this->command->info('🏛️  Mudir: mudir / mudir123');
        $this->command->newLine();
        $this->command->info('ℹ️  Database is now ready for real data input!');
        $this->command->info('ℹ️  Orangtua dapat registrasi sendiri melalui halaman /register');
        $this->command->info('ℹ️  Admin dapat menambahkan siswa melalui dashboard admin');
    }
}