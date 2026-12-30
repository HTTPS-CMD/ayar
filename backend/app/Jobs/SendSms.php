<?php

namespace App\Jobs;

use App\Sms\SmsSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** SMS that may wait a few seconds (alerts, admin notices) go through the queue, so price collection never waits on the SMS provider. */
class SendSms implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    /** @param list<string> $tokens */
    public function __construct(public ?string $mobile, public string $template, public array $tokens, public bool $toAdmins = false) {}

    public function handle(SmsSender $sms): void
    {
        $this->toAdmins ? $sms->notifyAdmins($this->template, $this->tokens) : $sms->send($this->mobile, $this->template, $this->tokens);
    }
}
