<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\WhatsappAutoReplyController;
use App\Http\Controllers\Admin\WhatsappCampaignController;
use App\Http\Controllers\Admin\WhatsappContactController;
use App\Http\Controllers\Admin\WhatsappDashboardController;
use App\Http\Controllers\Admin\WhatsappFrontendController;
use App\Http\Controllers\Admin\WhatsappPhoneNumberController;
use App\Http\Controllers\Admin\WhatsappSettingsController;
use App\Http\Controllers\Admin\WhatsappTemplateController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

Route::controller(MarketingController::class)->name('marketing.')->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/features', 'features')->name('features');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/about', 'about')->name('about');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', 'sendContact')->middleware('throttle:contact-form')->name('contact.send');
    Route::get('/privacy-policy', 'privacy')->name('privacy');
    Route::get('/terms-and-conditions', 'terms')->name('terms');
    Route::get('/data-deletion-instructions', 'dataDeletion')->name('data-deletion');
});

Route::permanentRedirect('/policy', '/privacy-policy')->name('policy');
Route::permanentRedirect('/terms', '/terms-and-conditions')->name('terms');
Route::permanentRedirect('/data-deletion', '/data-deletion-instructions')->name('data-deletion');
Route::permanentRedirect('/about-us', '/about')->name('about.alternate');

Route::redirect('/app/settings', '/admin/whatsapp/settings')->name('legacy.whatsapp.settings');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-email')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', fn () => redirect()->route('login'))->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:login')->name('admin.login.post');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('admin.whatsapp.dashboard'))->name('dashboard');
    Route::get('/admin', fn () => redirect()->route('admin.whatsapp.dashboard'))->name('admin.dashboard');

    Route::prefix('admin/whatsapp')->name('admin.whatsapp.')->group(function () {
        Route::get('/dashboard', [WhatsappDashboardController::class, 'index'])->name('dashboard');
        Route::redirect('/', '/admin/whatsapp/dashboard')->name('home');

        Route::get('/phone-numbers', [WhatsappPhoneNumberController::class, 'index'])->name('phone-numbers');
        Route::post('/phone-numbers/embedded-signup', [WhatsappPhoneNumberController::class, 'embeddedSignup'])->name('phone-numbers.embedded-signup');
        Route::post('/phone-numbers/sync', [WhatsappPhoneNumberController::class, 'syncStatus'])->name('phone-numbers.sync');
        Route::post('/phone-numbers/connect-inbox', [WhatsappPhoneNumberController::class, 'connectInbox'])->middleware('throttle:5,1')->name('phone-numbers.connect-inbox');
        Route::post('/phone-numbers/disconnect', [WhatsappPhoneNumberController::class, 'disconnect'])->name('phone-numbers.disconnect');
        Route::put('/phone-numbers/profile', [WhatsappPhoneNumberController::class, 'updateProfile'])->name('phone-numbers.profile.update');
        Route::post('/phone-numbers/activate', [WhatsappPhoneNumberController::class, 'activatePhone'])->middleware('throttle:5,1')->name('phone-numbers.activate');
        Route::post('/phone-numbers/register', [WhatsappPhoneNumberController::class, 'register'])->name('phone-numbers.register');
        Route::post('/phone-numbers/request-code', [WhatsappPhoneNumberController::class, 'requestCode'])->middleware('throttle:5,1')->name('phone-numbers.request-code');
        Route::post('/phone-numbers/verify-code', [WhatsappPhoneNumberController::class, 'verifyCode'])->middleware('throttle:5,1')->name('phone-numbers.verify-code');

        Route::get('/templates', [WhatsappTemplateController::class, 'index'])->name('templates');
        Route::get('/templates/create', [WhatsappTemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [WhatsappTemplateController::class, 'store'])->name('templates.store');
        Route::post('/templates/sync', [WhatsappTemplateController::class, 'sync'])->name('templates.sync');
        Route::post('/templates/send', [WhatsappTemplateController::class, 'send'])->name('templates.send');
        Route::get('/reports', [WhatsappTemplateController::class, 'reports'])->name('reports');
        Route::delete('/templates/{template}', [WhatsappTemplateController::class, 'destroy'])->name('templates.destroy');

        Route::get('/campaigns', [WhatsappCampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/create', [WhatsappCampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [WhatsappCampaignController::class, 'store'])->name('campaigns.store');
        Route::get('/campaigns/{campaign}/export', [WhatsappCampaignController::class, 'export'])->name('campaigns.export');
        Route::post('/campaigns/{campaign}/stop', [WhatsappCampaignController::class, 'stop'])->name('campaigns.stop');
        Route::post('/campaigns/{campaign}/force-batch', [WhatsappCampaignController::class, 'forceNextBatch'])->name('campaigns.force-batch');
        Route::delete('/campaigns/{campaign}', [WhatsappCampaignController::class, 'destroy'])->name('campaigns.destroy');

        Route::get('/contacts', [WhatsappContactController::class, 'index'])->name('contacts');
        Route::post('/contacts', [WhatsappContactController::class, 'store'])->name('contacts.store');
        Route::post('/contacts/import', [WhatsappContactController::class, 'import'])->name('contacts.import');
        Route::get('/contacts/sample', [WhatsappContactController::class, 'downloadSample'])->name('contacts.sample');
        Route::post('/contacts/groups', [WhatsappContactController::class, 'storeGroup'])->name('contacts.groups.store');
        Route::put('/contacts/groups/{group}', [WhatsappContactController::class, 'updateGroup'])->name('contacts.groups.update');
        Route::delete('/contacts/groups/{group}', [WhatsappContactController::class, 'destroyGroup'])->name('contacts.groups.destroy');
        Route::get('/contacts/groups/{group}/export', [WhatsappContactController::class, 'exportGroup'])->name('contacts.groups.export');
        Route::post('/contacts/bulk-groups', [WhatsappContactController::class, 'bulkAddGroups'])->name('contacts.bulk-groups');
        Route::delete('/contacts/bulk/destroy-all', [WhatsappContactController::class, 'destroyAll'])->name('contacts.destroyAll');
        Route::delete('/contacts/bulk/empty-trash', [WhatsappContactController::class, 'emptyTrash'])->name('contacts.emptyTrash');
        Route::put('/contacts/{contact}', [WhatsappContactController::class, 'update'])->name('contacts.update');
        Route::delete('/contacts/{contact}', [WhatsappContactController::class, 'destroy'])->name('contacts.destroy');
        Route::post('/contacts/{id}/restore', [WhatsappContactController::class, 'restoreContact'])->name('contacts.restore');
        Route::delete('/contacts/{id}/force', [WhatsappContactController::class, 'forceDeleteContact'])->name('contacts.forceDelete');

        Route::view('/conversations', 'admin.whatsapp.conversations')->name('conversations');
        Route::get('/api/conversations/updates', [WhatsappFrontendController::class, 'checkUpdates'])->name('api.conversations.updates');
        Route::get('/api/conversations', [WhatsappFrontendController::class, 'getConversations'])->name('api.conversations.index');
        Route::get('/api/conversations/{conversation}/messages', [WhatsappFrontendController::class, 'getMessages'])->name('api.conversations.messages');
        Route::post('/api/conversations/{conversation}/messages', [WhatsappFrontendController::class, 'sendMessage'])->name('api.conversations.send');
        Route::post('/api/conversations/{conversation}/react', [WhatsappFrontendController::class, 'sendReaction'])->name('api.conversations.react');

        Route::get('/settings', [WhatsappSettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [WhatsappSettingsController::class, 'update'])->name('settings.update');
        Route::get('/auto-reply', [WhatsappAutoReplyController::class, 'index'])->name('auto-reply.index');
        Route::post('/auto-reply', [WhatsappAutoReplyController::class, 'store'])->name('auto-reply.store');
        Route::put('/auto-reply/{rule}', [WhatsappAutoReplyController::class, 'update'])->name('auto-reply.update');
        Route::post('/auto-reply/{rule}/toggle', [WhatsappAutoReplyController::class, 'toggle'])->name('auto-reply.toggle');
        Route::delete('/auto-reply/{rule}', [WhatsappAutoReplyController::class, 'destroy'])->name('auto-reply.destroy');
        Route::delete('/auto-reply-logs/clear', [WhatsappAutoReplyController::class, 'clearLogs'])->name('auto-reply.clear-logs');
    });
});

Route::get('/whatsapp/webhook', [WhatsappController::class, 'verify'])->name('whatsapp.webhook');
Route::post('/whatsapp/webhook', [WhatsappController::class, 'handleWebhook']);
Route::get('/whatsapp/message/recieved', [WhatsappController::class, 'verify']);
Route::post('/whatsapp/message/recieved', [WhatsappController::class, 'handleWebhook']);

