<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SMSService
{
    public function send($to, $message)
    {
        try {
            $api_token = env('SPARROW_SMS_TOKEN');
            $from = env('SPARROW_SMS_FROM', 'TheAlert');

            $response = Http::get('https://api.sparrowsms.com/v2/sms/', [
                'token' => $api_token,
                'from' => $from,
                'to' => $to,
                'text' => $message
            ]);

            $data = $response->json();

            if ($response->successful() && isset($data['response_code']) && $data['response_code'] == '200') {
                return ['success' => true, 'data' => $data];
            } else {
                Log::error('Sparrow SMS API failed', ['response' => $data]);

                // In local environment, allow proceeding for testing even if SMS token is invalid
                if (config('app.env') === 'local') {
                    return ['success' => true, 'data' => $data, 'local_notice' => 'Local mode: SMS mock passed'];
                }

                return ['success' => false, 'message' => $data['response'] ?? $data['message'] ?? 'Unknown error'];
            }
        } catch (\Exception $e) {
            Log::error('SMSService exception', ['error' => $e->getMessage()]);

            if (config('app.env') === 'local') {
                return ['success' => true, 'local_notice' => 'Local mode: SMS exception bypassed'];
            }

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
