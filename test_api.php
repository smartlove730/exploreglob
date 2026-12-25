<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$account = \App\Models\WhatsappAccount::first();
$service = app(\App\Services\WhatsappCloudApiService::class);
$details = $service->getPhoneNumberDetails($account, '1249278534941075');
echo json_encode($details);
