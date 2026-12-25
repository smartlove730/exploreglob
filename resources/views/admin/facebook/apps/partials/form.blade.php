@php
    $isEdit = isset($facebookApp);
    $currentApp = $isEdit ? $facebookApp : null;
    $defaultWebhookUrl = $defaultWebhookUrl ?? url('/facebook/webhook');
    $defaultRedirectUri = $defaultRedirectUri ?? url('/auth/facebook/callback');
    $defaultVerifyToken = $generatedVerifyToken ?? ('postzy_fb_' . bin2hex(random_bytes(12)));
@endphp

<div class="row g-4">
    <!-- Left Column: Core Credentials & Setup -->
    <div class="col-lg-8">
        <!-- Section 1: App Credentials -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <div class="d-flex align-items-center">
                    <span class="badge bg-primary-subtle text-primary me-2 px-2 py-1">Step 1</span>
                    <h5 class="card-title mb-0 fs-6 fw-bold">Meta / Facebook App Credentials</h5>
                </div>
                <small class="text-muted">Obtained from your Meta for Developers dashboard (<a href="https://developers.facebook.com/apps" target="_blank" rel="noopener">developers.facebook.com</a>).</small>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">App Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" 
                           placeholder="e.g. My Meta Production App" 
                           value="{{ old('name', $currentApp?->name ?? '') }}" required>
                    <small class="text-muted">A friendly name to identify this app in Postzy.</small>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Facebook App ID <span class="text-danger">*</span></label>
                        <input type="text" name="app_id" class="form-control font-monospace @error('app_id') is-invalid @enderror" 
                               placeholder="e.g. 960092483542134" 
                               value="{{ old('app_id', $currentApp?->app_id ?? '') }}" required>
                        <small class="text-muted">App ID displayed at the top of your Meta App dashboard.</small>
                        @error('app_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Facebook App Secret <span class="text-danger">*</span>
                            @if($isEdit)
                                <small class="text-muted fw-normal">(Leave blank to keep existing)</small>
                            @endif
                        </label>
                        <div class="input-group">
                            <input type="password" name="app_secret" id="app_secret_input" 
                                   class="form-control font-monospace @error('app_secret') is-invalid @enderror" 
                                   placeholder="{{ $isEdit ? '••••••••••••••••••••' : 'App Secret from Meta Settings > Basic' }}" 
                                   {{ $isEdit ? '' : 'required' }}>
                            <button class="btn btn-outline-secondary" type="button" onclick="toggleSecretVisibility('app_secret_input', this)">
                                <i class="bi bi-eye">👁️</i>
                            </button>
                        </div>
                        <small class="text-muted">Found under Meta Dashboard &gt; App Settings &gt; Basic.</small>
                        @error('app_secret') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Meta Client Token <small class="text-muted fw-normal">(Optional)</small></label>
                        <input type="text" name="client_token" class="form-control font-monospace @error('client_token') is-invalid @enderror" 
                               placeholder="e.g. fd951dba375fd3875f045e506b98c4cc" 
                               value="{{ old('client_token', $currentApp?->client_token ?? '') }}">
                        <small class="text-muted">Meta Dashboard &gt; Settings &gt; Advanced &gt; Client Token.</small>
                        @error('client_token') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Graph API Version</label>
                        <select name="api_version" class="form-select @error('api_version') is-invalid @enderror">
                            @php $selectedVer = old('api_version', $currentApp?->api_version ?? 'v20.0'); @endphp
                            <option value="v20.0" @selected($selectedVer === 'v20.0')>v20.0 (Recommended)</option>
                            <option value="v21.0" @selected($selectedVer === 'v21.0')>v21.0</option>
                            <option value="v22.0" @selected($selectedVer === 'v22.0')>v22.0</option>
                            <option value="v25.0" @selected($selectedVer === 'v25.0')>v25.0</option>
                            <option value="v19.0" @selected($selectedVer === 'v19.0')>v19.0</option>
                        </select>
                        <small class="text-muted">API version used for Graph API calls.</small>
                        @error('api_version') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2: Login & Config ID -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <div class="d-flex align-items-center">
                    <span class="badge bg-info-subtle text-info me-2 px-2 py-1">Step 2</span>
                    <h5 class="card-title mb-0 fs-6 fw-bold">Facebook Login &amp; Configuration ID</h5>
                </div>
                <small class="text-muted">Setup OAuth redirect and business configuration for seamless customer logins.</small>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Valid OAuth Redirect URI <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="url" name="redirect_uri" id="redirect_uri_input" 
                               class="form-control font-monospace @error('redirect_uri') is-invalid @enderror" 
                               value="{{ old('redirect_uri', $currentApp?->redirect_uri ?? $defaultRedirectUri) }}" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('redirect_uri_input', this)">
                            Copy
                        </button>
                    </div>
                    <small class="text-muted">Must be added under Meta App Dashboard &gt; Facebook Login &gt; Settings &gt; <strong>Valid OAuth Redirect URIs</strong>.</small>
                    @error('redirect_uri') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Configuration ID (config_id) <small class="text-muted fw-normal">(Optional / If Needed)</small></label>
                    <input type="text" name="config_id" class="form-control font-monospace @error('config_id') is-invalid @enderror" 
                           placeholder="e.g. 1058966363533859" 
                           value="{{ old('config_id', $currentApp?->config_id ?? '') }}">
                    <small class="text-muted">
                        Required if you use <strong>Facebook Login for Business</strong> or <strong>WhatsApp Meta Embedded Signup</strong>. Found under Meta Dashboard &gt; Facebook Login for Business &gt; Configurations.
                    </small>
                    @error('config_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <!-- Section 3: Webhook Configuration -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <div class="d-flex align-items-center">
                    <span class="badge bg-warning-subtle text-warning-emphasis me-2 px-2 py-1">Step 3</span>
                    <h5 class="card-title mb-0 fs-6 fw-bold">Webhook Configuration</h5>
                </div>
                <small class="text-muted">Configure Meta Webhooks to receive real-time updates for Facebook Pages, WhatsApp messages, or Instagram.</small>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Webhook Callback URL</label>
                    <div class="input-group">
                        <input type="url" name="webhook_url" id="webhook_url_input" 
                               class="form-control font-monospace @error('webhook_url') is-invalid @enderror" 
                               value="{{ old('webhook_url', $currentApp?->webhook_url ?? $defaultWebhookUrl) }}">
                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('webhook_url_input', this)">
                            Copy
                        </button>
                    </div>
                    <small class="text-muted">Paste this into Meta App Dashboard &gt; <strong>Webhooks &gt; Callback URL</strong>.</small>
                    @error('webhook_url') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Webhook Verify Token ("Webhook Secret")</label>
                    <div class="input-group">
                        <input type="text" name="webhook_verify_token" id="webhook_verify_token_input" 
                               class="form-control font-monospace @error('webhook_verify_token') is-invalid @enderror" 
                               value="{{ old('webhook_verify_token', $currentApp?->webhook_verify_token ?? $defaultVerifyToken) }}" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="generateNewVerifyToken('webhook_verify_token_input')">
                            Generate
                        </button>
                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('webhook_verify_token_input', this)">
                            Copy
                        </button>
                    </div>
                    <small class="text-muted">Paste this exact token into Meta App Dashboard &gt; <strong>Webhooks &gt; Verify Token</strong> during webhook setup.</small>
                    @error('webhook_verify_token') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>

                <div class="mb-0">
                    <label class="form-label fw-semibold">Webhook Payload Secret <small class="text-muted fw-normal">(Optional)</small></label>
                    <div class="input-group">
                        <input type="password" name="webhook_secret" id="webhook_secret_input" 
                               class="form-control font-monospace @error('webhook_secret') is-invalid @enderror" 
                               placeholder="{{ $isEdit ? '•••••••••••••••••••• (Leave blank to use App Secret)' : 'Leave blank to use App Secret' }}" 
                               value="{{ old('webhook_secret', $currentApp?->webhook_secret ?? '') }}">
                        <button class="btn btn-outline-secondary" type="button" onclick="toggleSecretVisibility('webhook_secret_input', this)">
                            <i class="bi bi-eye">👁️</i>
                        </button>
                    </div>
                    <small class="text-muted">Used to verify the <code>X-Hub-Signature-256</code> HMAC signature of incoming POST requests. Defaults to App Secret if empty.</small>
                    @error('webhook_secret') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <!-- Section 4: App Status -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="fbAppDefault" 
                           @checked(old('is_default', $currentApp?->is_default ?? false))>
                    <label class="form-check-label fw-semibold" for="fbAppDefault">
                        Set as Primary / Default Platform App
                    </label>
                    <div class="text-muted small">When set, this app's credentials will be used globally as default for customers, OAuth logins, and WhatsApp Cloud API.</div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="fbAppActive" 
                           @checked(old('is_active', $currentApp?->is_active ?? true))>
                    <label class="form-check-label fw-semibold" for="fbAppActive">Active</label>
                    <div class="text-muted small">Enable or disable this app. Inactive apps will not process logins or scheduled posts.</div>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 mb-4">
            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                {{ $isEdit ? 'Save Changes' : 'Create Facebook App' }}
            </button>
            <a href="{{ route('admin.facebook.apps.index') }}" class="btn btn-outline-secondary px-4 py-2">Cancel</a>
        </div>
    </div>

    <!-- Right Column: Meta Setup Checklist & Info -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm sticky-top" style="top: 20px;">
            <div class="card-header bg-primary text-white py-3">
                <h6 class="card-title mb-0 fw-bold">📋 Meta Developer Quick Setup</h6>
            </div>
            <div class="card-body small">
                <p class="text-muted mb-3">Copy and paste these exact URLs into your Meta App Settings at <a href="https://developers.facebook.com" target="_blank" rel="noopener">developers.facebook.com</a>:</p>

                <div class="mb-3">
                    <span class="d-block fw-bold text-dark mb-1">1. Valid OAuth Redirect URI</span>
                    <div class="input-group input-group-sm">
                        <input type="text" readonly class="form-control bg-light font-monospace small" id="quick_oauth_url" value="{{ $currentApp?->redirect_uri ?? $defaultRedirectUri }}">
                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('quick_oauth_url', this)">Copy</button>
                    </div>
                    <small class="text-muted">Meta App &gt; Facebook Login &gt; Settings</small>
                </div>

                <div class="mb-3">
                    <span class="d-block fw-bold text-dark mb-1">2. Webhook Callback URL</span>
                    <div class="input-group input-group-sm">
                        <input type="text" readonly class="form-control bg-light font-monospace small" id="quick_webhook_url" value="{{ $currentApp?->webhook_url ?? $defaultWebhookUrl }}">
                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('quick_webhook_url', this)">Copy</button>
                    </div>
                    <small class="text-muted">Meta App &gt; Webhooks &gt; Edit Subscription</small>
                </div>

                <div class="mb-3">
                    <span class="d-block fw-bold text-dark mb-1">3. Webhook Verify Token</span>
                    <div class="input-group input-group-sm">
                        <input type="text" readonly class="form-control bg-light font-monospace small" id="quick_verify_token" value="{{ $currentApp?->webhook_verify_token ?? $defaultVerifyToken }}">
                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('quick_verify_token', this)">Copy</button>
                    </div>
                    <small class="text-muted">Paste into Meta App &gt; Webhooks &gt; Verify Token</small>
                </div>

                <hr>

                <div class="mb-2">
                    <span class="d-block fw-bold text-dark mb-1">4. Subscribed Webhook Fields</span>
                    <span class="badge bg-light text-dark border me-1 mb-1">messages</span>
                    <span class="badge bg-light text-dark border me-1 mb-1">message_template_status_update</span>
                    <span class="badge bg-light text-dark border me-1 mb-1">feed</span>
                    <span class="badge bg-light text-dark border me-1 mb-1">mention</span>
                </div>

                @if($isEdit && $currentApp)
                <hr>
                <div class="mb-0">
                    <span class="d-block fw-bold text-dark mb-1">App Status</span>
                    <div class="d-flex align-items-center gap-2">
                        @if($currentApp->is_default)
                            <span class="badge bg-success">Default Platform App</span>
                        @endif
                        @if($currentApp->last_webhook_received_at)
                            <span class="badge bg-info">Webhook active ({{ $currentApp->last_webhook_received_at->diffForHumans() }})</span>
                        @else
                            <span class="badge bg-secondary">No webhooks received yet</span>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function copyToClipboard(elementId, btn) {
    const el = document.getElementById(elementId);
    if (!el) return;
    navigator.clipboard.writeText(el.value).then(() => {
        const origText = btn.innerText;
        btn.innerText = 'Copied!';
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-success');
        setTimeout(() => {
            btn.innerText = origText;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-secondary');
        }, 2000);
    });
}

function generateNewVerifyToken(targetInputId) {
    const chars = 'abcdef0123456789';
    let token = 'postzy_fb_';
    for (let i = 0; i < 24; i++) {
        token += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const input = document.getElementById(targetInputId);
    if (input) {
        input.value = token;
        const quick = document.getElementById('quick_verify_token');
        if (quick) quick.value = token;
    }
}

function toggleSecretVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<i class="bi bi-eye-slash">🙈</i>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<i class="bi bi-eye">👁️</i>';
    }
}

// Keep quick sidebar values synced
document.addEventListener('DOMContentLoaded', () => {
    const verifyInput = document.getElementById('webhook_verify_token_input');
    const webhookInput = document.getElementById('webhook_url_input');
    const redirectInput = document.getElementById('redirect_uri_input');

    if (verifyInput) {
        verifyInput.addEventListener('input', () => {
            const el = document.getElementById('quick_verify_token');
            if (el) el.value = verifyInput.value;
        });
    }
    if (webhookInput) {
        webhookInput.addEventListener('input', () => {
            const el = document.getElementById('quick_webhook_url');
            if (el) el.value = webhookInput.value;
        });
    }
    if (redirectInput) {
        redirectInput.addEventListener('input', () => {
            const el = document.getElementById('quick_oauth_url');
            if (el) el.value = redirectInput.value;
        });
    }
});
</script>
