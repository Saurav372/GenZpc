<?php

namespace App;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class MailGateway implements NotificationGateway
{
    public function send(string $destination, string $purpose, string $message, string $key): void
    {
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            throw new \RuntimeException('Configure a private mail transport.');
        }
        Mail::raw($message, function (Message $mail) use ($destination) {
            $mail->to($destination)->subject('GenZpc account security');
        });
    }
}
