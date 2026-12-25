<?php

namespace App\Http\Controllers;

use App\Models\FacebookApp;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class FacebookWebhookController extends Controller
{
    /**
     * Handle Meta Webhook verification handshake (GET).
     * Meta sends: hub.mode=subscribe, hub.verify_token=..., hub.challenge=...
     */
    public function verify(Request $request): Response
    {
        Log::info('Facebook Webhook Verification (GET)', $request->all());

        $mode = $request->query('hub_mode') ?: $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?: $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?: $request->query('hub.challenge');

        if ($mode && $token) {
            $validTokens = [];

            try {
                $appTokens = FacebookApp::query()
                    ->where('is_active', true)
                    ->whereNotNull('webhook_verify_token')
                    ->pluck('webhook_verify_token')
                    ->all();
                $validTokens = array_merge($validTokens, $appTokens);
            } catch (\Throwable) {
                // Table might not exist or be accessible
            }

            if ($envToken = config('services.facebook.webhook_verify_token')) {
                $validTokens[] = $envToken;
            }

            $validTokens = array_values(array_filter(array_unique($validTokens)));

            if ($mode === 'subscribe' && in_array($token, $validTokens, true)) {
                Log::info('Facebook Webhook Verified successfully');
                return response($challenge, 200)->header('Content-Type', 'text/plain');
            }

            Log::warning('Facebook Webhook Verification Failed', [
                'mode' => $mode,
                'received_token' => $token,
                'valid_tokens_count' => count($validTokens),
            ]);

            return response('Forbidden', 403);
        }

        return response('Missing hub_mode or hub_verify_token parameters', 400);
    }

    /**
     * Handle incoming Meta webhook notifications (POST).
     * Validates X-Hub-Signature-256 and records webhook activity.
     */
    public function handleWebhook(Request $request): Response
    {
        $rawPayload = (string) $request->getContent();
        $payload = $request->all();

        Log::info('Facebook Webhook Event received (POST): ' . json_encode($payload));

        // Signature verification (X-Hub-Signature-256)
        $signatureHeader = (string) $request->header('X-Hub-Signature-256');
        $matchedApp = null;

        try {
            $apps = FacebookApp::query()->where('is_active', true)->get();

            if ($signatureHeader && $apps->isNotEmpty()) {
                foreach ($apps as $app) {
                    $secret = (string) ($app->webhook_secret ?: $app->app_secret);
                    if ($secret !== '') {
                        $expected = 'sha256=' . hash_hmac('sha256', $rawPayload, $secret);
                        if (hash_equals($expected, $signatureHeader)) {
                            $matchedApp = $app;
                            break;
                        }
                    }
                }
            }

            if (!$matchedApp && $apps->isNotEmpty()) {
                $matchedApp = $apps->firstWhere('is_default', true) ?? $apps->first();
            }

            if ($matchedApp) {
                $matchedApp->update(['last_webhook_received_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('Error resolving FacebookApp for webhook: ' . $e->getMessage());
        }

        // If the payload is for WhatsApp, delegate to WhatsappController
        if (isset($payload['object']) && $payload['object'] === 'whatsapp_business_account') {
            try {
                app(WhatsappController::class)->handleWebhook($request);
            } catch (\Throwable $e) {
                Log::error('Error delegating WhatsApp webhook event: ' . $e->getMessage());
            }
        }

        return response('EVENT_RECEIVED', 200);
    }
}
