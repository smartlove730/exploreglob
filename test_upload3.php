<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;

$account = WhatsappAccount::first();
$appId = config('services.whatsapp.app_id', config('services.facebook.app_id'));
$filePath = 'test.pdf';
$fileSize = filesize($filePath);
$mimeType = 'application/pdf';

$sessionUrl = "https://graph.facebook.com/{$account->api_version}/{$appId}/uploads";
$res1 = Http::withToken($account->access_token)->post($sessionUrl, [
    'file_length' => $fileSize,
    'file_type' => $mimeType,
    'file_name' => basename($filePath),
]);
$sessionId = $res1->json('id');

$fileData = file_get_contents($filePath);
$uploadUrl = "https://graph.facebook.com/{$account->api_version}/{$sessionId}";

// Try 3: withToken + withHeaders
$res3 = Http::withToken($account->access_token)
    ->withHeaders(['Authorization' => 'OAuth ' . $account->access_token, 'file_offset' => '0'])
    ->withBody($fileData, 'application/octet-stream')
    ->post($uploadUrl);
echo "Try 3 (withToken + withHeaders): " . $res3->body() . "\n";
