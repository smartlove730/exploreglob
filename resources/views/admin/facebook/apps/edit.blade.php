@extends('admin.layout')

@section('title', 'Edit Facebook App - ' . $app->name)

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <div>
        <h1 class="h3 mb-1">Edit Facebook / Meta App</h1>
        <p class="text-muted small mb-0">Managing configuration for <strong>{{ $app->name }}</strong> (App ID: <code>{{ $app->app_id }}</code>)</p>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('admin.facebook.apps.test-webhook', $app) }}" method="POST" class="d-inline">
            @csrf
            <button class="btn btn-outline-info">🧪 Test Webhook Endpoint</button>
        </form>
        @if(!$app->is_default)
            <form action="{{ route('admin.facebook.apps.set-default', $app) }}" method="POST" class="d-inline">
                @csrf
                <button class="btn btn-outline-success">⭐ Set as Default App</button>
            </form>
        @endif
        <a href="{{ route('admin.facebook.apps.index') }}" class="btn btn-outline-secondary">← Back to Apps</a>
    </div>
</div>

<form method="POST" action="{{ route('admin.facebook.apps.update', $app) }}">
    @csrf
    @method('PUT')
    @include('admin.facebook.apps.partials.form', ['facebookApp' => $app])
</form>
@endsection
