<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappAutoReplyLog;
use App\Models\WhatsappAutoReplyRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WhatsappAutoReplyController extends Controller
{
    /**
     * Display auto-reply rules management page with logs.
     */
    public function index(Request $request)
    {
        $account = Auth::user()->whatsappAccount;

        if (!$account) {
            return redirect()->route('admin.whatsapp.settings')
                ->with('error', 'Please configure your WhatsApp account first.');
        }

        $rules = WhatsappAutoReplyRule::where('whatsapp_account_id', $account->id)
            ->orderByDesc('priority')
            ->get();

        $logs = WhatsappAutoReplyLog::where('whatsapp_account_id', $account->id)
            ->with(['contact', 'rule'])
            ->latest()
            ->paginate(25);

        // Stats for the dashboard
        $stats = [
            'total_rules' => $rules->count(),
            'active_rules' => $rules->where('is_active', true)->count(),
            'total_replies_today' => WhatsappAutoReplyLog::where('whatsapp_account_id', $account->id)
                ->whereDate('created_at', today())
                ->count(),
            'total_replies_week' => WhatsappAutoReplyLog::where('whatsapp_account_id', $account->id)
                ->where('created_at', '>=', now()->subWeek())
                ->count(),
            'failed_replies' => WhatsappAutoReplyLog::where('whatsapp_account_id', $account->id)
                ->where('status', 'failed')
                ->where('created_at', '>=', now()->subWeek())
                ->count(),
            'replies_by_type' => WhatsappAutoReplyLog::where('whatsapp_account_id', $account->id)
                ->where('created_at', '>=', now()->subWeek())
                ->selectRaw('reply_type, COUNT(*) as count')
                ->groupBy('reply_type')
                ->pluck('count', 'reply_type')
                ->toArray(),
        ];

        return view('admin.whatsapp.auto-reply', compact('rules', 'logs', 'stats', 'account'));
    }

    /**
     * Store a new auto-reply rule.
     */
    public function store(Request $request)
    {
        $account = Auth::user()->whatsappAccount;

        if (!$account) {
            return redirect()->back()->with('error', 'WhatsApp account not configured.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|in:exact,contains,starts_with,regex',
            'trigger_value' => 'required|string|max:1000',
            'response_message' => 'required|string|max:4096',
            'priority' => 'nullable|integer|min:0|max:1000',
            'cooldown_minutes' => 'nullable|integer|min:0|max:10080',
            'is_active' => 'nullable|boolean',
        ]);

        // Validate regex if trigger_type is regex
        if ($data['trigger_type'] === 'regex') {
            if (@preg_match($data['trigger_value'], '') === false) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['trigger_value' => 'Invalid regex pattern. Make sure to include delimiters (e.g., /pattern/i).']);
            }
        }

        $data['whatsapp_account_id'] = $account->id;
        $data['is_active'] = $request->has('is_active');
        $data['priority'] = $data['priority'] ?? 0;
        $data['cooldown_minutes'] = $data['cooldown_minutes'] ?? 60;

        WhatsappAutoReplyRule::create($data);

        return redirect()->route('admin.whatsapp.auto-reply.index')
            ->with('success', 'Auto-reply rule created successfully.');
    }

    /**
     * Update an existing auto-reply rule.
     */
    public function update(Request $request, WhatsappAutoReplyRule $rule)
    {
        $account = Auth::user()->whatsappAccount;

        if (!$account || $rule->whatsapp_account_id !== $account->id) {
            abort(403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|in:exact,contains,starts_with,regex',
            'trigger_value' => 'required|string|max:1000',
            'response_message' => 'required|string|max:4096',
            'priority' => 'nullable|integer|min:0|max:1000',
            'cooldown_minutes' => 'nullable|integer|min:0|max:10080',
            'is_active' => 'nullable|boolean',
        ]);

        if ($data['trigger_type'] === 'regex') {
            if (@preg_match($data['trigger_value'], '') === false) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['trigger_value' => 'Invalid regex pattern.']);
            }
        }

        $data['is_active'] = $request->has('is_active');
        $data['priority'] = $data['priority'] ?? 0;
        $data['cooldown_minutes'] = $data['cooldown_minutes'] ?? 60;

        $rule->update($data);

        return redirect()->route('admin.whatsapp.auto-reply.index')
            ->with('success', 'Auto-reply rule updated successfully.');
    }

    /**
     * Toggle a rule's active status.
     */
    public function toggle(WhatsappAutoReplyRule $rule)
    {
        $account = Auth::user()->whatsappAccount;

        if (!$account || $rule->whatsapp_account_id !== $account->id) {
            abort(403);
        }

        $rule->update(['is_active' => !$rule->is_active]);

        return redirect()->route('admin.whatsapp.auto-reply.index')
            ->with('success', 'Rule ' . ($rule->is_active ? 'activated' : 'deactivated') . '.');
    }

    /**
     * Delete an auto-reply rule.
     */
    public function destroy(WhatsappAutoReplyRule $rule)
    {
        $account = Auth::user()->whatsappAccount;

        if (!$account || $rule->whatsapp_account_id !== $account->id) {
            abort(403);
        }

        $rule->delete();

        return redirect()->route('admin.whatsapp.auto-reply.index')
            ->with('success', 'Auto-reply rule deleted.');
    }

    /**
     * Clear all auto-reply logs for this account.
     */
    public function clearLogs()
    {
        $account = Auth::user()->whatsappAccount;

        if (!$account) {
            return redirect()->back()->with('error', 'No account found.');
        }

        WhatsappAutoReplyLog::where('whatsapp_account_id', $account->id)->delete();

        return redirect()->route('admin.whatsapp.auto-reply.index')
            ->with('success', 'All auto-reply logs cleared.');
    }
}
