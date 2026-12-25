<?php

namespace Tests\Feature;

use App\Models\FacebookApp;
use App\Models\User;
use App\Services\FacebookGraphService;
use App\Services\InstagramService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FacebookAppConfigurationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_test@example.com'],
            ['name' => 'Admin Test', 'password' => bcrypt('password'), 'role' => 'admin', 'is_admin' => true]
        );

        $this->customer = User::firstOrCreate(
            ['email' => 'customer_test@example.com'],
            ['name' => 'Customer Test', 'password' => bcrypt('password'), 'role' => 'customer', 'is_admin' => false]
        );
    }

    public function test_admin_can_view_facebook_apps(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.facebook.apps.index'));
        $response->assertStatus(200);
        $response->assertSee('Facebook &amp; Meta Apps', false);
    }

    public function test_admin_can_create_facebook_app_with_config_id_and_webhook_fields(): void
    {
        $appId = 'app_' . bin2hex(random_bytes(6));
        $verifyToken = 'test_token_' . bin2hex(random_bytes(4));

        $response = $this->actingAs($this->admin)->post(route('admin.facebook.apps.store'), [
            'name' => 'Test Meta App Dynamic',
            'app_id' => $appId,
            'app_secret' => 'test_secret_123',
            'config_id' => '987654321',
            'webhook_verify_token' => $verifyToken,
            'webhook_secret' => 'webhook_secret_xyz',
            'webhook_url' => 'https://postzy.webzy.co.in/facebook/webhook',
            'client_token' => 'client_token_abc',
            'api_version' => 'v20.0',
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_default' => 1,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.facebook.apps.index'));

        $this->assertDatabaseHas('facebook_apps', [
            'app_id' => $appId,
            'config_id' => '987654321',
            'webhook_verify_token' => $verifyToken,
            'is_default' => 1,
        ]);

        // Verify runtime config was dynamically updated
        $this->assertSame($appId, config('services.facebook.app_id'));
        $this->assertSame('987654321', config('services.facebook.config_id'));
        $this->assertSame($verifyToken, config('services.facebook.webhook_verify_token'));
    }

    public function test_admin_can_update_facebook_app(): void
    {
        $app = FacebookApp::create([
            'user_id' => $this->admin->id,
            'name' => 'Original App',
            'app_id' => 'orig_' . bin2hex(random_bytes(4)),
            'app_secret' => 'original_secret',
            'config_id' => '111111',
            'webhook_verify_token' => 'token_111',
            'webhook_url' => 'https://postzy.webzy.co.in/facebook/webhook',
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_active' => true,
            'is_default' => false,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.facebook.apps.update', $app), [
            'name' => 'Updated App Name',
            'app_id' => $app->app_id,
            'config_id' => '222222',
            'webhook_verify_token' => 'token_222',
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_active' => 1,
            'is_default' => 0,
        ]);

        $response->assertRedirect(route('admin.facebook.apps.index'));

        $app->refresh();
        $this->assertSame('Updated App Name', $app->name);
        $this->assertSame('222222', $app->config_id);
        $this->assertSame('token_222', $app->webhook_verify_token);
        $this->assertSame('original_secret', $app->app_secret); // Preserved when left empty
    }

    public function test_admin_can_set_facebook_app_as_default(): void
    {
        $app1 = FacebookApp::create([
            'user_id' => $this->admin->id,
            'name' => 'App 1',
            'app_id' => 'app1_' . bin2hex(random_bytes(4)),
            'app_secret' => 'secret1',
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_active' => true,
            'is_default' => true,
        ]);

        $app2 = FacebookApp::create([
            'user_id' => $this->admin->id,
            'name' => 'App 2',
            'app_id' => 'app2_' . bin2hex(random_bytes(4)),
            'app_secret' => 'secret2',
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_active' => true,
            'is_default' => false,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.facebook.apps.set-default', $app2));
        $response->assertRedirect(route('admin.facebook.apps.index'));

        $this->assertTrue($app2->fresh()->is_default);
        $this->assertFalse($app1->fresh()->is_default);
        $this->assertSame($app2->app_id, config('services.facebook.app_id'));
    }

    public function test_facebook_webhook_verification_handshake(): void
    {
        $verifyToken = 'verify_handshake_' . bin2hex(random_bytes(4));

        FacebookApp::create([
            'user_id' => $this->admin->id,
            'name' => 'Webhook Test App',
            'app_id' => 'wh_' . bin2hex(random_bytes(4)),
            'app_secret' => 'secret_wh',
            'webhook_verify_token' => $verifyToken,
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_active' => true,
        ]);

        $challenge = 'challenge_test_' . rand(1000, 9999);

        $response = $this->get('/facebook/webhook?' . http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => $verifyToken,
            'hub_challenge' => $challenge,
        ]));

        $response->assertStatus(200);
        $this->assertSame($challenge, $response->getContent());
    }

    public function test_facebook_webhook_verification_fails_with_invalid_token(): void
    {
        $response = $this->get('/facebook/webhook?' . http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'invalid_token_999999',
            'hub_challenge' => 'challenge_code',
        ]));

        $response->assertStatus(403);
    }

    public function test_facebook_webhook_post_updates_last_received_at(): void
    {
        $app = FacebookApp::create([
            'user_id' => $this->admin->id,
            'name' => 'Webhook Post App',
            'app_id' => 'wh_post_' . bin2hex(random_bytes(4)),
            'app_secret' => 'secret_wh_post',
            'webhook_secret' => 'secret_wh_post',
            'redirect_uri' => 'https://postzy.webzy.co.in/auth/facebook/callback',
            'is_active' => true,
            'is_default' => true,
        ]);

        $payload = ['object' => 'page', 'entry' => []];
        $json = json_encode($payload);
        $signature = 'sha256=' . hash_hmac('sha256', $json, 'secret_wh_post');

        $response = $this->call(
            'POST',
            '/facebook/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $signature,
            ],
            $json
        );

        $response->assertStatus(200);
        $response->assertSee('EVENT_RECEIVED');

        $this->assertNotNull($app->fresh()->last_webhook_received_at);
    }

    public function test_oauth_redirect_url_uses_config_id_when_provided(): void
    {
        $service = new FacebookGraphService($this->createMock(InstagramService::class));

        $app = new FacebookApp([
            'app_id' => '555666777',
            'config_id' => 'config_id_abc123',
            'redirect_uri' => 'https://example.com/auth/facebook/callback',
            'api_version' => 'v20.0',
        ]);

        $url = $service->getOAuthRedirectUrl($app);

        $this->assertStringContainsString('https://www.facebook.com/v20.0/dialog/oauth?', $url);
        $this->assertStringContainsString('config_id=config_id_abc123', $url);
        $this->assertStringContainsString('client_id=555666777', $url);
    }
}
