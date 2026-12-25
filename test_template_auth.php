<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;

$account = WhatsappAccount::first();

function createTemplate($account, $category, $name, $components) {
    $payload = [
        'name' => $name,
        'language' => 'en_US',
        'category' => $category,
        'components' => $components,
    ];
    $url = "https://graph.facebook.com/{$account->api_version}/{$account->business_account_id}/message_templates";
    $res = Http::withToken($account->access_token)->post($url, $payload);
    echo "Category: $category | Status: {$res->status()} | Body: {$res->body()}\n";
}

// AUTHENTICATION properly formatted
createTemplate($account, 'AUTHENTICATION', 'test_auth_234', [
    [
        'type' => 'BODY',
        'add_security_recommendation' => true
    ],
    [
        'type' => 'FOOTER',
        'code_expiration_minutes' => 5
    ],
    [
        'type' => 'BUTTONS',
        'buttons' => [
            [
                'type' => 'OTP',
                'otp_type' => 'COPY_CODE',
                'text' => 'Copy code'
            ]
        ]
    ]
]);

