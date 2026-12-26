<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\WhatsappAccount;
use App\Models\WhatsappPhoneNumber;
use App\Models\WhatsappContact;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Events\WhatsappMessageReceived;
use App\Services\WhatsappCloudApiService;
use App\Services\WhatsappAutoReplyService;

class WhatsappController extends Controller
{
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode') ?: $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?: $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?: $request->query('hub.challenge');
        Log::info('WhatsApp webhook verification request received.', [
            'mode' => $mode,
            'token_present' => (bool) $token,
        ]);
        
        if ($mode && $token) {
            $validTokens = [];

            if ($configToken = config('services.whatsapp.webhook_verify_token')) {
                $validTokens[] = $configToken;
            }

            try {
                $waTokens = WhatsappAccount::whereNotNull('webhook_verify_token')
                    ->pluck('webhook_verify_token')
                    ->all();
                $validTokens = array_merge($validTokens, $waTokens);
            } catch (\Throwable) {
                // Table might not exist or be accessible
            }

            $validTokens = array_values(array_filter(array_unique($validTokens)));

            if ($mode === 'subscribe' && in_array($token, $validTokens, true)) {
                Log::info('WEBHOOK_VERIFIED');
                return response($challenge, 200);
            } else {
                Log::warning('WEBHOOK_VERIFICATION_FAILED', ['received_token_present' => (bool) $token]);
                return response('Forbidden', 403);
            }
        }
        
        return response('Invalid webhook verification request.', 400);
    }
    
    /**
     * Handle incoming WhatsApp messages and status updates (POST)
     */
    public function handleWebhook(Request $request)
    {
        $appSecret = config('services.whatsapp.app_secret');
        $signature = $request->header('X-Hub-Signature-256');
        $expectedSignature = $appSecret
            ? 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret)
            : null;

        if (!$expectedSignature || !$signature || !hash_equals($expectedSignature, $signature)) {
            Log::warning('Rejected WhatsApp webhook with invalid or unconfigured signature.');
            return response('Invalid webhook signature.', 403);
        }

        Log::info('WhatsApp webhook event received.', [
            'object' => $request->input('object'),
            'entry_count' => count((array) $request->input('entry', [])),
        ]);
        
        $body = $request->all();

        if (($body['object'] ?? null) === 'whatsapp_business_account') {
            foreach ($body['entry'] ?? [] as $entry) {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    $items = [];
                    if (($change['field'] ?? null) === 'messages') {
                        foreach (['messages', 'statuses'] as $key) {
                            foreach ($value[$key] ?? [] as $item) {
                                $single = $value;
                                unset($single['messages'], $single['statuses']);
                                $single[$key] = [$item];
                                $items[] = $single;
                            }
                        }
                    }
                    if (!$items) {
                        $items[] = $value;
                    }
                    foreach ($items as $single) {
                        $event = $body;
                        $event['entry'] = [array_merge($entry, [
                            'changes' => [array_merge($change, ['value' => $single])],
                        ])];
                        $this->processWebhookPayload($event);
                    }
                }
            }
            return response('EVENT_RECEIVED', 200);
        }

        return $this->processWebhookPayload($body);
    }

    private function processWebhookPayload(array $body)
    {
        
        if (isset($body['object']) && $body['object'] === 'whatsapp_business_account') {
            
            $change = $body['entry'][0]['changes'][0] ?? null;
            $field = $change['field'] ?? null;
            $value = $change['value'] ?? null;
            
            if ($field === 'message_template_status_update') {
                $templateName = $value['message_template_name'] ?? null;
                $language = $value['message_template_language'] ?? null;
                $event = $value['event'] ?? null;
                
                if ($templateName && $language && $event) {
                    $wabaId = $body['entry'][0]['id'] ?? null;
                    if (!$wabaId) {
                        return response('EVENT_RECEIVED', 200);
                    }
                    $templates = \App\Models\WhatsappTemplate::with('account')
                        ->whereHas('account', fn ($query) => $query->where('business_account_id', $wabaId))
                        ->where('name', $templateName)
                        ->where('language', $language)
                        ->get();
                        
                    foreach ($templates as $template) {
                        $template->status = strtolower($event);
                        
                        if (strtolower($event) === 'approved') {
                            $account = $template->account;
                            if ($account && $account->business_account_id && $account->access_token) {
                                try {
                                    $response = \Illuminate\Support\Facades\Http::withToken($account->access_token)
                                        ->get("https://graph.facebook.com/{$account->api_version}/{$account->business_account_id}/message_templates", [
                                            'name' => $templateName
                                        ]);
                                    if ($response->successful()) {
                                        $data = $response->json();
                                        if (isset($data['data'])) {
                                            foreach ($data['data'] as $metaTemplate) {
                                                if ($metaTemplate['name'] === $templateName && $metaTemplate['language'] === $language) {
                                                    if (isset($metaTemplate['category'])) {
                                                        $template->category = $metaTemplate['category'];
                                                    }
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                } catch (\Exception $e) {
                                    \Illuminate\Support\Facades\Log::error("Failed to sync template category for webhook {$templateName}: " . $e->getMessage());
                                }
                            }
                        }
                        
                        $template->save();
                    }
                        
                    Log::info('Template status updated via webhook', ['name' => $templateName, 'status' => $event]);
                }
                return response('EVENT_RECEIVED', 200);
            }
            
            if ($value && $field === 'messages') {
                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;
                $displayPhoneNumber = $value['metadata']['display_phone_number'] ?? null;
                
                // Process incoming messages
                if (isset($value['messages'][0])) {
                    $message = $value['messages'][0];
                    $from = $message['from'] ?? null;
                    
                    $msgType = $message['type'] ?? 'text';
                    $msgBody = $message['text']['body'] ?? '';
                    
                    if ($msgType === 'interactive') {
                        if (isset($message['interactive']['button_reply']['title'])) {
                            $msgBody = $message['interactive']['button_reply']['title'];
                        } elseif (isset($message['interactive']['list_reply']['title'])) {
                            $msgBody = $message['interactive']['list_reply']['title'];
                        }
                    } elseif ($msgType === 'button' && isset($message['button']['text'])) {
                        $msgBody = $message['button']['text'];
                    }
                    
                    $messageId = $message['id'] ?? null;
                    if (!$messageId || !$from || !$phoneNumberId ||
                        \App\Models\WhatsappMessage::where('whatsapp_message_id', $messageId)->exists()) {
                        return response('EVENT_RECEIVED', 200);
                    }
                    
                    // Get contact profile name if available
                    $contactName = $value['contacts'][0]['profile']['name'] ?? $from;
                    
                    Log::info('WhatsApp message received.', [
                        'message_type' => $msgType,
                        'phone_number_id' => $phoneNumberId,
                    ]);
                    
                    // Find the associated WhatsApp Account
                    $account = \App\Models\WhatsappAccount::where('phone_number_id', $phoneNumberId)->first();
                    
                    if ($account) {
                        // Get or create Phone Number record
                        $phoneNumber = WhatsappPhoneNumber::firstOrCreate(
                            ['phone_number_id' => $phoneNumberId],
                            [
                                'whatsapp_account_id' => $account->id,
                                'status' => 'CONNECTED',
                                'phone_number' => $displayPhoneNumber ?? $phoneNumberId,
                                'display_name' => $displayPhoneNumber ?? $phoneNumberId,
                            ]
                        );
                        
                        if ($phoneNumber->whatsapp_account_id !== $account->id || strtoupper($phoneNumber->status) === 'DISCONNECTED') {
                            return response('EVENT_RECEIVED', 200);
                        }

                        // Get or create Contact
                        $contact = \App\Models\WhatsappContact::firstOrCreate(
                            ['user_id' => $account->user_id, 'phone_number' => $from],
                            ['name' => $contactName, 'opted_in' => false, 'last_message_at' => now()]
                        );
                        
                        // Check for Opt-in / Opt-out keywords
                        $msgTextLower = trim(strtolower($msgBody));
                        $optOutKeywords = ['stop', 'unsubscribe', 'cancel', 'quit'];
                        $optInKeywords = ['start', 'unstop', 'subscribe'];
                        
                        $optStatusChanged = false;
                        if (in_array($msgTextLower, $optOutKeywords)) {
                            $contact->opted_in = false;
                            $optStatusChanged = true;
                            Log::info('Contact opted OUT', ['contact_id' => $contact->id]);
                        } elseif (in_array($msgTextLower, $optInKeywords)) {
                            $contact->opted_in = true;
                            $optStatusChanged = true;
                            Log::info('Contact opted IN', ['contact_id' => $contact->id]);
                        }
                        
                        if ($optStatusChanged || $contact->name !== $contactName) {
                            if ($contact->name !== $contactName) {
                                $contact->name = $contactName;
                            }
                            $contact->last_message_at = now();
                            $contact->save();
                        } else {
                            $contact->update(['last_message_at' => now()]);
                        }
                        
                        // Get or create Conversation
                        $conversation = \App\Models\WhatsappConversation::firstOrCreate(
                            [
                                'whatsapp_phone_number_id' => $phoneNumber->id,
                                'whatsapp_contact_id' => $contact->id,
                            ],
                            ['status' => 'open', 'last_message_at' => now()]
                        );
                        
                        // Update conversation last_message_at
                        $conversation->update(['last_message_at' => now()]);
                        
                        // Handle reactions
                        if (($message['type'] ?? '') === 'reaction') {
                            $reactionEmoji = $message['reaction']['emoji'] ?? '';
                            $targetMessageId = $message['reaction']['message_id'] ?? null;
                            
                            if ($targetMessageId) {
                                $targetMessage = \App\Models\WhatsappMessage::where('whatsapp_conversation_id', $conversation->id)->where('whatsapp_message_id', $targetMessageId)->first();
                                if ($targetMessage) {
                                    // Empty emoji means reaction was removed
                                    $targetMessage->update([
                                        'reaction_emoji' => $reactionEmoji ?: null,
                                        'reaction_whatsapp_message_id' => $reactionEmoji ? $messageId : null,
                                    ]);
                                    
                                    Log::info('Reaction updated on message', ['target' => $targetMessageId, 'emoji' => $reactionEmoji]);
                                    
                                    if (class_exists(\App\Events\WhatsappMessageReceived::class)) {
                                        broadcast(new \App\Events\WhatsappMessageReceived($targetMessage->fresh()))->toOthers();
                                    }
                                }
                            }
                            
                            $conversation->update(['last_message_at' => now()]);
                            return response('EVENT_RECEIVED', 200);
                        }
                        
                        // Handle media messages (image, video, audio, document, sticker)
                        $mediaTypes = ['image', 'video', 'audio', 'document', 'sticker', 'voice'];
                        $msgType = $message['type'] ?? 'text';
                        $mediaUrl = null;
                        $mediaMimeType = null;
                        $mediaFilename = null;
                        $mediaCaption = null;
                        $contentText = $msgBody;
                        
                        if (in_array($msgType, $mediaTypes)) {
                            // For voice notes, WhatsApp uses 'audio' type with ptt=true
                            $mediaKey = $msgType === 'voice' ? 'audio' : $msgType;
                            $mediaData = $message[$mediaKey] ?? null;
                            
                            if ($mediaData && isset($mediaData['id'])) {
                                $mediaMimeType = $mediaData['mime_type'] ?? null;
                                $mediaFilename = $mediaData['filename'] ?? null;
                                $mediaCaption = $mediaData['caption'] ?? null;
                                
                                // Download media from WhatsApp
                                try {
                                    $apiService = app(WhatsappCloudApiService::class);
                                    $downloadUrl = $apiService->getMediaUrl($account, $mediaData['id']);
                                    
                                    if ($downloadUrl) {
                                        $mediaUrl = $apiService->downloadMedia($account, $downloadUrl, $mediaMimeType ?? 'application/octet-stream', $mediaFilename);
                                    }
                                } catch (\Exception $e) {
                                    Log::error('Failed to download WhatsApp media: ' . $e->getMessage());
                                }
                            }
                            
                            $contentText = $mediaCaption ?: '';
                        }
                        
                        // Create Message
                        $dbMessage = \App\Models\WhatsappMessage::create([
                            'whatsapp_conversation_id' => $conversation->id,
                            'direction' => 'inbound',
                            'type' => $msgType === 'voice' ? 'audio' : $msgType,
                            'content' => $contentText,
                            'media_url' => $mediaUrl,
                            'media_mime_type' => $mediaMimeType,
                            'media_filename' => $mediaFilename,
                            'media_caption' => $mediaCaption,
                            'status' => 'received',
                            'whatsapp_message_id' => $messageId,
                        ]);
                        
                        // Broadcast if necessary
                        if (class_exists(\App\Events\WhatsappMessageReceived::class)) {
                            broadcast(new \App\Events\WhatsappMessageReceived($dbMessage))->toOthers();
                        }
                        
                        // Process auto-reply for this inbound message
                        try {
                            app(WhatsappAutoReplyService::class)->processIncomingMessage(
                                $account, $contact, $conversation, $dbMessage
                            );
                        } catch (\Exception $e) {
                            Log::error('Auto-reply processing failed: ' . $e->getMessage(), [
                                'contact_id' => $contact->id,
                                'message_id' => $dbMessage->id,
                            ]);
                        }
                    } else {
                        Log::warning('Received WhatsApp message for unknown phone_number_id', ['phone_number_id' => $phoneNumberId]);
                    }
                }
                
            // Process message statuses (delivered, read, failed, etc.)
                if (isset($value['statuses'][0])) {
                    $statusData = $value['statuses'][0];
                    $messageId = $statusData['id'];
                    $status = $statusData['status'];
                    
                    $updateData = ['status' => $status];
                    
                    // Capture error message if status is failed
                    if ($status === 'failed' && isset($statusData['errors'][0])) {
                        $error = $statusData['errors'][0];
                        $errorMsg = $error['title'] ?? $error['message'] ?? 'Unknown error';
                        if (isset($error['code'])) {
                            $errorMsg = "Code {$error['code']}: {$errorMsg}";
                        }
                        if (isset($error['error_data']['details'])) {
                            $errorMsg .= " - " . $error['error_data']['details'];
                        }
                        $updateData['error_message'] = $errorMsg;
                    }
                    
                    $dbMessage = \App\Models\WhatsappMessage::with(['conversation.phoneNumber.account.user', 'template'])->where('whatsapp_message_id', $messageId)->first();
                    
                    \App\Models\WhatsappMessage::where('whatsapp_message_id', $messageId)->update($updateData);
                    
                    Log::info('Message status updated', ['id' => $messageId, 'status' => $status]);
                    
                    $dbMessage = $dbMessage ? $dbMessage->fresh() : \App\Models\WhatsappMessage::with('conversation')->where('whatsapp_message_id', $messageId)->first();
                    
                    if ($dbMessage && class_exists(\App\Events\WhatsappMessageReceived::class)) {
                        broadcast(new \App\Events\WhatsappMessageReceived($dbMessage))->toOthers();
                    }


                }
            }
            
            // Process messaging_handovers (if passed thread control)
            $messaging = $body['entry'][0]['messaging'][0] ?? null;
            if ($messaging) {
                if (isset($messaging['pass_thread_control'])) {
                    Log::info('messaging_handovers: Thread control passed to us', $messaging['pass_thread_control']);
                    // Additional logic can be added here (e.g. marking conversation as human-handled)
                }
                
                if (isset($messaging['take_thread_control'])) {
                    Log::info('messaging_handovers: Thread control taken from us', $messaging['take_thread_control']);
                }
            }
            
            // Return a '200 OK' response to all requests
            return response('EVENT_RECEIVED', 200);
        } else if (isset($body['object']) && $body['object'] === 'page') {
            // If they accidentally subscribed to Page webhooks (Messenger) for handovers
            $messaging = $body['entry'][0]['messaging'][0] ?? null;
            if ($messaging && isset($messaging['pass_thread_control'])) {
                Log::info('messaging_handovers (Page): Thread control passed', $messaging['pass_thread_control']);
            }
            return response('EVENT_RECEIVED', 200);
        } else {
            // Return a '404 Not Found' if event is not from a WhatsApp/Page API
            return response('', 404);
        }
    }
}

