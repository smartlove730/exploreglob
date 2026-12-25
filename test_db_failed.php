<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$msgs = App\Models\WhatsappMessage::where('status', 'failed')->latest()->limit(5)->get();
echo json_encode($msgs->toArray(), JSON_PRETTY_PRINT);
