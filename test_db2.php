<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$msg = App\Models\WhatsappMessage::where('whatsapp_template_id', 15)->latest()->first();
echo json_encode($msg->toArray(), JSON_PRETTY_PRINT);
