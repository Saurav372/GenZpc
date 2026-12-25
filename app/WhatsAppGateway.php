<?php

namespace App;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class WhatsAppGateway implements NotificationGateway
{
    public function __construct(private readonly array $settings) {}

    public static function configured(array $settings): bool
    {
        foreach (['phone' => '/^[1-9][0-9]{5,24}$/D', 'version' => '/^v[1-9][0-9]*\.0$/D', 'token' => '/^\S+$/D', 'otp' => '/^[a-z0-9_]+$/D', 'notice' => '/^[a-z0-9_]+$/D', 'language' => '/^[a-z]{2,3}(_[A-Z]{2})?$/D'] as $k => $pattern) {
            if (! is_string($settings[$k] ?? null) || ! preg_match($pattern, $settings[$k])) {
                return false;
            }
        }

        return $settings['otp'] !== $settings['notice'];
    }

    public function send(string $destination, string $purpose, string $message, string $key): void
    {
        $s = $this->settings;
        if (! self::configured($s) || ! preg_match('/^\+[1-9][0-9]{7,14}$/D', $destination)) {
            throw new DeliveryFailure(false);
        }
        $template = ['name' => $s['notice'], 'language' => ['code' => $s['language']]];
        if ($purpose !== 'notice') {
            if (! preg_match('/verification code: ([0-9]{6})\./', $message, $m)) {
                throw new DeliveryFailure(false);
            }
            $parameters = [['type' => 'text', 'text' => $m[1]]];
            $template['name'] = $s['otp'];
            $template['components'] = [
                ['type' => 'body', 'parameters' => $parameters],
                ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $parameters],
            ];
        }
        try {
            $r = Http::withToken($s['token'])->acceptJson()->withoutRedirecting()->timeout(3)
                ->post("https://graph.facebook.com/{$s['version']}/{$s['phone']}/messages", [
                    'messaging_product' => 'whatsapp', 'to' => substr($destination, 1), 'type' => 'template', 'template' => $template,
                ]);
        } catch (Throwable) {
            throw new RuntimeException('WhatsApp submission status unknown');
        }
        if ($r->successful() && is_string($r->json('messages.0.id')) && $r->json('messages.0.id') !== '') {
            return;
        }
        if (in_array($r->status(), [400, 401, 403, 404, 422, 429], true) && is_array($r->json('error'))) {
            throw new DeliveryFailure($r->status() === 429, $r->status() === 429 ? 900 : 0);
        }
        throw new RuntimeException('WhatsApp submission status unknown');
    }
}
