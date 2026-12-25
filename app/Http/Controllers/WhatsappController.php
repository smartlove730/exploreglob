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
    private $verifyToken = 'random_string_token_12345';

    public function verify(Request $request)
    {
        Log::info('WhatsApp Webhook Verification hit (GET)', $request->all());
        
        $mode = $request->query('hub_mode') ?: $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?: $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?: $request->query('hub.challenge');
        
        if ($mode && $token) {
            $validTokens = [$this->verifyToken];

            if ($configToken = config('services.facebook.webhook_verify_token')) {
                $validTokens[] = $configToken;
            }

            try {
                $appTokens = \App\Models\FacebookApp::where('is_active', true)
                    ->whereNotNull('webhook_verify_token')
                    ->pluck('webhook_verify_token')
                    ->all();
                $validTokens = array_merge($validTokens, $appTokens);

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
                Log::warning('WEBHOOK_VERIFICATION_FAILED', ['expected' => $validTokens, 'received' => $token]);
                return response('Forbidden', 403);
            }
        }
        
        return response($this->verifyToken);
    }
    
    /**
     * Handle incoming WhatsApp messages and status updates (POST)
     */
    public function handleWebhook(Request $request)
    {
        // We use json_encode to bypass Monolog's 9-level depth limit for arrays
        Log::info('WhatsApp Webhook Event received (POST): ' . json_encode($request->all()));
        
        $body = $request->all();
        
        if (isset($body['object']) && $body['object'] === 'whatsapp_business_account') {
            
            $change = $body['entry'][0]['changes'][0] ?? null;
            $field = $change['field'] ?? null;
            $value = $change['value'] ?? null;
            
            if ($field === 'message_template_status_update') {
                $templateName = $value['message_template_name'] ?? null;
                $language = $value['message_template_language'] ?? null;
                $event = $value['event'] ?? null;
                
                if ($templateName && $language && $event) {
                    $templates = \App\Models\WhatsappTemplate::with('account')->where('name', $templateName)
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
                    
                    $messageId = $message['id'];
                    
                    // Get contact profile name if available
                    $contactName = $value['contacts'][0]['profile']['name'] ?? $from;
                    
                    Log::info('Message received', ['from' => $from, 'body' => $msgBody, 'phone_number_id' => $phoneNumberId]);
                    
                    // Find the associated WhatsApp Account
                    $account = \App\Models\WhatsappAccount::where('phone_number_id', $phoneNumberId)->first();
                    
                    if ($account) {
                        // Get or create Phone Number record
                        $phoneNumber = \App\Models\WhatsappPhoneNumber::firstOrCreate(
                            ['phone_number_id' => $phoneNumberId],
                            [
                                'whatsapp_account_id' => $account->id, 
                                'phone_number' => $displayPhoneNumber ?? $phoneNumberId,
                                'display_name' => $displayPhoneNumber ?? $phoneNumberId,
                            ]
                        );
                        
                        // Get or create Contact
                        $contact = \App\Models\WhatsappContact::firstOrCreate(
                            ['user_id' => $account->user_id, 'phone_number' => $from],
                            ['name' => $contactName, 'opted_in' => true, 'last_message_at' => now()]
                        );
                        
                        // Check for Opt-in / Opt-out keywords
                        $msgTextLower = trim(strtolower($msgBody));
                        $optOutKeywords = ['stop', 'unsubscribe', 'cancel', 'quit'];
                        $optInKeywords = ['start', 'unstop', 'subscribe'];
                        
                        $optStatusChanged = false;
                        if (in_array($msgTextLower, $optOutKeywords)) {
                            $contact->opted_in = false;
                            $optStatusChanged = true;
                            Log::info('Contact opted OUT', ['contact_id' => $contact->id, 'phone' => $from]);
                        } elseif (in_array($msgTextLower, $optInKeywords)) {
                            $contact->opted_in = true;
                            $optStatusChanged = true;
                            Log::info('Contact opted IN', ['contact_id' => $contact->id, 'phone' => $from]);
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
                                $targetMessage = \App\Models\WhatsappMessage::where('whatsapp_message_id', $targetMessageId)->first();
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
                    
                    if ($dbMessage && !$dbMessage->is_billed && $status === 'sent') {
                        $cost = 0;
                        if ($dbMessage->template) {
                            $category = strtoupper($dbMessage->template->category);
                            if ($category === 'MARKETING') {
                                $cost = 0.97;
                            } elseif (in_array($category, ['UTILITY', 'AUTHENTICATION'])) {
                                $cost = 0.17;
                            }
                        }
                        
                        if ($cost > 0) {
                            $user = $dbMessage->conversation->phoneNumber->account->user ?? null;
                            if ($user) {
                                $user->wallet_balance -= $cost;
                                $user->save();
                                
                                \App\Models\WalletTransaction::create([
                                    'user_id' => $user->id,
                                    'amount' => $cost,
                                    'type' => 'debit',
                                    'description' => "Charge for WhatsApp {$dbMessage->template->category} message",
                                    'reference_type' => get_class($dbMessage),
                                    'reference_id' => $dbMessage->id,
                                ]);
                                
                                $updateData['is_billed'] = true;
                                $updateData['charged_amount'] = $cost;
                            }
                        }
                    }

                    \App\Models\WhatsappMessage::where('whatsapp_message_id', $messageId)->update($updateData);
                    
                    Log::info('Message status updated', ['id' => $messageId, 'status' => $status]);
                    
                    $dbMessage = $dbMessage ? $dbMessage->fresh() : \App\Models\WhatsappMessage::with('conversation')->where('whatsapp_message_id', $messageId)->first();
                    
                    if ($dbMessage && class_exists(\App\Events\WhatsappMessageReceived::class)) {
                        broadcast(new \App\Events\WhatsappMessageReceived($dbMessage))->toOthers();
                    }

                    if ($dbMessage && $status === 'failed' && $dbMessage->whatsapp_campaign_id) {
                        $errorMsg = $updateData['error_message'] ?? '';
                        if (stripos($errorMsg, 'undeliverable') !== false || (isset($error['code']) && $error['code'] == 131026)) {
                            $contactId = $dbMessage->conversation->whatsapp_contact_id ?? null;
                            if ($contactId) {
                                $contactToDel = \App\Models\WhatsappContact::find($contactId);
                                if ($contactToDel) {
                                    Log::info('Webhook: Contact soft deleted due to undeliverable campaign message', ['contact_id' => $contactToDel->id]);
                                    $contactToDel->delete();
                                }
                            }
                        }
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
