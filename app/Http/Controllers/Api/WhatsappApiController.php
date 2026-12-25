<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WhatsappTemplate;
use App\Models\WhatsappContact;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class WhatsappApiController extends Controller
{
    public function sendTemplate(Request $request)
    {
        $validToken = (string) config('services.whatsapp.api_token');
        if ($validToken === '') {
            return response()->json(['success' => false, 'error' => 'WhatsApp API access is not configured.'], 503);
        }

        $providedToken = $request->bearerToken()
            ?: $request->header('X-WhatsApp-API-Key')
            ?: $request->input('token');
        if (!$providedToken || !hash_equals($validToken, (string) $providedToken)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized access.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'template_id' => 'required|exists:whatsapp_templates,id',
            'number' => 'required|string',
            'opted_in' => 'required|accepted',
            'file' => 'nullable|string',
            'name' => 'nullable|string',
            'otp' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $template = WhatsappTemplate::find($request->template_id);
        if (strtolower((string) $template->status) !== 'approved') {
            return response()->json(['success' => false, 'error' => 'Only approved WhatsApp templates can be sent.'], 422);
        }
        $account = $template->account;

        if (!$account) {
            return response()->json(['success' => false, 'error' => 'No WhatsApp account found for this template.'], 404);
        }

        $phoneNumberId = $account->phone_number_id;
        $phoneNumberModel = $account->phoneNumbers()->where('phone_number_id', $phoneNumberId)->first();
        if (!$phoneNumberModel) {
            $phoneNumberModel = $account->phoneNumbers()->first();
            if ($phoneNumberModel) {
                $phoneNumberId = $phoneNumberModel->phone_number_id;
            }
        }

        if (!$phoneNumberId || !$phoneNumberModel) {
            return response()->json(['success' => false, 'error' => 'No phone number configured for this account.'], 400);
        }

        // Clean up phone number
        $cleanNumber = preg_replace('/[^0-9]/', '', $request->number);
        
        $contact = WhatsappContact::firstOrCreate([
            'user_id' => $account->user_id,
            'phone_number' => $cleanNumber,
        ], [
            'name' => $request->filled('name') ? $request->name : 'API Contact',
            'opted_in' => false,
        ]);

        $contact->update(['opted_in' => true]);

        // If contact exists but was default, update it
        if ($request->filled('name') && $contact->name === 'API Contact') {
            $contact->update(['name' => $request->name]);
        }

        $conversation = WhatsappConversation::firstOrCreate([
            'whatsapp_phone_number_id' => $phoneNumberModel->id,
            'whatsapp_contact_id' => $contact->id,
        ], [
            'status' => 'open',
            'last_message_at' => now(),
        ]);

        $messageRecord = WhatsappMessage::create([
            'whatsapp_conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'type' => 'template',
            'content' => $template->name,
            'whatsapp_template_id' => $template->id,
            'status' => 'pending',
        ]);

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => $cleanNumber,
            "type" => "template",
            "template" => [
                "name" => $template->name,
                "language" => [
                    "code" => $template->language
                ]
            ]
        ];

        $components = [];

        // Process file if provided
        if ($request->filled('file')) {
            $fileInput = $request->file;
            $isUrl = filter_var($fileInput, FILTER_VALIDATE_URL);
            $filePath = $fileInput;
            $tempPath = null;

            if ($isUrl) {
                $ext = pathinfo(parse_url($fileInput, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'pdf';
                $tempPath = sys_get_temp_dir() . '/wa_media_' . uniqid() . '.' . $ext;
                
                try {
                    $response = Http::get($fileInput);
                    if ($response->successful()) {
                        file_put_contents($tempPath, $response->body());
                        $filePath = $tempPath;
                    } else {
                        return response()->json(['success' => false, 'error' => 'Could not download media file from URL.'], 400);
                    }
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'error' => 'Exception while downloading media: ' . $e->getMessage()], 400);
                }
            }

            if (file_exists($filePath)) {
                $mediaId = $this->uploadMedia($account, $filePath, $phoneNumberId);
                
                // Cleanup downloaded file
                if ($tempPath && file_exists($tempPath)) {
                    unlink($tempPath);
                }

                if ($mediaId) {
                    // Determine header type based on extension
                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    $mediaType = 'document'; // default
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $mediaType = 'image';
                    } elseif (in_array($ext, ['mp4', '3gp'])) {
                        $mediaType = 'video';
                    }

                    $components[] = [
                        "type" => "header",
                        "parameters" => [
                            [
                                "type" => $mediaType,
                                $mediaType => [
                                    "id" => $mediaId
                                ]
                            ]
                        ]
                    ];
                } else {
                    Log::error('API: Failed to upload media file before sending template', ['file' => $filePath]);
                }
            } else {
                Log::error('API: Media file does not exist', ['file' => $filePath]);
                return response()->json(['success' => false, 'error' => 'Media file not found at the specified path.'], 404);
            }
        }

        // Process name if provided, but not for authentication templates
        if ($request->filled('name') && $template->category !== 'AUTHENTICATION') {
            $components[] = [
                "type" => "body",
                "parameters" => [
                    [
                        "type" => "text",
                        "text" => $request->name
                    ]
                ]
            ];
        }

        // Ensure proper OTP components for authentication templates
        if ($template->category === 'AUTHENTICATION') {
            $hasBody = false;
            $hasButton = false;
            $otpValue = $request->filled('otp') ? (string) $request->otp : (string) rand(100000, 999999);

            foreach ($components as $component) {
                if (isset($component['type']) && strtolower($component['type']) === 'body') {
                    $hasBody = true;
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
                return response()->json(['success' => true, 'message_id' => $result['messages'][0]['id']]);
            } else {
                Log::error('API: Failed to send template', ['response' => $result]);
                $messageRecord->update([
                    'status' => 'failed',
                    'error_message' => json_encode($result['error'] ?? $result),
                ]);
                return response()->json(['success' => false, 'error' => $result['error'] ?? $result], 400);
            }
        } catch (\Exception $e) {
            Log::error('API: Exception ' . $e->getMessage());
            $messageRecord->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    private function uploadMedia($account, $filePath, $phoneNumberId)
    {
        try {
            $mimeType = mime_content_type($filePath);
            
            $response = Http::withToken($account->access_token)
                ->attach('file', file_get_contents($filePath), basename($filePath))
                ->post("https://graph.facebook.com/{$account->api_version}/{$phoneNumberId}/media", [
                    'messaging_product' => 'whatsapp',
                    'type' => $mimeType
                ]);
            
            if ($response->successful()) {
                return $response->json('id');
            }
            Log::error('Failed to upload media', ['response' => $response->json()]);
        } catch (\Exception $e) {
            Log::error('Exception uploading media: ' . $e->getMessage());
        }
        return null;
    }
}
