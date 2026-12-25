<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Control Panel - @yield('title', 'Dashboard')</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('/css/admin-panel.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/animations.js'])
    @stack('styles')
</head>
<body class="admin-body">
@php
    $isAdmin = auth()->user()?->isAdmin();
@endphp

@if(auth()->check())

<!-- Mobile Top Navbar -->
<div class="admin-mobile-nav">
    <a href="{{ route('admin.dashboard') }}" class="admin-mobile-brand">
        <div class="admin-sidebar-brand-icon" style="width:32px;height:32px;border-radius:8px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
        </div>
        <span class="admin-mobile-brand-text">Rankly</span>
    </a>
    <button class="admin-mobile-toggle" onclick="toggleAdminSidebar()" aria-label="Toggle sidebar">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
</div>

<!-- Sidebar Overlay -->
<div class="admin-sidebar-overlay" id="adminSidebarOverlay" onclick="toggleAdminSidebar()"></div>

<!-- Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">
    <!-- Brand -->
    <a href="{{ route('admin.dashboard') }}" class="admin-sidebar-brand">
        <div class="admin-sidebar-brand-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
        </div>
        <span class="admin-sidebar-brand-text">Rankly</span>
        <span class="admin-sidebar-brand-badge">{{ $isAdmin ? 'Admin' : 'User' }}</span>
    </a>

    <!-- User Info -->
    <div class="admin-sidebar-user">
        <div class="admin-sidebar-user-info">
            <div class="admin-sidebar-avatar">{{ strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
            <div>
                <div class="admin-sidebar-user-name">{{ auth()->user()->name ?? 'User' }}</div>
                <div class="admin-sidebar-user-role">{{ $isAdmin ? 'Administrator' : 'Member' }}</div>
            </div>
        </div>
    </div>

    <!-- WhatsApp navigation -->
    <nav class="admin-sidebar-nav">
        <div class="admin-nav-section">WhatsApp Business</div>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.dashboard') ? 'active' : '' }}" href="{{ route('admin.whatsapp.dashboard') }}">Overview</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.phone-numbers*') ? 'active' : '' }}" href="{{ route('admin.whatsapp.phone-numbers') }}">Phone Numbers</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.templates*') || request()->routeIs('admin.whatsapp.reports') ? 'active' : '' }}" href="{{ route('admin.whatsapp.templates') }}">Templates</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.contacts*') ? 'active' : '' }}" href="{{ route('admin.whatsapp.contacts') }}">Contacts & Groups</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.campaigns.*') ? 'active' : '' }}" href="{{ route('admin.whatsapp.campaigns.index') }}">Campaigns</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.conversations') || request()->routeIs('admin.whatsapp.api.conversations.*') ? 'active' : '' }}" href="{{ route('admin.whatsapp.conversations') }}">Inbox</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.auto-reply.*') ? 'active' : '' }}" href="{{ route('admin.whatsapp.auto-reply.index') }}">Auto Replies</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.reports') ? 'active' : '' }}" href="{{ route('admin.whatsapp.reports') }}">Reports</a>
        <a class="admin-nav-link {{ request()->routeIs('admin.whatsapp.settings*') ? 'active' : '' }}" href="{{ route('admin.whatsapp.settings') }}">Settings</a>
    </nav>

    <!-- Logout -->
    <div class="admin-sidebar-footer">
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="admin-logout-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign out
            </button>
        </form>
    </div>
</aside>

<!-- Main Content -->
<main class="admin-main">
    <div class="admin-topbar">
        <div class="admin-topbar-breadcrumb">
            <h1 class="admin-topbar-title h5 mb-0">@yield('title', 'Console')</h1>
            <div class="admin-live-badge d-none d-sm-inline-flex">
                <span class="admin-live-dot"></span>
                <span>Live System</span>
            </div>
        </div>

    </div>
    @include('admin.partials.alerts')
    @yield('content')
</main>

@else
<main class="container py-5">
    @include('admin.partials.alerts')
    @yield('content')
</main>
@endif

<div class="modal fade" id="adminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">Loading...</div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<script>
// Sidebar Toggle
function toggleAdminSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('adminSidebarOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
    document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
}

// Auto-dismiss alerts
document.addEventListener('DOMContentLoaded', () => {
    // Preserve sidebar scroll position
    const sidebarNav = document.querySelector('.admin-sidebar-nav');
    if (sidebarNav) {
        const scrollPos = localStorage.getItem('adminSidebarScroll');
        if (scrollPos) {
            sidebarNav.scrollTop = parseInt(scrollPos, 10);
        }
        sidebarNav.addEventListener('scroll', () => {
            localStorage.setItem('adminSidebarScroll', sidebarNav.scrollTop);
        }, { passive: true });
    }

    document.querySelectorAll('.admin-alert-dismiss').forEach(btn => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.admin-alert');
            alert.style.transition = 'all 0.3s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(-12px)';
            setTimeout(() => alert.remove(), 300);
        });
    });

    // Close sidebar on nav link click (mobile)
    if (window.innerWidth < 992) {
        document.querySelectorAll('.admin-nav-link').forEach(link => {
            link.addEventListener('click', () => {
                const sidebar = document.getElementById('adminSidebar');
                const overlay = document.getElementById('adminSidebarOverlay');
                if (sidebar.classList.contains('open')) {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        });
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.jQuery?.fn?.DataTable) return;

    window.jQuery('table.data-table').each(function () {
        const table = window.jQuery(this);
        if (window.jQuery.fn.DataTable.isDataTable(this)) return;
        const firstBodyRow = table.find('tbody tr:first');
        if (firstBodyRow.length && firstBodyRow.children('td,th').length === 1 && firstBodyRow.children('[colspan]').length) {
            return;
        }

        const noExport = String(table.data('no-export') || '')
            .split(',')
            .map(value => Number(value.trim()))
            .filter(Number.isInteger);
        const order = table.data('order') || [[0, 'desc']];

        table.DataTable({
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
            order,
            responsive: true,
            dom: "<'row g-2 align-items-center mb-2'<'col-md-6'B><'col-md-6'f>>" +
                "<'row'<'col-12'tr>>" +
                "<'row g-2 align-items-center mt-2'<'col-md-5'i><'col-md-7'p>>",
            buttons: [
                { extend: 'copy', className: 'btn btn-sm btn-outline-secondary', exportOptions: { columns: ':visible:not(.no-export)' } },
                { extend: 'csv', className: 'btn btn-sm btn-outline-secondary', exportOptions: { columns: ':visible:not(.no-export)' } },
                { extend: 'excel', className: 'btn btn-sm btn-outline-secondary', exportOptions: { columns: ':visible:not(.no-export)' } },
                { extend: 'print', className: 'btn btn-sm btn-outline-secondary', exportOptions: { columns: ':visible:not(.no-export)' } },
            ],
            columnDefs: noExport.length ? [{ targets: noExport, orderable: false, searchable: false, className: 'no-export' }] : [],
            language: {
                search: '',
                searchPlaceholder: 'Search table...',
            },
        });
    });
});
</script>
<script>
document.addEventListener('click', async (e) => {
    const trigger = e.target.closest('[data-modal-url]');
    if (!trigger) return;

    e.preventDefault();

    try {
        const response = await fetch(trigger.dataset.modalUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('Unable to load modal.');
        }

        const html = await response.text();
        const modalNode = document.getElementById('adminModal');
        modalNode.querySelector('.modal-content').innerHTML = html;

        const modal = new bootstrap.Modal(modalNode);
        modal.show();

        const fileInput = modalNode.querySelector('input[type=file][data-upload-url]');
        if (!fileInput) return;

        fileInput.addEventListener('change', async function () {
            const file = this.files?.[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('file', file);

            const uploadResponse = await fetch(this.dataset.uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                credentials: 'same-origin',
                body: formData,
            });

            const result = await uploadResponse.json();
            if (result.url) {
                const imageUrl = modalNode.querySelector('input[name="featured_image"]');
                if (imageUrl) imageUrl.value = result.url;
            }
        });
    } catch (error) {
        alert(error.message || 'Unexpected error while opening modal.');
    }
});
</script>
@stack('scripts')
</body>
</html>
