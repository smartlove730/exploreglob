<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WhatsappAccount;
use App\Models\WhatsappTemplate;
use App\Models\WhatsappContact;
use App\Models\WhatsappGroup;
use App\Models\WhatsappCampaign;
use Carbon\Carbon;

class WhatsappCampaignController extends Controller
{
    public function index()
    {
        $campaigns = WhatsappCampaign::where('user_id', auth()->id())
            ->with('template')
            ->withCount([
                'messages as total_messages',
                'messages as sent_count' => function ($query) {
                    $query->where('status', 'sent');
                },
                'messages as delivered_count' => function ($query) {
                    $query->where('status', 'delivered');
                },
                'messages as read_count' => function ($query) {
                    $query->where('status', 'read');
                },
                'messages as failed_count' => function ($query) {
                    $query->where('status', 'failed');
                },
            ])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.whatsapp.campaigns.index', compact('campaigns'));
    }

    public function create()
    {
        $account = WhatsappAccount::where('user_id', auth()->id())->first();
        if (!$account) {
            return redirect()->route('admin.whatsapp.settings')->with('error', 'Please connect WhatsApp first.');
        }

        // Active templates (where status is APPROVED)
        // Meta returns APPROVED, but wait, let's load all to be safe, or just APPROVED.
        // Actually, some templates might not have status synced correctly.
        $templates = WhatsappTemplate::where('whatsapp_account_id', $account->id)
            ->whereNotIn('status', ['REJECTED', 'rejected', 'FAILED', 'failed'])
            ->get();
        
        $contacts = WhatsappContact::where('user_id', auth()->id())->get();
        $groups = WhatsappGroup::where('user_id', auth()->id())->get();
        
        // Fetch previous campaigns variables grouped by template
        $previousVariables = [];
        $campaigns = WhatsappCampaign::where('user_id', auth()->id())->whereNotNull('variables')->orderBy('created_at', 'desc')->get();
        foreach($campaigns as $camp) {
            if (!isset($previousVariables[$camp->whatsapp_template_id])) {
                $previousVariables[$camp->whatsapp_template_id] = $camp->variables;
            }
        }

        return view('admin.whatsapp.campaigns.create', compact('account', 'templates', 'contacts', 'groups', 'previousVariables'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'template_id' => 'required|exists:whatsapp_templates,id',
            'contact_ids' => 'nullable|array',
            'group_ids' => 'nullable|array',
            'schedule_at' => 'nullable|date',
            'custom_daily_limit' => 'nullable|integer|min:1',
            'header_variables' => 'nullable|array',
            'body_variables' => 'nullable|array',
            'exclude_template_checkbox' => 'nullable',
            'exclude_template_id' => 'nullable|exists:whatsapp_templates,id',
        ]);

        if (empty($request->contact_ids) && empty($request->group_ids)) {
            return response()->json(['success' => false, 'error' => 'Please select at least one contact or group.'], 422);
        }

        $account = WhatsappAccount::where('user_id', auth()->id())->firstOrFail();
        $template = WhatsappTemplate::findOrFail($request->template_id);
        
        if ($template->whatsapp_account_id !== $account->id) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $delay = null;
        if (!empty($request->schedule_at)) {
            $delay = Carbon::parse($request->schedule_at);
        }

        // Gather all unique contacts
        $contactIdsToMessage = [];

        if ($request->has('send_to_all_contacts') && $request->send_to_all_contacts == '1') {
            $allContacts = WhatsappContact::where('user_id', auth()->id())->pluck('id');
            foreach ($allContacts as $cid) {
                $contactIdsToMessage[$cid] = true;
            }
        } else {
            if (!empty($request->contact_ids)) {
                foreach ($request->contact_ids as $cid) {
                    $contactIdsToMessage[$cid] = true;
                }
            }
        }
        if (!empty($request->group_ids)) {
            foreach ($request->group_ids as $gid) {
                $group = WhatsappGroup::find($gid);
                if ($group && $group->user_id == auth()->id()) {
                    foreach ($group->contacts as $contact) {
                        $contactIdsToMessage[$contact->id] = true;
                    }
                }
            }
        }
        $contactIdsToMessage = array_keys($contactIdsToMessage);
        
        if (empty($contactIdsToMessage)) {
            return response()->json(['success' => false, 'error' => 'No valid contacts found.'], 422);
        }

        // Apply dynamic conditions
        if ($request->has('exclude_template_checkbox') && $request->exclude_template_checkbox === 'on' && $request->filled('exclude_template_id')) {
            $excludeTemplateId = $request->exclude_template_id;
            
            // Find contacts who already received this template
            $excludedContactIds = \App\Models\WhatsappConversation::whereHas('messages', function($query) use ($excludeTemplateId) {
                $query->where('whatsapp_template_id', $excludeTemplateId)
                      ->whereIn('status', ['sent', 'delivered', 'read']); // Exclude only if it was successfully sent
            })->pluck('whatsapp_contact_id')->toArray();

            $contactIdsToMessage = array_diff($contactIdsToMessage, $excludedContactIds);
            
            if (empty($contactIdsToMessage)) {
                return response()->json(['success' => false, 'error' => 'All selected contacts have already received the chosen template.'], 422);
            }
        }

        // Determine the daily limit based on the connected phone number's tier
        $phoneNumber = \App\Models\WhatsappPhoneNumber::where('whatsapp_account_id', $account->id)
            ->whereIn('status', ['connected', 'registered', 'APPROVED'])
            ->first();
        if (!$phoneNumber) {
            $phoneNumber = \App\Models\WhatsappPhoneNumber::where('whatsapp_account_id', $account->id)->first();
        }

        $dailyLimit = null; // null means UNLIMITED
        if ($request->filled('custom_daily_limit') && $request->custom_daily_limit > 0) {
            $dailyLimit = (int)$request->custom_daily_limit;
        } else {
            if ($phoneNumber && $phoneNumber->messaging_limit_tier) {
                $tier = $phoneNumber->messaging_limit_tier;
                if ($tier == '50') $dailyLimit = 50;
                elseif ($tier == '250') $dailyLimit = 250;
                elseif ($tier == '1K') $dailyLimit = 1000;
                elseif ($tier == '10K') $dailyLimit = 10000;
                elseif ($tier == '100K') $dailyLimit = 100000;
                elseif ($tier == 'UNLIMITED') $dailyLimit = null;
                else $dailyLimit = (int)$tier > 0 ? (int)$tier : 1000;
            } else {
                $dailyLimit = 1000; // default safe limit if tier not available
            }
        }

        // Build variables for DB
        $variables = [
            'header' => $request->header_variables ?? [],
            'body' => $request->body_variables ?? [],
            'daily_limit' => $dailyLimit,
        ];

        // Build Meta API components
        $components = [];
        if (!empty($variables['header'])) {
            $parameters = [];
            foreach ($variables['header'] as $val) {
                $parameters[] = ['type' => 'text', 'text' => $val];
            }
            if (!empty($parameters)) {
                $components[] = [
                    'type' => 'header',
                    'parameters' => $parameters
                ];
            }
        }
        if (!empty($variables['body'])) {
            $parameters = [];
            foreach ($variables['body'] as $val) {
                $parameters[] = ['type' => 'text', 'text' => $val];
            }
            if (!empty($parameters)) {
                $components[] = [
                    'type' => 'body',
                    'parameters' => $parameters
                ];
            }
        }

        // Generate Campaign
        $campaignIdStr = date('YmdHis') . '_' . uniqid();
        $campaign = WhatsappCampaign::create([
            'user_id' => auth()->id(),
            'whatsapp_account_id' => $account->id,
            'campaign_id' => $campaignIdStr,
            'whatsapp_template_id' => $template->id,
            'status' => $delay ? 'scheduled' : 'processing',
            'scheduled_at' => $delay,
            'variables' => $variables,
        ]);

        $queuedCount = 0;
        
        foreach ($contactIdsToMessage as $contactId) {
            if ($delay) {
                \App\Jobs\SendWhatsappTemplateJob::dispatch($account->id, $template->id, $contactId, $components, $campaign->id)->delay($delay)->onQueue('whatsapp-outbound');
            } else {
                \App\Jobs\SendWhatsappTemplateJob::dispatch($account->id, $template->id, $contactId, $components, $campaign->id)->onQueue('whatsapp-outbound');
            }
            $queuedCount++;
        }

        return response()->json([
            'success' => true,
            'message' => ($delay ? 'Campaign scheduled for ' . $queuedCount . ' contacts.' : 'Campaign started for ' . $queuedCount . ' contacts.'),
            'campaign_id' => $campaignIdStr,
        ]);
    }

    public function export(WhatsappCampaign $campaign)
    {
        if ($campaign->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        $fileName = 'campaign_export_' . $campaign->campaign_id . '.csv';

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        // Optimized way using generators to stream the response
        $callback = function() use ($campaign) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Contact Name', 'Phone Number', 'Message Status', 'Error Message', 'Sent At']);

            $campaign->messages()->with('conversation.contact')->chunkById(500, function($messages) use ($file) {
                foreach ($messages as $message) {
                    $contact = $message->conversation->contact ?? null;
                    fputcsv($file, [
                        $contact ? $contact->name : 'N/A',
                        $contact ? $contact->phone_number : 'N/A',
                        strtoupper($message->status),
                        $message->error_message ?? '',
                        $message->created_at->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function forceNextBatch(WhatsappCampaign $campaign)
    {
        if ($campaign->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        if ($campaign->status !== 'processing') {
            return redirect()->back()->with('error', 'Only processing campaigns can be forced to send the next batch.');
        }

        $dailyLimit = $campaign->variables['daily_limit'] ?? 0;
        if ($dailyLimit <= 0) {
            return redirect()->back()->with('error', 'This campaign does not have a daily limit set (it is unlimited).');
        }

        // Add bonus to variables
        $bonusKey = 'bonus_' . now()->toDateString();
        $variables = $campaign->variables;
        $currentBonus = $variables[$bonusKey] ?? 0;
        $variables[$bonusKey] = $currentBonus + $dailyLimit;
        
        $campaign->variables = $variables;
        $campaign->save();

        // Update up to $dailyLimit jobs in the queue that are delayed, setting them to now
        $updated = \DB::table('jobs')
            ->whereIn('queue', ['whatsapp', 'whatsapp-outbound'])
            ->where('payload', 'like', '%campaignId%;i:' . $campaign->id . ';%')
            ->where('available_at', '>', now()->timestamp)
            ->orderBy('available_at', 'asc')
            ->limit($dailyLimit)
            ->update(['available_at' => now()->timestamp]);

        return redirect()->back()->with('success', 'Next batch of ' . $dailyLimit . ' contacts (actually awakened ' . $updated . ' sleeping jobs) has been forced to send immediately today!');
    }

    public function stop(WhatsappCampaign $campaign)
    {
        if ($campaign->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        if (in_array($campaign->status, ['processing', 'scheduled', 'pending'])) {
            $campaign->status = 'stopped';
            $campaign->save();
            return redirect()->back()->with('success', 'Campaign stopped successfully.');
        }

        return redirect()->back()->with('error', 'Campaign is not currently running.');
    }

    public function destroy(WhatsappCampaign $campaign)
    {
        if ($campaign->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        // Setting status to deleted prevents running jobs from executing
        $campaign->status = 'deleted';
        $campaign->save();

        $campaign->messages()->delete();
        $campaign->delete();

        return redirect()->back()->with('success', 'Campaign deleted successfully.');
    }
}

