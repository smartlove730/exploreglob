@extends('marketing.layout')

@section('title', 'Postzy — Smart Social Publishing & Automation Platform')

@section('content')
<!-- Hero Section -->
<section class="hero-section" style="min-height: 65vh;">
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">
                <span class="sparkle">🚀</span>
                <span>The Next-Gen Social Automation Platform</span>
            </div>
            <h1 class="hero-title">Plan, Schedule & Scale Content Effortlessly</h1>
            <p class="hero-subtitle">
                Postzy empowers creators and marketing teams to schedule Facebook, Instagram, and WhatsApp campaigns with AI-crafted captions, smart queuing, and unified analytics.
            </p>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <a href="{{ route('register') }}" class="btn btn-light btn-lg">
                    Start Free Trial &rarr;
                </a>
                <a href="{{ route('marketing.pricing') }}" class="btn btn-outline-glass btn-lg">
                    View Pricing Plans
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<div class="container my-5 py-4">
    <div class="text-center mb-5">
        <h2 class="section-title">Why Marketing Teams Choose Postzy</h2>
    </div>

    <div class="row g-4">
        <div class="col-md-6 col-lg-3">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">⏰</div>
                <h5 class="fw-bold mb-2">Smart Scheduling</h5>
                <p class="text-muted small mb-0">Queue high-performing content weeks in advance and let our background dispatchers publish with precision.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">🤖</div>
                <h5 class="fw-bold mb-2">AI Captions & Tags</h5>
                <p class="text-muted small mb-0">Transform rough concepts into engaging copy with intelligent tone tuning, trending hashtags, and SEO tags.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">📤</div>
                <h5 class="fw-bold mb-2">Multi-Channel Sync</h5>
                <p class="text-muted small mb-0">Manage multiple business pages, Instagram profiles, and WhatsApp accounts seamlessly from a single workspace.</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">📊</div>
                <h5 class="fw-bold mb-2">Real-time Visibility</h5>
                <p class="text-muted small mb-0">Monitor delivery success, track failed attempts, and review quota consumption on live interactive dashboards.</p>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Call to Action -->
<div class="container my-5 py-3">
    <div class="p-5 rounded-4 text-center text-white position-relative overflow-hidden" style="background: var(--pz-gradient-primary); box-shadow: var(--pz-shadow-xl);">
        <div class="position-relative" style="z-index: 2;">
            <h2 class="fw-bold mb-3">Ready to Supercharge Your Social Media?</h2>
            <p class="lead opacity-90 mb-4 mx-auto" style="max-width: 580px;">Join thousands of publishers creating and scheduling content smarter with Postzy.</p>
            <a href="{{ route('register') }}" class="btn btn-light btn-lg px-4">Create Free Account &rarr;</a>
        </div>
    </div>
</div>
@endsection
