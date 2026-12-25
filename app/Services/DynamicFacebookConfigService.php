<?php

namespace App\Services;

use App\Models\FacebookApp;
use Illuminate\Support\Facades\Schema;

class DynamicFacebookConfigService
{
    /**
     * Apply Facebook App configuration dynamically to Laravel runtime config.
     */
    public function apply(?FacebookApp $app = null): void
    {
        if (!$app && Schema::hasTable('facebook_apps')) {
            $app = FacebookApp::query()
                ->where('is_active', true)
                ->where('is_default', true)
                ->latest()
                ->first()
                ?? FacebookApp::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
        }

        if (!$app) {
            return;
        }

        $appSecret = (string) $app->app_secret;
        $webhookSecret = (string) ($app->webhook_secret ?: $appSecret);
        $webhookUrl = (string) ($app->webhook_url ?: url('/facebook/webhook'));
        $apiVersion = (string) ($app->api_version ?: 'v20.0');

        config([
            'services.facebook.app_id' => (string) $app->app_id,
            'services.facebook.app_secret' => $appSecret,
            'services.facebook.client_id' => (string) $app->app_id,
            'services.facebook.client_secret' => $appSecret,
            'services.facebook.redirect_uri' => (string) $app->redirect_uri,
            'services.facebook.redirect' => (string) $app->redirect_uri,
            'services.facebook.config_id' => (string) ($app->config_id ?? ''),
            'services.facebook.webhook_verify_token' => (string) ($app->webhook_verify_token ?? ''),
            'services.facebook.webhook_secret' => $webhookSecret,
            'services.facebook.webhook_url' => $webhookUrl,
            'services.facebook.client_token' => (string) ($app->client_token ?? ''),
            'services.facebook.api_version' => $apiVersion,
        ]);

        // If WhatsApp credentials are empty or shared with Facebook, synchronize them
        if (!config('services.whatsapp.app_id') || config('services.whatsapp.app_id') === config('services.facebook.app_id')) {
            config([
                'services.whatsapp.app_id' => (string) $app->app_id,
                'services.whatsapp.app_secret' => $appSecret,
            ]);
        }

        if ($app->config_id) {
            config(['services.whatsapp.config_id' => (string) $app->config_id]);
        }

        if ($app->client_token) {
            config(['services.whatsapp.client_token' => (string) $app->client_token]);
        }
    }

    /**
     * Mark an app as the platform default and immediately reapply configuration.
     */
    public function setDefault(FacebookApp $app): void
    {
        FacebookApp::query()->where('id', '!=', $app->id)->update(['is_default' => false]);
        $app->update([
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->apply($app->fresh());
    }

    /**
     * Get the currently active / default Facebook App.
     */
    public function getActiveApp(): ?FacebookApp
    {
        if (!Schema::hasTable('facebook_apps')) {
            return null;
        }

        return FacebookApp::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->first()
            ?? FacebookApp::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }
}
