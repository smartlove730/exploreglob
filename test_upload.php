<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\WhatsappAccount;
use App\Services\WhatsappCloudApiService;

$account = WhatsappAccount::first();
if (!$account) {
    die("No account found\n");
}

$service = new WhatsappCloudApiService();

$filePath = 'test.pdf';
file_put_contents($filePath, 'dummy pdf content');

try {
    echo "Starting upload...\n";
    $handle = $service->uploadTemplateMedia($account, $filePath, 'application/pdf');
    echo "Success! Handle: $handle\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
