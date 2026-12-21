<?php

namespace App\Jobs;

use App\NotificationGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

class SendProof implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(private string $destination, private string $purpose, private string $code, private string $key) {}

    public function handle(): void
    {
        if ($this->purpose !== 'notice' && ! DB::table('verification_challenges')->where('id', $this->key)->whereNull('used_at')->where('expires_at', '>', now())->exists()) {
            return;
        }
        $mobile = str_starts_with($this->destination, '+');
        if ($mobile && ! app()->bound('foundation.whatsapp')) {
            throw new \RuntimeException('Missing WhatsApp adapter');
        }
        $gateway = $mobile ? app('foundation.whatsapp') : app(NotificationGateway::class);
        if (! $gateway instanceof NotificationGateway) {
            throw new \RuntimeException('Missing notification adapter');
        }
        $message = $this->purpose === 'notice' ? 'Your GenZpc account security details changed. Contact support if unexpected.' : 'GenZpc '.$this->purpose.' verification code: '.$this->code.'. Expires in five minutes. Never share it with staff.';
        $gateway->send($this->destination, $this->purpose, $message, $this->key);
    }
}
