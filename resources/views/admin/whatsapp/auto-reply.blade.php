@extends('admin.layout')

@section('title', 'Auto-Reply Rules')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">WhatsApp Auto-Reply</h1>
        <p class="text-muted mb-0">Manage automated replies for incoming WhatsApp messages.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.whatsapp.settings') }}" class="btn btn-outline-secondary btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
            Settings
        </a>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRuleModal">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Add Rule
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Stats Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center py-3">
                <div class="h2 mb-0 text-primary fw-bold">{{ $stats['active_rules'] }}<small class="text-muted fs-6">/{{ $stats['total_rules'] }}</small></div>
                <small class="text-muted">Active Rules</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center py-3">
                <div class="h2 mb-0 text-success fw-bold">{{ $stats['total_replies_today'] }}</div>
                <small class="text-muted">Replies Today</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center py-3">
                <div class="h2 mb-0 text-info fw-bold">{{ $stats['total_replies_week'] }}</div>
                <small class="text-muted">Replies This Week</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center py-3">
                <div class="h2 mb-0 {{ $stats['failed_replies'] > 0 ? 'text-danger' : 'text-muted' }} fw-bold">{{ $stats['failed_replies'] }}</div>
                <small class="text-muted">Failed (7 days)</small>
            </div>
        </div>
    </div>
</div>

<!-- Status Banner -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            @if($account->auto_reply_enabled)
                <span class="badge bg-success-subtle text-success px-3 py-2 fs-6">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Auto-Reply Active
                </span>
            @else
                <span class="badge bg-secondary-subtle text-secondary px-3 py-2 fs-6">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                    Auto-Reply Disabled
                </span>
            @endif
            <span class="text-muted small">
                Welcome: {{ $account->welcome_message ? '✓ Set' : '✗ Not set' }} &nbsp;|&nbsp;
                Away: {{ $account->away_message ? '✓ Set' : '✗ Not set' }} &nbsp;|&nbsp;
                Delay: {{ $account->auto_reply_delay_seconds ?? 0 }}s
            </span>
        </div>
        <div class="d-flex gap-2">
            @if(!empty($stats['replies_by_type']))
                @foreach($stats['replies_by_type'] as $type => $count)
                    <span class="badge bg-light text-dark border">{{ ucfirst(str_replace('_', ' ', $type)) }}: {{ $count }}</span>
                @endforeach
            @endif
        </div>
    </div>
</div>

<!-- Tabs: Rules | Logs -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
        <ul class="nav nav-tabs border-bottom" id="autoReplyTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold" id="rules-tab" data-bs-toggle="tab" data-bs-target="#rules-pane" type="button" role="tab">
                    Keyword Rules <span class="badge bg-primary ms-1">{{ $rules->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs-pane" type="button" role="tab">
                    Reply Logs <span class="badge bg-secondary ms-1">{{ $logs->total() }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content">
            <!-- Rules Tab -->
            <div class="tab-pane fade show active" id="rules-pane" role="tabpanel">
                @if($rules->isEmpty())
                    <div class="text-center py-5">
                        <div class="mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-muted"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        </div>
                        <h5 class="text-muted">No Auto-Reply Rules Yet</h5>
                        <p class="text-muted small mb-3">Create keyword-based rules to automatically respond when customers send specific messages.</p>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addRuleModal">
                            Create Your First Rule
                        </button>
                    </div>
                @else
                    <div class="mb-3">
                        <p class="small text-muted mb-0">
                            <strong>Tip:</strong> Rules are matched in priority order (highest first). Use placeholders like <code>@{{name}}</code>, <code>@{{first_name}}</code>, <code>@{{phone}}</code>, <code>@{{business_name}}</code> in responses.
                        </p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">Priority</th>
                                    <th width="15%">Name</th>
                                    <th width="10%">Trigger</th>
                                    <th width="20%">Keyword/Pattern</th>
                                    <th width="25%">Response</th>
                                    <th width="5%">Matches</th>
                                    <th width="8%">Cooldown</th>
                                    <th width="5%">Status</th>
                                    <th width="7%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rules as $rule)
                                <tr>
                                    <td><span class="badge bg-light text-dark border">{{ $rule->priority }}</span></td>
                                    <td class="fw-medium">{{ $rule->name }}</td>
                                    <td>
                                        <span class="badge {{ $rule->trigger_type === 'regex' ? 'bg-warning-subtle text-warning' : 'bg-info-subtle text-info' }}">
                                            {{ $rule->trigger_type }}
                                        </span>
                                    </td>
                                    <td><code class="small">{{ Str::limit($rule->trigger_value, 40) }}</code></td>
                                    <td class="small text-muted">{{ Str::limit($rule->response_message, 60) }}</td>
                                    <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $rule->match_count }}</span></td>
                                    <td class="small">{{ $rule->cooldown_minutes }}m</td>
                                    <td>
                                        <form action="{{ route('admin.whatsapp.auto-reply.toggle', $rule) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                                                @if($rule->is_active)
                                                    <span class="badge bg-success">Active</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactive</span>
                                                @endif
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-sm btn-outline-primary p-1" data-bs-toggle="modal" data-bs-target="#editRuleModal{{ $rule->id }}" title="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            </button>
                                            <form action="{{ route('admin.whatsapp.auto-reply.destroy', $rule) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this rule?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger p-1" title="Delete">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Logs Tab -->
            <div class="tab-pane fade" id="logs-pane" role="tabpanel">
                @if($logs->isEmpty())
                    <div class="text-center py-5">
                        <h5 class="text-muted">No Auto-Reply Logs</h5>
                        <p class="text-muted small">Logs will appear here once auto-replies start being sent.</p>
                    </div>
                @else
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small">Showing {{ $logs->firstItem() }}-{{ $logs->lastItem() }} of {{ $logs->total() }}</span>
                        <form action="{{ route('admin.whatsapp.auto-reply.clear-logs') }}" method="POST" onsubmit="return confirm('Are you sure you want to clear all auto-reply logs?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm">Clear All Logs</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Time</th>
                                    <th>Contact</th>
                                    <th>Type</th>
                                    <th>Trigger</th>
                                    <th>Response</th>
                                    <th>Rule</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                <tr>
                                    <td class="small text-nowrap">{{ $log->created_at->format('M d, g:i A') }}</td>
                                    <td class="small">
                                        {{ $log->contact->name ?? 'Unknown' }}
                                        <div class="text-muted" style="font-size: 0.7rem">{{ $log->contact->phone_number ?? '' }}</div>
                                    </td>
                                    <td>
                                        @php
                                            $typeBadge = match($log->reply_type) {
                                                'welcome' => 'bg-success-subtle text-success',
                                                'away' => 'bg-warning-subtle text-warning',
                                                'keyword' => 'bg-info-subtle text-info',
                                                'opt_out_ack' => 'bg-danger-subtle text-danger',
                                                'opt_in_ack' => 'bg-primary-subtle text-primary',
                                                default => 'bg-secondary-subtle text-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $typeBadge }}">{{ ucfirst(str_replace('_', ' ', $log->reply_type)) }}</span>
                                    </td>
                                    <td class="small text-muted">{{ Str::limit($log->trigger_text, 30) }}</td>
                                    <td class="small text-muted">{{ Str::limit($log->response_text, 40) }}</td>
                                    <td class="small">{{ $log->rule->name ?? '—' }}</td>
                                    <td>
                                        @if($log->status === 'sent')
                                            <span class="badge bg-success-subtle text-success">Sent</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger" title="{{ $log->error_message }}">Failed</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Add Rule Modal -->
<div class="modal fade" id="addRuleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.whatsapp.auto-reply.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Auto-Reply Rule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Rule Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g., Greeting response" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Priority</label>
                            <input type="number" name="priority" class="form-control" value="0" min="0" max="1000">
                            <div class="form-text">Higher = checked first</div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Match Type <span class="text-danger">*</span></label>
                            <select name="trigger_type" class="form-select" required>
                                <option value="contains">Contains</option>
                                <option value="exact">Exact Match</option>
                                <option value="starts_with">Starts With</option>
                                <option value="regex">Regex Pattern</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Keyword / Pattern <span class="text-danger">*</span></label>
                            <input type="text" name="trigger_value" class="form-control" placeholder="e.g., hello, hi, pricing" required>
                            <div class="form-text">For "contains", enter the keyword to look for in the message.</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Response Message <span class="text-danger">*</span></label>
                        <textarea name="response_message" class="form-control" rows="4" placeholder="Hello @{{name}}! Thanks for reaching out..." required></textarea>
                        <div class="form-text">
                            Supports placeholders: <code>@{{name}}</code> <code>@{{first_name}}</code> <code>@{{phone}}</code> <code>@{{business_name}}</code>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cooldown (minutes)</label>
                            <input type="number" name="cooldown_minutes" class="form-control" value="60" min="0" max="10080">
                            <div class="form-text">Minimum time before re-sending this reply to the same contact.</div>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newRuleActive" checked>
                                <label class="form-check-label fw-semibold" for="newRuleActive">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Rule Modals -->
@foreach($rules as $rule)
<div class="modal fade" id="editRuleModal{{ $rule->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.whatsapp.auto-reply.update', $rule) }}" method="POST">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Rule: {{ $rule->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Rule Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ $rule->name }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Priority</label>
                            <input type="number" name="priority" class="form-control" value="{{ $rule->priority }}" min="0" max="1000">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Match Type <span class="text-danger">*</span></label>
                            <select name="trigger_type" class="form-select" required>
                                <option value="contains" {{ $rule->trigger_type === 'contains' ? 'selected' : '' }}>Contains</option>
                                <option value="exact" {{ $rule->trigger_type === 'exact' ? 'selected' : '' }}>Exact Match</option>
                                <option value="starts_with" {{ $rule->trigger_type === 'starts_with' ? 'selected' : '' }}>Starts With</option>
                                <option value="regex" {{ $rule->trigger_type === 'regex' ? 'selected' : '' }}>Regex Pattern</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Keyword / Pattern <span class="text-danger">*</span></label>
                            <input type="text" name="trigger_value" class="form-control" value="{{ $rule->trigger_value }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Response Message <span class="text-danger">*</span></label>
                        <textarea name="response_message" class="form-control" rows="4" required>{{ $rule->response_message }}</textarea>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cooldown (minutes)</label>
                            <input type="number" name="cooldown_minutes" class="form-control" value="{{ $rule->cooldown_minutes }}" min="0" max="10080">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editRuleActive{{ $rule->id }}" {{ $rule->is_active ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="editRuleActive{{ $rule->id }}">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
