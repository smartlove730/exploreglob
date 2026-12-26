@extends('marketing.layout')

@section('title', 'Pricing Plans — Rankly')

@section('content')
<section class="hero-section" style="min-height: 40vh; padding: 5rem 0 3.5rem;">
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">
                <span class="sparkle">💎</span>
                <span>Transparent & Scalable Pricing</span>
            </div>
            <h1 class="hero-title">Predictable Plans for Growing Teams</h1>
            <p class="hero-subtitle">
                Choose the plan that suits your publishing frequency. Scale up or pause anytime with zero lock-in contracts.
            </p>
        </div>
    </div>
</section>

<div class="container my-5 py-4">
    <div class="row g-4 justify-content-center">
        @forelse($plans as $index => $plan)
            @php
                $isFeatured = $loop->iteration == 2 || $loop->count == 1;
            @endphp
            <div class="col-md-6 col-lg-4">
                <div class="pricing-card {{ $isFeatured ? 'featured' : '' }}">
                    @if($isFeatured)
                        <div class="pricing-badge">Most Popular</div>
                    @endif

                    <h4 class="fw-bold mb-1">{{ $plan->name }}</h4>
                    <p class="text-muted small mb-3">Ideal for active creators and small businesses</p>

                    <div class="d-flex align-items-baseline gap-1 my-3">
                        <span class="h1 fw-bold mb-0 text-primary">{{ $plan->currency }} {{ number_format((float) $plan->price, 2) }}</span>
                        <span class="text-muted small">/ {{ $plan->interval }}</span>
                    </div>

                    <ul class="list-unstyled my-4 flex-grow-1">
                        <li class="d-flex align-items-center gap-2 mb-2 pb-1 border-bottom">
                            <span class="text-success fw-bold">&check;</span>
                            <span><strong>{{ number_format($plan->post_limit) }}</strong> Posts per period</span>
                        </li>
                        <li class="d-flex align-items-center gap-2 mb-2 pb-1 border-bottom">
                            <span class="{{ $plan->facebook_enabled ? 'text-success' : 'text-muted' }} fw-bold">{{ $plan->facebook_enabled ? '✓' : '—' }}</span>
                            <span class="{{ $plan->facebook_enabled ? '' : 'text-muted text-decoration-line-through' }}">Facebook Pages & Groups</span>
                        </li>
                        <li class="d-flex align-items-center gap-2 mb-2 pb-1 border-bottom">
                            <span class="{{ $plan->instagram_enabled ? 'text-success' : 'text-muted' }} fw-bold">{{ $plan->instagram_enabled ? '✓' : '—' }}</span>
                            <span class="{{ $plan->instagram_enabled ? '' : 'text-muted text-decoration-line-through' }}">Instagram Direct Publishing</span>
                        </li>
                        <li class="d-flex align-items-center gap-2 mb-2 pb-1 border-bottom">
                            <span class="text-success fw-bold">&check;</span>
                            <span>Content Calendar & Queue</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <span class="text-success fw-bold">&check;</span>
                            <span>Standard Support</span>
                        </li>
                    </ul>

                    <a href="{{ route('marketing.contact') }}" class="btn {{ $isFeatured ? 'btn-primary' : 'btn-outline-primary' }} w-100 py-2">
                        Ask about {{ $plan->name }}
                    </a>
                </div>
            </div>
        @empty
            <div class="col-12 col-md-8 text-center py-5">
                <div class="alert alert-secondary py-4 shadow-sm">
                    <h5>Pricing Plans are being updated</h5>
                    <p class="mb-0 text-muted">Please contact our team or check back shortly.</p>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
