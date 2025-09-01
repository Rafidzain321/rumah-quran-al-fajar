<?php
// app/Services/FontteWhatsAppService.php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FontteWhatsAppService
{
    private $token;
    private $baseUrl;

    public function __construct()
    {
        $this->token = config('services.fonnte.token');
        $this->baseUrl = 'https://api.fonnte.com';
    }

    /**
     * Send WhatsApp message via Fonnte
     */
    public function sendMessage($target, $message, $options = [])
    {
        try {
            // Format nomor telepon
            $target = $this->formatPhoneNumber($target);
            
            // Prepare data
            $data = [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62'
            ];

            // Add optional parameters
            if (isset($options['delay'])) {
                $data['delay'] = $options['delay'];
            }
            if (isset($options['schedule'])) {
                $data['schedule'] = $options['schedule'];
            }
            if (isset($options['typing'])) {
                $data['typing'] = $options['typing'];
            }

            // Send request
            $response = Http::withHeaders([
                'Authorization' => $this->token
            ])->post($this->baseUrl . '/send', $data);

            $result = $response->json();

            Log::info('Fonnte WhatsApp Response', [
                'target' => $target,
                'status' => $response->status(),
                'response' => $result
            ]);

            if ($response->successful() && isset($result['status']) && $result['status'] === true) {
                return [
                    'success' => true,
                    'message' => 'Message sent successfully',
                    'data' => $result
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $result['reason'] ?? 'Unknown error',
                    'data' => $result
                ];
            }

        } catch (\Exception $e) {
            Log::error('Fonnte WhatsApp Error', [
                'target' => $target,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send bulk messages
     */
    public function sendBulkMessages($targets, $message, $delay = '2-5')
    {
        try {
            // Prepare targets with names if available
            $formattedTargets = [];
            foreach ($targets as $target) {
                if (is_array($target)) {
                    $phone = $this->formatPhoneNumber($target['phone']);
                    $name = $target['name'] ?? 'Orangtua';
                    $formattedTargets[] = $phone . '|' . $name;
                } else {
                    $formattedTargets[] = $this->formatPhoneNumber($target);
                }
            }

            $data = [
                'target' => implode(',', $formattedTargets),
                'message' => $message,
                'delay' => $delay,
                'countryCode' => '62',
                'typing' => true
            ];

            $response = Http::withHeaders([
                'Authorization' => $this->token
            ])->post($this->baseUrl . '/send', $data);

            $result = $response->json();

            Log::info('Fonnte Bulk WhatsApp Response', [
                'targets_count' => count($formattedTargets),
                'status' => $response->status(),
                'response' => $result
            ]);

            return [
                'success' => $response->successful() && isset($result['status']) && $result['status'] === true,
                'data' => $result
            ];

        } catch (\Exception $e) {
            Log::error('Fonnte Bulk WhatsApp Error', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send dynamic/personalized messages
     */
    public function sendDynamicMessages($messages)
    {
        try {
            $data = [
                'data' => json_encode($messages),
                'sequence' => true // Kirim berurutan
            ];

            $response = Http::withHeaders([
                'Authorization' => $this->token
            ])->post($this->baseUrl . '/send', $data);

            $result = $response->json();

            Log::info('Fonnte Dynamic WhatsApp Response', [
                'messages_count' => count($messages),
                'response' => $result
            ]);

            return [
                'success' => $response->successful() && isset($result['status']) && $result['status'] === true,
                'data' => $result
            ];

        } catch (\Exception $e) {
            Log::error('Fonnte Dynamic WhatsApp Error', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Format phone number for Indonesian format
     */
    private function formatPhoneNumber($phone)
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Handle different formats
        if (substr($phone, 0, 1) === '0') {
            // 08xxx -> 628xxx
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            // Add 62 if not present
            $phone = '62' . $phone;
        }
        
        return $phone;
    }

    /**
     * Test connection
     */
    public function testConnection()
    {
        try {
            $testMessage = "🤖 Test koneksi WhatsApp dari Sistem Rumah Quran Al-Fajar\n\nWaktu: " . now()->format('d/m/Y H:i:s');
            
            // Test ke nomor Rumah Quran sendiri
            $result = $this->sendMessage('088271157163', $testMessage);
            
            return $result;
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}