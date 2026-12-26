<?php

namespace App\Services;

use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class WhatsappCloudApiService
{
    /**
     * Get the base URL for the Meta Graph API.
     *
     * @param string $apiVersion
     * @return string
     */
    protected function getBaseUrl(string $apiVersion): string
    {
        return "https://graph.facebook.com/{$apiVersion}";
    }

    /**
     * Send an HTTP request to the Meta Graph API.
     *
     * @param string $method
     * @param WhatsappAccount $account
     * @param string $endpoint
     * @param array $data
     * @return array
     * @throws Exception
     */
    protected function request(string $method, WhatsappAccount $account, string $endpoint, array $data = []): array
    {
        $url = $this->getBaseUrl($account->api_version) . '/' . ltrim($endpoint, '/');

        Log::info("WhatsApp API {$method} request.", ['endpoint' => $endpoint]);

        if ($method === 'post') {
            $response = Http::withToken($account->access_token)->post($url, $data);
        } else {
            $response = Http::withToken($account->access_token)->get($url, $data);
        }

        Log::info('WhatsApp API response received.', ['status' => $response->status()]);

        if ($response->failed()) {
            $error = $response->json('error.message') ?? 'Unknown WhatsApp API error';
            throw new Exception("WhatsApp API Error: {$error}");
        }

        return $response->json() ?? [];
    }

    /**
     * Fetch all phone numbers from Meta's WABA
     * 
     * @param WhatsappAccount $account
     * @return array
     */
    public function getPhoneNumbers(WhatsappAccount $account): array
    {
        return $this->request('get', $account, "/{$account->business_account_id}/phone_numbers");
    }

    /** A Meta business portfolio ID looks like a WABA ID, but has no phone_numbers edge. */
    public function businessAccountError(WhatsappAccount $account): ?string
    {
        $guidance = 'Check WhatsApp Settings. In Meta → WhatsApp → API Setup, copy the WhatsApp Business Account ID for the selected phone. The business portfolio ID cannot be used here.';
        if (!preg_match('/^[0-9]{1,32}$/D', (string) $account->business_account_id)) {
            return $guidance;
        }
        if (blank($account->access_token)) {
            return 'Save an access token in WhatsApp Settings first.';
        }

        $url = $this->getBaseUrl($account->api_version)."/{$account->business_account_id}/phone_numbers";
        $query = ['fields' => 'id', 'limit' => 100];
        for ($page = 0; $page < 20; $page++) {
            try {
                $result = Http::withToken($account->access_token)->timeout(12)->get($url, $query);
            } catch (\Illuminate\Http\Client\ConnectionException) {
                return 'Could not reach Meta to verify the WhatsApp account. Please retry.';
            }

            if (!$result->successful() || !is_array($result->json('data'))) {
                return match ((int) $result->json('error.code')) {
                    190 => 'Meta rejected the access token. Update it in WhatsApp Settings.',
                    10, 200 => 'Grant this token whatsapp_business_management access to the WhatsApp account in Meta.',
                    100 => $guidance.' Also check that the token has access to that account.',
                    default => 'Meta could not verify the WhatsApp account. Please retry.',
                };
            }
            if (!$account->phone_number_id || collect($result->json('data'))->containsStrict('id', (string) $account->phone_number_id)) {
                return null;
            }
            $after = $result->json('paging.cursors.after');
            if (!$after || !$result->json('paging.next')) {
                return 'The selected phone does not belong to this WhatsApp Business Account. '.$guidance;
            }
            $query['after'] = $after;
        }

        return 'Could not locate the selected phone in this WhatsApp Business Account.';
    }

    /** Subscribe the configured app only after verifying ownership of the phone. */
    public function connectInbox(WhatsappAccount $account): ?string
    {
        $appId = config('services.whatsapp.app_id');
        $secret = config('services.whatsapp.app_secret');
        if (!$appId || !$secret) {
            return 'Configure the WhatsApp app ID and secret before connecting the inbox.';
        }

        $base = $this->getBaseUrl($account->api_version);
        $url = "{$base}/{$account->business_account_id}/subscribed_apps";
        $client = Http::withToken($account->access_token)->timeout(15);
        $error = 'Meta could not confirm the inbox subscription. Check the app and WhatsApp account permissions.';
        try {
            $subscriptions = $client->get($url, ['limit' => 100]);
            if (!$subscriptions->successful() || !is_array($subscriptions->json('data'))) {
                return $error;
            }
            $subscription = collect($subscriptions->json('data'))->firstWhere('whatsapp_business_api_data.id', (string) $appId);
            if (!$subscription) {
                // Meta subscribes the app that issued the access token.
                $token = Http::withToken($appId.'|'.$secret)->timeout(12)
                    ->get($base.'/debug_token', ['input_token' => $account->access_token]);
                if (!$token->successful() || !$token->json('data.is_valid') || $token->json('data.app_id') !== (string) $appId) {
                    return 'Use an access token issued by the WhatsApp app configured for this panel.';
                }
                $result = $client->post($url);
                if (!$result->successful() || !$result->json('success')) {
                    return $error;
                }
                $subscriptions = $client->get($url, ['limit' => 100]);
                $subscription = collect($subscriptions->json('data'))->firstWhere('whatsapp_business_api_data.id', (string) $appId);
            }
            if (!$subscription) {
                return $error;
            }
            if (isset($subscription['override_callback_uri']) && $subscription['override_callback_uri'] !== route('whatsapp.webhook')) {
                return 'This WhatsApp account has a different webhook callback configured in Meta. Review it before changing delivery.';
            }
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return 'Could not reach Meta to confirm inbox delivery. Please retry.';
        }

        return null;
    }

    /**
     * Get a single phone number's details from Meta
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @return array
     */
    public function getPhoneNumberDetails(WhatsappAccount $account, string $phoneNumberId): array
    {
        return $this->request('get', $account, "/{$phoneNumberId}", [
            'fields' => 'verified_name,code_verification_status,quality_rating,display_phone_number,status,messaging_limit_tier,name_status,platform_type'
        ]);
    }

    /**
     * Register a phone number with Meta (request verification code)
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @param string $codeMethod
     * @return array
     */
    public function requestVerificationCode(WhatsappAccount $account, string $phoneNumberId, string $codeMethod = 'SMS'): array
    {
        return $this->request('post', $account, "/{$phoneNumberId}/request_code", [
            'code_method' => $codeMethod,
            'language' => 'en',
        ]);
    }

    /**
     * Verify the phone number with the code from Meta
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @param string $code
     * @return array
     */
    public function verifyCode(WhatsappAccount $account, string $phoneNumberId, string $code): array
    {
        return $this->request('post', $account, "/{$phoneNumberId}/verify_code", [
            'code' => $code
        ]);
    }

    /**
     * Register a phone number for cloud API (the final step to make it operational)
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @param string $pin
     * @return array
     */
    public function registerPhoneNumber(WhatsappAccount $account, string $phoneNumberId, string $pin): array
    {
        return $this->request('post', $account, "/{$phoneNumberId}/register", [
            'messaging_product' => 'whatsapp',
            'pin' => $pin,
        ]);
    }

    /**
     * Deregister a phone number from cloud API
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @return array
     */
    public function deregisterPhoneNumber(WhatsappAccount $account, string $phoneNumberId): array
    {
        return $this->request('post', $account, "/{$phoneNumberId}/deregister");
    }

    /**
     * Get business profile for a phone number
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @return array
     */
    public function getBusinessProfile(WhatsappAccount $account, string $phoneNumberId): array
    {
        return $this->request('get', $account, "/{$phoneNumberId}/whatsapp_business_profile", [
            'fields' => 'about,address,description,email,profile_picture_url,websites,vertical'
        ]);
    }

    /**
     * Update business profile for a phone number
     * 
     * @param WhatsappAccount $account
     * @param string $phoneNumberId
     * @param array $data
     * @return array
     */
    public function updateBusinessProfile(WhatsappAccount $account, string $phoneNumberId, array $data): array
    {
        $data['messaging_product'] = 'whatsapp';
        return $this->request('post', $account, "/{$phoneNumberId}/whatsapp_business_profile", $data);
    }

    /**
     * Upload a profile picture to Meta and get a handle
     * 
     * @param WhatsappAccount $account
     * @param string $filePath
     * @param string $mimeType
     * @return string
     * @throws Exception
     */
    public function uploadProfilePicture(WhatsappAccount $account, string $filePath, string $mimeType): string
    {
        $appId = config('services.whatsapp.app_id');
        if (!$appId) {
            throw new Exception('WhatsApp App ID is not configured. It is required for uploading profile pictures.');
        }
        $fileSize = filesize($filePath);
        $fileName = basename($filePath);

        // Step 1: Create upload session
        $sessionUrl = $this->getBaseUrl($account->api_version) . "/{$appId}/uploads";
        $sessionResponse = Http::withToken($account->access_token)->post($sessionUrl, [
            'file_length' => $fileSize,
            'file_type' => $mimeType,
            'file_name' => $fileName,
        ]);

        if ($sessionResponse->failed()) {
            throw new Exception("Failed to create upload session: " . $sessionResponse->json('error.message', 'Unknown error'));
        }

        $sessionId = $sessionResponse->json('id');
        if (!$sessionId) {
            throw new Exception("No upload session ID returned.");
        }

        // Step 2: Upload the file data
        $fileData = file_get_contents($filePath);
        $uploadUrl = $this->getBaseUrl($account->api_version) . "/{$sessionId}";
        
        $uploadResponse = Http::withToken($account->access_token)
            ->withHeaders([
                'file_offset' => '0'
            ])
            ->withBody($fileData, 'application/octet-stream')
            ->post($uploadUrl);

        if ($uploadResponse->failed()) {
            throw new Exception("Failed to upload file data: " . $uploadResponse->body());
        }

        $handle = $uploadResponse->json('h');
        if (!$handle) {
            throw new Exception("No file handle returned.");
        }

        return $handle;
    }

    /**
     * Get media URL from WhatsApp Cloud API
     */
        /**
     * Upload media to WhatsApp for a template example using the /media endpoint
     */
    public function uploadTemplateMedia(WhatsappAccount $account, string $filePath, string $mimeType): string
    {
        $appId = config('services.whatsapp.app_id');
        if (!$appId) {
            throw new Exception("WhatsApp App ID is not configured. It is required for uploading template media.");
        }

        $fileSize = filesize($filePath);
        $fileName = basename($filePath);

        // Step 1: Create upload session
        $sessionUrl = $this->getBaseUrl($account->api_version) . "/{$appId}/uploads";
        $sessionResponse = Http::withToken($account->access_token)->post($sessionUrl, [
            'file_length' => $fileSize,
            'file_type' => $mimeType,
            'file_name' => $fileName,
        ]);

        if ($sessionResponse->failed()) {
            throw new Exception("Failed to create upload session: " . $sessionResponse->json('error.message', 'Unknown error'));
        }

        $sessionId = $sessionResponse->json('id');
        if (!$sessionId) {
            throw new Exception("No upload session ID returned.");
        }

        // Step 2: Upload the file data
        $fileData = file_get_contents($filePath);
        $uploadUrl = $this->getBaseUrl($account->api_version) . "/{$sessionId}";
        
        $uploadResponse = Http::withToken($account->access_token)
            ->withHeaders([
                'file_offset' => '0'
            ])
            ->withBody($fileData, 'application/octet-stream')
            ->post($uploadUrl);

        if ($uploadResponse->failed()) {
            throw new Exception("Failed to upload file data: " . $uploadResponse->body());
        }

        $handle = $uploadResponse->json('h');
        if (!$handle) {
            throw new Exception("No file handle returned.");
        }

        return $handle;
    }

    public function getMediaUrl(WhatsappAccount $account, string $mediaId): ?string
    {
        try {
            $url = $this->getBaseUrl($account->api_version) . '/' . $mediaId;
            $response = Http::withToken($account->access_token)->get($url);
            
            if ($response->successful()) {
                return $response->json('url');
            }
            
            Log::error('Failed to get media URL', ['media_id' => $mediaId, 'response' => $response->json()]);
            return null;
        } catch (Exception $e) {
            Log::error('Exception getting media URL: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Download media file from WhatsApp and store locally
     */
    public function downloadMedia(WhatsappAccount $account, string $mediaUrl, string $mimeType, ?string $filename = null): ?string
    {
        try {
            $response = Http::withToken($account->access_token)
                ->timeout(30)
                ->get($mediaUrl);
            
            if (!$response->successful()) {
                Log::error('Failed to download media', ['status' => $response->status()]);
                return null;
            }
            
            $extension = $this->getExtensionFromMimeType($mimeType);
            $storagePath = 'whatsapp-media/' . date('Y/m');
            $fileName = 'wa_' . bin2hex(random_bytes(16)) . '.' . $extension;
            
            // Ensure unique filename
            $fullPath = $storagePath . '/' . $fileName;
            $diskPath = public_path('storage/' . $fullPath);
            
            // Create directory if needed
            $dir = dirname($diskPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            file_put_contents($diskPath, $response->body());
            
            return '/storage/' . $fullPath;
        } catch (Exception $e) {
            Log::error('Exception downloading media: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get file extension from MIME type
     */
    protected function getExtensionFromMimeType(string $mimeType): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            'audio/aac' => 'aac',
            'audio/mp4' => 'm4a',
            'audio/mpeg' => 'mp3',
            'audio/amr' => 'amr',
            'audio/ogg' => 'ogg',
            'audio/ogg; codecs=opus' => 'ogg',
            'application/pdf' => 'pdf',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/msword' => 'doc',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'text/plain' => 'txt',
        ];
        
        return $map[$mimeType] ?? 'bin';
    }
}

