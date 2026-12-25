<?php

namespace App\Http\Controllers;

use App\Models\BuildInquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StorefrontInboxController extends Controller
{
    public function inquiry(Request $request): Response
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'contact' => ['required', 'string', 'max:254', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || (! filter_var($value, FILTER_VALIDATE_EMAIL) && ! preg_match('/^\+?(?:[\s()-]*\d){8,15}$/D', $value))) {
                    $fail('Enter an email address or phone number.');
                }
            }],
            'budget' => 'required|string|max:100',
            'notes' => 'nullable|string|max:2000',
            'use' => 'required|in:GAMING,CONTENT CREATION,WORKSTATION,UPGRADE',
        ]);
        $data['primary_use'] = $data['use'];
        unset($data['use']);
        BuildInquiry::create($data);

        return response()->noContent();
    }

    public function subscribe(Request $request): Response
    {
        $email = strtolower($request->validate(['email' => 'required|string|email:rfc|max:254'])['email']);
        DB::table('newsletter_subscriptions')->insertOrIgnore([
            'email_key' => hash_hmac('sha256', $email, config('app.key')),
            'email' => encrypt($email),
            'requested_at' => now(),
        ]);

        return response()->noContent();
    }
}
