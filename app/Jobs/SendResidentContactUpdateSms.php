<?php

namespace App\Jobs;

use App\Services\Sms\Factories\SmsGatewayFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendResidentContactUpdateSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        protected string $recipient,
        protected string $message
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        SmsGatewayFactory::make()->send(
            $this->recipient,
            $this->message
        );
    }
}