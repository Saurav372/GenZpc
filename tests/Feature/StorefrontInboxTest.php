<?php

namespace Tests\Feature;

use App\Models\BuildInquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StorefrontInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_build_inquiry_validates_and_keeps_personal_details_private(): void
    {
        Mail::fake();
        $url = 'https://genzpc.com/build-inquiries';
        $data = ['name' => 'Example Person', 'contact' => 'broken', 'budget' => '90000', 'notes' => 'A quiet case', 'use' => 'GAMING'];
        $this->postJson($url, $data)->assertUnprocessable();
        $data['contact'] = '+91 98765 43210';
        $this->postJson($url, $data)->assertNoContent();
        $this->assertDatabaseCount('build_inquiries', 1);
        $this->assertSame($data['contact'], BuildInquiry::first()->contact);
        foreach (['contact', 'name', 'notes', 'budget'] as $key) {
            $this->assertNotSame($data[$key], DB::table('build_inquiries')->value($key));
        }
        Mail::assertNothingOutgoing();
    }

    public function test_newsletter_requests_are_idempotent_and_do_not_send_mail(): void
    {
        Mail::fake();
        $url = 'https://genzpc.com/newsletter';
        $this->postJson($url, ['email' => 'broken'])->assertUnprocessable();
        foreach (['subscriber@example.test', 'Subscriber@example.test'] as $email) {
            $this->postJson($url, compact('email'))->assertNoContent();
        }
        $this->assertDatabaseCount('newsletter_subscriptions', 1);
        $this->assertSame('subscriber@example.test', decrypt(DB::table('newsletter_subscriptions')->value('email')));
        Mail::assertNothingOutgoing();
    }
}
