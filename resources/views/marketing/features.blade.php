@extends('marketing.layout')

@section('title', 'Features — Postzy Social Publishing')

@section('content')
<section class="hero-section" style="min-height: 40vh; padding: 5rem 0 3.5rem;">
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">
                <span class="sparkle">⚡</span>
                <span>Complete Social Toolset</span>
            </div>
            <h1 class="hero-title">Everything You Need to Scale</h1>
            <p class="hero-subtitle">
                Built from the ground up for agencies, brands, and creators who need dependable, high-volume multi-platform publishing.
            </p>
        </div>
    </div>
</section>

<div class="container my-5 py-4">
    <div class="row g-4">
        <div class="col-md-6">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">📅</div>
                <h4 class="fw-bold mb-2">Interactive Content Calendar</h4>
                <p class="text-muted">Visualize your entire content strategy across weeks and months. Drag-and-drop posts, spot scheduling gaps, and reschedule campaigns with a single click.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">📋</div>
                <h4 class="fw-bold mb-2">Bulk CSV & Media Uploads</h4>
                <p class="text-muted">Import hundreds of posts in one shot using simple CSV sheets. Postzy validates media links, captions, and scheduling slots with real-time error feedback.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">🌐</div>
                <h4 class="fw-bold mb-2">Omnichannel Social Sync</h4>
                <p class="text-muted">Broadcast to Facebook Pages, Instagram Feeds, and WhatsApp Business channels simultaneously, customized with channel-specific aspect ratios and formatting.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="saas-feature-card">
                <div class="saas-feature-icon">🔒</div>
                <h4 class="fw-bold mb-2">Granular Role & Quota Controls</h4>
                <p class="text-muted">Manage member permissions, track quota consumption, and protect against rate-limit bans through intelligent dispatch throttling.</p>
            </div>
        </div>
    </div>
</div>
@endsection
