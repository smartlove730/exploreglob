<?php

namespace App\Services;

use App\Models\WhatsappAccount;
use App\Models\WhatsappAutoReplyLog;
use App\Models\WhatsappAutoReplyRule;
use App\Models\WhatsappContact;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Events\WhatsappMessageReceived;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class WhatsappAutoReplyService
{
    /**
     * Process an incoming message and send an auto-reply if applicable.
     *
     * Called from WhatsappController::handleWebhook() after the inbound message is stored.
     */
    public function processIncomingMessage(
        WhatsappAccount $account,
        WhatsappContact $contact,
        WhatsappConversation $conversation,
        WhatsappMessage $inboundMessage
    ): void {
        // Guard: auto-reply must be enabled
        if (!$account->auto_reply_enabled) {
            return;
        }

        // Guard: don't auto-reply to opt-out keywords (already handled by webhook)
        $optOutKeywords = ['stop', 'unsubscribe', 'cancel', 'quit'];
        $optInKeywords = ['start', 'unstop', 'subscribe'];
        $msgTextLower = trim(strtolower($inboundMessage->content ?? ''));

        if (in_array($msgTextLower, $optOutKeywords)) {
            // Send opt-out acknowledgment
            $this->sendAutoReply(
                $account, $contact, $conversation,
                "You have been unsubscribed. Reply START to subscribe again.",
                'opt_out_ack', $msgTextLower
            );
            return;
        }

        if (in_array($msgTextLower, $optInKeywords)) {
            $this->sendAutoReply(
                $account, $contact, $conversation,
                "Welcome back! You have been re-subscribed. We're happy to have you.",
                'opt_in_ack', $msgTextLower
            );
            return;
        }

        // Only auto-reply to text messages (not reactions, media-only, etc.)
        if ($inboundMessage->type !== 'text' && empty($inboundMessage->content)) {
            return;
        }

        // 1. Check keyword-based rules first (highest priority)
        $rules = WhatsappAutoReplyRule::where('whatsapp_account_id', $account->id)
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->get();

        foreach ($rules as $rule) {
            if ($rule->matches($msgTextLower)) {
                // Check cooldown
                if ($this->isOnCooldown($contact->id, 'keyword', $rule->cooldown_minutes, $rule->id)) {
                    Log::info('Auto-reply keyword rule on cooldown', [
                        'rule_id' => $rule->id,
                        'contact_id' => $contact->id
                    ]);
                    return;
                }

                // Send the keyword-matched reply
                $this->sendAutoReply(
                    $account, $contact, $conversation,
                    $rule->response_message,
                    'keyword', $msgTextLower, $rule
                );

                // Increment match counter
                $rule->increment('match_count');
                return;
            }
        }

        // 2. Determine if this is a new conversation or returning after >24h
        $isNewOrReturning = $this->isNewOrReturningContact($conversation, $inboundMessage);
        $isWithinBusinessHours = $this->isWithinBusinessHours($account);

        // 3. Send welcome or away message
        if ($isNewOrReturning) {
            if ($isWithinBusinessHours && !empty($account->welcome_message)) {
                // Check cooldown for welcome message
                if (!$this->isOnCooldown($contact->id, 'welcome', 60)) {
                    $this->sendAutoReply(
                        $account, $contact, $conversation,
                        $account->welcome_message,
                        'welcome', $msgTextLower
                    );
                }
            } elseif (!$isWithinBusinessHours && !empty($account->away_message)) {
                // Check cooldown for away message
                if (!$this->isOnCooldown($contact->id, 'away', 60)) {
                    $this->sendAutoReply(
                        $account, $contact, $conversation,
                        $account->away_message,
                        'away', $msgTextLower
                    );
                }
            }
        } else {
            // Existing active conversation — only send away message if outside hours
            if (!$isWithinBusinessHours && !empty($account->away_message)) {
                if (!$this->isOnCooldown($contact->id, 'away', 60)) {
                    $this->sendAutoReply(
                        $account, $contact, $conversation,
                        $account->away_message,
                        'away', $msgTextLower
                    );
                }
            }
        }
    }

    /**
     * Determine if the contact is new or returning after a long gap.
     */
    protected function isNewOrReturningContact(WhatsappConversation $conversation, WhatsappMessage $currentMessage): bool
    {
        // Check for previous inbound messages in this conversation (excluding the current one)
        $previousInbound = WhatsappMessage::where('whatsapp_conversation_id', $conversation->id)
            ->where('direction', 'inbound')
            ->where('id', '!=', $currentMessage->id)
            ->orderByDesc('created_at')
            ->first();

        // No previous messages = new contact
        if (!$previousInbound) {
            return true;
        }

        // More than 24 hours since last inbound = returning
        return $previousInbound->created_at->diffInHours(now()) >= 24;
    }

    /**
     * Check if the current time falls within the account's configured business hours.
     * If no business hours are configured, assume always within business hours.
     */
    protected function isWithinBusinessHours(WhatsappAccount $account): bool
    {
        $businessHours = $account->business_hours;

        // If not configured, treat as always open
        if (empty($businessHours) || !is_array($businessHours)) {
            return true;
        }

        $timezone = $businessHours['timezone'] ?? 'Asia/Kolkata';
        $now = Carbon::now($timezone);
        $dayOfWeek = strtolower($now->format('l')); // monday, tuesday, etc.

        $dayConfig = $businessHours[$dayOfWeek] ?? null;

        // If the day is not configured, or explicitly closed
        if (!$dayConfig || ($dayConfig['closed'] ?? false)) {
            return false;
        }

        $openTime = $dayConfig['open'] ?? null;
        $closeTime = $dayConfig['close'] ?? null;

        if (!$openTime || !$closeTime) {
            return true; // If times not set, assume open
        }

        $open = Carbon::createFromFormat('H:i', $openTime, $timezone);
        $close = Carbon::createFromFormat('H:i', $closeTime, $timezone);

        return $now->between($open, $close);
    }

    /**
     * Check if an auto-reply of the given type was recently sent to this contact.
     */
    protected function isOnCooldown(int $contactId, string $replyType, int $cooldownMinutes, ?int $ruleId = null): bool
    {
        if ($cooldownMinutes <= 0) {
            return false;
        }

        $query = WhatsappAutoReplyLog::where('whatsapp_contact_id', $contactId)
            ->where('reply_type', $replyType)
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->subMinutes($cooldownMinutes));

        if ($ruleId) {
            $query->where('whatsapp_auto_reply_rule_id', $ruleId);
        }

        return $query->exists();
    }

    /**
     * Send an auto-reply message via WhatsApp Cloud API and log it.
     */
    protected function sendAutoReply(
        WhatsappAccount $account,
        WhatsappContact $contact,
        WhatsappConversation $conversation,
        string $responseText,
        string $replyType,
        ?string $triggerText = null,
        ?WhatsappAutoReplyRule $rule = null
    ): void {
        // Apply delay if configured (keep short so webhook responds in time)
        $delay = $account->auto_reply_delay_seconds ?? 0;
        if ($delay > 0 && $delay <= 10) {
            sleep($delay);
        }

        // The number may have been disconnected during the reply delay.
        $phoneNumber = $conversation->phoneNumber()->first();
        if (!$phoneNumber?->canSend()) {
            return;
        }

        // Support placeholders in the response
        $responseText = $this->replacePlaceholders($responseText, $contact, $account);

        // Store the outbound message in DB
        $dbMessage = WhatsappMessage::create([
            'whatsapp_conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'type' => 'text',
            'content' => $responseText,
            'status' => 'pending',
            'is_auto_reply' => true,
        ]);

        // Send via Meta API
        try {
            $response = Http::withToken($account->access_token)
                ->post("https://graph.facebook.com/{$account->api_version}/{$phoneNumber->phone_number_id}/messages", [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $contact->phone_number,
                    'type' => 'text',
                    'text' => [
                        'preview_url' => false,
                        'body' => $responseText,
                    ],
                ]);

            $result = $response->json();

            if ($response->successful() && isset($result['messages'][0]['id'])) {
                $dbMessage->update([
                    'status' => 'sent',
                    'whatsapp_message_id' => $result['messages'][0]['id'],
                ]);

                // Log success
                WhatsappAutoReplyLog::create([
                    'whatsapp_account_id' => $account->id,
                    'whatsapp_contact_id' => $contact->id,
                    'whatsapp_conversation_id' => $conversation->id,
                    'whatsapp_message_id' => $dbMessage->id,
                    'whatsapp_auto_reply_rule_id' => $rule?->id,
                    'reply_type' => $replyType,
                    'trigger_text' => $triggerText,
                    'response_text' => $responseText,
                    'status' => 'sent',
                ]);

                // Broadcast for real-time UI update
                if (class_exists(WhatsappMessageReceived::class)) {
                    broadcast(new WhatsappMessageReceived($dbMessage))->toOthers();
                }

                // Update conversation last_message_at
                $conversation->update(['last_message_at' => now()]);

                Log::info('Auto-reply sent', [
                    'type' => $replyType,
                    'contact_id' => $contact->id,
                    'rule_id' => $rule?->id,
                ]);
            } else {
                $errorMsg = json_encode($result);
                $dbMessage->update([
                    'status' => 'failed',
                    'error_message' => $errorMsg,
                ]);

                WhatsappAutoReplyLog::create([
                    'whatsapp_account_id' => $account->id,
                    'whatsapp_contact_id' => $contact->id,
                    'whatsapp_conversation_id' => $conversation->id,
                    'whatsapp_message_id' => $dbMessage->id,
                    'whatsapp_auto_reply_rule_id' => $rule?->id,
                    'reply_type' => $replyType,
                    'trigger_text' => $triggerText,
                    'response_text' => $responseText,
                    'status' => 'failed',
                    'error_message' => $errorMsg,
                ]);

                Log::error('Auto-reply failed', ['response' => $result]);
            }
        } catch (\Exception $e) {
            $dbMessage->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            WhatsappAutoReplyLog::create([
                'whatsapp_account_id' => $account->id,
                'whatsapp_contact_id' => $contact->id,
                'whatsapp_conversation_id' => $conversation->id,
                'whatsapp_message_id' => $dbMessage->id,
                'whatsapp_auto_reply_rule_id' => $rule?->id,
                'reply_type' => $replyType,
                'trigger_text' => $triggerText,
                'response_text' => $responseText,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Auto-reply exception: ' . $e->getMessage());
        }
    }

    /**
     * Replace placeholders in auto-reply text.
     * Supported: {{name}}, {{first_name}}, {{phone}}, {{business_name}}
     */
    protected function replacePlaceholders(string $text, WhatsappContact $contact, WhatsappAccount $account): string
    {
        $replacements = [
            '{{name}}' => $contact->name ?? 'there',
            '{{first_name}}' => explode(' ', $contact->name ?? 'there')[0],
            '{{phone}}' => $contact->phone_number ?? '',
            '{{business_name}}' => $account->user->name ?? 'Our Business',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }
}
