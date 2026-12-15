<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class ExternalMessagingService
{
    public function sendStatusToUser(User $user, string $message): void
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $user->phone);
        if ($phone === '') {
            return;
        }

        $this->sendSms($phone, $message);
        $this->sendWhatsapp($phone, $message);
    }

    private function sendSms(string $phone, string $message): void
    {
        $apiUrl = config('services.sms.api_url');
        $apiKey = config('services.sms.api_key');
        if (! is_string($apiUrl) || $apiUrl === '' || ! is_string($apiKey) || $apiKey === '') {
            return;
        }

        Http::withToken($apiKey)
            ->timeout(10)
            ->post($apiUrl, [
                'to' => $phone,
                'from' => config('services.sms.from'),
                'message' => $message,
            ]);
    }

    private function sendWhatsapp(string $phone, string $message): void
    {
        $apiUrl = config('services.whatsapp.api_url');
        $apiToken = config('services.whatsapp.api_token');
        if (! is_string($apiUrl) || $apiUrl === '' || ! is_string($apiToken) || $apiToken === '') {
            return;
        }

        Http::withToken($apiToken)
            ->timeout(10)
            ->post($apiUrl, [
                'sender' => config('services.whatsapp.sender'),
                'to' => $phone,
                'message' => $message,
            ]);
    }
}
