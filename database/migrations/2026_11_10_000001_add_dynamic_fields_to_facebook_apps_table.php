<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('facebook_apps', function (Blueprint $table) {
            $table->string('config_id')->nullable()->after('app_secret');
            $table->string('webhook_verify_token')->nullable()->after('config_id');
            $table->string('webhook_secret')->nullable()->after('webhook_verify_token');
            $table->string('webhook_url')->nullable()->after('webhook_secret');
            $table->string('client_token')->nullable()->after('webhook_url');
            $table->string('api_version', 20)->default('v20.0')->after('client_token');
            $table->boolean('is_default')->default(false)->after('is_active');
            $table->timestamp('last_webhook_received_at')->nullable()->after('updated_at');
        });

        // Populate initial values from existing config / env
        $envAppId = config('services.facebook.app_id');
        $envConfigId = config('services.whatsapp.config_id');
        $envClientToken = config('services.whatsapp.client_token');
        $defaultWebhookUrl = url('/facebook/webhook');

        $apps = DB::table('facebook_apps')->orderBy('id')->get();

        foreach ($apps as $index => $app) {
            $isDefault = ($app->app_id === $envAppId) || ($index === 0 && empty($envAppId));
            $verifyToken = 'postzy_fb_' . bin2hex(random_bytes(12));

            DB::table('facebook_apps')->where('id', $app->id)->update([
                'config_id' => $app->config_id ?? ($isDefault ? $envConfigId : null),
                'webhook_verify_token' => $app->webhook_verify_token ?? $verifyToken,
                'webhook_secret' => $app->webhook_secret ?? $app->app_secret,
                'webhook_url' => $app->webhook_url ?? $defaultWebhookUrl,
                'client_token' => $app->client_token ?? ($isDefault ? $envClientToken : null),
                'api_version' => $app->api_version ?? 'v20.0',
                'is_default' => $isDefault,
            ]);
        }

        // If no app was marked as default but apps exist, set the first active one as default
        if ($apps->isNotEmpty() && !DB::table('facebook_apps')->where('is_default', true)->exists()) {
            $firstId = DB::table('facebook_apps')->where('is_active', true)->value('id') ?? $apps->first()->id;
            DB::table('facebook_apps')->where('id', $firstId)->update(['is_default' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('facebook_apps', function (Blueprint $table) {
            $table->dropColumn([
                'config_id',
                'webhook_verify_token',
                'webhook_secret',
                'webhook_url',
                'client_token',
                'api_version',
                'is_default',
                'last_webhook_received_at',
            ]);
        });
    }
};
