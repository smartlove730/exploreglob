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

// UTILITY
createTemplate($account, 'UTILITY', 'test_util_123', [
    [
        'type' => 'BODY',
        'text' => 'This is a utility template test.'
    ]
]);

// AUTHENTICATION
createTemplate($account, 'AUTHENTICATION', 'test_auth_123', [
    [
        'type' => 'BODY',
        'text' => 'Your authentication code is {{1}}'
    ]
]);

