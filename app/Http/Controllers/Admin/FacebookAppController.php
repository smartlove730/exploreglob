<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacebookApp;
use App\Services\DynamicFacebookConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookAppController extends Controller
{
    public function __construct(private readonly DynamicFacebookConfigService $configService)
    {
    }

    public function index()
    {
        $apps = FacebookApp::query()
            ->ownedBy(Auth::user())
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.facebook.apps.index', compact('apps'));
    }

    public function create()
    {
        $defaultWebhookUrl = url('/facebook/webhook');
        $defaultRedirectUri = url('/auth/facebook/callback');
        $generatedVerifyToken = 'postzy_fb_' . bin2hex(random_bytes(12));

        return view('admin.facebook.apps.create', compact('defaultWebhookUrl', 'defaultRedirectUri', 'generatedVerifyToken'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['user_id'] = Auth::id();

        // Defaults
        if (empty($data['webhook_verify_token'])) {
            $data['webhook_verify_token'] = 'postzy_fb_' . bin2hex(random_bytes(12));
        }

        if (empty($data['webhook_url'])) {
            $data['webhook_url'] = url('/facebook/webhook');
        }

        if (empty($data['webhook_secret'])) {
            $data['webhook_secret'] = $data['app_secret'];
        }

        if (empty($data['api_version'])) {
            $data['api_version'] = 'v20.0';
        }

        $isDefault = $request->boolean('is_default');

        // If this is the only app or explicitly set as default
        if ($isDefault || !FacebookApp::query()->exists()) {
            $data['is_default'] = true;
            FacebookApp::query()->update(['is_default' => false]);
        }

        $app = FacebookApp::create($data);

        // Dynamically apply configuration
        $this->configService->apply($app->fresh());

        return redirect()->route('admin.facebook.apps.index')->with('success', 'Facebook app added successfully and configuration updated.');
    }

    public function edit(FacebookApp $app)
    {
        $this->authorizeModel($app);

        return view('admin.facebook.apps.edit', compact('app'));
    }

    public function update(Request $request, FacebookApp $app): RedirectResponse
    {
        $this->authorizeModel($app);

        $data = $this->validateData($request, $app->id);

        // Keep existing secret if left empty on update
        if (empty($data['app_secret'])) {
            unset($data['app_secret']);
        }

        if (empty($data['webhook_secret'])) {
            if (isset($data['app_secret'])) {
                $data['webhook_secret'] = $data['app_secret'];
            } else {
                unset($data['webhook_secret']);
            }
        }

        if ($request->boolean('is_default')) {
            FacebookApp::query()->where('id', '!=', $app->id)->update(['is_default' => false]);
            $data['is_default'] = true;
        }

        $app->update($data);

        // Reapply configuration
        $this->configService->apply($app->fresh());

        return redirect()->route('admin.facebook.apps.index')->with('success', 'Facebook app updated successfully.');
    }

    public function destroy(FacebookApp $app): RedirectResponse
    {
        $this->authorizeModel($app);

        $wasDefault = $app->is_default;
        $app->delete();

        // If the deleted app was default, make the latest active app default
        if ($wasDefault) {
            $nextApp = FacebookApp::query()->where('is_active', true)->latest()->first();
            if ($nextApp) {
                $nextApp->update(['is_default' => true]);
            }
        }

        $this->configService->apply();

        return redirect()->route('admin.facebook.apps.index')->with('success', 'Facebook app deleted successfully.');
    }

    /**
     * Set the selected app as platform default.
     */
    public function setDefault(FacebookApp $app): RedirectResponse
    {
        $this->authorizeModel($app);

        $this->configService->setDefault($app);

        return redirect()->route('admin.facebook.apps.index')->with('success', "{$app->name} is now the default Facebook app.");
    }

    /**
     * Test webhook verification endpoint for the given app.
     */
    public function testWebhook(FacebookApp $app): RedirectResponse
    {
        $this->authorizeModel($app);

        $webhookUrl = $app->resolved_webhook_url;
        $verifyToken = $app->webhook_verify_token;

        if (!$verifyToken) {
            return back()->with('error', 'App does not have a webhook verify token configured.');
        }

        $testChallenge = 'test_postzy_' . bin2hex(random_bytes(4));

        try {
            $response = Http::timeout(5)->get($webhookUrl, [
                'hub_mode' => 'subscribe',
                'hub_verify_token' => $verifyToken,
                'hub_challenge' => $testChallenge,
            ]);

            if ($response->ok() && trim($response->body()) === $testChallenge) {
                $app->update(['last_webhook_received_at' => now()]);
                return back()->with('success', "Webhook verified successfully! The endpoint [{$webhookUrl}] responded with HTTP 200 and the expected challenge.");
            }

            return back()->with('error', "Webhook check failed: Status {$response->status()}, Response: " . substr($response->body(), 0, 100));
        } catch (\Throwable $e) {
            Log::warning('Manual webhook test failed', ['error' => $e->getMessage()]);
            return back()->with('error', "Could not connect to webhook URL: {$e->getMessage()}");
        }
    }

    private function validateData(Request $request, ?int $appId = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'app_id' => 'required|string|max:255|unique:facebook_apps,app_id,' . ($appId ?? 'NULL') . ',id',
            'app_secret' => $appId ? 'nullable|string|max:255' : 'required|string|max:255',
            'config_id' => 'nullable|string|max:255',
            'webhook_verify_token' => 'nullable|string|max:255',
            'webhook_secret' => 'nullable|string|max:255',
            'webhook_url' => 'nullable|url|max:2048',
            'client_token' => 'nullable|string|max:255',
            'api_version' => 'nullable|string|max:20',
            'redirect_uri' => 'required|url|max:2048',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
        ]) + [
            'is_active' => $request->boolean('is_active'),
            'is_default' => $request->boolean('is_default'),
        ];
    }

    private function authorizeModel(FacebookApp $app): void
    {
        if (!Auth::user()?->isAdmin() && $app->user_id !== Auth::id()) {
            abort(403);
        }
    }
}
