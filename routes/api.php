<?php

use App\Http\Controllers\Api\WhatsappApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.whatsapp.')->group(function () {
    Route::post('/send-whatsapp-template', [WhatsappApiController::class, 'sendTemplate'])
        ->middleware('throttle:60,1')
        ->name('templates.send');
});
