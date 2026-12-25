@extends('admin.layout')

@section('title', 'Add Facebook App')

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <div>
        <h1 class="h3 mb-1">Add Facebook / Meta App</h1>
        <p class="text-muted small mb-0">Configure your Meta App ID, Secret, Configuration ID, and Webhook settings.</p>
    </div>
    <a href="{{ route('admin.facebook.apps.index') }}" class="btn btn-outline-secondary">← Back to Apps</a>
</div>

<form method="POST" action="{{ route('admin.facebook.apps.store') }}">
    @csrf
    @include('admin.facebook.apps.partials.form')
</form>
@endsection
