<?php

namespace App\Services\Sms\Drivers;

use RuntimeException;
use Illuminate\Support\Facades\Http;
use App\Services\Sms\Contracts\SmsGateway;

class PhilSmsGateway implements SmsGateway
{
    public function send(
        string $recipient,
        string $message
    ): void {
        $config = config('sms.providers.philsms');

        if (empty($config['token'])) {
            throw new RuntimeException(
                'PhilSMS API token is not configured.'
            );
        }

        if (empty($config['sender_id'])) {
            throw new RuntimeException(
                'PhilSMS Sender ID is not configured.'
            );
        }

        $response = Http::withToken($config['token'])
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post(
                rtrim($config['base_url'], '/') . '/sms/send',
                [
                    'recipient' => $recipient,
                    'sender_id' => $config['sender_id'],
                    'type' => 'plain',
                    'message' => $message,
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'PhilSMS delivery failed. HTTP status: ' .
                $response->status()
            );
        }

        $result = $response->json();

        if (
            is_array($result) &&
            isset($result['status']) &&
            $result['status'] === 'error'
        ) {
            throw new RuntimeException(
                'PhilSMS rejected the SMS request.'
            );
        }
    }
}
