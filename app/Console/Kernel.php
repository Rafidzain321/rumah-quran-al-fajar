<?php
// app/Console/Kernel.php - UPDATED WITH AUTO SPP GENERATION
namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // ⏰ Kirim pengingat SPP via WhatsApp setiap hari jam 09:00
        $schedule->command('spp:reminder')
                 ->dailyAt('09:00')
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // ⏰ Bersihkan sesi lama setiap minggu
        $schedule->command('session:clear-db')
                 ->weekly()
                 ->withoutOverlapping();
                 
        // ⏰ Backup database setiap hari jam 02:00 (opsional)
        $schedule->command('backup:database')
                 ->dailyAt('02:00')
                 ->withoutOverlapping()
                 ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }

    /**
     * The Artisan commands provided by your application.
     */
    protected $commands = [
        \App\Console\Commands\ClearSessionTable::class,
        \App\Console\Commands\SendSppReminder::class,
        \App\Console\Commands\GenerateAutoSpp::class,
        \App\Console\Commands\TestWhatsAppBusiness::class,
        \App\Console\Commands\SendSppReminderWA::class,
    ];
}