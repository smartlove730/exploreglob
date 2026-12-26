<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsappTemplateJob;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Models\WhatsappContact;
use App\Models\WhatsappTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappPhoneNumberTest extends TestCase
{
    use DatabaseTransactions;

    private const PHONES = '/admin/whatsapp/phone-numbers';
    private const INBOX = '/admin/whatsapp/api/conversations';
    private WhatsappAccount $account;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->account = $this->admin->whatsappAccount()->create([
            'access_token' => 'test-only-token',
            'business_account_id' => '30001',
            'api_version' => 'v26.0',
            'use_embedded_signup' => false,
        ]);
        $this->actingAs($this->admin);
    }

    public function test_manual_registration_preserves_verification_steps_across_reloads(): void
    {
        config(['services.whatsapp.app_id' => 'app', 'services.whatsapp.app_secret' => 'secret', 'services.whatsapp.config_id' => 'config']);
        $this->account->update(['phone_number_id' => '10001']);
        $details = ['id' => '10001', 'status' => 'PENDING'];
        Http::fake([
            '*/10001?*' => Http::sequence()
                ->push($details + ['code_verification_status' => 'NOT_VERIFIED'])
                ->push($details + ['code_verification_status' => 'NOT_VERIFIED'])
                ->push($details + ['code_verification_status' => 'VERIFIED']),
            '*/10001/whatsapp_business_profile*' => Http::response(['data' => []]),
            '*/10001/request_code' => Http::response(['success' => true]),
            '*/10001/verify_code' => Http::response(['success' => true]),
            '*/10001/register' => Http::sequence()->push(['success' => false])->push(['success' => true]),
        ]);

        $this->get(self::PHONES)->assertOk()->assertSeeText('Manual Registration')
            ->assertSee('value="10001"', false)->assertDontSee('sdk.js')->assertDontSee('headerConnectBtn');
        $this->postJson(self::PHONES.'/register', ['phone_number_id' => '10001'])->assertOk();
        $this->get(self::PHONES)->assertOk()->assertSee('id="step2Form"', false)
            ->assertSee('id="step3Form"', false)->assertDontSee('id="activatePhoneForm"', false);
        $this->postJson(self::PHONES.'/request-code', ['code_method' => 'SMS'])->assertOk();
        $this->postJson(self::PHONES.'/verify-code', ['code' => '012345'])->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/verify_code') && $r['code'] === '012345');
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/register'));
        $this->get(self::PHONES)->assertOk()->assertSee('id="activatePhoneForm"', false)
            ->assertDontSee('id="step2Form"', false);
        $this->postJson(self::PHONES.'/activate', ['pin' => '012346'])->assertStatus(422);
        $this->assertSame('PENDING', $this->account->fresh()->currentPhoneNumber()->status);
        $this->postJson(self::PHONES.'/activate', ['pin' => '012346'])->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/register') && $r['pin'] === '012346');
        $this->assertSame('CONNECTED', $this->account->fresh()->currentPhoneNumber()->status);
    }

    public function test_already_verified_number_goes_straight_to_pin_registration(): void
    {
        $this->account->update(['phone_number_id' => '10001']);
        Http::fake([
            '*/10001?*' => Http::response(['id' => '10001', 'status' => 'PENDING', 'code_verification_status' => 'VERIFIED']),
            '*/10001/whatsapp_business_profile*' => Http::response(['data' => []]),
            '*/10001/register' => Http::response(['success' => true]),
        ]);

        $this->postJson(self::PHONES.'/register', ['phone_number_id' => '10001'])->assertOk();
        $this->get(self::PHONES)->assertOk()->assertSeeText('Register phone')
            ->assertDontSee('id="step2Form"', false)->assertDontSee('id="step3Form"', false);
        $this->postJson(self::PHONES.'/activate', ['pin' => '123'])->assertUnprocessable();
        $this->postJson(self::PHONES.'/activate', ['pin' => '034567'])->assertOk();
        Http::assertSentCount(4);
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '_code'));
        $this->assertTrue($this->account->fresh()->currentPhoneNumber()->canSend());
    }

    public function test_disconnect_keeps_inbox_readable_and_only_the_same_number_can_resume_its_chat(): void
    {
        Http::fake([
            '*/deregister' => Http::response(['success' => true]),
            '*/10002?*' => Http::response(['id' => '10002', 'status' => 'CONNECTED']),
            '*/10001?*' => Http::response(['id' => '10001', 'status' => 'CONNECTED']),
        ]);
        $this->account->update(['phone_number_id' => '10001']);
        $phone = $this->account->phoneNumbers()->create([
            'phone_number_id' => '10001', 'phone_number' => '5550101', 'display_name' => 'Test', 'status' => 'CONNECTED',
        ]);
        $contact = WhatsappContact::create(['user_id' => $this->admin->id, 'phone_number' => '5550102', 'opted_in' => true]);
        $chat = $phone->conversations()->create(['whatsapp_contact_id' => $contact->id]);
        $inbound = $chat->messages()->create([
            'direction' => 'inbound', 'content' => 'Hello', 'status' => 'received', 'whatsapp_message_id' => 'test-inbound',
        ]);
        $outbound = $chat->messages()->create([
            'direction' => 'outbound', 'content' => 'Reply', 'status' => 'sent', 'type' => 'image', 'media_url' => '/test.jpg',
        ]);
        $url = self::INBOX.'/'.$chat->id;

        $this->postJson(self::PHONES.'/disconnect')->assertOk()->assertJsonPath('meta_confirmed', true);
        $this->assertNull($this->account->fresh()->phone_number_id);
        $this->assertSame('DISCONNECTED', $phone->fresh()->status);
        $this->get(self::PHONES)->assertOk()->assertSeeText('Manual Registration');
        $this->postJson(self::PHONES.'/sync')->assertStatus(422);
        $this->getJson(self::INBOX)->assertOk()->assertJsonPath('0.phone_number.status', 'DISCONNECTED')
            ->assertJsonFragment(['whatsapp_phone_number_id' => $phone->id]);
        $this->getJson($url.'/messages')->assertOk()->assertJsonPath('can_send_from_number', false)
            ->assertJsonCount(2, 'messages')->assertJsonFragment(['content' => 'Hello'])
            ->assertJsonFragment(['media_url' => '/test.jpg'])->assertDontSee('test-only-token');
        $this->postJson($url.'/messages', ['message' => 'No'])->assertForbidden();
        $this->postJson($url.'/react', ['message_id' => $inbound->id, 'emoji' => '👍'])->assertForbidden();

        $template = WhatsappTemplate::create([
            'whatsapp_account_id' => $this->account->id, 'name' => 'test', 'category' => 'UTILITY',
            'body' => 'Test', 'status' => 'APPROVED',
        ]);
        (new SendWhatsappTemplateJob($this->account->id, $template->id, $contact->id))->handle();
        config(['services.whatsapp.api_token' => 'test-api-token']);
        $this->withToken('test-api-token')->postJson('/api/v1/send-whatsapp-template', [
            'template_id' => $template->id, 'number' => $contact->phone_number, 'opted_in' => true,
        ])->assertStatus(400);
        Http::assertSentCount(1);

        $this->postJson(self::PHONES.'/register', ['phone_number_id' => '10002'])->assertOk();
        $this->getJson($url.'/messages')->assertJsonPath('can_send_from_number', false);
        $this->postJson(self::PHONES.'/disconnect')->assertOk();
        $this->postJson(self::PHONES.'/register', ['phone_number_id' => '10001'])->assertOk()
            ->assertJsonPath('phone_number.id', $phone->id);
        $this->getJson($url.'/messages')->assertOk()->assertJsonPath('can_send_from_number', true)
            ->assertJsonCount(2, 'messages')->assertDontSee('test-only-token');
        $this->assertModelExists($inbound);
        $this->assertModelExists($outbound);
    }

    public function test_failed_deregistration_preserves_history_and_embedded_signup_reuses_the_row(): void
    {
        config(['services.whatsapp.app_id' => 'app', 'services.whatsapp.app_secret' => 'secret', 'services.whatsapp.config_id' => 'config']);
        $this->account->update(['phone_number_id' => '10001', 'use_embedded_signup' => true]);
        $phone = $this->account->phoneNumbers()->create([
            'phone_number_id' => '10001', 'phone_number' => '5550101', 'display_name' => 'Test', 'status' => 'CONNECTED',
        ]);
        $contact = WhatsappContact::create(['user_id' => $this->admin->id, 'phone_number' => '5550102']);
        $chat = $phone->conversations()->create(['whatsapp_contact_id' => $contact->id]);
        $message = $chat->messages()->create(['direction' => 'inbound', 'content' => 'Keep me']);
        Http::fake([
            '*/deregister' => Http::response([], 500),
            '*/oauth/access_token*' => Http::response(['access_token' => 'fake']),
            '*/phone_numbers*' => Http::response(['data' => [['id' => '10001', 'status' => 'CONNECTED']]]),
            '*/subscribed_apps' => Http::response(['success' => true]),
        ]);
        $this->postJson(self::PHONES.'/disconnect')->assertOk()->assertJsonPath('meta_confirmed', false);
        $this->assertModelExists($message);
        $other = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $other->whatsappAccount()->create(['access_token' => 'other']);
        $this->actingAs($other)->getJson(self::INBOX.'/'.$chat->id.'/messages')->assertNotFound();
        $this->postJson(self::PHONES.'/register', ['phone_number_id' => '10001'])->assertStatus(422);
        $this->actingAs($this->admin)->postJson(self::PHONES.'/embedded-signup', [
            'code' => 'test', 'phone_number_id' => '10001', 'waba_id' => '30001',
        ])->assertOk()->assertJsonPath('phone_number.id', $phone->id);
        $this->assertModelExists($message);
    }
}
