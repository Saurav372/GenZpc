<?php

namespace App;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;

class MailGateway implements NotificationGateway
{
    public function send(string $destination, string $purpose, string $message, string $key): void
    {
        if (! app(ReleaseReadiness::class)->mailConfigured()) {
            throw new \RuntimeException('Configure a private mail transport.');
        }
        if (ExecutionProfile::shared()) {
            if (app()->runningUnitTests()) {
                throw new DeliveryFailure(false);
            }
            try {
                $transport = Mail::mailer()->getSymfonyTransport();
                if (! $transport instanceof SmtpTransport) {
                    throw new DeliveryFailure(false);
                }
                $transport->start();
            } catch (DeliveryFailure $e) {
                throw $e;
            } catch (\Throwable) {
                throw new DeliveryFailure(true);
            }
        }
        $sent = Mail::raw($message, function (Message $mail) use ($destination) {
            $mail->to($destination)->subject('GenZpc account security');
        });
        if (! $sent) {
            throw new DeliveryFailure(false);
        }
    }
}
