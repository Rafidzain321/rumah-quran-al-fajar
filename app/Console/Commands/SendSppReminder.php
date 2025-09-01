<?php
// app/Console/Commands/SendSppReminder.php - UPDATED MESSAGE FORMAT
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SppPayment;
use Carbon\Carbon;
use App\Services\FontteWhatsAppService;
use Illuminate\Support\Facades\Log;

class SendSppReminder extends Command
{
    protected $signature = 'spp:reminder 
                           {--test : Test mode}
                           {--to= : Custom phone number for testing (e.g., 088271157163)}
                           {--service=fontte : WhatsApp service to use}';
    
    protected $description = 'Send SPP payment reminder via WhatsApp using Fonnte';

    private $whatsappService;

    public function __construct()
    {
        parent::__construct();
        $this->whatsappService = new FontteWhatsAppService();
    }

    public function handle()
    {
        $isTest = $this->option('test');
        $customTo = $this->option('to');
        $service = $this->option('service');
        
        $this->info('🚀 Starting SPP WhatsApp reminder with Fonnte...');
        
        if ($isTest) {
            return $this->runTestMode($customTo);
        }

        // Normal mode - kirim reminder ke orangtua yang SPP-nya jatuh tempo
        return $this->runNormalMode();
    }

    private function runTestMode($customTo = null)
    {
        $this->warn('🧪 TEST MODE - Testing Fontte WhatsApp connection');
        
        // Tentukan nomor tujuan test
        $testNumber = $customTo ?: '088271157163'; // Default ke nomor Anda
        
        $this->info("📱 Sending test message to: {$testNumber}");
        
        // Buat test message yang mirip dengan reminder asli
        $testMessage = $this->createTestMessage();
        
        // Kirim test message
        $result = $this->whatsappService->sendMessage($testNumber, $testMessage, [
            'typing' => true
        ]);

        if ($result['success']) {
            $this->info('✅ Test message sent successfully!');
            $this->info("📱 Check WhatsApp number {$testNumber} to confirm message received");
            $this->newLine();
            $this->info('📋 Test Details:');
            $this->table(
                ['Item', 'Value'],
                [
                    ['Target Number', $testNumber],
                    ['Service', 'Fontte'],
                    ['Message Length', strlen($testMessage) . ' characters'],
                    ['Status', 'SUCCESS'],
                    ['Timestamp', now()->format('Y-m-d H:i:s')]
                ]
            );
        } else {
            $this->error('❌ Test failed: ' . $result['error']);
            $this->newLine();
            $this->error('🔍 Troubleshooting:');
            $this->line('1. Check FONTTE_TOKEN in .env file');
            $this->line('2. Verify Fontte account balance');
            $this->line('3. Ensure phone number format is correct (082284007158)');
            $this->line('4. Check Fontte dashboard for any restrictions');
        }

        return Command::SUCCESS;
    }

    private function runNormalMode()
    {
        // Ambil SPP yang jatuh tempo H-3
        $threeDaysFromNow = Carbon::now()->addDays(3)->format('Y-m-d');
        
        $overduePayments = SppPayment::with(['student.parent'])
            ->where('payment_status', 'pending')
            ->where('is_active', true)
            ->whereDate('due_date', $threeDaysFromNow)
            ->get();

        if ($overduePayments->isEmpty()) {
            $this->info('✅ No SPP payments due in 3 days');
            return Command::SUCCESS;
        }

        $this->info("📋 Found {$overduePayments->count()} SPP payments due in 3 days");

        // Group by parent untuk efisiensi
        $groupedByParent = $overduePayments->groupBy('student.parent.id');
        
        $successCount = 0;
        $failedCount = 0;

        foreach ($groupedByParent as $parentId => $payments) {
            try {
                $result = $this->sendReminderToParent($payments);
                if ($result) {
                    $successCount++;
                } else {
                    $failedCount++;
                }
            } catch (\Exception $e) {
                $failedCount++;
                $this->error("Error for parent ID {$parentId}: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->info("📊 Reminder summary:");
        $this->table(
            ['Status', 'Count'],
            [
                ['Success', $successCount],
                ['Failed', $failedCount],
                ['Total Parents', $successCount + $failedCount]
            ]
        );

        return Command::SUCCESS;
    }

    private function createTestMessage()
    {
        return "🕌 *REMINDER SPP - RUMAH QURAN AL-FAJAR* 🕌\n\n" .
               "Assalamu'alaikum Wr. Wb. Bapak/Ibu orangtua murid,\n\n" .
               "🧪 *Ini adalah TEST MESSAGE dari sistem SPP Rumah Quran Al-Fajar.*\n\n" .
               "Berikut kami beritahukan infaq wajib yang belum dibayarkan:\n\n" .
               "👤 *Nama:* Test Student\n" .
               "📚 *Level:* Iqro level1\n" .
               "📅 *Bulan:* " . now()->format('F Y') . "\n" .
               "💰 *Jumlah:* Rp 100.000\n\n" .
               "📍 *Informasi Pembayaran:*\n" .
               "🏢 *Tempat:* Rumah Quran Al-Fajar\n" .
               "🕐 *Waktu:* Senin-Jumat ba'da Ashar\n" .
               "📞 *Kontak:* 088271157163 atau 081276749009\n\n" .
               "💳 Pembayaran dilakukan secara *tunai* di Rumah Quran.\n\n" .
               "Jazakallahu khairan,\n\n" .
               "Hormat kami,\n" .
               "Bendahara Rumah Quran Al-Fajar 🤲\n\n" .
               "_Pesan ini adalah TEST dari sistem otomatis_\n" .
               "_Waktu test: " . now()->format('d/m/Y H:i') . "_";
    }

    private function sendReminderToParent($payments)
    {
        $firstPayment = $payments->first();
        $parent = $firstPayment->student->parent;
        
        if (!$parent || !$parent->phone) {
            $this->error("No parent or phone for student: {$firstPayment->student->name}");
            return false;
        }

        // Buat pesan untuk semua anak dari orangtua ini
        $message = $this->createReminderMessage($parent, $payments);
        
        // Kirim via Fontte
        $result = $this->whatsappService->sendMessage($parent->phone, $message, [
            'typing' => true
        ]);

        if ($result['success']) {
            $this->info("✅ Reminder sent to {$parent->name} ({$parent->phone})");
            
            // Log success
            Log::info('SPP WhatsApp reminder sent successfully', [
                'parent_name' => $parent->name,
                'phone' => $parent->phone,
                'payments_count' => $payments->count(),
                'service' => 'Fontte'
            ]);
            
            return true;
        } else {
            $this->error("❌ Failed to send to {$parent->name}: {$result['error']}");
            return false;
        }
    }

    private function createReminderMessage($parent, $payments)
    {
        $message = "🕌 *REMINDER SPP - RUMAH QURAN AL-FAJAR* 🕌\n\n";
        $message .= "Assalamu'alaikum Wr. Wb. Bapak/Ibu orangtua murid,\n\n";
        $message .= "Berikut kami beritahukan infaq wajib yang belum dibayarkan:\n\n";
        
        // Loop untuk setiap anak yang punya tagihan
        foreach ($payments as $payment) {
            $student = $payment->student;
            $message .= "👤 *Nama:* {$student->name}\n";
            $message .= "📚 *Level:* {$student->level}\n";
            $message .= "📅 *Bulan:* {$payment->month_year}\n";
            $message .= "💰 *Jumlah:* Rp " . number_format($payment->amount, 0, ',', '.') . "\n";
            
            // Jika ada lebih dari 1 anak, beri separator
            if ($payments->count() > 1 && !$payment->is($payments->last())) {
                $message .= "\n" . str_repeat("━", 25) . "\n\n";
            }
        }
        
        $message .= "\n📍 *Informasi Pembayaran:*\n";
        $message .= "🏢 *Tempat:* Rumah Quran Al-Fajar\n";
        $message .= "🕐 *Waktu:* Senin-Jumat ba'da Ashar\n";
        $message .= "📞 *Kontak:* 088271157163 atau 081276749009\n\n";
        $message .= "💳 Pembayaran dilakukan secara *tunai* di Rumah Quran.\n\n";
        $message .= "Jazakallahu khairan,\n\n";
        $message .= "Hormat kami,\n";
        $message .= "Bendahara Rumah Quran Al-Fajar 🤲";

        return $message;
    }
}