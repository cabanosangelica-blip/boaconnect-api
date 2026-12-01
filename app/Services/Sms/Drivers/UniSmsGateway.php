<?php

namespace App\Services\Sms\Drivers;

use RuntimeException;
use Illuminate\Support\Facades\Http;

use App\Services\Sms\Contracts\SmsGateway;

class UniSmsGateway implements SmsGateway
{
    public function send(string $recipient, string $message): void
    {
        $config = config('sms.providers.unisms');

        if (empty($config['api_key'])) {
            throw new RuntimeException(
                'UniSMS API key is not configured.'
            );
        }

        if (empty($config['sender_id'])) {
            throw new RuntimeException(
                'UniSMS Sender ID is not configured.'
            );
        }

        $response = Http::withBasicAuth(
            $config['api_key'],
            ''
        )
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post(
                rtrim($config['base_url'], '/') . '/sms',
                [
                    'recipient' => $recipient,
                    'content' => $message,
                    'sender_id' => $config['sender_id'],
                ]
            );

        if ($response->failed()) {
            throw new RuntimeException(
                'UniSMS delivery request failed. HTTP status: '
                . $response->status()
            );
        }

        $result = $response->json();

        if (
            is_array($result) &&
            isset($result['message']['status']) &&
            $result['message']['status'] === 'failed'
        ) {
            throw new RuntimeException(
                'UniSMS rejected the SMS request.'
            );
        }
    }
}
