<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappAccount;
use App\Models\WhatsappPhoneNumber;
use App\Services\WhatsappCloudApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappPhoneNumberController extends Controller
{
    public function __construct(private readonly WhatsappCloudApiService $whatsappService)
    {
    }

    /**
     * Show phone numbers page with dynamic data from DB + Meta API sync
     */
    public function index()
    {
        $account = Auth::user()->whatsappAccount;
        $phoneNumber = null;
        $businessProfile = null;
        $codeVerified = null;
        $hasNumber = false;
        $canRegister = true;

        if ($account) {
            $phoneNumber = $account->currentPhoneNumber();
            
            if ($phoneNumber) {
                $hasNumber = true;
                $canRegister = false;
                
                // Try to sync latest status from Meta API
                try {
                    $details = $this->whatsappService->getPhoneNumberDetails($account, $phoneNumber->phone_number_id);
                    if (isset($details['code_verification_status'])) {
                        $codeVerified = strtoupper($details['code_verification_status']) === 'VERIFIED';
                    }
                    $phoneNumber->update([
                        'quality_rating' => $details['quality_rating'] ?? $phoneNumber->quality_rating,
                        'status' => $details['status'] ?? $phoneNumber->status,
                        'display_name' => $details['verified_name'] ?? $phoneNumber->display_name,
                        'messaging_limit_tier' => $this->extractMessagingTier($details),
                    ]);
                    $phoneNumber = $phoneNumber->fresh();
                    
                    $businessProfile = $this->whatsappService->getBusinessProfile($account, $phoneNumber->phone_number_id);
                } catch (\Throwable $e) {
                    Log::warning('Failed to sync phone number from Meta', ['error' => $e->getMessage()]);
                }
            }
        }

        // Meta Embedded Signup config
        $facebookAppId = config('services.whatsapp.app_id');
        $whatsappConfigId = config('services.whatsapp.config_id');
        $graphVersion = $account->api_version ?? config('services.whatsapp.graph_version', 'v26.0');
        $embeddedSignupConfigured = filled($facebookAppId)
            && filled(config('services.whatsapp.app_secret'))
            && filled($whatsappConfigId);

        return view('admin.whatsapp.phone-numbers', compact(
            'account', 'phoneNumber', 'businessProfile', 'hasNumber', 'canRegister',
            'facebookAppId', 'whatsappConfigId', 'graphVersion', 'embeddedSignupConfigured', 'codeVerified'
        ));
    }

    /**
     * Handle Meta Embedded Signup callback.
     * 
     * Receives the authorization code + phone_number_id + waba_id from the 
     * Facebook JS SDK embedded signup flow. Exchanges the code for a system user
     * access token, subscribes the app to the WABA, registers the phone number
     * for Cloud API, and stores everything in the database.
     * 
     * This is the Interakt/Wati-style flow where Meta's popup handles everything
     * (business verification, phone number selection, OTP) and we just process the result.
     */
    public function embeddedSignup(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:4096',
            'phone_number_id' => 'required|regex:/^\d{1,32}$/',
            'waba_id' => 'required|regex:/^\d{1,32}$/',
        ]);

        $user = Auth::user();
        $account = $user->whatsappAccount;
        if ($account?->use_embedded_signup === false) {
            return response()->json(['success' => false, 'message' => 'Embedded Signup is disabled.'], 422);
        }
        if ($account?->currentPhoneNumber()) {
            return response()->json(['success' => false, 'message' => 'Your account already has a registered number.'], 422);
        }
        if (WhatsappPhoneNumber::where('phone_number_id', $data['phone_number_id'])
            ->where('whatsapp_account_id', '!=', $account?->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'This number is already connected.'], 422);
        }

        $appId = config('services.whatsapp.app_id');
        $appSecret = config('services.whatsapp.app_secret');
        $version = $account?->api_version ?? config('services.whatsapp.graph_version', 'v26.0');
        if (!$appId || !$appSecret || !config('services.whatsapp.config_id')) {
            return response()->json(['success' => false, 'message' => 'Meta Embedded Signup is not configured.'], 503);
        }

        try {
            $tokenResponse = Http::timeout(20)->get("https://graph.facebook.com/{$version}/oauth/access_token", [
                'client_id' => $appId,
                'client_secret' => $appSecret,
                'code' => $data['code'],
            ]);
            $token = $tokenResponse->json('access_token');
            if (!$tokenResponse->successful() || !$token) {
                return response()->json(['success' => false, 'message' => 'Meta could not exchange the signup code. Please retry.'], 422);
            }

            // Confirm the selected phone belongs to the WABA accessible with this token.
            $phone = null;
            $after = null;
            for ($page = 0; $page < 20; $page++) {
                $query = ['fields' => 'id,display_phone_number,verified_name,quality_rating,status'];
                if ($after) {
                    $query['after'] = $after;
                }
                $numbers = Http::withToken($token)->timeout(20)->get(
                    "https://graph.facebook.com/{$version}/{$data['waba_id']}/phone_numbers", $query
                );
                if (!$numbers->successful()) {
                    return response()->json(['success' => false, 'message' => 'Could not verify access to the selected business account.'], 422);
                }
                foreach ($numbers->json('data', []) as $number) {
                    if ((string) ($number['id'] ?? '') === (string) $data['phone_number_id']) {
                        $phone = $number;
                        break 2;
                    }
                }
                $after = $numbers->json('paging.next') ? $numbers->json('paging.cursors.after') : null;
                if (!$after) {
                    break;
                }
            }
            if (!$phone) {
                return response()->json(['success' => false, 'message' => 'The selected phone does not belong to the accessible business account.'], 422);
            }

            $subscription = Http::withToken($token)->timeout(20)->post(
                "https://graph.facebook.com/{$version}/{$data['waba_id']}/subscribed_apps"
            );
            if (!$subscription->successful()) {
                return response()->json(['success' => false, 'message' => 'Meta could not subscribe the app to this business account.'], 422);
            }

            $status = strtoupper($phone['status'] ?? 'PENDING') === 'CONNECTED' ? 'CONNECTED' : 'PENDING';
            $number = DB::transaction(function () use ($account, $user, $data, $token, $version, $phone, $status) {
                $attributes = [
                    'business_account_id' => $data['waba_id'],
                    'phone_number_id' => $data['phone_number_id'],
                    'access_token' => $token,
                    'api_version' => $version,
                ];
                if ($account) {
                    $account->update($attributes);
                } else {
                    $account = WhatsappAccount::create(array_merge($attributes, [
                        'user_id' => $user->id,
                        'webhook_verify_token' => 'rankly_wa_' . bin2hex(random_bytes(24)),
                    ]));
                }
                return $account->phoneNumbers()->updateOrCreate(['phone_number_id' => $data['phone_number_id']], [
                    'phone_number' => $phone['display_phone_number'] ?? $data['phone_number_id'],
                    'display_name' => $phone['verified_name'] ?? $phone['display_phone_number'] ?? $data['phone_number_id'],
                    'quality_rating' => $phone['quality_rating'] ?? 'UNKNOWN',
                    'status' => $status,
                    'messaging_limit_tier' => $this->extractMessagingTier($phone),
                    'business_profile_name' => $phone['verified_name'] ?? null,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => $status === 'CONNECTED'
                    ? 'WhatsApp number connected successfully.'
                    : 'Business account connected. Phone registration is still pending in Meta.',
                'phone_number' => $number,
            ]);
        } catch (\Throwable $e) {
            Log::warning('WhatsApp embedded signup failed.', ['exception_type' => get_class($e)]);
            return response()->json(['success' => false, 'message' => 'Could not complete Meta signup. Please retry or check the server configuration.'], 502);
        }
    }


    public function activatePhone(Request $request)
    {
        $data = $request->validate(['pin' => ['required', 'string', 'regex:/^\d{6}$/']]);
        $account = Auth::user()->whatsappAccount;
        $phone = $account?->currentPhoneNumber();
        if (!$phone || !$account->access_token) {
            return response()->json(['success' => false, 'message' => 'Connect a business account and phone first.'], 422);
        }
        if ($phone->canSend()) {
            return response()->json(['success' => false, 'message' => 'This phone is already connected.'], 422);
        }
        try {
            $result = $this->whatsappService->registerPhoneNumber($account, $phone->phone_number_id, $data['pin']);
            if (empty($result['success'])) {
                return response()->json(['success' => false, 'message' => 'Meta did not confirm registration. Check the phone status.'], 422);
            }
            $phone->update(['status' => 'CONNECTED']);
            return response()->json(['success' => true, 'message' => 'Phone registration completed.']);
        } catch (\Throwable $e) {
            Log::warning('WhatsApp phone registration failed.', ['exception_type' => get_class($e)]);
            return response()->json(['success' => false, 'message' => 'Meta could not register the phone. Check its verification and two-step verification PIN.'], 422);
        }
    }


    public function connectInbox(Request $request)
    {
        $account = $request->user()->whatsappAccount;
        if (!$account?->currentPhoneNumber()?->canSend()) {
            return back()->with('error', 'Connect a WhatsApp phone number first.');
        }
        if ($error = $this->whatsappService->businessAccountError($account)) {
            return back()->with('error', $error);
        }
        if ($error = $this->whatsappService->connectInbox($account)) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Meta confirmed the inbox subscription. Send a new WhatsApp message to test delivery.');
    }

    /**
     * Sync phone number status from Meta API
     */
    public function syncStatus(Request $request)
    {
        $account = Auth::user()->whatsappAccount;
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'WhatsApp account not configured.'], 422);
        }

        $phoneNumber = $account->currentPhoneNumber();

        // If no phone number in DB yet, try to fetch from WABA
        if (!$phoneNumber && $account->business_account_id && !$account->phoneNumbers()->exists()) {
            try {
                $numbers = $this->whatsappService->getPhoneNumbers($account);
                $firstNumber = $numbers['data'][0] ?? null;

                if ($firstNumber) {
                    $pid = $firstNumber['id'];
                    $phoneNumber = WhatsappPhoneNumber::create([
                        'whatsapp_account_id' => $account->id,
                        'phone_number_id' => $pid,
                        'phone_number' => $firstNumber['display_phone_number'] ?? $pid,
                        'display_name' => $firstNumber['verified_name'] ?? ($firstNumber['display_phone_number'] ?? $pid),
                        'quality_rating' => $firstNumber['quality_rating'] ?? 'UNKNOWN',
                        'status' => $firstNumber['status'] ?? 'PENDING',
                        'messaging_limit_tier' => $this->extractMessagingTier($firstNumber),
                        'business_profile_name' => $firstNumber['verified_name'] ?? null,
                    ]);
                    $account->update(['phone_number_id' => $pid]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Phone number found and synced from Meta!',
                        'phone_number' => $phoneNumber,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('WABA phone number fetch failed', ['error' => $e->getMessage()]);
            }

            return response()->json(['success' => false, 'message' => 'No phone numbers found on this WABA yet.'], 422);
        }

        if (!$phoneNumber) {
            return response()->json(['success' => false, 'message' => 'No phone number registered.'], 422);
        }

        try {
            $details = $this->whatsappService->getPhoneNumberDetails($account, $phoneNumber->phone_number_id);
            $phoneNumber->update([
                'quality_rating' => $details['quality_rating'] ?? $phoneNumber->quality_rating,
                'status' => $details['status'] ?? $phoneNumber->status,
                'display_name' => $details['verified_name'] ?? $phoneNumber->display_name,
                'messaging_limit_tier' => $this->extractMessagingTier($details),
            ]);

            $businessProfile = $this->whatsappService->getBusinessProfile($account, $phoneNumber->phone_number_id);
            if (!empty($businessProfile['data'][0])) {
                $profile = $businessProfile['data'][0];
                $phoneNumber->update([
                    'business_profile_name' => $profile['vertical'] ?? $phoneNumber->business_profile_name,
                    'business_profile_category' => $profile['vertical'] ?? $phoneNumber->business_profile_category,
                    'business_profile_description' => $profile['description'] ?? $phoneNumber->business_profile_description,
                ]);
            }

            return response()->json([
                'success' => true, 
                'message' => 'Phone number synced with Meta.',
                'phone_number' => $phoneNumber->fresh(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Sync failed: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Update business profile
     */
    public function updateProfile(Request $request)
    {
        $request->validate([
            'about' => 'nullable|string|max:139',
            'description' => 'nullable|string|max:512',
            'email' => 'nullable|email|max:128',
            'vertical' => 'nullable|string|max:255',
            'websites' => 'nullable|array|max:2',
            'websites.*' => 'url|max:256',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:5120', // max 5MB
        ]);

        $account = Auth::user()->whatsappAccount;
        if (!$account) {
            return back()->with('error', 'WhatsApp account not configured.');
        }

        $phoneNumber = $account->currentPhoneNumber();
        if (!$phoneNumber) {
            return back()->with('error', 'No phone number registered.');
        }

        try {
            $profileData = array_filter([
                'messaging_product' => 'whatsapp',
                'about' => $request->about,
                'description' => $request->description,
                'email' => $request->email,
                'vertical' => $request->vertical,
                'websites' => $request->websites,
            ], fn($v) => $v !== null);

            // Handle Profile Picture
            if ($request->hasFile('profile_picture')) {
                $file = $request->file('profile_picture');
                $handle = $this->whatsappService->uploadProfilePicture($account, $file->getPathname(), $file->getMimeType());
                $profileData['profile_picture_handle'] = $handle;
            }

            $this->whatsappService->updateBusinessProfile($account, $phoneNumber->phone_number_id, $profileData);

            $phoneNumber->update([
                'business_profile_category' => $request->vertical ?? $phoneNumber->business_profile_category,
                'business_profile_description' => $request->description ?? $phoneNumber->business_profile_description,
            ]);

            return back()->with('success', 'Business profile updated successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to update profile: ' . $e->getMessage());
        }
    }

    /**
     * Disconnect/deregister the phone number
     */
    public function disconnect(Request $request)
    {
        $account = Auth::user()->whatsappAccount;
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'WhatsApp account not configured.'], 422);
        }

        $phoneNumber = $account->currentPhoneNumber();
        if (!$phoneNumber) {
            return response()->json(['success' => false, 'message' => 'No phone number to disconnect.'], 422);
        }

        try {
            $result = $this->whatsappService->deregisterPhoneNumber($account, $phoneNumber->phone_number_id);
            $confirmed = !empty($result['success']);
        } catch (\Throwable $e) {
            $confirmed = false;
            Log::warning('Meta deregistration failed (proceeding with local disconnect)', ['error' => $e->getMessage()]);
        }

        // Deleting this row would cascade through conversations and messages.
        DB::transaction(function () use ($phoneNumber, $account) {
            $phoneNumber->update(['status' => 'DISCONNECTED']);
            WhatsappAccount::whereKey($account->id)
                ->where('phone_number_id', $phoneNumber->phone_number_id)
                ->update(['phone_number_id' => null]);
            $account->refresh();
        });

        return response()->json([
            'success' => true,
            'meta_confirmed' => $confirmed,
            'message' => $confirmed
                ? 'Phone number disconnected successfully.'
                : 'Disconnected locally. Meta did not confirm deregistration. Check the number in WhatsApp Manager.',
        ]);
    }

    /**
     * Manual Registration (Step 1): Add phone number ID
     */
    public function register(Request $request)
    {
        $request->validate([
            'phone_number_id' => 'required|string|regex:/^[0-9]{1,32}$/',
        ]);

        $account = Auth::user()->whatsappAccount;
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'WhatsApp account not configured.'], 422);
        }

        $existing = $account->currentPhoneNumber();
        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Your account already has a registered number.'], 422);
        }

        $phoneNumberId = $request->phone_number_id;
        if (!$account->access_token) {
            return response()->json(['success' => false, 'message' => 'Save an access token in WhatsApp settings first.'], 422);
        }
        if (WhatsappPhoneNumber::where('phone_number_id', $phoneNumberId)
            ->where('whatsapp_account_id', '!=', $account->id)->exists()) {
            return response()->json(['success' => false, 'message' => 'This number belongs to another account.'], 422);
        }

        try {
            $phoneData = $this->whatsappService->getPhoneNumberDetails($account, $phoneNumberId);
            if ((string) ($phoneData['id'] ?? '') !== $phoneNumberId) {
                return response()->json(['success' => false, 'message' => 'Meta could not confirm the phone number ID.'], 422);
            }

            $phoneNumber = DB::transaction(function () use ($account, $phoneNumberId, $phoneData) {
                $phone = $account->phoneNumbers()->updateOrCreate(['phone_number_id' => $phoneNumberId], [
                    'phone_number' => $phoneData['display_phone_number'] ?? $phoneNumberId,
                    'display_name' => $phoneData['verified_name'] ?? $phoneData['display_phone_number'] ?? $phoneNumberId,
                    'quality_rating' => $phoneData['quality_rating'] ?? 'UNKNOWN',
                    'status' => $phoneData['status'] ?? 'PENDING',
                    'messaging_limit_tier' => $this->extractMessagingTier($phoneData),
                ]);
                $account->update(['phone_number_id' => $phoneNumberId]);

                return $phone;
            });

            return response()->json([
                'success' => true,
                'message' => 'Phone number added.',
                'phone_number' => $phoneNumber,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Manual WhatsApp signup failed.', ['exception_type' => get_class($e)]);
            return response()->json(['success' => false, 'message' => 'Could not add this number. Check the Meta phone number ID and access token.'], 422);
        }
    }

    /**
     * Manual Registration (Step 2): Request verification code
     */
    public function requestCode(Request $request)
    {
        $request->validate([
            'code_method' => 'required|in:SMS,VOICE',
        ]);

        $account = Auth::user()->whatsappAccount;
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'WhatsApp account not configured.'], 422);
        }

        $phoneNumber = $account->currentPhoneNumber();
        if (!$phoneNumber) {
            return response()->json(['success' => false, 'message' => 'No phone number registered.'], 422);
        }

        try {
            $result = $this->whatsappService->requestVerificationCode($account, $phoneNumber->phone_number_id, $request->code_method);
            if (empty($result['success'])) {
                return response()->json(['success' => false, 'message' => 'Meta did not confirm the code request.'], 422);
            }
            return response()->json([
                'success' => true,
                'message' => 'Verification code requested via ' . $request->code_method,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Failed to request code: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Manual Registration (Step 3): Verify code
     */
    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string|regex:/^[0-9]{6}$/',
        ]);

        $account = Auth::user()->whatsappAccount;
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'WhatsApp account not configured.'], 422);
        }

        $phoneNumber = $account->currentPhoneNumber();
        if (!$phoneNumber) {
            return response()->json(['success' => false, 'message' => 'No phone number registered.'], 422);
        }

        try {
            $result = $this->whatsappService->verifyCode($account, $phoneNumber->phone_number_id, $request->code);
            if (empty($result['success'])) {
                return response()->json(['success' => false, 'message' => 'Meta did not confirm verification.'], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Number verified. Enter your two-step verification PIN to register the phone.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Verification failed: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Extract messaging tier from Meta API response
     */
    private function extractMessagingTier(array $details): string
    {
        if (isset($details['messaging_limit_tier'])) {
            $tier = $details['messaging_limit_tier'];
            return match($tier) {
                'TIER_50' => '50',
                'TIER_250' => '250',
                'TIER_1K' => '1K',
                'TIER_10K' => '10K',
                'TIER_100K' => '100K',
                'TIER_UNLIMITED' => 'UNLIMITED',
                default => str_replace('TIER_', '', $tier),
            };
        }
        return '1K';
    }
}

