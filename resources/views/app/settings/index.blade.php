@extends('admin.layout')

@section('title', 'Settings')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <div>
        <h1 class="h3 mb-1 font-weight-bold">Settings</h1>
        <p class="text-muted mb-0">Manage your profile details, security credentials, and system configurations.</p>
    </div>
    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
        <span class="badge {{ $isAdmin ? 'bg-primary' : 'bg-secondary' }} px-3 py-2 text-capitalize" style="font-size: 0.85rem;">
            {{ $isAdmin ? 'Administrator' : 'Member' }}
        </span>
        @if(auth()->user()?->hasVerifiedEmail())
            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-2" style="font-size: 0.82rem;">
                ✓ Verified
            </span>
        @endif
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Profile Information -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <h5 class="card-title mb-0">Profile Information</h5>
                </div>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small mb-4">Update your account name and email address.</p>

                <form method="POST" action="{{ route('app.settings.profile') }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label class="form-label font-weight-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', auth()->user()->name) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label font-weight-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', auth()->user()->email) }}" required>
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-primary px-4">Save Profile Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Security & Password -->
    <div class="col-12 col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-danger"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <h5 class="card-title mb-0">Security & Password</h5>
                </div>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small mb-4">Ensure your account is using a strong, long password.</p>

                <form method="POST" action="{{ route('app.settings.password') }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label class="form-label font-weight-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label font-weight-semibold">New Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimum 8 characters" required minlength="8">
                    </div>
                    <div class="col-12">
                        <label class="form-label font-weight-semibold">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required minlength="8">
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-primary px-4">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if($isAdmin)
<!-- System Settings Hub for Admin -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <div class="d-flex align-items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-warning"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            <h5 class="card-title mb-0">Platform & System Settings</h5>
        </div>
    </div>
    <div class="card-body p-4">
        <p class="text-muted small mb-4">Direct shortcuts to configure external integrations, mail servers, social accounts, and SaaS subscriptions.</p>
        
        <div class="row g-3">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="p-3 border rounded bg-light-subtle h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge text-bg-primary p-2 rounded-circle">✉</span>
                            <h6 class="mb-0 font-weight-bold">Mail Settings</h6>
                        </div>
                        <p class="text-muted small mb-3">SMTP host, port, encryption, credentials, test email dispatcher, and delivery logs.</p>
                    </div>
                    <a href="{{ route('admin.mail-settings.index') }}" class="btn btn-sm btn-outline-primary w-100">Configure Mail →</a>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="p-3 border rounded bg-light-subtle h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge text-bg-success p-2 rounded-circle">💬</span>
                            <h6 class="mb-0 font-weight-bold">WhatsApp API Settings</h6>
                        </div>
                        <p class="text-muted small mb-3">Meta Cloud API access token, phone numbers, auto-reply rules, and webhook verify tokens.</p>
                    </div>
                    <a href="{{ url('/admin/whatsapp/settings') }}" class="btn btn-sm btn-outline-success w-100">Configure WhatsApp API →</a>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="p-3 border rounded bg-light-subtle h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge text-bg-info p-2 rounded-circle">🌐</span>
                            <h6 class="mb-0 font-weight-bold">Facebook & Instagram</h6>
                        </div>
                        <p class="text-muted small mb-3">Facebook App credentials, connected pages, Instagram business accounts, and permissions sync.</p>
                    </div>
                    <a href="{{ Route::has('admin.facebook.settings') ? route('admin.facebook.settings') : url('/admin/facebook/settings') }}" class="btn btn-sm btn-outline-info w-100">Configure Facebook →</a>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="p-3 border rounded bg-light-subtle h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge text-bg-warning p-2 rounded-circle">💳</span>
                            <h6 class="mb-0 font-weight-bold">Customer Subscriptions</h6>
                        </div>
                        <p class="text-muted small mb-3">View all user subscriptions, monitor billing periods, usage quotas, and activate/deactivate accounts.</p>
                    </div>
                    <a href="{{ route('admin.saas.subscriptions') }}" class="btn btn-sm btn-outline-warning w-100">Manage Subscriptions →</a>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="p-3 border rounded bg-light-subtle h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge text-bg-dark p-2 rounded-circle">⭐</span>
                            <h6 class="mb-0 font-weight-bold">SaaS Pricing Plans</h6>
                        </div>
                        <p class="text-muted small mb-3">Define subscription tiers, pricing, monthly post limits, automation limits, and Razorpay plan IDs.</p>
                    </div>
                    <a href="{{ route('admin.saas.plans') }}" class="btn btn-sm btn-outline-dark w-100">Manage Plans →</a>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="p-3 border rounded bg-light-subtle h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge text-bg-secondary p-2 rounded-circle">⚡</span>
                            <h6 class="mb-0 font-weight-bold">Automations</h6>
                        </div>
                        <p class="text-muted small mb-3">Google Drive folder syncing, schedule automation triggers, and posting execution queues.</p>
                    </div>
                    <a href="{{ route('admin.automations.index') }}" class="btn btn-sm btn-outline-secondary w-100">Manage Automations →</a>
                </div>
            </div>
        </div>
    </div>
</div>
@else
<!-- Customer Subscription Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <div class="d-flex align-items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-primary"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            <h5 class="card-title mb-0">Subscription & Plan</h5>
        </div>
    </div>
    <div class="card-body p-4">
        @if($subscription)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 bg-light rounded mb-3">
                <div>
                    <h6 class="mb-1 font-weight-bold">Current Plan: {{ $subscription->plan?->name ?? 'Custom' }}</h6>
                    <span class="badge bg-success text-capitalize">{{ $subscription->status }}</span>
                    @if($subscription->current_period_end)
                        <small class="text-muted ms-2">Renews on {{ $subscription->current_period_end->format('M d, Y') }}</small>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('app.billing.plans') }}" class="btn btn-primary btn-sm">Change Plan</a>
                    <form method="POST" action="{{ route('app.billing.cancel') }}" onsubmit="return confirm('Cancel your active subscription?')">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm">Cancel</button>
                    </form>
                </div>
            </div>
        @else
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 bg-light rounded">
                <div>
                    <h6 class="mb-1 font-weight-bold">No Active Subscription</h6>
                    <p class="text-muted small mb-0">Choose a plan to unlock scheduled posting, automations, and WhatsApp business features.</p>
                </div>
                <a href="{{ route('app.billing.plans') }}" class="btn btn-primary btn-sm">Choose a Plan</a>
            </div>
        @endif
    </div>
</div>
@endif
@endsection
