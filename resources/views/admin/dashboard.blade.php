@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
@php
    $hour = (int) date('H');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

    $toneConfig = [
        'primary' => [
            'color' => '#4f46e5',
            'bg' => 'rgba(79, 70, 229, 0.08)',
            'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        ],
        'success' => [
            'color' => '#10b981',
            'bg' => 'rgba(16, 185, 129, 0.08)',
            'icon' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        ],
        'facebook' => [
            'color' => '#1877f2',
            'bg' => 'rgba(24, 119, 242, 0.08)',
            'icon' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        ],
        'google' => [
            'color' => '#ea4335',
            'bg' => 'rgba(234, 67, 53, 0.08)',
            'icon' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12h8"/>',
        ],
        'info' => [
            'color' => '#06b6d4',
            'bg' => 'rgba(6, 182, 212, 0.08)',
            'icon' => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
        ],
        'dark' => [
            'color' => '#0f172a',
            'bg' => 'rgba(15, 23, 42, 0.08)',
            'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        ],
        'warning' => [
            'color' => '#f59e0b',
            'bg' => 'rgba(245, 158, 11, 0.08)',
            'icon' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        ],
        'danger' => [
            'color' => '#ef4444',
            'bg' => 'rgba(239, 68, 68, 0.08)',
            'icon' => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
        ],
        'purple' => [
            'color' => '#8b5cf6',
            'bg' => 'rgba(139, 92, 246, 0.08)',
            'icon' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        ],
    ];

    $quickActions = [
        ['label' => 'Create Post', 'url' => route('admin.posts.create'), 'variant' => 'primary', 'icon' => 'plus'],
        ['label' => 'Calendar View', 'url' => route('app.calendar.index'), 'variant' => 'dark', 'icon' => 'calendar'],
        ['label' => 'Sync Posts', 'url' => route('admin.facebook.manage-posts.index'), 'variant' => 'outline-primary', 'icon' => 'refresh'],
        ['label' => 'New Automation', 'url' => route('admin.automations.create'), 'variant' => 'outline-dark', 'icon' => 'zap'],
    ];

    if ($isAdmin) {
        $quickActions[] = ['label' => 'Manage Users', 'url' => route('admin.saas.users'), 'variant' => 'outline-secondary', 'icon' => 'users'];
    }
@endphp

<style>
    .dash-hero-banner {
        background: radial-gradient(circle at 10% 20%, rgba(99, 102, 241, 0.35) 0%, transparent 45%),
                    radial-gradient(circle at 90% 80%, rgba(139, 92, 246, 0.28) 0%, transparent 45%),
                    linear-gradient(135deg, #090d16 0%, #0f172a 45%, #1e1b4b 100%);
        border-radius: 18px;
        color: #ffffff;
        padding: 1.75rem 2rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.15);
        margin-bottom: 1.75rem;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }
    .dash-hero-banner::after {
        content: '';
        position: absolute;
        inset: 0;
        background: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%23ffffff' fill-opacity='0.02' fill-rule='evenodd'%3E%3Cpath d='M0 40L40 0H20L0 20M40 40V20L20 40'/%3E%3C/g%3E%3C/svg%3E");
        pointer-events: none;
    }
    .dash-hero-title {
        font-size: clamp(1.4rem, 2.5vw, 2.1rem);
        font-weight: 800;
        letter-spacing: -0.025em;
        line-height: 1.2;
        margin-bottom: 0.45rem;
    }
    .dash-hero-subtitle {
        color: rgba(255, 255, 255, 0.78);
        font-size: 0.925rem;
        max-width: 680px;
        margin-bottom: 0;
        line-height: 1.5;
    }
    .dash-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(8px);
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #e0e7ff;
        margin-bottom: 0.75rem;
    }

    /* KPI Stat Card */
    .kpi-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        padding: 1.25rem 1.4rem;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, border-color 0.25s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }
    .kpi-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px -4px rgba(15, 23, 42, 0.08);
        border-color: rgba(99, 102, 241, 0.3);
    }
    .kpi-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.75rem;
    }
    .kpi-label {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }
    .kpi-icon-wrap {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .kpi-icon-wrap svg {
        width: 18px;
        height: 18px;
    }
    .kpi-val {
        font-size: clamp(1.6rem, 2.8vw, 2.1rem);
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        letter-spacing: -0.025em;
        margin-bottom: 0.5rem;
    }
    .kpi-hint {
        font-size: 0.8rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    /* Chart Panels */
    .chart-panel-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        padding: 1.4rem;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .chart-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.25rem;
    }
    .chart-panel-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .chart-panel-subtitle {
        font-size: 0.825rem;
        color: #64748b;
        margin: 0.15rem 0 0;
    }
    .chart-canvas-wrap {
        position: relative;
        flex-grow: 1;
        min-height: 275px;
    }

    /* Activity Feed */
    .activity-panel-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        padding: 1.4rem;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04);
    }
    .activity-feed-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.85rem 0;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }
    .activity-feed-item:last-child {
        border-bottom: none;
    }
    .activity-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        font-weight: 800;
        font-size: 0.9rem;
        flex-shrink: 0;
    }
    .activity-action {
        font-weight: 700;
        font-size: 0.9rem;
        color: #0f172a;
    }
    .activity-meta {
        font-size: 0.8rem;
        color: #64748b;
    }
    .activity-time {
        font-size: 0.78rem;
        color: #94a3b8;
        margin-left: auto;
        white-space: nowrap;
    }
</style>

<div class="business-dashboard">
    <!-- Hero Banner -->
    <div class="dash-hero-banner">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 position-relative" style="z-index: 2;">
            <div>
                <div class="dash-hero-badge">
                    <span>✨</span>
                    <span>{{ $isAdmin ? 'Live SaaS Command Center' : 'Active Workspace Console' }}</span>
                    <span class="mx-1">•</span>
                    <span>{{ date('l, M j, Y') }}</span>
                </div>
                <h1 class="dash-hero-title">{{ $greeting }}, {{ auth()->user()->name }}!</h1>
                <p class="dash-hero-subtitle">
                    Real-time operational view covering audience reach, publishing throughput, connected identities, and background automation health.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-self-start align-self-xl-center">
                @foreach($quickActions as $action)
                    <a href="{{ $action['url'] }}" class="btn btn-{{ $action['variant'] }} btn-sm px-3 py-2 fw-semibold">
                        {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards Grid -->
    <div class="row g-3 mb-4">
        @foreach($stats as $stat)
            @php
                $tone = $stat['tone'] ?? 'primary';
                $cfg = $toneConfig[$tone] ?? $toneConfig['primary'];
                $val = $stat['value'];
                $isNum = is_numeric($val);
            @endphp
            <div class="col-12 col-sm-6 col-xl-4 col-xxl">
                <div class="kpi-card">
                    <div class="kpi-header">
                        <span class="kpi-label">{{ $stat['label'] }}</span>
                        <div class="kpi-icon-wrap" style="background: {{ $cfg['bg'] }}; color: {{ $cfg['color'] }};">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                {!! $cfg['icon'] !!}
                            </svg>
                        </div>
                    </div>
                    <div>
                        <div class="kpi-val" @if($isNum) data-counter="{{ $val }}" @endif>
                            {!! is_string($val) ? $val : number_format($val) !!}
                        </div>
                        <div class="kpi-hint">
                            <span>{{ $stat['hint'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-7">
            <div class="chart-panel-card">
                <div class="chart-panel-header">
                    <div>
                        <h2 class="chart-panel-title">Publishing Volume (Last 14 Days)</h2>
                        <p class="chart-panel-subtitle">Daily count of social posts dispatched across channels.</p>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Activity</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="postsPerDayChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="chart-panel-card">
                <div class="chart-panel-header">
                    <div>
                        <h2 class="chart-panel-title">Publishing Health</h2>
                        <p class="chart-panel-subtitle">Successful delivery ratio vs pending and failed posts.</p>
                    </div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Health</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="successFailedChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-7">
            <div class="chart-panel-card">
                <div class="chart-panel-header">
                    <div>
                        <h2 class="chart-panel-title">Platform Registrations</h2>
                        <p class="chart-panel-subtitle">{{ $isAdmin ? 'New customer acquisitions over 14 days.' : 'Visible for administrative roles.' }}</p>
                    </div>
                    <span class="badge bg-info-subtle text-info border border-info-subtle">Growth</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="userGrowthChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="chart-panel-card">
                <div class="chart-panel-header">
                    <div>
                        <h2 class="chart-panel-title">Connected Accounts Breakdown</h2>
                        <p class="chart-panel-subtitle">Active social integrations ready for scheduling.</p>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Channels</span>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="accountsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities Feed -->
    <div class="activity-panel-card">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h2 class="h5 fw-bold mb-0 text-dark">Recent Operational Activities</h2>
                <p class="text-muted small mb-0">System events, dispatched automation items, and user updates.</p>
            </div>
            <span class="badge bg-light text-secondary border">Real-time</span>
        </div>

        @forelse($recentActivities as $activity)
            <div class="activity-feed-item">
                <div class="activity-avatar">
                    {{ strtoupper(mb_substr($activity->user?->name ?? 'S', 0, 1)) }}
                </div>
                <div>
                    <div class="activity-action">{{ ucwords(str_replace(['.', '_'], ' ', $activity->action)) }}</div>
                    <div class="activity-meta">
                        {{ $activity->user?->name ?? 'System Worker' }}
                        @if($activity->user?->email)
                            <span class="text-muted">({{ $activity->user->email }})</span>
                        @endif
                    </div>
                </div>
                <div class="activity-time">
                    {{ $activity->created_at?->diffForHumans() }}
                </div>
            </div>
        @empty
            <div class="text-muted text-center py-4">No recent activities recorded yet.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
    const postsPerDay = @json($postsPerDay);
    const userGrowth = @json($userGrowth);
    const successVsFailed = @json($successVsFailed);
    const connectedAccountStats = @json($connectedAccountStats);

    const chartDefaults = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { labels: { boxWidth: 12, usePointStyle: true, font: { family: 'Inter', size: 12 } } },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.92)',
                titleFont: { family: 'Inter', weight: 'bold' },
                bodyFont: { family: 'Inter' },
                padding: 10,
                cornerRadius: 8,
            }
        }
    };

    const postsCanvas = document.getElementById('postsPerDayChart');
    if (postsCanvas) {
        const ctx = postsCanvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 275);
        gradient.addColorStop(0, 'rgba(79, 70, 229, 0.28)');
        gradient.addColorStop(1, 'rgba(79, 70, 229, 0.00)');

        new Chart(postsCanvas, {
            type: 'line',
            data: {
                labels: postsPerDay.map(item => item.label),
                datasets: [{
                    label: 'Posts',
                    data: postsPerDay.map(item => item.value),
                    borderColor: '#4f46e5',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#4f46e5',
                    pointBorderWidth: 2,
                    pointHoverRadius: 6
                }]
            },
            options: {
                ...chartDefaults,
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(226, 232, 240, 0.6)' } }
                }
            }
        });
    }

    const healthCanvas = document.getElementById('successFailedChart');
    if (healthCanvas) {
        new Chart(healthCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Success', 'Failed', 'Scheduled'],
                datasets: [{
                    data: [successVsFailed.success, successVsFailed.failed, successVsFailed.scheduled],
                    backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                ...chartDefaults,
                cutout: '72%'
            }
        });
    }

    const growthCanvas = document.getElementById('userGrowthChart');
    if (growthCanvas) {
        new Chart(growthCanvas, {
            type: 'bar',
            data: {
                labels: userGrowth.map(item => item.label),
                datasets: [{
                    label: 'Registrations',
                    data: userGrowth.map(item => item.value),
                    backgroundColor: '#06b6d4',
                    borderRadius: 8,
                    hoverBackgroundColor: '#0891b2'
                }]
            },
            options: {
                ...chartDefaults,
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(226, 232, 240, 0.6)' } }
                }
            }
        });
    }

    const accountsCanvas = document.getElementById('accountsChart');
    if (accountsCanvas) {
        new Chart(accountsCanvas, {
            type: 'bar',
            data: {
                labels: ['Facebook', 'Google', 'Pages'],
                datasets: [{
                    label: 'Connected',
                    data: [
                        connectedAccountStats.facebook,
                        connectedAccountStats.google,
                        connectedAccountStats.pages
                    ],
                    backgroundColor: ['#1877f2', '#ea4335', '#8b5cf6'],
                    borderRadius: 8
                }]
            },
            options: {
                ...chartDefaults,
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(226, 232, 240, 0.6)' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }
})();
</script>
@endpush
