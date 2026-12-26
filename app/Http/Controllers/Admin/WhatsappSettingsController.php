<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappAccount;
use App\Services\WhatsappCloudApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class WhatsappSettingsController extends Controller
{
    public function index()
    {
        $settings = Auth::user()->whatsappAccount ?? new WhatsappAccount();
        return view('admin.whatsapp.settings', compact('settings'));
    }

    public function update(Request $request, WhatsappCloudApiService $waService)
    {
        $data = $request->validate([
            'business_account_id' => 'nullable|string|max:255',
            'phone_number_id' => 'nullable|string|max:255',
            'access_token' => 'nullable|string',
            'webhook_verify_token' => 'nullable|string|max:255',
            'api_version' => 'nullable|string|max:20',
            'use_embedded_signup' => 'nullable|boolean',
            
            'notify_events' => 'nullable|array',
            'notify_events.*' => 'string',
            
            'auto_reply_enabled' => 'nullable|boolean',
            'welcome_message' => 'nullable|string',
            'away_message' => 'nullable|string',
            'auto_reply_delay_seconds' => 'nullable|integer|min:0|max:10',
            'business_hours' => 'nullable|array',
            
            'notify_email_enabled' => 'nullable|boolean',
            'notify_email_address' => 'nullable|email|max:255',
            'slack_webhook_url' => 'nullable|url|max:255',
        ]);
        
        $data['use_embedded_signup'] = $request->boolean('use_embedded_signup');
        $data['auto_reply_enabled'] = $request->has('auto_reply_enabled');
        $data['notify_email_enabled'] = $request->has('notify_email_enabled');
        $data['notify_events'] = $request->input('notify_events', []);
        $data['api_version'] = $data['api_version'] ?? config('services.whatsapp.graph_version', 'v26.0');
        $data['webhook_verify_token'] = ($data['webhook_verify_token'] ?? null) ?: 'rankly_wa_' . Str::random(48);
        
        // Process business hours - convert checkbox 'closed' values to proper booleans
        if ($request->has('business_hours')) {
            $businessHours = $request->input('business_hours', []);
            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            foreach ($days as $day) {
                if (isset($businessHours[$day])) {
                    $businessHours[$day]['closed'] = isset($businessHours[$day]['closed']);
                } else {
                    $businessHours[$day] = ['closed' => false, 'open' => '09:00', 'close' => '18:00'];
                }
            }
            $data['business_hours'] = $businessHours;
        }

        $account = Auth::user()->whatsappAccount;
        $candidate = $account ? clone $account : new WhatsappAccount();
        $candidate->fill($data);
        if ($candidate->business_account_id && $candidate->access_token
            && $candidate->isDirty(['business_account_id', 'phone_number_id', 'access_token', 'api_version'])) {
            if ($error = $waService->businessAccountError($candidate)) {
                return back()->withErrors(['business_account_id' => $error])
                    ->withInput($request->except(['access_token', 'webhook_verify_token']));
            }
        }
        
        if ($account) {
            $account->update($data);
        } else {
            Auth::user()->whatsappAccount()->create($data);
        }

        return redirect()->route('admin.whatsapp.settings')->with('success', 'WhatsApp settings updated successfully.');
    }
}
