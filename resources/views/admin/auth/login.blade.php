@extends('admin.layout')

@section('title','WhatsApp Business Login')

@section('content')
<div class="row justify-content-center">
  <div class="col-md-6">
    <h2>WhatsApp Business API</h2>
    <p class="text-muted">Sign in to manage your WhatsApp Business account.</p>

    @if($errors->any())
      <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login.post') }}">
      @csrf
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', 'cellsswag@gmail.com') }}" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <div class="mb-3">
        <button class="btn btn-primary">Login</button>
        <a class="btn btn-link" href="{{ route('marketing.home') }}">Back to home</a>
      </div>
    </form>
  </div>
</div>
@endsection
