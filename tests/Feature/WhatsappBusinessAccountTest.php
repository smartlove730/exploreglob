<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappAccount;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappBusinessAccountTest extends TestCase
{
    use DatabaseTransactions;

    private const INBOX = '/admin/whatsapp/phone-numbers/connect-inbox';
    private const TEMPLATE = [
        'name' => 'status_update', 'category' => 'UTILITY', 'language' => 'en_US', 'body' => 'Your order was delivered.',
    ];
    private WhatsappAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.whatsapp.app_id' => '101', 'services.whatsapp.app_secret' => 'test-secret']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->account = $admin->whatsappAccount()->create([
            'access_token' => 'test-token', 'business_account_id' => '111',
            'phone_number_id' => '222', 'api_version' => 'v26.0', 'use_embedded_signup' => false,
        ]);
        $this->account->phoneNumbers()->create([
            'phone_number_id' => '222', 'phone_number' => '5550100',
            'display_name' => 'Test', 'status' => 'CONNECTED',
        ]);
        $this->actingAs($admin);
    }

    public function test_portfolio_id_blocks_template_submission_and_subscription_before_any_post(): void
    {
        Http::fake(['*/111/phone_numbers*' => Http::response(['error' => ['code' => 100]], 400)]);
        $this->postJson('/admin/whatsapp/templates', self::TEMPLATE)->assertUnprocessable()
            ->assertJsonPath('success', false)->assertSee('WhatsApp Business Account ID');
        $this->post(self::INBOX)->assertSessionHas('error');
        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
        $this->assertSame(0, $this->account->templates()->count());
    }

    public function test_cannot_replace_settings_with_an_account_owning_a_different_phone(): void
    {
        Http::fake(['*/333/phone_numbers*' => Http::response(['data' => [['id' => '444']]])]);
        $this->put('/admin/whatsapp/settings', ['business_account_id' => '333'])
            ->assertSessionHasErrors('business_account_id');
        $this->assertSame('111', $this->account->fresh()->business_account_id);
    }

    public function test_corrected_account_is_used_for_templates_and_inbox_without_duplicate_subscriptions(): void
    {
        $subscribed = ['data' => [['whatsapp_business_api_data' => ['id' => '101']]]];
        Http::fake([
            '*/333/phone_numbers*' => Http::response(['data' => [['id' => '222']]]),
            '*/333/message_templates' => Http::response(['id' => '555', 'status' => 'PENDING']),
            '*/debug_token*' => Http::response(['data' => ['is_valid' => true, 'app_id' => '101']]),
            '*/333/subscribed_apps*' => Http::sequence()
                ->push(['data' => []])->push(['success' => true])->push($subscribed)->push($subscribed),
        ]);
        $this->put('/admin/whatsapp/settings', ['business_account_id' => '333'])
            ->assertSessionHasNoErrors();
        $this->assertSame('333', $this->account->fresh()->business_account_id);
        $this->postJson('/admin/whatsapp/templates', self::TEMPLATE)->assertOk()->assertJsonPath('success', true);
        $this->assertSame('status_update', $this->account->templates()->sole()->name);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/333/message_templates')
            && $r['name'] === 'status_update');
        $this->post(self::INBOX)->assertSessionHas('success')->assertSessionMissing('error');
        $this->post(self::INBOX)->assertSessionHas('success')->assertSessionMissing('error');
        $this->assertCount(1, Http::recorded(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/333/subscribed_apps')));
    }

    public function test_token_issued_by_another_app_cannot_subscribe(): void
    {
        Http::fake([
            '*/111/phone_numbers*' => Http::response(['data' => [['id' => '222']]]),
            '*/111/subscribed_apps*' => Http::response(['data' => []]),
            '*/debug_token*' => Http::response(['data' => ['is_valid' => true, 'app_id' => '999']]),
        ]);
        $this->post(self::INBOX)->assertSessionHas('error');
        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
    }
}
