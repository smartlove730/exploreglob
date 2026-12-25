<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\WhatsappAccount;
use App\Models\WhatsappTemplate;
use App\Models\WhatsappContact;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendWhatsappTemplateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $accountId;
    public $templateId;
    public $contactId;
    public $components;
    public $campaignId;

    public function __construct($accountId, $templateId, $contactId, $components = null, $campaignId = null)
    {
        $this->queue = 'whatsapp';
        $this->accountId = $accountId;
        $this->templateId = $templateId;
        $this->contactId = $contactId;
        $this->components = $components;
        $this->campaignId = $campaignId;
    }

    public function handle(): void
    {
        $lock = null;
        if ($this->campaignId) {
            $campaign = \App\Models\WhatsappCampaign::find($this->campaignId);
            if (!$campaign) {
                Log::info('SendWhatsappTemplateJob: Skipped because campaign was not found (deleted)', ['campaign_id' => $this->campaignId]);
                return;
            }
            if (in_array($campaign->status, ['stopped', 'deleted'])) {
                Log::info('SendWhatsappTemplateJob: Skipped because campaign is ' . $campaign->status, ['campaign_id' => $campaign->id]);
                return;
            }

            $dailyLimit = $campaign->variables['daily_limit'] ?? null;
            if ($dailyLimit) {
                $bonusKey = 'bonus_' . now()->toDateString();
                $bonus = $campaign->variables[$bonusKey] ?? 0;
                $effectiveLimit = (int)$dailyLimit + (int)$bonus;

                // We use Cache lock to prevent a huge spike of jobs counting simultaneously
                $lock = \Illuminate\Support\Facades\Cache::lock('campaign_limit_'.$this->campaignId, 10);
                
                if ($lock->get()) {
                    $attemptedToday = \App\Models\WhatsappMessage::where('whatsapp_campaign_id', $this->campaignId)
                        ->whereDate('created_at', now()->toDateString())
                        ->whereNotIn('status', ['failed'])
                        ->count();
                    
                    if ($attemptedToday >= $effectiveLimit) {
                        $lock->release();
                        // Delay until start of next day + up to 60 mins random spread to prevent queue spikes
                        $delaySeconds = now()->addDay()->startOfDay()->addMinutes(rand(0, 60))->diffInSeconds(now());
                        $this->release($delaySeconds);
                        return;
                    }
                } else {
                    // Try again in 30 seconds
                    $this->release(30);
                    return;
                }
            }
        }

        $account = WhatsappAccount::find($this->accountId);
        $template = WhatsappTemplate::find($this->templateId);
        $contact = WhatsappContact::find($this->contactId);

        if (!$account || !$template || !$contact) {
            if ($lock) $lock->release();
            return;
        }

        if (!$contact->opted_in) {
            Log::info('SendWhatsappTemplateJob: Skipped sending to opted-out contact', ['contact_id' => $contact->id]);
            if ($lock) $lock->release();
            return;
        }

        $phoneNumberId = $account->phone_number_id;
        $phoneNumberModel = null;

        if ($phoneNumberId) {
            $phoneNumberModel = $account->phoneNumbers()->where('phone_number_id', $phoneNumberId)->first();
        }
        
        if (!$phoneNumberModel) {
            $phoneNumberModel = $account->phoneNumbers()->first();
            if ($phoneNumberModel) {
                $phoneNumberId = $phoneNumberModel->phone_number_id;
            }
        }

        if (!$phoneNumberId || !$phoneNumberModel) {
            Log::error('SendWhatsappTemplateJob: No phone number id found for account ' . $account->id);
            if ($lock) $lock->release();
            return;
        }

        $conversation = \App\Models\WhatsappConversation::firstOrCreate([
            'whatsapp_phone_number_id' => $phoneNumberModel->id,
            'whatsapp_contact_id' => $contact->id,
        ], [
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $messageRecord = \App\Models\WhatsappMessage::create([
            'whatsapp_conversation_id' => $conversation->id,
            'whatsapp_campaign_id' => $this->campaignId,
            'direction' => 'outbound',
            'type' => 'template',
            'content' => $template->name, // store template name as content
            'whatsapp_template_id' => $template->id,
            'status' => 'pending',
        ]);
        
        if ($lock) {
            $lock->release();
        }

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => $contact->phone_number,
            "type" => "template",
            "template" => [
                "name" => $template->name,
                "language" => [
                    "code" => $template->language
                ]
            ]
        ];

        $components = $this->components ?? [];

        // Ensure proper OTP components for authentication templates
        if ($template->category === 'AUTHENTICATION') {
            $hasBody = false;
            $hasButton = false;
            $otpValue = (string) rand(100000, 999999);

            foreach ($components as $component) {
                if (isset($component['type']) && strtolower($component['type']) === 'body') {
                    $hasBody = true;
                    if (isset($component['parameters'][0]['text'])) {
                        $otpValue = $component['parameters'][0]['text'];
                    }
                }
                if (isset($component['type']) && strtolower($component['type']) === 'button') {
                    $hasButton = true;
                }
            }

            if (!$hasBody) {
                $components[] = [
                    "type" => "body",
                    "parameters" => [
                        [
                            "type" => "text",
                            "text" => $otpValue
                        ]
                    ]
                ];
            }

            if (!$hasButton) {
                $components[] = [
                    "type" => "button",
                    "sub_type" => "url",
                    "index" => 0,
                    "parameters" => [
                        [
                            "type" => "text",
                            "text" => $otpValue
                        ]
                    ]
                ];
            }
        }

        if (!empty($components)) {
            $payload['template']['components'] = array_values($components);
        }

        try {
            $response = Http::withToken($account->access_token)
                ->post("https://graph.facebook.com/{$account->api_version}/{$phoneNumberId}/messages", $payload);
            
            $result = $response->json();
            
            if ($response->successful() && isset($result['messages'][0]['id'])) {
                $messageRecord->update([
                    'status' => 'sent',
                    'whatsapp_message_id' => $result['messages'][0]['id'],
                ]);
                $conversation->update(['last_message_at' => now()]);
            } else {
                Log::error('SendWhatsappTemplateJob: Failed to send template', ['response' => $result]);
                
                $errorMsg = json_encode($result['error'] ?? $result);
                $messageRecord->update([
                    'status' => 'failed',
                    'error_message' => $errorMsg,
                ]);

                if ($this->campaignId) {
                    $isUndeliverable = false;
                    if (isset($result['error'])) {
                        $errorCode = $result['error']['code'] ?? null;
                        $errorMessage = $result['error']['message'] ?? '';
                        $errorDetails = $result['error']['error_data']['details'] ?? '';
                        
                        if ($errorCode == 131026 || stripos($errorMessage, 'undeliverable') !== false || stripos($errorDetails, 'undeliverable') !== false) {
                            $isUndeliverable = true;
                        }
                    } elseif (stripos($errorMsg, 'undeliverable') !== false) {
                        $isUndeliverable = true;
                    }

                    if ($isUndeliverable) {
                        Log::info('SendWhatsappTemplateJob: Contact soft deleted due to undeliverable message', ['contact_id' => $contact->id]);
                        $contact->delete();
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('SendWhatsappTemplateJob: Exception ' . $e->getMessage());
            $messageRecord->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
