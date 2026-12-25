@extends('admin.layout')

@section('title', 'Facebook / Meta Apps')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-1">Facebook &amp; Meta Apps</h1>
        <p class="text-muted small mb-0">Manage your dynamic Meta App IDs, App Secrets, Login Configuration IDs, and Webhook settings.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.facebook.settings') }}" class="btn btn-outline-secondary">
            Facebook Settings &amp; Pages
        </a>
        <a href="{{ route('admin.facebook.apps.create') }}" class="btn btn-primary">
            + Add New Facebook App
        </a>
    </div>
</div>

@php
    $defaultApp = $apps->firstWhere('is_default', true) ?? $apps->first();
@endphp

@if($defaultApp)
<div class="card border-0 shadow-sm mb-4 bg-light">
    <div class="card-body">
        <div class="row g-3 align-items-center">
            <div class="col-md-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary text-white p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M16 8h-2a4 4 0 0 0-4 4v8"/><line x1="8" y1="14" x2="16" y2="14"/></svg>
                    </div>
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">Primary Platform App</small>
                        <h6 class="mb-0 fw-bold">{{ $defaultApp->name }}</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">App ID &amp; API Version</small>
                <div>
                    <code class="fw-bold">{{ $defaultApp->app_id }}</code>
                    <span class="badge bg-secondary-subtle text-secondary small ms-1">{{ $defaultApp->api_version ?: 'v20.0' }}</span>
                </div>
            </div>
            <div class="col-md-3">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem;">Config ID (Login for Business)</small>
                <div>
                    @if($defaultApp->config_id)
                        <code class="text-info-emphasis">{{ $defaultApp->config_id }}</code>
                    @else
                        <span class="text-muted small">Standard scopes</span>
                    @endif
                </div>
            </div>
            <div class="col-md-3 text-md-end">
                <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.72rem;">Webhook Status</small>
                @if($defaultApp->last_webhook_received_at)
                    <span class="badge bg-success">Received {{ $defaultApp->last_webhook_received_at->diffForHumans() }}</span>
                @else
                    <span class="badge bg-secondary">Awaiting first webhook</span>
                @endif
                <form action="{{ route('admin.facebook.apps.test-webhook', $defaultApp) }}" method="POST" class="d-inline ms-1">
                    @csrf
                    <button class="btn btn-sm btn-outline-info py-0 px-2" title="Test Webhook Endpoint">Test</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <x-data-table no-export="7">
            <thead>
                <tr>
                    <th>App Name</th>
                    <th>App ID &amp; Version</th>
                    <th>Config ID</th>
                    <th>Webhook URL &amp; Verify Token</th>
                    <th>Default</th>
                    <th>Status</th>
                    <th>Last Webhook</th>
                    <th class="text-end no-export">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($apps as $app)
                    <tr>
                        <td>
                            <div class="fw-bold text-dark">{{ $app->name }}</div>
                            <small class="text-muted">Updated {{ optional($app->updated_at)->format('M d, Y') }}</small>
                        </td>
                        <td>
                            <code>{{ $app->app_id }}</code>
                            <div class="small text-muted">{{ $app->api_version ?: 'v20.0' }}</div>
                        </td>
                        <td>
                            @if($app->config_id)
                                <code class="text-primary">{{ $app->config_id }}</code>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-truncate" style="max-width: 220px;" title="{{ $app->resolved_webhook_url }}">
                                <code>{{ $app->resolved_webhook_url }}</code>
                            </div>
                            @if($app->webhook_verify_token)
                                <small class="text-muted">Token: <code class="text-secondary">{{ \Illuminate\Support\Str::limit($app->webhook_verify_token, 16) }}</code></small>
                            @endif
                        </td>
                        <td>
                            @if($app->is_default)
                                <span class="badge bg-success">Default</span>
                            @else
                                <form action="{{ route('admin.facebook.apps.set-default', $app) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button class="btn btn-xs btn-outline-secondary py-0 px-1" style="font-size: 0.75rem;" title="Make this app the default for the platform">
                                        Make Default
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $app->is_active ? 'success' : 'secondary' }}">
                                {{ $app->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            @if($app->last_webhook_received_at)
                                <small class="text-success fw-semibold" title="{{ $app->last_webhook_received_at->format('Y-m-d H:i:s') }}">
                                    {{ $app->last_webhook_received_at->diffForHumans() }}
                                </small>
                            @else
                                <small class="text-muted">Never</small>
                            @endif
                        </td>
                        <td class="text-end no-export text-nowrap">
                            <form action="{{ route('admin.facebook.apps.test-webhook', $app) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-outline-info" title="Test Webhook handshake">
                                    Test
                                </button>
                            </form>
                            <a href="{{ route('admin.facebook.apps.edit', $app) }}" class="btn btn-sm btn-outline-primary">
                                Edit
                            </a>
                            <form action="{{ route('admin.facebook.apps.destroy', $app) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this Facebook app configuration?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-muted text-center py-4">
                            No Facebook apps configured yet. Click <strong>+ Add New Facebook App</strong> to get started.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-data-table>

        <div class="mt-3">{{ $apps->links() }}</div>
    </div>
</div>
@endsection
