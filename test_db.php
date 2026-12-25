<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$template = App\Models\WhatsappTemplate::find(15);
echo json_encode($template->toArray(), JSON_PRETTY_PRINT);
