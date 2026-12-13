<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('gemini-svg.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('android-chrome-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#6f1028">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'Al Maaref Majzoub Library') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=Manrope:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            document.documentElement.setAttribute('data-theme', 'burgundy');
        })();
    </script>
    <style>
        html, body {
            min-height: 100%;
        }

        html {
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            background: #071018;
            color: #f8fafc;
        }

        :root {
            --app-viewport-height: 100vh;
        }

        body.ui-busy {
            overflow: hidden;
        }

        .modal {
            -webkit-overflow-scrolling: touch;
        }

        .modal-dialog {
            margin: max(0.75rem, env(safe-area-inset-top)) auto max(0.75rem, env(safe-area-inset-bottom));
        }

        .modal-content {
            max-height: calc(var(--app-viewport-height) - max(1.5rem, env(safe-area-inset-top) + env(safe-area-inset-bottom)));
        }

        .modal-body {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        @supports (-webkit-touch-callout: none) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),
            select,
            textarea {
                font-size: 16px !important;
            }
        }

        .global-loader {
            position: fixed;
            inset: 0;
            z-index: 3000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(0, 0, 0, 0.985);
            transition: opacity 0.35s ease, visibility 0.35s ease;
        }

        .global-loader.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        .global-loader-shell {
            width: min(360px, 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 22px;
            text-align: center;
        }

        .global-loader-spinner {
            position: relative;
            width: 112px;
            height: 112px;
        }

        .global-loader-spinner span {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 12px;
            height: 34px;
            margin: -17px 0 0 -6px;
            border-radius: 999px;
            background: #ffffff;
            opacity: 0.14;
            transform-origin: center 40px;
            animation: loaderSpinnerFade 1.05s linear infinite;
        }

        .global-loader-title {
            display: block;
            font-family: 'Manrope', sans-serif;
            font-size: 3.2rem;
            font-weight: 300;
            letter-spacing: 0.08em;
            color: #ffffff;
            line-height: 1;
            text-transform: uppercase;
        }

        .global-loader-copy {
            display: none;
        }

        .custom-popup-layer {
            position: fixed;
            inset: 0;
            z-index: 3100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(3, 10, 20, 0.7);
            backdrop-filter: blur(10px);
        }

        .custom-popup-layer.is-open {
            display: flex;
        }

        .custom-popup-card {
            width: min(480px, 100%);
            border-radius: 28px;
            background: linear-gradient(160deg, rgba(15, 23, 42, 0.94), rgba(30, 41, 59, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 28px 60px rgba(2, 8, 23, 0.36);
            padding: 28px;
            color: #f8fafc;
        }

        .custom-popup-head {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 16px;
        }

        .custom-popup-icon {
            width: 52px;
            height: 52px;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: 'Syne', sans-serif;
            font-size: 1.3rem;
            font-weight: 800;
            flex-shrink: 0;
            background: rgba(96, 165, 250, 0.12);
            border: 1px solid rgba(96, 165, 250, 0.18);
            color: #dbeafe;
        }

        .custom-popup-card[data-variant="danger"] .custom-popup-icon {
            background: rgba(239, 68, 68, 0.12);
            border-color: rgba(239, 68, 68, 0.18);
            color: #fca5a5;
        }

        .custom-popup-card[data-variant="success"] .custom-popup-icon {
            background: rgba(34, 197, 94, 0.12);
            border-color: rgba(34, 197, 94, 0.18);
            color: #86efac;
        }

        .custom-popup-card[data-variant="warning"] .custom-popup-icon {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.16);
            color: #f8fafc;
        }

        .crud-icon-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 42px;
            min-height: 42px;
            padding: 0 12px !important;
            gap: 0;
        }

        .crud-icon-action i {
            font-size: 1rem;
            line-height: 1;
        }

        .custom-popup-kicker {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: #bfdbfe;
            margin-bottom: 8px;
        }

        .custom-popup-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            line-height: 1.2;
            margin: 0;
            color: #fff;
        }

        .custom-popup-message {
            margin: 0;
            white-space: pre-wrap;
            line-height: 1.7;
            color: #cbd5e1;
        }

        .custom-popup-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        .custom-popup-btn {
            border: 1px solid transparent;
            border-radius: 16px;
            padding: 11px 18px;
            font-weight: 700;
            transition: 0.2s ease;
            cursor: pointer;
        }

        .custom-popup-btn:hover {
            transform: translateY(-1px);
        }

        .custom-popup-btn-secondary {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.12);
            color: #f8fafc;
        }

        .custom-popup-btn-primary {
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
            color: #fff;
            box-shadow: 0 16px 30px rgba(59, 130, 246, 0.24);
        }

        .global-loader-spinner span:nth-child(1) { transform: rotate(0deg) translateY(-40px); animation-delay: -0.9625s; }
        .global-loader-spinner span:nth-child(2) { transform: rotate(30deg) translateY(-40px); animation-delay: -0.875s; }
        .global-loader-spinner span:nth-child(3) { transform: rotate(60deg) translateY(-40px); animation-delay: -0.7875s; }
        .global-loader-spinner span:nth-child(4) { transform: rotate(90deg) translateY(-40px); animation-delay: -0.7s; }
        .global-loader-spinner span:nth-child(5) { transform: rotate(120deg) translateY(-40px); animation-delay: -0.6125s; }
        .global-loader-spinner span:nth-child(6) { transform: rotate(150deg) translateY(-40px); animation-delay: -0.525s; }
        .global-loader-spinner span:nth-child(7) { transform: rotate(180deg) translateY(-40px); animation-delay: -0.4375s; }
        .global-loader-spinner span:nth-child(8) { transform: rotate(210deg) translateY(-40px); animation-delay: -0.35s; }
        .global-loader-spinner span:nth-child(9) { transform: rotate(240deg) translateY(-40px); animation-delay: -0.2625s; }
        .global-loader-spinner span:nth-child(10) { transform: rotate(270deg) translateY(-40px); animation-delay: -0.175s; }
        .global-loader-spinner span:nth-child(11) { transform: rotate(300deg) translateY(-40px); animation-delay: -0.0875s; }
        .global-loader-spinner span:nth-child(12) { transform: rotate(330deg) translateY(-40px); animation-delay: 0s; }

        @keyframes loaderSpinnerFade {
            0%,
            100% {
                opacity: 0.14;
            }

            45% {
                opacity: 1;
            }
        }

        /* Shared compact grid for interactive report tables. */
        .compact-report-tables .report-table {
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            border-collapse: collapse !important;
        }

        .compact-report-tables .report-table th,
        .compact-report-tables .report-table td {
            padding: 4px 7px !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            font-size: 0.76rem !important;
            line-height: 1.15 !important;
            vertical-align: middle !important;
        }

        .compact-report-tables .report-table th {
            padding: 6px 7px !important;
            font-size: 0.62rem !important;
        }

    </style>
</head>
<body class="{{ request()->routeIs('reports.*') ? 'compact-report-tables' : '' }}">
    <div class="global-loader" id="globalLoader" aria-live="polite">
        <div class="global-loader-shell">
            <div class="global-loader-spinner" aria-hidden="true">
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
            </div>
            <div class="global-loader-title" id="globalLoaderTitle">LOADING</div>
            <p class="global-loader-copy" id="globalLoaderMessage">Please wait a moment while we open your next screen.</p>
        </div>
    </div>

    <div class="custom-popup-layer" id="customPopupLayer" aria-hidden="true">
        <div class="custom-popup-card" id="customPopupCard" data-variant="info" role="dialog" aria-modal="true" aria-labelledby="customPopupTitle" aria-describedby="customPopupMessage">
            <div class="custom-popup-head">
                <div class="custom-popup-icon" id="customPopupIcon">i</div>
                <div>
                    <span class="custom-popup-kicker" id="customPopupKicker">Notice</span>
                    <h2 class="custom-popup-title" id="customPopupTitle">Action needed</h2>
                </div>
            </div>
            <p class="custom-popup-message" id="customPopupMessage"></p>
            <div class="custom-popup-actions" id="customPopupActions"></div>
        </div>
    </div>

    <header class="app-topbar no-print">
        <button class="app-menu-toggle" id="appMenuToggle" type="button" aria-label="Open navigation" aria-controls="appSidebar" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>
        <a class="app-brand" href="{{ route('dashboard') }}">
            <img class="app-brand-logo" src="{{ asset('images/almaaref-majzoub-navbar.png') }}" alt="Al Maaref Majzoub Library">
        </a>
        <div class="app-topbar-spacer"></div>
        <div class="app-topbar-meta">
            <span><i class="bi bi-calendar3"></i>{{ now()->format('M d, Y') }}</span>
            <span class="app-user"><i class="bi bi-person-circle"></i>{{ auth()->user()->name }}</span>
        </div>
    </header>

    <div class="app-sidebar-overlay" id="appSidebarOverlay"></div>
    <aside class="app-sidebar no-print" id="appSidebar">
        <nav class="app-nav" aria-label="Main navigation">
            <div class="app-nav-group">
                <span class="app-nav-label">Registry</span>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard*') ? 'is-active' : '' }}"><i class="bi bi-house-door"></i><span>Dashboard</span></a>
                @can('manage-customers')<a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'is-active' : '' }}"><i class="bi bi-person-vcard"></i><span>Customers</span></a>@endcan
                @can('manage-suppliers')<a href="{{ route('suppliers.index') }}" class="{{ request()->routeIs('suppliers.*') ? 'is-active' : '' }}"><i class="bi bi-truck"></i><span>Suppliers</span></a>@endcan
                @can('manage-partners')
                    <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.*') ? 'is-active' : '' }}"><i class="bi bi-people-fill"></i><span>Business Partners</span></a>
                    @if(request()->routeIs('partners.*'))
                        <div class="app-nav-subnav" aria-label="Business Partners actions">
                            <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.index', 'partners.show', 'partners.edit') ? 'is-active' : '' }}"><i class="bi bi-list-ul"></i><span>All Partners</span></a>
                            <a href="{{ route('partners.create') }}" class="{{ request()->routeIs('partners.create') ? 'is-active' : '' }}"><i class="bi bi-person-plus"></i><span>Add New Partner</span></a>
                            <a href="{{ route('partners.association') }}" class="{{ request()->routeIs('partners.association') ? 'is-active' : '' }}"><i class="bi bi-link-45deg"></i><span>Link Existing Accounts</span></a>
                        </div>
                    @endif
                @endcan
                @can('manage-books')<a href="{{ route('books.index') }}" class="{{ request()->routeIs('books.*', 'bookSubcategories.*', 'book-education.*') ? 'is-active' : '' }}"><i class="bi bi-journal-bookmark"></i><span>Books</span></a>@endcan
                @can('manage-books')<a href="{{ route('book-lists.index') }}" class="{{ request()->routeIs('book-lists.*') ? 'is-active' : '' }}"><i class="bi bi-list-check"></i><span>School Book Lists</span></a>@endcan
                @can('manage-stationery')<a href="{{ route('stationeries.index') }}" class="{{ request()->routeIs('stationeries.*', 'stationery-subcategories.*') ? 'is-active' : '' }}"><i class="bi bi-pencil-square"></i><span>Stationery</span></a>@endcan
                @if(config('features.unified_product_catalog'))
                    @can('view-unified-catalog')<a href="{{ route('products.catalog') }}" class="{{ request()->routeIs('products.*') ? 'is-active' : '' }}"><i class="bi bi-grid-3x3-gap"></i><span>Unified Catalog</span></a>@endcan
                @endif
            </div>
            <div class="app-nav-group">
                <span class="app-nav-label">Operations</span>
                @can('manage-invoices')<a href="{{ route('daily-sales.index') }}" class="{{ request()->routeIs('daily-sales.*') ? 'is-active' : '' }}"><i class="bi bi-calendar2-check"></i><span>Daily Customer Sales</span></a>@endcan
                <a href="{{ route('price-check.index') }}" class="{{ request()->routeIs('price-check.*') ? 'is-active' : '' }}"><i class="bi bi-upc-scan"></i><span>Price Check</span></a>
                @can('manage-invoices')<a href="{{ route('invoices.index') }}" class="{{ request()->routeIs('invoices.*') && !request()->boolean('daily_sale') ? 'is-active' : '' }}"><i class="bi bi-receipt"></i><span>Invoices</span></a>@endcan
                @can('manage-invoices')<a href="{{ route('online-orders.index') }}" class="{{ request()->routeIs('online-orders.*') ? 'is-active' : '' }}"><i class="bi bi-bag-check"></i><span>Online Orders</span></a>@endcan
                @can('manage-cashbox')<a href="{{ route('cashbox.index') }}" class="{{ request()->routeIs('cashbox.*') ? 'is-active' : '' }}"><i class="bi bi-cash-stack"></i><span>Cashbox</span></a>@endcan
                @can('manage-currency')<a href="{{ route('currencies.index') }}" class="{{ request()->routeIs('currencies.*') ? 'is-active' : '' }}"><i class="bi bi-currency-exchange"></i><span>Currencies</span></a>@endcan
                <a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.*') ? 'is-active' : '' }}"><i class="bi bi-box-seam"></i><span>Inventory</span></a>
            </div>
            <div class="app-nav-group">
                <span class="app-nav-label">Insights</span>
                @can('manage-reports')<a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'is-active' : '' }}"><i class="bi bi-bar-chart-line"></i><span>Reports</span></a>@endcan
                @can('manage-books')<a href="{{ route('item-labels.index') }}" class="{{ request()->routeIs('item-labels.*') ? 'is-active' : '' }}"><i class="bi bi-upc-scan"></i><span>Label Studio</span></a>@endcan
            </div>
            @can('manage-users')
                <div class="app-nav-group">
                    <span class="app-nav-label">Admin</span>
                    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'is-active' : '' }}"><i class="bi bi-person-gear"></i><span>User Management</span></a>
                </div>
            @endcan
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="app-logout-form">
            @csrf
            <button type="submit"><i class="bi bi-box-arrow-left"></i><span>Logout</span></button>
        </form>
    </aside>

    <main class="app-main">
        @yield('content')
    </main>
    <style>
        html {
            --theme-page-bg: linear-gradient(180deg, #020617 0%, #081018 50%, #020617 100%);
            --theme-page-shell-bg: linear-gradient(180deg, #020617 0%, #0b1220 100%);
            --theme-text-strong: #f8fafc;
            --theme-text-muted: #cbd5e1;
            --theme-text-soft: #94a3b8;
            --theme-surface: rgba(15, 23, 42, 0.84);
            --theme-surface-strong: rgba(2, 6, 23, 0.94);
            --theme-surface-border: rgba(96, 165, 250, 0.14);
            --theme-shadow: 0 24px 50px rgba(2, 8, 23, 0.32);
            --theme-input-bg: rgba(2, 6, 23, 0.82);
            --theme-input-border: rgba(148, 163, 184, 0.22);
            --theme-input-placeholder: #8fa0b8;
            --theme-table-border: rgba(148, 163, 184, 0.12);
            --theme-table-hover: rgba(96, 165, 250, 0.08);
            --theme-button-primary: #3b82f6;
            --theme-button-primary-hover: #2563eb;
            --theme-button-primary-text: #ffffff;
            --theme-button-secondary-bg: rgba(255, 255, 255, 0.06);
            --theme-button-secondary-border: rgba(148, 163, 184, 0.18);
            --theme-button-secondary-text: #f8fafc;
            --theme-accent: #60a5fa;
            --theme-accent-soft: rgba(96, 165, 250, 0.14);
            --theme-success: #93c5fd;
            --theme-warning: #f8fafc;
            --theme-danger: #bfdbfe;
            --theme-info-bg: rgba(96, 165, 250, 0.12);
            --theme-info-border: rgba(96, 165, 250, 0.22);
            --theme-info-text: #dbeafe;
        }

        html[data-theme="dark"] {
            --theme-page-bg: linear-gradient(180deg, #020617 0%, #081018 50%, #020617 100%);
            --theme-page-shell-bg: linear-gradient(180deg, #081018 0%, #0f172a 100%);
            --theme-text-strong: #f8fafc;
            --theme-text-muted: #cbd5e1;
            --theme-text-soft: #94a3b8;
            --theme-surface: rgba(15, 23, 42, 0.84);
            --theme-surface-strong: rgba(2, 6, 23, 0.94);
            --theme-surface-border: rgba(96, 165, 250, 0.14);
            --theme-shadow: 0 24px 50px rgba(2, 8, 23, 0.32);
            --theme-input-bg: rgba(2, 6, 23, 0.82);
            --theme-input-border: rgba(148, 163, 184, 0.22);
            --theme-input-placeholder: #8fa0b8;
            --theme-table-border: rgba(148, 163, 184, 0.12);
            --theme-table-hover: rgba(96, 165, 250, 0.08);
            --theme-button-primary: #3b82f6;
            --theme-button-primary-hover: #2563eb;
            --theme-button-primary-text: #ffffff;
            --theme-button-secondary-bg: rgba(255, 255, 255, 0.06);
            --theme-button-secondary-border: rgba(148, 163, 184, 0.18);
            --theme-button-secondary-text: #f8fafc;
            --theme-accent: #60a5fa;
            --theme-accent-soft: rgba(96, 165, 250, 0.14);
            --theme-success: #93c5fd;
            --theme-warning: #f8fafc;
            --theme-danger: #bfdbfe;
            --theme-info-bg: rgba(96, 165, 250, 0.12);
            --theme-info-border: rgba(96, 165, 250, 0.22);
            --theme-info-text: #dbeafe;
            --theme-contrast-strong: #0f172a;
            --bg-base: #020617;
            --bg-card: rgba(15, 23, 42, 0.9);
            --bg-section: rgba(15, 23, 42, 0.82);
            --bg-input: rgba(2, 6, 23, 0.82);
            --bg-input-lock: rgba(2, 6, 23, 0.72);
            --border: rgba(96, 165, 250, 0.14);
            --border-accent: rgba(96, 165, 250, 0.28);
            --amber: #60a5fa;
            --amber-dim: rgba(96, 165, 250, 0.14);
            --amber-glow: rgba(96, 165, 250, 0.08);
            --emerald: #dbeafe;
            --red: #bfdbfe;
            --blue: #60a5fa;
            --text-primary: #f8fafc;
            --text-muted: #94a3b8;
            --text-label: #cbd5e1;
            --locked-bg: rgba(2, 6, 23, 0.72);
            --locked-border: rgba(148, 163, 184, 0.14);
            --locked-text: #7b8ba3;
        }

        html[data-theme="light"] {
            --theme-page-bg: linear-gradient(180deg, #eef3f8 0%, #e5edf5 100%);
            --theme-page-shell-bg: linear-gradient(180deg, #f3f6fa 0%, #e5edf5 100%);
            --theme-text-strong: #0f172a;
            --theme-text-muted: #475569;
            --theme-text-soft: #64748b;
            --theme-surface: rgba(246, 249, 252, 0.94);
            --theme-surface-strong: #f8fafc;
            --theme-surface-border: rgba(100, 116, 139, 0.24);
            --theme-shadow: 0 16px 40px rgba(71, 85, 105, 0.14);
            --theme-input-bg: #f8fafc;
            --theme-input-border: rgba(100, 116, 139, 0.36);
            --theme-input-placeholder: #64748b;
            --theme-table-border: rgba(100, 116, 139, 0.22);
            --theme-table-hover: rgba(37, 99, 235, 0.04);
            --theme-button-primary: #dbeafe;
            --theme-button-primary-hover: #bfdbfe;
            --theme-button-primary-text: #0f172a;
            --theme-button-secondary-bg: rgba(248, 250, 252, 0.9);
            --theme-button-secondary-border: rgba(148, 163, 184, 0.24);
            --theme-button-secondary-text: #1e293b;
            --theme-accent: #2563eb;
            --theme-accent-soft: rgba(37, 99, 235, 0.12);
            --theme-success: #15803d;
            --theme-warning: #b45309;
            --theme-danger: #dc2626;
            --theme-info-bg: rgba(37, 99, 235, 0.08);
            --theme-info-border: rgba(37, 99, 235, 0.18);
            --theme-info-text: #1d4ed8;
            --theme-contrast-strong: #0f172a;
            --bg-base: #eef3f8;
            --bg-card: rgba(246, 249, 252, 0.96);
            --bg-section: rgba(241, 246, 251, 0.94);
            --bg-input: #f8fafc;
            --bg-input-lock: #e8eef5;
            --border: rgba(100, 116, 139, 0.24);
            --border-accent: rgba(37, 99, 235, 0.28);
            --amber: #1d4ed8;
            --amber-dim: rgba(37, 99, 235, 0.1);
            --amber-glow: rgba(37, 99, 235, 0.06);
            --emerald: #047857;
            --red: #dc2626;
            --blue: #2563eb;
            --text-primary: #0f172a;
            --text-muted: #475569;
            --text-label: #334155;
            --locked-bg: #e8eef5;
            --locked-border: rgba(100, 116, 139, 0.22);
            --locked-text: #64748b;
        }

        html[data-theme="light"] body {
            background: var(--theme-page-bg) !important;
            color: var(--theme-text-strong) !important;
        }

        html[data-theme="light"] body,
        html[data-theme="light"] body *:not(svg):not(path):not(circle):not(rect):not(line):not(polyline):not(polygon) {
            color: #0f172a !important;
        }

        html[data-theme="light"] ::placeholder {
            color: #475569 !important;
            opacity: 1 !important;
        }

        html[data-theme="light"] .reports-shell,
        html[data-theme="light"] .detail-shell,
        html[data-theme="light"] .page-shell {
            background: linear-gradient(180deg, #f3f6fa 0%, #e5edf5 100%) !important;
            color: #132033 !important;
        }

        html[data-theme="light"] .reports-spot,
        html[data-theme="light"] .detail-orb,
        html[data-theme="light"] .detail-orb-one,
        html[data-theme="light"] .detail-orb-two {
            opacity: 0.16 !important;
            filter: blur(110px) !important;
        }

        html[data-theme="light"] .report-section-card,
        html[data-theme="light"] .detail-card,
        html[data-theme="light"] .feature-panel,
        html[data-theme="light"] .stat-card,
        html[data-theme="light"] .panel-card,
        html[data-theme="light"] .table-shell,
        html[data-theme="light"] .glass-accordion .accordion-button,
        html[data-theme="light"] .glass-accordion .accordion-body,
        html[data-theme="light"] .inv-card,
        html[data-theme="light"] .inv-card-header,
        html[data-theme="light"] .section-block,
        html[data-theme="light"] .overview-chip,
        html[data-theme="light"] .inv-modal,
        html[data-theme="light"] .scanner-glass,
        html[data-theme="light"] .summary-card,
        html[data-theme="light"] .data-card {
            background: rgba(246, 249, 252, 0.94) !important;
            color: #0f172a !important;
            border-color: rgba(100, 116, 139, 0.24) !important;
            box-shadow: 0 16px 40px rgba(71, 85, 105, 0.14) !important;
            backdrop-filter: blur(10px) !important;
        }

        html[data-theme="light"] .background-pattern {
            background-image:
                radial-gradient(circle at 20% 20%, rgba(37, 99, 235, 0.08) 0%, transparent 48%),
                radial-gradient(circle at 80% 80%, rgba(14, 165, 233, 0.08) 0%, transparent 48%) !important;
            background-color: #eef3f8 !important;
        }

        html[data-theme="light"] .ambient-glow {
            background: rgba(37, 99, 235, 0.08) !important;
            opacity: 0.6 !important;
        }

        html[data-theme="light"] .invoice-side-card {
            background: linear-gradient(180deg, #f8fafc 0%, #e7f0fa 100%) !important;
            border-color: rgba(37, 99, 235, 0.18) !important;
        }

        html[data-theme="light"] .invoice-side-card,
        html[data-theme="light"] .invoice-side-card * {
            color: #0f172a !important;
        }

        html[data-theme="light"] .invoice-side-card .field-label,
        html[data-theme="light"] .invoice-side-card .section-label span {
            color: #0f172a !important;
        }

        html[data-theme="light"] .invoice-side-card input.inv-input,
        html[data-theme="light"] .invoice-side-card input[type="text"],
        html[data-theme="light"] .invoice-side-card input[type="number"] {
            background: #f8fafc !important;
            border-color: rgba(100, 116, 139, 0.32) !important;
            color: #0f172a !important;
            -webkit-text-fill-color: #0f172a !important;
        }

        html[data-theme="light"] .reports-title,
        html[data-theme="light"] .page-title,
        html[data-theme="light"] .detail-title,
        html[data-theme="light"] .feature-title,
        html[data-theme="light"] .header-title,
        html[data-theme="light"] .section-label,
        html[data-theme="light"] .overview-chip-value,
        html[data-theme="light"] .stat-value,
        html[data-theme="light"] .data-value,
        html[data-theme="light"] .text-white,
        html[data-theme="light"] .text-light,
        html[data-theme="light"] .table,
        html[data-theme="light"] .report-table,
        html[data-theme="light"] .inv-table,
        html[data-theme="light"] .inv-table th,
        html[data-theme="light"] .inv-table td,
        html[data-theme="light"] .accordion-button,
        html[data-theme="light"] .accordion-button span,
        html[data-theme="light"] .modal-title,
        html[data-theme="light"] .modal-body,
        html[data-theme="light"] td,
        html[data-theme="light"] th,
        html[data-theme="light"] label,
        html[data-theme="light"] strong {
            color: #0f172a !important;
        }

        html[data-theme="light"] .reports-copy,
        html[data-theme="light"] .page-copy,
        html[data-theme="light"] .field-label,
        html[data-theme="light"] .header-label,
        html[data-theme="light"] .overview-chip-label,
        html[data-theme="light"] .text-muted,
        html[data-theme="light"] .text-secondary,
        html[data-theme="light"] .search-meta,
        html[data-theme="light"] .stat-label,
        html[data-theme="light"] .sidebar-label,
        html[data-theme="light"] .scanner-status,
        html[data-theme="light"] .badge-pill,
        html[data-theme="light"] .small,
        html[data-theme="light"] small {
            color: #475569 !important;
        }

        html[data-theme="light"] .back-btn,
        html[data-theme="light"] .reports-back,
        html[data-theme="light"] .action-link-muted,
        html[data-theme="light"] .btn-outline-glass,
        html[data-theme="light"] .btn-dark-glass {
            background: rgba(248, 250, 252, 0.9) !important;
            color: #0f172a !important;
            border-color: rgba(100, 116, 139, 0.26) !important;
        }

        html[data-theme="light"] .badge-pill {
            background: rgba(226, 232, 240, 0.7) !important;
            border-color: rgba(148, 163, 184, 0.28) !important;
        }

        html[data-theme="light"] .inv-input,
        html[data-theme="light"] .inv-select,
        html[data-theme="light"] .row-input,
        html[data-theme="light"] input.form-control,
        html[data-theme="light"] select.form-select,
        html[data-theme="light"] textarea.form-control,
        html[data-theme="light"] .field-static {
            background: #f8fafc !important;
            color: #0f172a !important;
            -webkit-text-fill-color: #0f172a !important;
            border-color: rgba(100, 116, 139, 0.36) !important;
            box-shadow: none !important;
        }

        html[data-theme="light"] .inv-input::placeholder,
        html[data-theme="light"] .inv-select::placeholder,
        html[data-theme="light"] .row-input::placeholder {
            color: #7b8ba3 !important;
        }

        html[data-theme="light"] .glass-dropdown {
            background: #f8fafc !important;
            border-color: rgba(148, 163, 184, 0.28) !important;
            box-shadow: 0 20px 40px rgba(148, 163, 184, 0.16) !important;
        }

        html[data-theme="light"] .glass-dropdown li {
            border-bottom-color: rgba(148, 163, 184, 0.18) !important;
            color: #132033 !important;
        }

        html[data-theme="light"] .glass-dropdown li:hover,
        html[data-theme="light"] .glass-dropdown li.active {
            background: #e7f0fa !important;
            color: #1d4ed8 !important;
        }

        html[data-theme="light"] .scanner-reader,
        html[data-theme="light"] #reader {
            background: #dbeafe !important;
        }

        html[data-theme="light"] .report-table th,
        html[data-theme="light"] .report-table td,
        html[data-theme="light"] .inv-table th,
        html[data-theme="light"] .inv-table td,
        html[data-theme="light"] .table th,
        html[data-theme="light"] .table td {
            border-color: rgba(100, 116, 139, 0.22) !important;
        }

        html[data-theme="light"] .inv-table thead th,
        html[data-theme="light"] .report-table thead th,
        html[data-theme="light"] .table thead th {
            background: #dfeaf6 !important;
            color: #0f172a !important;
        }

        html[data-theme="light"] .inv-table tbody tr:hover td,
        html[data-theme="light"] .report-table tbody tr:hover td,
        html[data-theme="light"] .report-table tbody tr:hover,
        html[data-theme="light"] .table tbody tr:hover {
            background: #e7f0fa !important;
            color: #0f172a !important;
        }

        html[data-theme="light"] .total-field,
        html[data-theme="light"] .remaining-field,
        html[data-theme="light"] .row-total,
        html[data-theme="light"] .invoice-amount,
        html[data-theme="light"] .qty-alert,
        html[data-theme="light"] .order-qty {
            background: #e3edf8 !important;
            border-color: rgba(37, 99, 235, 0.22) !important;
            color: #0f172a !important;
            -webkit-text-fill-color: #0f172a !important;
            font-weight: 700 !important;
        }

        html[data-theme="light"] .price-locked,
        html[data-theme="light"] [readonly],
        html[data-theme="light"] [disabled] {
            color: #475569 !important;
            -webkit-text-fill-color: #475569 !important;
        }

        html[data-theme="light"] .custom-popup-card,
        html[data-theme="light"] .custom-popup-icon,
        html[data-theme="light"] .custom-popup-btn-secondary,
        html[data-theme="light"] .invoice-bubble,
        html[data-theme="light"] .invoice-status-banner,
        html[data-theme="light"] .invoice-status-banner.is-offline,
        html[data-theme="light"] .invoice-status-banner.is-success,
        html[data-theme="light"] .invoice-draft-prompt,
        html[data-theme="light"] .invoice-inline-warning,
        html[data-theme="light"] .invoice-bubble-warning,
        html[data-theme="light"] #price-difference-box .price-alert,
        html[data-theme="light"] #price-difference-box .price-alert-grid div,
        html[data-theme="light"] .product-select-meta,
        html[data-theme="light"] .product-select-row,
        html[data-theme="light"] .list-group-item,
        html[data-theme="light"] .dropdown-menu,
        html[data-theme="light"] .card {
            background: #e7f0fa !important;
            border-color: rgba(100, 116, 139, 0.26) !important;
            color: #0f172a !important;
            box-shadow: 0 14px 28px rgba(71, 85, 105, 0.12) !important;
        }

        html[data-theme="light"] .custom-popup-btn-primary,
        html[data-theme="light"] .add-btn,
        html[data-theme="light"] .save-btn,
        html[data-theme="light"] .icon-btn,
        html[data-theme="light"] .product-select-action {
            background: #dbeafe !important;
            border-color: rgba(37, 99, 235, 0.2) !important;
            color: #0f172a !important;
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.12) !important;
        }

        html[data-theme="light"] .custom-popup-btn-primary:hover,
        html[data-theme="light"] .add-btn:hover,
        html[data-theme="light"] .save-btn:hover,
        html[data-theme="light"] .icon-btn:hover,
        html[data-theme="light"] .product-select-action:hover {
            background: #bfdbfe !important;
            color: #0f172a !important;
        }

        html[data-theme="light"] .del-btn {
            background: #fee2e2 !important;
            border-color: rgba(220, 38, 38, 0.18) !important;
            color: #7f1d1d !important;
        }

        html[data-theme="light"] .custom-alert,
        html[data-theme="light"] .alert {
            color: #0f172a !important;
        }

        html[data-theme="light"] .opacity-75 {
            opacity: 1 !important;
        }

        html[data-theme="light"] .currency-page .background-image {
            filter: saturate(0.22) brightness(1.42) contrast(0.72) blur(0.5px) !important;
        }

        html[data-theme="light"] .currency-page .overlay {
            background: rgba(248, 250, 252, 0.82) !important;
        }

        html[data-theme="light"] .currency-page .page-shell {
            background: transparent !important;
        }

        html[data-theme="light"] .currency-stat-card,
        html[data-theme="light"] .currency-panel-card,
        html[data-theme="light"] .currency-rate-card,
        html[data-theme="light"] .currency-empty-state,
        html[data-theme="light"] .currency-edit-card,
        html[data-theme="light"] .currency-edit-summary {
            background: rgba(255, 255, 255, 0.96) !important;
            border-color: rgba(148, 163, 184, 0.26) !important;
            box-shadow: 0 18px 40px rgba(148, 163, 184, 0.16) !important;
            backdrop-filter: blur(12px) !important;
        }

        html[data-theme="light"] .currency-title,
        html[data-theme="light"] .currency-edit-title,
        html[data-theme="light"] .currency-panel-title,
        html[data-theme="light"] .currency-stat-value,
        html[data-theme="light"] .currency-rate-code,
        html[data-theme="light"] .currency-rate-number,
        html[data-theme="light"] .currency-edit-summary-number,
        html[data-theme="light"] .currency-empty-state h6,
        html[data-theme="light"] .currency-edit-insight-card strong,
        html[data-theme="light"] .currency-management-banner strong {
            color: #132033 !important;
        }

        html[data-theme="light"] .currency-kicker,
        html[data-theme="light"] .currency-section-kicker,
        html[data-theme="light"] .currency-stat-label,
        html[data-theme="light"] .currency-rate-label,
        html[data-theme="light"] .currency-field-label,
        html[data-theme="light"] .currency-edit-kicker,
        html[data-theme="light"] .currency-edit-label,
        html[data-theme="light"] .currency-header-badge strong {
            color: #1d4ed8 !important;
        }

        html[data-theme="light"] .currency-header-badge,
        html[data-theme="light"] .currency-rate-flag,
        html[data-theme="light"] .currency-badge,
        html[data-theme="light"] .currency-chip,
        html[data-theme="light"] .currency-chip--priority,
        html[data-theme="light"] .currency-chip--base,
        html[data-theme="light"] .currency-mini-chip {
            background: #eff6ff !important;
            border-color: rgba(59, 130, 246, 0.16) !important;
            color: #1e3a8a !important;
            box-shadow: none !important;
        }

        html[data-theme="light"] .currency-copy,
        html[data-theme="light"] .currency-panel-copy,
        html[data-theme="light"] .currency-stat-meta,
        html[data-theme="light"] .currency-rate-context,
        html[data-theme="light"] .currency-rate-help,
        html[data-theme="light"] .currency-empty-state p,
        html[data-theme="light"] .currency-detail-link,
        html[data-theme="light"] .currency-edit-copy,
        html[data-theme="light"] .currency-edit-summary-meta,
        html[data-theme="light"] .currency-panel-caption,
        html[data-theme="light"] .currency-edit-insight-card span,
        html[data-theme="light"] .currency-management-banner span,
        html[data-theme="light"] .currency-mini-chip {
            color: #5b6b82 !important;
        }

        html[data-theme="light"] .currency-rate-display,
        html[data-theme="light"] .currency-edit-summary {
            background: #eff6ff !important;
            border-color: rgba(59, 130, 246, 0.16) !important;
            color: #132033 !important;
            box-shadow: none !important;
        }

        html[data-theme="light"] .currency-management-banner {
            background: rgba(255, 255, 255, 0.96) !important;
            border-color: rgba(148, 163, 184, 0.24) !important;
            box-shadow: 0 18px 40px rgba(148, 163, 184, 0.16) !important;
        }

        html[data-theme="light"] .currency-form-control,
        html[data-theme="light"] .currency-edit-input {
            background: #ffffff !important;
            border-color: rgba(148, 163, 184, 0.3) !important;
            color: #132033 !important;
        }

        html[data-theme="light"] .currency-form-control::placeholder,
        html[data-theme="light"] .currency-edit-input::placeholder {
            color: #7b8ba3 !important;
        }

        html[data-theme="light"] .currency-form-control:focus,
        html[data-theme="light"] .currency-edit-input:focus {
            background: #ffffff !important;
            border-color: #2563eb !important;
            color: #132033 !important;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12) !important;
        }

        html[data-theme="light"] .currency-action-btn-soft,
        html[data-theme="light"] .currency-action-btn-outline,
        html[data-theme="light"] .currency-edit-back,
        html[data-theme="light"] .currency-detail-link {
            color: #1e293b !important;
            border-color: rgba(148, 163, 184, 0.24) !important;
            background: rgba(255, 255, 255, 0.9) !important;
        }

        html[data-theme="light"] .currency-action-btn-primary,
        html[data-theme="light"] .currency-edit-btn {
            color: #ffffff !important;
        }

        html[data-theme="light"] .currency-panel-card--hero::before,
        html[data-theme="light"] .currency-rate-card::before,
        html[data-theme="light"] .currency-edit-card::before {
            opacity: 0.55 !important;
        }

        html[data-theme="gray"] body {
            background: var(--theme-page-bg) !important;
            color: var(--theme-text-strong) !important;
        }

        html[data-theme="gray"] .reports-shell,
        html[data-theme="gray"] .detail-shell,
        html[data-theme="gray"] .page-shell {
            background: linear-gradient(180deg, #eef2f7 0%, #dde5ee 100%) !important;
            color: #17212f !important;
        }

        html[data-theme="gray"] .reports-spot,
        html[data-theme="gray"] .detail-orb,
        html[data-theme="gray"] .detail-orb-one,
        html[data-theme="gray"] .detail-orb-two {
            opacity: 0.12 !important;
            filter: blur(110px) !important;
        }

        html[data-theme="gray"] .report-section-card,
        html[data-theme="gray"] .detail-card,
        html[data-theme="gray"] .feature-panel,
        html[data-theme="gray"] .stat-card,
        html[data-theme="gray"] .panel-card,
        html[data-theme="gray"] .table-shell,
        html[data-theme="gray"] .glass-accordion .accordion-button,
        html[data-theme="gray"] .glass-accordion .accordion-body,
        html[data-theme="gray"] .inv-modal,
        html[data-theme="gray"] .scanner-glass,
        html[data-theme="gray"] .summary-card,
        html[data-theme="gray"] .data-card {
            background: rgba(248, 250, 252, 0.9) !important;
            color: #17212f !important;
            border-color: rgba(100, 116, 139, 0.18) !important;
            box-shadow: 0 16px 34px rgba(100, 116, 139, 0.12) !important;
            backdrop-filter: blur(10px) !important;
        }

        html[data-theme="gray"] .reports-title,
        html[data-theme="gray"] .page-title,
        html[data-theme="gray"] .detail-title,
        html[data-theme="gray"] .feature-title,
        html[data-theme="gray"] .stat-value,
        html[data-theme="gray"] .data-value,
        html[data-theme="gray"] .text-white,
        html[data-theme="gray"] .text-light,
        html[data-theme="gray"] .table,
        html[data-theme="gray"] .report-table,
        html[data-theme="gray"] .report-table td,
        html[data-theme="gray"] .report-table th,
        html[data-theme="gray"] .accordion-button,
        html[data-theme="gray"] .accordion-button span,
        html[data-theme="gray"] td,
        html[data-theme="gray"] th,
        html[data-theme="gray"] label,
        html[data-theme="gray"] .modal-title,
        html[data-theme="gray"] .modal-body,
        html[data-theme="gray"] strong,
        html[data-theme="gray"] .small {
            color: #17212f !important;
        }

        html[data-theme="gray"] .reports-copy,
        html[data-theme="gray"] .page-copy,
        html[data-theme="gray"] .field-label,
        html[data-theme="gray"] .text-muted,
        html[data-theme="gray"] .search-meta,
        html[data-theme="gray"] .stat-label,
        html[data-theme="gray"] .sidebar-label,
        html[data-theme="gray"] .scanner-status,
        html[data-theme="gray"] .badge-pill,
        html[data-theme="gray"] .text-secondary {
            color: #526071 !important;
        }

        html[data-theme="gray"] .reports-back,
        html[data-theme="gray"] .action-link-muted,
        html[data-theme="gray"] .btn-outline-glass,
        html[data-theme="gray"] .btn-dark-glass {
            background: rgba(255, 255, 255, 0.78) !important;
            color: #1f2937 !important;
            border-color: rgba(100, 116, 139, 0.2) !important;
        }

        html[data-theme="gray"] .badge-pill {
            background: rgba(226, 232, 240, 0.9) !important;
            border-color: rgba(100, 116, 139, 0.18) !important;
        }

        html[data-theme="gray"] .inv-input,
        html[data-theme="gray"] .inv-select,
        html[data-theme="gray"] .row-input,
        html[data-theme="gray"] input.form-control,
        html[data-theme="gray"] select.form-select,
        html[data-theme="gray"] textarea.form-control,
        html[data-theme="gray"] .field-static {
            background: #ffffff !important;
            color: #17212f !important;
            border-color: rgba(100, 116, 139, 0.28) !important;
            box-shadow: none !important;
        }

        html[data-theme="gray"] .inv-input::placeholder,
        html[data-theme="gray"] .inv-select::placeholder,
        html[data-theme="gray"] .row-input::placeholder {
            color: #768498 !important;
        }

        html[data-theme="gray"] .glass-dropdown {
            background: #ffffff !important;
            border-color: rgba(100, 116, 139, 0.24) !important;
            box-shadow: 0 20px 40px rgba(100, 116, 139, 0.14) !important;
        }

        html[data-theme="gray"] .glass-dropdown li {
            border-bottom-color: rgba(100, 116, 139, 0.14) !important;
            color: #17212f !important;
        }

        html[data-theme="gray"] .glass-dropdown li:hover,
        html[data-theme="gray"] .glass-dropdown li.active {
            background: #e5edf6 !important;
            color: #1d4ed8 !important;
        }

        html[data-theme="gray"] .scanner-reader,
        html[data-theme="gray"] #reader {
            background: #d8e3ee !important;
        }

        html[data-theme="gray"] .report-table th,
        html[data-theme="gray"] .report-table td,
        html[data-theme="gray"] .table th,
        html[data-theme="gray"] .table td {
            border-color: rgba(100, 116, 139, 0.16) !important;
        }

        html[data-theme="gray"] .custom-alert,
        html[data-theme="gray"] .alert {
            color: #17212f !important;
        }

        html[data-theme="gray"] .opacity-75 {
            opacity: 1 !important;
        }

        html[data-theme="gray"] .currency-page .background-image {
            filter: saturate(0.35) brightness(1.08) contrast(0.92) !important;
        }

        html[data-theme="gray"] .currency-page .overlay {
            background: rgba(241, 245, 249, 0.5) !important;
        }

        html[data-theme="gray"] .currency-title,
        html[data-theme="gray"] .currency-edit-title,
        html[data-theme="gray"] .currency-panel-title,
        html[data-theme="gray"] .currency-stat-value,
        html[data-theme="gray"] .currency-rate-code,
        html[data-theme="gray"] .currency-rate-number,
        html[data-theme="gray"] .currency-edit-summary-number,
        html[data-theme="gray"] .currency-empty-state h6,
        html[data-theme="gray"] .currency-edit-insight-card strong,
        html[data-theme="gray"] .currency-management-banner strong {
            color: #17212f !important;
        }

        html[data-theme="gray"] .currency-kicker,
        html[data-theme="gray"] .currency-section-kicker,
        html[data-theme="gray"] .currency-stat-label,
        html[data-theme="gray"] .currency-rate-label,
        html[data-theme="gray"] .currency-field-label,
        html[data-theme="gray"] .currency-edit-kicker,
        html[data-theme="gray"] .currency-edit-label,
        html[data-theme="gray"] .currency-header-badge strong {
            color: #1d4ed8 !important;
        }

        html[data-theme="gray"] .currency-copy,
        html[data-theme="gray"] .currency-panel-copy,
        html[data-theme="gray"] .currency-stat-meta,
        html[data-theme="gray"] .currency-rate-context,
        html[data-theme="gray"] .currency-rate-help,
        html[data-theme="gray"] .currency-empty-state p,
        html[data-theme="gray"] .currency-detail-link,
        html[data-theme="gray"] .currency-edit-copy,
        html[data-theme="gray"] .currency-edit-summary-meta,
        html[data-theme="gray"] .currency-panel-caption,
        html[data-theme="gray"] .currency-edit-insight-card span,
        html[data-theme="gray"] .currency-management-banner span,
        html[data-theme="gray"] .currency-mini-chip {
            color: #526071 !important;
        }

        html[data-theme="gray"] .currency-header-badge,
        html[data-theme="gray"] .currency-rate-flag,
        html[data-theme="gray"] .currency-badge,
        html[data-theme="gray"] .currency-chip,
        html[data-theme="gray"] .currency-chip--priority,
        html[data-theme="gray"] .currency-chip--base,
        html[data-theme="gray"] .currency-mini-chip,
        html[data-theme="gray"] .currency-rate-display,
        html[data-theme="gray"] .currency-edit-summary {
            background: rgba(239, 246, 255, 0.84) !important;
            border-color: rgba(100, 116, 139, 0.22) !important;
            color: #17212f !important;
            box-shadow: none !important;
        }

        html[data-theme="gray"] .currency-management-banner {
            background: rgba(248, 250, 252, 0.92) !important;
            border-color: rgba(100, 116, 139, 0.18) !important;
            box-shadow: 0 16px 34px rgba(100, 116, 139, 0.12) !important;
        }

        body {
            background: var(--theme-page-bg);
            color: var(--theme-text-strong);
        }

        .reports-shell,
        .detail-shell,
        .page-shell {
            background: var(--theme-page-shell-bg);
            color: var(--theme-text-strong);
        }

        .report-section-card,
        .detail-card,
        .feature-panel,
        .stat-card,
        .panel-card,
        .table-shell,
        .glass-accordion .accordion-button,
        .glass-accordion .accordion-body,
        .inv-modal,
        .scanner-glass,
        .summary-card,
        .data-card,
        .glass-card,
        .modal-content {
            background: var(--theme-surface) !important;
            color: var(--theme-text-strong) !important;
            border-color: var(--theme-surface-border) !important;
            box-shadow: var(--theme-shadow) !important;
            backdrop-filter: blur(12px) !important;
        }

        .reports-title,
        .page-title,
        .detail-title,
        .feature-title,
        .stat-value,
        .data-value,
        .table,
        .report-table,
        .accordion-button,
        .accordion-button span,
        .modal-title,
        .text-white,
        .text-light,
        td,
        th,
        label,
        strong {
            color: var(--theme-text-strong) !important;
        }

        .reports-copy,
        .page-copy,
        .field-label,
        .text-muted,
        .search-meta,
        .stat-label,
        .sidebar-label,
        .scanner-status,
        .badge-pill,
        .text-secondary,
        .small,
        small {
            color: var(--theme-text-muted) !important;
        }

        .field-label,
        .stat-label,
        .sidebar-label {
            letter-spacing: 0.12em !important;
        }

        .report-table th,
        .report-table td,
        .table th,
        .table td {
            border-color: var(--theme-table-border) !important;
        }

        .report-table tbody tr:hover,
        .table tbody tr:hover {
            background: var(--theme-table-hover) !important;
        }

        .inv-input,
        .inv-select,
        .row-input,
        input.form-control,
        select.form-select,
        textarea.form-control,
        .field-static,
        .currency-form-control,
        .currency-edit-input,
        .entity-form-input,
        .ui-input {
            background: var(--theme-input-bg) !important;
            color: var(--theme-text-strong) !important;
            border-color: var(--theme-input-border) !important;
            box-shadow: none !important;
        }

        .inv-input::placeholder,
        .inv-select::placeholder,
        .row-input::placeholder,
        input.form-control::placeholder,
        textarea.form-control::placeholder,
        .currency-form-control::placeholder,
        .currency-edit-input::placeholder,
        .entity-form-input::placeholder,
        .ui-input::placeholder {
            color: var(--theme-input-placeholder) !important;
        }

        .inv-input:focus,
        .inv-select:focus,
        .row-input:focus,
        input.form-control:focus,
        select.form-select:focus,
        textarea.form-control:focus,
        .currency-form-control:focus,
        .currency-edit-input:focus,
        .entity-form-input:focus,
        .ui-input:focus {
            border-color: var(--theme-accent) !important;
            box-shadow: 0 0 0 4px var(--theme-accent-soft) !important;
        }

        .action-btn,
        .reports-back,
        .btn-dark-glass,
        .btn-outline-glass,
        .btn-primary-glass,
        .btn-blue-glass,
        .btn-cyan-glass,
        .btn-amber-glass,
        .btn-emerald-glass,
        .btn-slate-glass,
        .currency-action-btn,
        .currency-edit-btn,
        .entity-form-submit,
        .entity-form-back,
        .ui-btn {
            border-radius: 14px !important;
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease, transform 0.2s ease !important;
        }

        .btn-primary-glass,
        .btn-blue-glass,
        .btn-cyan-glass,
        .btn-amber-glass,
        .btn-emerald-glass,
        .btn-slate-glass,
        .action-btn.btn-primary-glass,
        .currency-action-btn-primary,
        .currency-edit-btn,
        .entity-form-submit,
        .ui-btn-primary {
            background: var(--theme-button-primary) !important;
            color: var(--theme-button-primary-text) !important;
            border-color: transparent !important;
            box-shadow: 0 14px 28px color-mix(in srgb, var(--theme-button-primary) 26%, transparent) !important;
        }

        .btn-primary-glass:hover,
        .btn-blue-glass:hover,
        .btn-cyan-glass:hover,
        .btn-amber-glass:hover,
        .btn-emerald-glass:hover,
        .btn-slate-glass:hover,
        .action-btn.btn-primary-glass:hover,
        .currency-action-btn-primary:hover,
        .currency-edit-btn:hover,
        .entity-form-submit:hover,
        .ui-btn-primary:hover {
            background: var(--theme-button-primary-hover) !important;
            color: var(--theme-button-primary-text) !important;
        }

        .reports-back,
        .btn-dark-glass,
        .btn-outline-glass,
        .currency-action-btn-soft,
        .currency-action-btn-outline,
        .entity-form-back,
        .ui-btn-muted,
        .ui-btn-outline {
            background: var(--theme-button-secondary-bg) !important;
            color: var(--theme-button-secondary-text) !important;
            border-color: var(--theme-button-secondary-border) !important;
            box-shadow: none !important;
        }

        .reports-back:hover,
        .btn-dark-glass:hover,
        .btn-outline-glass:hover,
        .currency-action-btn-soft:hover,
        .currency-action-btn-outline:hover,
        .entity-form-back:hover,
        .ui-btn-muted:hover,
        .ui-btn-outline:hover {
            background: color-mix(in srgb, var(--theme-button-secondary-bg) 78%, var(--theme-accent-soft)) !important;
            color: var(--theme-text-strong) !important;
        }

        .alert,
        .custom-alert,
        .custom-alert-blue,
        .custom-alert-emerald,
        .duplicate-alert,
        .currency-alert {
            background: var(--theme-info-bg) !important;
            border: 1px solid var(--theme-info-border) !important;
            color: var(--theme-info-text) !important;
            border-radius: 16px !important;
        }

        .text-success,
        .text-green {
            color: var(--theme-success) !important;
        }

        .text-warning,
        .text-amber,
        .text-gold {
            color: var(--theme-warning) !important;
        }

        .text-danger,
        .text-red {
            color: var(--theme-danger) !important;
        }

        .text-info,
        .text-blue,
        .text-cyan {
            color: var(--theme-accent) !important;
        }

        .badge-pill,
        .badge-type,
        .badge-type-emerald,
        .currency-badge,
        .currency-chip {
            background: var(--theme-accent-soft) !important;
            border: 1px solid color-mix(in srgb, var(--theme-accent) 20%, transparent) !important;
            color: var(--theme-accent) !important;
        }

        html[data-theme="dark"] .reports-shell {
            background: linear-gradient(150deg, #020617 0%, #081018 55%, #0f172a 100%) !important;
            color: var(--theme-text-strong) !important;
        }

        html[data-theme="dark"] .reports-spot-one,
        html[data-theme="dark"] .reports-spot-two,
        html[data-theme="dark"] .ambient-glow {
            background: rgba(96, 165, 250, 0.18) !important;
            filter: blur(110px) !important;
            opacity: 0.16 !important;
        }

        html[data-theme="dark"] .background-pattern {
            background-image:
                radial-gradient(circle at 20% 20%, rgba(96, 165, 250, 0.06) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.04) 0%, transparent 50%) !important;
            background-color: #020617 !important;
        }

        html[data-theme="dark"] .reports-kicker,
        html[data-theme="dark"] .detail-kicker,
        html[data-theme="dark"] .header-label,
        html[data-theme="dark"] .section-label span,
        html[data-theme="dark"] .qty-alert,
        html[data-theme="dark"] .order-qty,
        html[data-theme="dark"] .row-total,
        html[data-theme="dark"] .invoice-amount {
            color: #bfdbfe !important;
        }

        html[data-theme="dark"] .report-section-card,
        html[data-theme="dark"] .summary-card,
        html[data-theme="dark"] .stat-card,
        html[data-theme="dark"] .inv-card,
        html[data-theme="dark"] .section-block,
        html[data-theme="dark"] .overview-chip,
        html[data-theme="dark"] .inv-modal {
            background: rgba(15, 23, 42, 0.84) !important;
            border-color: rgba(96, 165, 250, 0.14) !important;
            box-shadow: 0 24px 50px rgba(2, 8, 23, 0.32) !important;
        }

        html[data-theme="dark"] .inv-card-header {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.96), rgba(2, 6, 23, 0.94)) !important;
            border-bottom-color: rgba(96, 165, 250, 0.14) !important;
        }

        html[data-theme="dark"] .inv-card-header::after,
        html[data-theme="dark"] .header-ornament,
        html[data-theme="dark"] .header-ornament::before {
            border-color: rgba(96, 165, 250, 0.28) !important;
            background: linear-gradient(90deg, transparent, #60a5fa, transparent) !important;
        }

        html[data-theme="dark"] .stat-blue .stat-value,
        html[data-theme="dark"] .stat-amber .stat-value,
        html[data-theme="dark"] .stat-cyan .stat-value,
        html[data-theme="dark"] .stat-green .stat-value,
        html[data-theme="dark"] .stat-red .stat-value,
        html[data-theme="dark"] .text-green,
        html[data-theme="dark"] .text-amber,
        html[data-theme="dark"] .text-blue,
        html[data-theme="dark"] .text-red,
        html[data-theme="dark"] .text-cyan,
        html[data-theme="dark"] .text-info,
        html[data-theme="dark"] .text-success,
        html[data-theme="dark"] .text-danger,
        html[data-theme="dark"] .badge-sale,
        html[data-theme="dark"] .lowest-price,
        html[data-theme="dark"] .highest-price {
            color: #dbeafe !important;
        }

        html[data-theme="dark"] .badge-sale,
        html[data-theme="dark"] .lowest-price,
        html[data-theme="dark"] .highest-price,
        html[data-theme="dark"] .total-field,
        html[data-theme="dark"] .remaining-field,
        html[data-theme="dark"] .field-static {
            background: rgba(96, 165, 250, 0.12) !important;
            border-color: rgba(96, 165, 250, 0.22) !important;
            box-shadow: none !important;
        }

        html[data-theme="dark"] .lowest-price,
        html[data-theme="dark"] .highest-price,
        html[data-theme="dark"] .total-field,
        html[data-theme="dark"] .remaining-field {
            color: var(--theme-contrast-strong) !important;
            font-weight: 700 !important;
        }

        html[data-theme="dark"] .badge-sale,
        html[data-theme="dark"] .field-static,
        html[data-theme="dark"] .notification-count,
        html[data-theme="dark"] .badge-pill,
        html[data-theme="dark"] .badge-type,
        html[data-theme="dark"] .badge-type-emerald,
        html[data-theme="dark"] .currency-badge,
        html[data-theme="dark"] .currency-chip {
            color: var(--theme-contrast-strong) !important;
            font-weight: 700 !important;
        }

        html[data-theme="dark"] .back-btn,
        html[data-theme="dark"] .reports-back,
        html[data-theme="dark"] .notification-toolbar-btn,
        html[data-theme="dark"] .notification-close,
        html[data-theme="dark"] .invoice-bubble-close,
        html[data-theme="dark"] .action-link-muted,
        html[data-theme="dark"] .btn-dark-glass {
            color: #f8fafc !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
            background: rgba(255, 255, 255, 0.06) !important;
        }

        html[data-theme="dark"] .back-btn:hover,
        html[data-theme="dark"] .reports-back:hover,
        html[data-theme="dark"] .notification-toolbar-btn:hover,
        html[data-theme="dark"] .notification-close:hover,
        html[data-theme="dark"] .invoice-bubble-close:hover {
            color: #dbeafe !important;
            border-color: rgba(96, 165, 250, 0.24) !important;
            background: rgba(96, 165, 250, 0.12) !important;
        }

        html[data-theme="dark"] .btn-primary-glass,
        html[data-theme="dark"] .action-link-primary,
        html[data-theme="dark"] .add-btn,
        html[data-theme="dark"] .save-btn,
        html[data-theme="dark"] .product-select-action {
            background: linear-gradient(135deg, #3b82f6, #60a5fa) !important;
            border-color: transparent !important;
            color: #ffffff !important;
            box-shadow: 0 14px 28px rgba(59, 130, 246, 0.24) !important;
        }

        html[data-theme="dark"] .inv-input:focus,
        html[data-theme="dark"] .inv-select:focus,
        html[data-theme="dark"] .row-input:focus,
        html[data-theme="dark"] .icon-btn:hover {
            border-color: #60a5fa !important;
            color: #dbeafe !important;
            box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.14) !important;
        }

        html[data-theme="dark"] .inv-table th,
        html[data-theme="dark"] .inv-table td,
        html[data-theme="dark"] .report-table th,
        html[data-theme="dark"] .report-table td,
        html[data-theme="dark"] .custom-table th,
        html[data-theme="dark"] .custom-table td {
            border-color: rgba(148, 163, 184, 0.12) !important;
        }

        html[data-theme="dark"] .inv-table tbody tr:hover td,
        html[data-theme="dark"] .report-table tbody tr:hover td,
        html[data-theme="dark"] .report-table tbody tr:hover,
        html[data-theme="dark"] .custom-table tbody tr:hover {
            background: rgba(96, 165, 250, 0.08) !important;
        }

        html[data-theme="dark"] .invoice-inline-warning,
        html[data-theme="dark"] .invoice-bubble-warning,
        html[data-theme="dark"] .invoice-status-banner,
        html[data-theme="dark"] .invoice-draft-prompt,
        html[data-theme="dark"] .notification-item,
        html[data-theme="dark"] .notification-tag-stock,
        html[data-theme="dark"] .notification-tag-request {
            background: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(96, 165, 250, 0.18) !important;
            color: #dbeafe !important;
        }

        html[data-theme="dark"] .print-select-all,
        html[data-theme="dark"] input[type="checkbox"],
        html[data-theme="dark"] input[type="radio"] {
            accent-color: #60a5fa !important;
        }

        /* Burgundy application system — shared by every authenticated screen. */
        html,
        html[data-theme="dark"],
        html[data-theme="light"],
        html[data-theme="gray"] {
            --burgundy-950: #430716;
            --burgundy-900: #5a0b20;
            --burgundy-800: #6f1028;
            --burgundy-700: #8f1838;
            --burgundy-100: #f6e9ed;
            --burgundy-50: #fbf5f7;
            --ui-white: #ffffff;
            --ui-canvas: #f4f5f7;
            --ui-line: #d9dde3;
            --ui-line-strong: #bcc3cc;
            --ui-text: #20242c;
            --ui-muted: #66707d;
            --ui-success: #287a4b;
            --ui-warning: #a36108;
            --ui-danger: #b42335;
            --theme-page-bg: #f4f5f7;
            --theme-page-shell-bg: #f4f5f7;
            --theme-text-strong: #20242c;
            --theme-text-muted: #66707d;
            --theme-text-soft: #7e8792;
            --theme-surface: #ffffff;
            --theme-surface-strong: #ffffff;
            --theme-surface-border: #d9dde3;
            --theme-shadow: 0 6px 20px rgba(32, 36, 44, .08);
            --theme-input-bg: #ffffff;
            --theme-input-border: #bcc3cc;
            --theme-input-placeholder: #8b939e;
            --theme-table-border: #d9dde3;
            --theme-table-hover: #fbf5f7;
            --theme-button-primary: #6f1028;
            --theme-button-primary-hover: #5a0b20;
            --theme-button-primary-text: #ffffff;
            --theme-button-secondary-bg: #ffffff;
            --theme-button-secondary-border: #bcc3cc;
            --theme-button-secondary-text: #20242c;
            --theme-accent: #6f1028;
            --theme-accent-soft: #f6e9ed;
            --theme-success: #287a4b;
            --theme-warning: #a36108;
            --theme-danger: #b42335;
            --bg-base: #f4f5f7;
            --bg-card: #ffffff;
            --bg-section: #ffffff;
            --bg-input: #ffffff;
            --bg-input-lock: #eef0f3;
            --border: #d9dde3;
            --border-accent: #cda9b4;
            --amber: #6f1028;
            --amber-dim: #f6e9ed;
            --amber-glow: rgba(111,16,40,.07);
            --emerald: #287a4b;
            --red: #b42335;
            --blue: #6f1028;
            --text-primary: #20242c;
            --text-muted: #66707d;
            --text-label: #4a535f;
            color-scheme: light;
        }

        body {
            background: var(--ui-canvas) !important;
            color: var(--ui-text) !important;
            padding-top: 64px;
        }

        .app-topbar {
            position: fixed;
            inset: 0 0 auto 0;
            height: 64px;
            z-index: 1050;
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 0 22px;
            color: #fff;
            background: #7a2030;
            border-bottom: 1px solid rgba(255,255,255,.18);
            box-shadow: 0 3px 14px rgba(67,7,22,.22);
        }

        .app-brand { display:flex;align-items:center;color:#fff;text-decoration:none;min-width:250px;height:100%; }
        .app-brand:hover { color:#fff; }
        .app-brand-logo { display:block;width:auto;height:54px;object-fit:contain;object-position:left center; }
        .app-brand-mark { display:grid;place-items:center;width:34px;height:34px;font-size:1.35rem; }
        .app-brand strong { display:block;font-family:'Manrope',sans-serif;font-size:.92rem;line-height:1.1;letter-spacing:.06em;color:#fff !important; }
        .app-brand small { display:block;color:rgba(255,255,255,.72) !important;font-size:.65rem;margin-top:3px; }
        .app-topbar-spacer { flex:1; }
        .app-topbar-meta { display:flex;align-items:center;height:100%; }
        .app-topbar-meta > span,.app-topbar-meta > a { height:100%;display:flex;align-items:center;gap:8px;padding:0 16px;border-left:1px solid rgba(255,255,255,.16);color:#fff;text-decoration:none;font-size:.78rem;font-weight:650; }
        .app-menu-toggle { display:none;border:0;background:transparent;color:#fff;font-size:1.65rem;padding:4px; }

        .app-sidebar {
            position: fixed;
            inset: 64px auto 0 0;
            z-index: 1040;
            width: 224px;
            display:flex;
            flex-direction:column;
            background:#fff;
            border-right:1px solid var(--ui-line);
            box-shadow: 3px 0 12px rgba(32,36,44,.05);
            overflow-y:auto;
        }
        .app-nav { padding:14px 0; }
        .app-nav-group { margin:0;padding:0; }
        .app-nav-label { display:block;margin:14px 18px 5px;color:#9299a3;font-size:.6rem;font-weight:600;letter-spacing:.12em;text-transform:uppercase; }
        .app-nav a,.app-logout-form button { width:100%;display:flex;align-items:center;gap:12px;padding:11px 18px;border:0;border-left:4px solid transparent;background:transparent;color:#3f4650;text-decoration:none;font-size:.82rem;font-weight:650;text-align:left;transition:background .16s,color .16s,border-color .16s; }
        .app-nav a i,.app-logout-form button i { width:20px;text-align:center;font-size:1rem;color:#707985; }
        .app-nav a:hover { background:var(--burgundy-50);color:var(--burgundy-800); }
        .app-nav a.is-active { background:var(--burgundy-100);border-left-color:var(--burgundy-800);color:var(--burgundy-800);font-weight:800; }
        .app-nav a.is-active i { color:var(--burgundy-800); }
        .app-nav-subnav { margin: -3px 0 7px 20px; padding: 3px 0 3px 12px; border-left: 1px solid #d9dde3; }
        .app-nav-subnav a { gap: 9px; padding: 8px 12px; border-left: 3px solid transparent; font-size: .76rem; font-weight: 600; }
        .app-nav-subnav a i { width: 17px; font-size: .85rem; }
        .app-nav-subnav a.is-active { background: #fbf5f7; border-left-color: var(--burgundy-700); color: var(--burgundy-800); }
        .app-nav-subnav a.is-active i { color: var(--burgundy-800); }
        .app-logout-form { margin-top:auto;border-top:1px solid var(--ui-line);padding:10px 0; }
        .app-logout-form button:hover { background:#fff1f2;color:var(--ui-danger); }

        .app-main { min-height:calc(100vh - 64px);margin-left:224px;background:var(--ui-canvas); }
        .app-main > *:not(.modal) { position:relative; }
        .app-sidebar-overlay { display:none;position:fixed;inset:64px 0 0;z-index:1040;background:rgba(32,36,44,.45); }

        .app-main > .modal {
            position:fixed !important;
            inset:0 !important;
            width:100% !important;
            height:100% !important;
            z-index:1080 !important;
            overflow-x:hidden !important;
            overflow-y:auto !important;
        }
        .modal-backdrop { z-index:1070 !important; }

        .reports-shell,.detail-shell,.page-shell,.currency-page,.background-pattern {
            background:var(--ui-canvas) !important;
            color:var(--ui-text) !important;
        }
        .reports-spot,.detail-orb,.ambient-glow,.background-image,.currency-page .overlay { display:none !important; }
        .app-main .container { max-width:1480px !important;padding-top:28px !important;padding-bottom:40px !important; }

        .reports-title,.detail-title,.page-title,.header-title,.feature-title,.section-title,.panel-title,.currency-title,.currency-edit-title {
            font-family:'Manrope',sans-serif !important;
            color:var(--ui-text) !important;
            letter-spacing:-.025em !important;
        }
        .reports-kicker,.detail-kicker,.page-kicker,.header-label,.feature-kicker,.field-label,.section-label,.overview-chip-label {
            color:var(--burgundy-800) !important;
            letter-spacing:.08em !important;
        }
        .reports-copy,.detail-copy,.page-copy,.feature-copy,.text-muted,.text-secondary,.small,small { color:var(--ui-muted) !important; }
        .text-white,.text-light { color:var(--ui-text) !important; }

        .report-section-card,.report-card,.detail-card,.feature-panel,.stat-card,.panel-card,.table-shell,.inv-card,.inv-card-header,.section-block,.overview-chip,.summary-card,.data-card,.invoice-card,.invoice-card-panel,.invoice-side-card,.currency-stat-card,.currency-panel-card,.currency-rate-card,.currency-empty-state,.currency-edit-card,.currency-edit-summary,.daily-panel,.card,.accordion-item,.accordion-button,.accordion-body {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line) !important;
            border-radius:2px !important;
            box-shadow:0 4px 16px rgba(32,36,44,.06) !important;
        }
        html[data-theme="burgundy"] .glass-accordion .accordion-button,
        html[data-theme="burgundy"] .inventory-panel .panel-title { color:var(--ui-text) !important; }
        html[data-theme="burgundy"] .glass-accordion .accordion-button::after { filter:none !important; }
        .report-card { min-height:190px !important;border-left:4px solid var(--burgundy-800) !important;backdrop-filter:none !important;transition:border-color .16s,box-shadow .16s !important; }
        .report-card:hover { transform:none !important;border-color:var(--burgundy-800) !important;box-shadow:0 7px 20px rgba(67,7,22,.09) !important; }
        .report-title { color:var(--ui-text) !important;font-family:'Manrope',sans-serif !important;letter-spacing:-.025em !important; }
        .report-copy { color:var(--ui-muted) !important; }
        .report-kicker { color:var(--burgundy-800) !important; }

        .inv-input,.inv-select,.row-input,.filter-input,.form-control,.form-select,.currency-form-control,.currency-edit-input,input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]),select,textarea {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line-strong) !important;
            border-radius:2px !important;
            box-shadow:none !important;
        }
        select,
        select option,
        select optgroup,
        .inv-select option,
        .form-select option,
        .daily-select option,
        .currency-form-control option,
        .currency-edit-input option {
            background:#fff !important;
            color:#000 !important;
            -webkit-text-fill-color:#000 !important;
        }
        .glass-dropdown,
        .dropdown-menu,
        .list-group,
        .autocomplete-results,
        .search-results {
            background:#fff !important;
            color:var(--ui-text) !important;
            border:1px solid var(--ui-line-strong) !important;
            border-radius:2px !important;
            box-shadow:0 10px 26px rgba(32,36,44,.14) !important;
        }
        .glass-dropdown li,
        .dropdown-menu .dropdown-item,
        .list-group .list-group-item,
        [role="listbox"] [role="option"] {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line) !important;
        }
        .glass-dropdown li *,
        .dropdown-menu .dropdown-item *,
        .list-group .list-group-item *,
        [role="listbox"] [role="option"] * {
            color:var(--ui-text) !important;
            -webkit-text-fill-color:var(--ui-text) !important;
        }
        .glass-dropdown li:hover,
        .glass-dropdown li.active,
        .dropdown-menu .dropdown-item:hover,
        .dropdown-menu .dropdown-item:focus,
        .dropdown-menu .dropdown-item.active,
        .list-group .list-group-item:hover,
        [role="listbox"] [role="option"]:hover,
        [role="listbox"] [role="option"][aria-selected="true"] {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
        }
        .glass-dropdown .badge-pill {
            background:var(--burgundy-100) !important;
            border-color:#cda9b4 !important;
            color:var(--burgundy-800) !important;
            -webkit-text-fill-color:var(--burgundy-800) !important;
        }
        .product-select-title,
        .product-select-price-line,
        .product-select-description,
        .product-select-prices {
            color:var(--ui-text) !important;
            -webkit-text-fill-color:var(--ui-text) !important;
        }
        .product-select-meta,
        .product-select-price-label {
            color:var(--ui-muted) !important;
            -webkit-text-fill-color:var(--ui-muted) !important;
        }
        #productSelectTable tbody tr,
        #productSelectTable tbody td,
        #antoineInvoiceResults tbody tr,
        #antoineInvoiceResults tbody td {
            background:#fff !important;
            color:var(--ui-text) !important;
        }
        input:focus,select:focus,textarea:focus,.inv-input:focus,.inv-select:focus,.row-input:focus {
            border-color:var(--burgundy-800) !important;
            box-shadow:0 0 0 3px rgba(111,16,40,.12) !important;
            outline:none !important;
        }
        [readonly],[disabled],.price-locked,.field-static { background:#eef0f3 !important;color:#66707d !important; }

        .action-btn,.action-link,.feature-link,.reports-back,.back-btn,.add-btn,.save-btn,.icon-btn,.btn-primary-glass,.btn-emerald-glass,.btn-dark-glass,.currency-action-btn-primary,.currency-edit-btn,.custom-popup-btn-primary {
            border-radius:2px !important;
            box-shadow:none !important;
            text-transform:none !important;
        }
        .action-link-primary,.btn-primary-glass,.btn-emerald-glass,.add-btn,.save-btn,.feature-link,.currency-action-btn-primary,.currency-edit-btn,.custom-popup-btn-primary {
            background:var(--burgundy-800) !important;
            border:1px solid var(--burgundy-800) !important;
            color:#fff !important;
        }
        .action-link-primary:hover,.btn-primary-glass:hover,.btn-emerald-glass:hover,.add-btn:hover,.save-btn:hover,.feature-link:hover { background:var(--burgundy-900) !important;color:#fff !important;transform:none !important; }
        .reports-back,.back-btn,.action-link-muted,.btn-outline-glass,.btn-dark-glass,.icon-btn { background:#fff !important;border:1px solid var(--ui-line-strong) !important;color:var(--ui-text) !important; }

        .table,.report-table,.inv-table,.custom-table { color:var(--ui-text) !important;border-color:var(--ui-line) !important; }
        .table thead th,.report-table thead th,.inv-table thead th,.custom-table thead th { background:#f0f1f3 !important;color:#343a43 !important;border-color:var(--ui-line-strong) !important;font-size:.7rem !important;letter-spacing:.04em !important; }
        .table td,.report-table td,.inv-table td,.custom-table td,.table th,.report-table th,.inv-table th,.custom-table th { border-color:var(--ui-line) !important;color:var(--ui-text) !important; }
        .table tbody tr:hover td,.report-table tbody tr:hover td,.inv-table tbody tr:hover td,.custom-table tbody tr:hover td { background:var(--burgundy-50) !important; }
        .panel-badge,.badge-pill,.summary-chip,.stat-pill,.item-pill { border-radius:2px !important; }
        .invoice-amount,.stat-value,.data-value,.text-gold { color:var(--burgundy-800) !important; }
        .text-success { color:var(--ui-success) !important; }.text-danger { color:var(--ui-danger) !important; }.text-warning { color:var(--ui-warning) !important; }

        /* Invoice index: remove the remaining dark-theme contrast rules. */
        html[data-theme="burgundy"] .detail-shell .glass-panel {
            background:#fff !important;
            color:var(--ui-text) !important;
            border:1px solid var(--ui-line) !important;
            border-radius:2px !important;
            box-shadow:0 4px 16px rgba(32,36,44,.06) !important;
            backdrop-filter:none !important;
        }
        html[data-theme="burgundy"] .invoice-list { background:#f7f8f9 !important; }
        html[data-theme="burgundy"] .invoice-count-badge {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
            border-color:#cda9b4 !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .invoice-card,
        html[data-theme="burgundy"] .invoice-card-muted {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line) !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .invoice-card-toggle {
            background:#fff !important;
            color:var(--ui-text) !important;
        }
        html[data-theme="burgundy"] .invoice-card-toggle:hover,
        html[data-theme="burgundy"] .invoice-card-toggle[aria-expanded="true"] {
            background:var(--burgundy-50) !important;
        }
        html[data-theme="burgundy"] .invoice-number-badge {
            background:#f0f1f3 !important;
            color:#252a32 !important;
            border-color:var(--ui-line-strong) !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .invoice-entity {
            color:#3f4650 !important;
            -webkit-text-fill-color:#3f4650 !important;
        }
        html[data-theme="burgundy"] .invoice-toggle-indicator {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
            border-color:#cda9b4 !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .invoice-card-toggle[aria-expanded="true"] .invoice-toggle-indicator {
            background:#edf8f1 !important;
            color:#1f6a3e !important;
            border-color:#a9d7ba !important;
        }
        html[data-theme="burgundy"] .invoice-card-panel {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line) !important;
        }
        html[data-theme="burgundy"] .invoice-meta-label,
        html[data-theme="burgundy"] .metric-label {
            color:#596370 !important;
            -webkit-text-fill-color:#596370 !important;
        }
        html[data-theme="burgundy"] .older-invoices-toggle {
            background:#fff !important;
            color:#3f4650 !important;
            border-color:var(--ui-line-strong) !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .older-invoices-toggle:hover {
            background:var(--burgundy-50) !important;
            color:var(--burgundy-800) !important;
        }
        html[data-theme="burgundy"] .barcode-input-hint {
            color:#596370 !important;
            -webkit-text-fill-color:#596370 !important;
        }
        html[data-theme="burgundy"] .badge-sale {
            background:#edf8f1 !important;
            color:#1f6a3e !important;
            border-color:#a9d7ba !important;
        }
        html[data-theme="burgundy"] .badge-purchase {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
            border-color:#cda9b4 !important;
        }
        html[data-theme="burgundy"] .item-pill {
            background:#f0f1f3 !important;
            color:#3f4650 !important;
            border-color:var(--ui-line-strong) !important;
            -webkit-text-fill-color:#3f4650 !important;
        }
        html[data-theme="burgundy"] .item-pill-match {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
            border-color:var(--burgundy-700) !important;
            -webkit-text-fill-color:var(--burgundy-800) !important;
            font-weight:700 !important;
        }
        html[data-theme="burgundy"] .bulk-check-label { color:#3f4650 !important; }
        html[data-theme="burgundy"] .action-link-warm {
            background:#fff8e8 !important;
            color:#7c4b08 !important;
            border-color:#e7c987 !important;
        }
        html[data-theme="burgundy"] .action-link-danger {
            background:#fff0f1 !important;
            color:#8f1e2e !important;
            border-color:#e3aeb5 !important;
        }
        html[data-theme="burgundy"] .action-link-danger:disabled {
            background:#e6e8eb !important;
            color:#6b7280 !important;
            border-color:#d1d5db !important;
            opacity:1 !important;
        }
        html[data-theme="burgundy"] .invoice-side-card input,
        html[data-theme="burgundy"] .invoice-side-card input.inv-input,
        html[data-theme="burgundy"] .invoice-side-card input.inv-input[readonly],
        html[data-theme="burgundy"] .invoice-side-card input.inv-input:read-only,
        html[data-theme="burgundy"] .invoice-side-card input.inv-input:not(:focus),
        html[data-theme="burgundy"] .invoice-side-card .total-field,
        html[data-theme="burgundy"] .invoice-side-card .remaining-field {
            background:#fff !important;
            color:#000 !important;
            -webkit-text-fill-color:#000 !important;
            caret-color:#000 !important;
            opacity:1 !important;
        }
        html[data-theme="burgundy"] .invoice-side-card input::placeholder {
            color:#596370 !important;
            -webkit-text-fill-color:#596370 !important;
            opacity:1 !important;
        }
        html[data-theme="burgundy"] .invoice-side-card input:-webkit-autofill,
        html[data-theme="burgundy"] .invoice-side-card input:-webkit-autofill:hover,
        html[data-theme="burgundy"] .invoice-side-card input:-webkit-autofill:focus,
        html[data-theme="burgundy"] .invoice-side-card input:-webkit-autofill:active {
            -webkit-text-fill-color:#000 !important;
            box-shadow:0 0 0 1000px #fff inset !important;
        }
        html[data-theme="burgundy"] .invoice-side-column input,
        html[data-theme="burgundy"] .invoice-side-column input.inv-input,
        html[data-theme="burgundy"] .invoice-side-column input.inv-input[readonly],
        html[data-theme="burgundy"] .invoice-side-column input.inv-input:read-only,
        html[data-theme="burgundy"] .invoice-side-column input.inv-input:not(:focus),
        html[data-theme="burgundy"] .invoice-side-column .total-field,
        html[data-theme="burgundy"] .invoice-side-column .remaining-field {
            background:#fff !important;
            color:#000 !important;
            -webkit-text-fill-color:#000 !important;
            caret-color:#000 !important;
            opacity:1 !important;
        }
        html[data-theme="burgundy"] .invoice-side-column input::placeholder {
            color:#596370 !important;
            -webkit-text-fill-color:#596370 !important;
            opacity:1 !important;
        }
        html[data-theme="burgundy"] .invoice-side-column input:-webkit-autofill,
        html[data-theme="burgundy"] .invoice-side-column input:-webkit-autofill:hover,
        html[data-theme="burgundy"] .invoice-side-column input:-webkit-autofill:focus,
        html[data-theme="burgundy"] .invoice-side-column input:-webkit-autofill:active {
            -webkit-text-fill-color:#000 !important;
            box-shadow:0 0 0 1000px #fff inset !important;
        }

        /* Customer and supplier directories: replace the legacy dark-table palette. */
        html[data-theme="burgundy"] .directory-table {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line) !important;
        }
        html[data-theme="burgundy"] .directory-table th {
            background:#f0f1f3 !important;
            color:#343a43 !important;
            border-color:var(--ui-line-strong) !important;
        }
        html[data-theme="burgundy"] .directory-table td {
            background:#fff !important;
            color:var(--ui-text) !important;
            border-color:var(--ui-line) !important;
        }
        html[data-theme="burgundy"] .directory-table tbody tr:hover td {
            background:var(--burgundy-50) !important;
        }
        html[data-theme="burgundy"] .customer-name,
        html[data-theme="burgundy"] .supplier-name {
            color:var(--ui-text) !important;
            -webkit-text-fill-color:var(--ui-text) !important;
        }
        html[data-theme="burgundy"] .cell-subtle,
        html[data-theme="burgundy"] .meta-cell {
            color:var(--ui-muted) !important;
            -webkit-text-fill-color:var(--ui-muted) !important;
        }
        html[data-theme="burgundy"] .customer-avatar,
        html[data-theme="burgundy"] .supplier-avatar {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
            border:1px solid #cda9b4 !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .stat-pill {
            background:#fff !important;
            color:var(--ui-text) !important;
            border:1px solid var(--ui-line) !important;
            box-shadow:0 2px 8px rgba(32,36,44,.05) !important;
        }
        html[data-theme="burgundy"] .pill-label { color:var(--ui-muted) !important; }
        html[data-theme="burgundy"] .pill-value { color:var(--ui-text) !important; }
        html[data-theme="burgundy"] .credit-badge { border-radius:2px !important; }
        html[data-theme="burgundy"] .credit-badge-warning {
            background:#fff8e8 !important;
            color:#7c4b08 !important;
            border-color:#e7c987 !important;
        }
        html[data-theme="burgundy"] .credit-badge-success {
            background:#edf8f1 !important;
            color:#1f6a3e !important;
            border-color:#a9d7ba !important;
        }
        html[data-theme="burgundy"] .table-btn {
            background:#fff !important;
            color:var(--ui-text) !important;
            border:1px solid var(--ui-line-strong) !important;
            border-radius:2px !important;
        }
        html[data-theme="burgundy"] .table-btn-dark {
            background:var(--burgundy-100) !important;
            color:var(--burgundy-800) !important;
            border-color:#cda9b4 !important;
        }
        html[data-theme="burgundy"] .table-btn-warm {
            background:#fff8e8 !important;
            color:#7c4b08 !important;
            border-color:#e7c987 !important;
        }
        html[data-theme="burgundy"] .table-btn-danger {
            background:#fff0f1 !important;
            color:#8f1e2e !important;
            border-color:#e3aeb5 !important;
        }
        html[data-theme="burgundy"] .empty-state-cell { color:var(--ui-muted) !important; }

        .modal-content,.inv-modal,.custom-popup-card { background:#fff !important;color:var(--ui-text) !important;border:1px solid var(--ui-line) !important;border-radius:2px !important;box-shadow:0 18px 45px rgba(32,36,44,.22) !important; }
        .modal-header,.modal-footer,.inv-modal-header { background:#fff !important;color:var(--ui-text) !important;border-color:var(--ui-line) !important; }
        .custom-popup-title,.modal-title,.inv-modal-header .modal-title,.custom-popup-message { color:var(--ui-text) !important;-webkit-text-fill-color:var(--ui-text) !important; }
        .inv-modal-close,.btn-close { background-color:#fff !important;color:var(--ui-text) !important;border:1px solid var(--ui-line-strong) !important;border-radius:2px !important;opacity:1 !important; }
        .inv-modal-close:hover,.btn-close:hover { background:var(--burgundy-100) !important;color:var(--burgundy-800) !important; }
        .invoice-bubble,.invoice-status-banner,.invoice-draft-prompt { background:#fff !important;color:var(--ui-text) !important;border:1px solid var(--ui-line) !important;border-radius:2px !important;box-shadow:0 14px 32px rgba(32,36,44,.18) !important;backdrop-filter:none !important; }
        .invoice-draft-prompt.is-success,.invoice-status-banner.is-success { background:#edf8f1 !important;color:#1f6a3e !important;border-color:#a9d7ba !important; }
        .invoice-inline-warning,.invoice-bubble-warning { background:#fff8e8 !important;color:#7c4b08 !important;border-color:#e7c987 !important; }
        .invoice-bubble-close { background:#fff !important;color:var(--ui-text) !important;border-color:var(--ui-line-strong) !important; }
        .alert-info { background:#edf4fb !important;color:#254c72 !important;border-color:#b8cee3 !important; }
        .alert-success { background:#edf8f1 !important;color:#1f6a3e !important;border-color:#a9d7ba !important; }
        .alert-warning { background:#fff8e8 !important;color:#7c4b08 !important;border-color:#e7c987 !important; }
        .alert-danger { background:#fff0f1 !important;color:#8f1e2e !important;border-color:#e3aeb5 !important; }
        .global-loader { background:rgba(67,7,22,.98); }.global-loader-title { font-size:2.2rem;font-weight:800;letter-spacing:.04em; }

        /* Shared responsive guardrails for every authenticated screen. */
        html, body { max-width:100%;overflow-x:hidden; }
        .app-main { min-width:0;overflow-x:hidden; }
        .app-main img,.app-main svg,.app-main video,.app-main canvas { max-width:100%;height:auto; }
        .app-main .row > * { min-width:0; }
        .app-main .table-responsive,
        .app-main .table-shell,
        .app-main .report-table-wrap,
        .app-main .daily-table-wrap,
        .app-main .landscape-table-shell {
            max-width:100%;
            overflow-x:auto;
            overscroll-behavior-inline:contain;
            -webkit-overflow-scrolling:touch;
        }
        .app-main table { max-width:100%; }
        .app-main input:not([type="checkbox"]):not([type="radio"]),
        .app-main select,
        .app-main textarea { max-width:100%; }
        .modal-dialog { width:auto;max-width:min(var(--bs-modal-width, 500px), calc(100vw - 24px)); }

        @media (max-width: 991.98px) {
            body { padding-top:56px; }
            .app-topbar { display:grid;height:56px;padding:0 12px;gap:8px;grid-template-columns:40px minmax(0, 1fr) auto; }
            .app-menu-toggle { display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;flex:0 0 40px; }
            .app-brand { min-width:0;max-width:100%;overflow:hidden; }.app-brand-logo { height:46px;max-width:100%; }
            .app-topbar-spacer { display:none; }
            .app-topbar-meta { min-width:40px;justify-content:flex-end; }
            .app-topbar-meta > span:not(.app-user),.app-topbar-meta > a { display:none; }
            .app-user { border-left:0 !important;padding:0 4px !important; }.app-user i { font-size:1.2rem; }.app-user { font-size:0 !important; }
            .app-sidebar { inset:56px auto 0 0;z-index:1045;transform:translateX(-100%);transition:transform .2s ease;width:min(285px,84vw);box-shadow:10px 0 28px rgba(32,36,44,.2); }
            .app-sidebar.is-open { transform:translateX(0); }
            .app-sidebar-overlay { inset:56px 0 0; }.app-sidebar-overlay.is-open { display:block; }
            .app-main { margin-left:0;min-height:calc(100vh - 56px); }
            .app-main .container { padding-top:20px !important;padding-inline:14px !important; }
            .reports-header,.detail-header { gap:16px !important; }
            .app-main .container,
            .app-main .container-fluid { width:100%;max-width:100% !important; }
            .app-main [style*="min-width"] { max-width:100%; }
            .reports-header,.detail-header,.page-header,.section-head {
                flex-wrap:wrap;
                align-items:flex-start !important;
            }
        }

        @media (max-width: 767.98px) {
            .app-topbar { padding-inline:max(10px, env(safe-area-inset-left)) max(10px, env(safe-area-inset-right)); }
            .app-brand-logo { height:42px;max-width:min(100%, 180px); }
            .app-main .container,
            .app-main .container-fluid { padding:16px 12px 28px !important; }
            .app-main .py-5 { padding-top:20px !important;padding-bottom:28px !important; }
            .reports-title,.detail-title,.page-title,.header-title,.currency-title,.currency-edit-title,
            .ui-title,.entity-form-title { font-size:clamp(1.65rem, 8vw, 2.15rem) !important;overflow-wrap:anywhere; }
            .reports-header,.detail-header,.page-header,.section-head,.currency-header,
            .entity-form-meta { flex-direction:column;align-items:stretch !important; }
            .reports-header > *, .detail-header > *, .page-header > *, .section-head > * { min-width:0;max-width:100%; }
            .reports-actions,.detail-actions,.page-actions,.header-actions,.currency-toolbar,
            .ui-actions,.custom-popup-actions { width:100%; }
            .reports-actions > *, .detail-actions > *, .page-actions > *, .header-actions > *,
            .currency-toolbar > *, .ui-actions > * { flex:1 1 100%;width:100%;justify-content:center; }
            .ui-panel-pad,.entity-form-card,.custom-popup-card { padding:20px !important; }
            .ui-stat-grid { grid-template-columns:1fr; }
            .modal-dialog { margin:max(8px, env(safe-area-inset-top)) 8px max(8px, env(safe-area-inset-bottom));max-width:none; }
            .modal-content { max-height:calc(var(--app-viewport-height) - 16px); }
            .custom-popup-layer { padding:12px; }
            .custom-popup-actions { display:grid;grid-template-columns:1fr; }
            .custom-popup-btn { width:100%; }
            .app-main .btn,.app-main button,.app-main [role="button"] { min-height:42px; }
        }

        @media (max-width: 420px) {
            .app-topbar { gap:6px; }
            .app-brand-logo { max-width:56vw; }
            .app-main .container,.app-main .container-fluid { padding-inline:10px !important; }
            .ui-panel,.card,.report-section-card,.report-card,.detail-card,.panel-card,
            .currency-panel-card,.currency-edit-card { border-radius:14px !important; }
        }

        @media print {
            body { padding-top:0 !important;background:#fff !important; }
            .app-main { margin-left:0 !important; }.app-topbar,.app-sidebar,.app-sidebar-overlay,.modal,.modal-backdrop { display:none !important; }
        }

        /* Shared report filter system: every report uses the same field, menu, and action geometry. */
        .reports-shell .report-filter-card,
        .reports-shell .report-section-card.no-print {
            position:relative;
            z-index:40;
            overflow:visible;
            padding:24px !important;
            background:var(--ui-white, #fff) !important;
            border:1px solid var(--ui-line, #d9dde3) !important;
            border-radius:2px !important;
            box-shadow:0 4px 16px rgba(32,36,44,.06) !important;
        }

        .reports-shell .report-filter-card .field-label,
        .reports-shell .report-section-card.no-print .field-label,
        .reports-shell .no-print .field-label {
            display:block;
            margin:0 0 8px;
            color:var(--ui-muted, #66707d) !important;
            font-size:.68rem;
            font-weight:700;
            letter-spacing:.08em;
            line-height:1.2;
            text-transform:uppercase;
        }

        .reports-shell .report-filter-card .inv-input,
        .reports-shell .report-section-card.no-print .inv-input,
        .reports-shell .no-print .inv-input,
        .reports-shell .report-filter-card select,
        .reports-shell .report-section-card.no-print select,
        .reports-shell .no-print select {
            width:100%;
            min-height:42px;
            box-sizing:border-box;
            padding:10px 12px;
            background:var(--theme-input-bg, #fff) !important;
            color:var(--theme-text-strong, #20242c) !important;
            border:1px solid var(--theme-input-border, #bcc3cc) !important;
            border-radius:2px !important;
            box-shadow:none !important;
            font:inherit;
            font-size:.86rem;
        }

        .reports-shell .report-filter-card .inv-input:focus,
        .reports-shell .report-section-card.no-print .inv-input:focus,
        .reports-shell .no-print .inv-input:focus,
        .reports-shell .report-filter-card select:focus,
        .reports-shell .report-section-card.no-print select:focus,
        .reports-shell .no-print select:focus {
            border-color:var(--theme-accent, #6f1028) !important;
            box-shadow:0 0 0 3px var(--theme-accent-soft, #f6e9ed) !important;
            outline:none;
        }

        .reports-shell .filter-dropdown-toggle,
        .reports-shell .multi-filter-trigger,
        .reports-shell .sales-multi-trigger,
        .reports-shell .customer-multi-trigger {
            min-height:42px;
            box-sizing:border-box;
            background:var(--theme-input-bg, #fff) !important;
            color:var(--theme-text-strong, #20242c) !important;
            border:1px solid var(--theme-input-border, #bcc3cc) !important;
            border-radius:2px !important;
            box-shadow:none !important;
            font:inherit;
        }

        .reports-shell .filter-dropdown-toggle:focus,
        .reports-shell .multi-filter-trigger:focus,
        .reports-shell .sales-multi-trigger:focus,
        .reports-shell .customer-multi-trigger:focus,
        .reports-shell .multi-filter.is-open .multi-filter-trigger,
        .reports-shell .sales-multi-filter.is-open .sales-multi-trigger,
        .reports-shell .customer-multi-filter.is-open .customer-multi-trigger {
            border-color:var(--theme-accent, #6f1028) !important;
            box-shadow:0 0 0 3px var(--theme-accent-soft, #f6e9ed) !important;
            outline:none;
        }

        .reports-shell .filter-dropdown-panel,
        .reports-shell .multi-filter-menu,
        .reports-shell .sales-multi-menu,
        .reports-shell .customer-multi-menu {
            background:var(--ui-white, #fff) !important;
            color:var(--ui-text, #20242c) !important;
            border:1px solid var(--ui-line-strong, #bcc3cc) !important;
            border-radius:2px !important;
            box-shadow:0 10px 26px rgba(32,36,44,.14) !important;
        }

        .reports-shell .filter-dropdown-panel .check-row,
        .reports-shell .multi-filter-option,
        .reports-shell .sales-multi-option,
        .reports-shell .customer-multi-option,
        .reports-shell .multi-filter-option span,
        .reports-shell .sales-multi-option span,
        .reports-shell .customer-multi-option span {
            color:var(--ui-text, #20242c) !important;
            -webkit-text-fill-color:var(--ui-text, #20242c) !important;
        }

        .reports-shell .filter-dropdown-panel .check-row:hover,
        .reports-shell .multi-filter-option:hover,
        .reports-shell .sales-multi-option:hover,
        .reports-shell .customer-multi-option:hover {
            background:var(--burgundy-50, #fbf5f7) !important;
        }

        .reports-shell .report-actions,
        .reports-shell .reports-header-actions {
            align-items:stretch;
        }

        .reports-shell .report-actions .action-btn,
        .reports-shell .reports-header-actions .action-btn,
        .reports-shell .reports-header-actions .reports-back,
        .reports-shell .reports-header > .reports-back {
            min-height:42px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            box-sizing:border-box;
            border-radius:2px !important;
            font-size:.82rem;
            font-weight:700;
            line-height:1.2;
            white-space:nowrap;
        }

        @media (max-width: 767.98px) {
            .reports-shell .report-filter-card,
            .reports-shell .report-section-card.no-print { padding:18px !important; }
            .reports-shell .report-actions { width:100%; }
            .reports-shell .report-actions > .action-btn { flex:1 1 140px; }
        }
    </style>
    
    <script>
        (function () {
            const menuToggle = document.getElementById('appMenuToggle');
            const appSidebar = document.getElementById('appSidebar');
            const sidebarOverlay = document.getElementById('appSidebarOverlay');
            const setSidebarOpen = function (open) {
                appSidebar?.classList.toggle('is-open', open);
                sidebarOverlay?.classList.toggle('is-open', open);
                menuToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.style.overflow = open ? 'hidden' : '';
            };
            menuToggle?.addEventListener('click', function () {
                setSidebarOpen(!appSidebar?.classList.contains('is-open'));
            });
            sidebarOverlay?.addEventListener('click', function () { setSidebarOpen(false); });
            window.addEventListener('resize', function () {
                if (window.innerWidth >= 992) setSidebarOpen(false);
            });

            // Fixed overlays cannot rise above the navbar while they remain inside
            // page containers that create their own low z-index stacking context.
            document.querySelectorAll('.antoine-modal, .invoice-bubble-stack').forEach(function (overlay) {
                if (overlay.parentElement !== document.body) {
                    document.body.appendChild(overlay);
                }
            });

            const loader = document.getElementById('globalLoader');
            const loaderTitle = document.getElementById('globalLoaderTitle');
            const loaderMessage = document.getElementById('globalLoaderMessage');
            const popupLayer = document.getElementById('customPopupLayer');
            const popupCard = document.getElementById('customPopupCard');
            const popupIcon = document.getElementById('customPopupIcon');
            const popupKicker = document.getElementById('customPopupKicker');
            const popupTitle = document.getElementById('customPopupTitle');
            const popupMessage = document.getElementById('customPopupMessage');
            const popupActions = document.getElementById('customPopupActions');

            let activeResolver = null;
            let lastFocusedElement = null;

            let loaderTimer = null;

            const isiOS = /iPad|iPhone|iPod/.test(navigator.userAgent)
                || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

            function updateViewportHeight() {
                const viewportHeight = window.visualViewport?.height || window.innerHeight;
                document.documentElement.style.setProperty('--app-viewport-height', `${viewportHeight}px`);
            }

            function focusField(element, options = {}) {
                if (!element || typeof element.focus !== 'function') {
                    return;
                }

                const delay = options.delay ?? 120;

                window.setTimeout(() => {
                    element.focus({ preventScroll: true });
                    if (typeof element.select === 'function' && options.select) {
                        element.select();
                    }
                    window.setTimeout(() => {
                        element.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
                    }, isiOS ? 180 : 40);
                }, delay);
            }

            function bindPress(element, handler, options = {}) {
                if (!element || typeof handler !== 'function') {
                    return;
                }

                let lastTouchTime = 0;
                const suppressClickMs = options.suppressClickMs ?? 700;

                const runHandler = (event) => {
                    if (element.disabled) {
                        return;
                    }

                    handler(event);
                };

                element.addEventListener('pointerup', function (event) {
                    if (event.pointerType === 'touch') {
                        lastTouchTime = Date.now();
                    }

                    runHandler(event);
                });

                element.addEventListener('click', function (event) {
                    if (Date.now() - lastTouchTime < suppressClickMs) {
                        event.preventDefault();
                        return;
                    }

                    runHandler(event);
                });
            }

            updateViewportHeight();
            window.addEventListener('resize', updateViewportHeight);
            window.visualViewport?.addEventListener('resize', updateViewportHeight);
            window.visualViewport?.addEventListener('scroll', updateViewportHeight);

            document.addEventListener('focusin', function (event) {
                const target = event.target;
                if (!isiOS || !(target instanceof HTMLElement)) {
                    return;
                }

                if (!target.matches('input, select, textarea, [contenteditable="true"]')) {
                    return;
                }

                window.setTimeout(() => {
                    target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
                }, 220);
            });

            function showLoader(options = {}) {
                if (!loader) {
                    return;
                }

                loaderTitle.textContent = 'LOADING';
                loaderMessage.textContent = options.message || 'Please wait a moment while we open your next screen.';
                loader.classList.remove('is-hidden');
                document.body.classList.add('ui-busy');
            }

            function scheduleLoader(options = {}, delay = 140) {
                clearTimeout(loaderTimer);
                loaderTimer = setTimeout(() => {
                    showLoader(options);
                }, delay);
            }

            function hideLoader() {
                if (!loader) {
                    return;
                }

                clearTimeout(loaderTimer);
                loader.classList.add('is-hidden');
                document.body.classList.remove('ui-busy');
            }

            function restoreUiAfterCanceledNavigation() {
                requestAnimationFrame(() => {
                    hideLoader();
                });
            }

            function closePopup(result) {
                popupLayer.classList.remove('is-open');
                popupLayer.setAttribute('aria-hidden', 'true');
                popupActions.innerHTML = '';

                if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                    lastFocusedElement.focus();
                }

                const resolver = activeResolver;
                activeResolver = null;
                lastFocusedElement = null;

                if (resolver) {
                    resolver(result);
                }
            }

            function openPopup(config) {
                return new Promise((resolve) => {
                    activeResolver = resolve;
                    lastFocusedElement = document.activeElement;

                    popupCard.dataset.variant = config.variant || 'info';
                    popupIcon.textContent = config.icon || 'i';
                    popupKicker.textContent = config.kicker || 'Notice';
                    popupTitle.textContent = config.title || 'Action needed';
                    popupMessage.textContent = config.message || '';
                    popupActions.innerHTML = '';

                    (config.actions || []).forEach((action, index) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'custom-popup-btn ' + (action.primary ? 'custom-popup-btn-primary' : 'custom-popup-btn-secondary');
                        button.textContent = action.label;
                        button.addEventListener('click', () => closePopup(action.value));
                        popupActions.appendChild(button);

                        if (index === (config.primaryIndex ?? 0)) {
                            setTimeout(() => button.focus(), 0);
                        }
                    });

                    popupLayer.classList.add('is-open');
                    popupLayer.setAttribute('aria-hidden', 'false');
                });
            }

            window.libraryUI = {
                showLoader,
                scheduleLoader,
                hideLoader,
                cancelLoader: hideLoader,
                focusField,
                bindPress,
                getCameraAccessDiagnostics() {
                    let expectedUrl = '';
                    let expectedHost = '';

                    try {
                        expectedUrl = @json(config('app.url'));
                        expectedHost = new URL(expectedUrl).host;
                    } catch (error) {
                        expectedUrl = '';
                        expectedHost = '';
                    }

                    return {
                        href: window.location.href,
                        protocol: window.location.protocol,
                        host: window.location.host,
                        isSecureContext: window.isSecureContext,
                        expectedUrl,
                        expectedHost,
                    };
                },
                async explainCameraAccess(error = null) {
                    const diagnostics = this.getCameraAccessDiagnostics();
                    const errorMessage = error && typeof error === 'object'
                        ? (error.message || error.name || String(error))
                        : (error ? String(error) : '');
                    const messageParts = [
                        `Current page: ${diagnostics.href}`,
                        diagnostics.expectedUrl ? `Expected secure URL: ${diagnostics.expectedUrl}` : '',
                        diagnostics.protocol !== 'https:' ? 'This page is not using HTTPS. Open the exact HTTPS address shown above.' : '',
                        diagnostics.expectedHost && diagnostics.expectedHost !== diagnostics.host
                            ? `This phone is opening ${diagnostics.host}, but the app is configured for ${diagnostics.expectedHost}. The browser must use the exact HTTPS host that matches the certificate.`
                            : '',
                        diagnostics.protocol === 'https:' && !diagnostics.isSecureContext
                            ? 'The page is on HTTPS, but the browser still does not trust this certificate for camera access. This usually means the phone has not fully trusted the local CA for websites.'
                            : '',
                        'If you are on iPhone or iPad, also enable full trust in Settings > General > About > Certificate Trust Settings.',
                        errorMessage ? `Browser error: ${errorMessage}` : '',
                    ].filter(Boolean);

                    return this.alert(messageParts.join('\n\n'), {
                        title: 'Camera Access Help',
                        okLabel: 'Close',
                        variant: 'warning',
                    });
                },
                alert(message, options = {}) {
                    return openPopup({
                        variant: options.variant || 'info',
                        icon: options.icon || 'i',
                        kicker: options.kicker || 'Notice',
                        title: options.title || 'Message',
                        message,
                        actions: [
                            { label: options.okLabel || 'OK', value: true, primary: true }
                        ],
                    });
                },
                confirm(message, options = {}) {
                    return openPopup({
                        variant: options.variant || 'warning',
                        icon: options.icon || '?',
                        kicker: options.kicker || 'Confirmation',
                        title: options.title || 'Please confirm',
                        message,
                        primaryIndex: 1,
                        actions: [
                            { label: options.cancelLabel || 'Cancel', value: false, primary: false },
                            { label: options.confirmLabel || 'Continue', value: true, primary: true }
                        ],
                    });
                }
            };

            window.alert = function (message) {
                window.libraryUI.alert(String(message ?? ''));
            };

            popupLayer.addEventListener('click', function (event) {
                if (event.target === popupLayer) {
                    closePopup(false);
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && popupLayer.classList.contains('is-open')) {
                    closePopup(false);
                }
            });

            window.addEventListener('load', function () {
                requestAnimationFrame(hideLoader);
            });

            window.addEventListener('pageshow', restoreUiAfterCanceledNavigation);
            window.addEventListener('focus', restoreUiAfterCanceledNavigation);
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') {
                    restoreUiAfterCanceledNavigation();
                }
            });

            document.addEventListener('click', function (event) {
                const link = event.target.closest('a[href]');
                if (!link) {
                    return;
                }

                const href = link.getAttribute('href') || '';
                const isHash = href.startsWith('#');
                const isJavascript = href.toLowerCase().startsWith('javascript:');
                const isNewTab = link.target === '_blank';
                const isDownload = link.hasAttribute('download');
                const isExternal = link.origin && link.origin !== window.location.origin;

                if (event.defaultPrevented || isHash || isJavascript || isNewTab || isDownload || isExternal) {
                    return;
                }

                scheduleLoader({
                    title: 'Opening next page',
                    message: 'Moving through the system and preparing the destination screen.'
                }, 160);
            }, true);

            document.addEventListener('submit', async function (event) {
                const form = event.target;

                if (form instanceof HTMLFormElement && form.dataset.confirm && form.dataset.confirmed !== 'true') {
                    event.preventDefault();

                    const confirmed = await window.libraryUI.confirm(form.dataset.confirm, {
                        title: form.dataset.confirmTitle || 'Please confirm',
                        confirmLabel: form.dataset.confirmButton || 'Continue',
                        cancelLabel: form.dataset.cancelButton || 'Cancel',
                        variant: form.dataset.confirmVariant || 'warning',
                    });

                    if (!confirmed) {
                        return;
                    }

                    form.dataset.confirmed = 'true';
                    form.requestSubmit();
                    return;
                }

                if (event.defaultPrevented) {
                    return;
                }

                scheduleLoader({
                    title: 'Saving your action',
                    message: 'Please wait while the system processes this request.'
                }, 180);
            });

            // USB/Bluetooth barcode readers act like keyboards. Keep their fast scans out of
            // regular fields, while allowing them in explicitly marked barcode/code inputs.
            const barcodeInputSelector = '[data-barcode-input], [data-barcode-scan-input], #single-item-code, #code, #searchCode, #bookInfoQuery';
            const barcodeScanTargetSelector = '[data-barcode-scan-target]';
            const barcodeCaptureOnlySelector = '[data-barcode-capture-only]';
            const scannerBurst = { target: null, value: '', keys: '', startedAt: 0, lastKeyAt: 0, timer: null };
            const resetScannerBurst = function () {
                if (scannerBurst.timer) window.clearTimeout(scannerBurst.timer);
                scannerBurst.target = null;
                scannerBurst.value = '';
                scannerBurst.keys = '';
                scannerBurst.startedAt = 0;
                scannerBurst.lastKeyAt = 0;
                scannerBurst.timer = null;
            };
            const isWritableBarcodeField = function (element) {
                return (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement)
                    && !element.disabled
                    && !element.readOnly;
            };
            const isVisibleBarcodeField = function (element) {
                if (!isWritableBarcodeField(element)
                    || element.closest('[hidden], [aria-hidden="true"], .modal:not(.show)')
                    || element.getClientRects().length === 0) return false;

                const style = window.getComputedStyle(element);
                return style.display !== 'none' && style.visibility !== 'hidden';
            };
            const findBarcodeTarget = function (selector) {
                const openModalTarget = Array.from(document.querySelectorAll(`.modal.show ${selector}`))
                    .find(isVisibleBarcodeField);
                if (openModalTarget) return openModalTarget;

                const activeElement = document.activeElement;
                if (activeElement instanceof Element && activeElement.matches(selector) && isVisibleBarcodeField(activeElement)) {
                    return activeElement;
                }

                return Array.from(document.querySelectorAll(selector)).find(isVisibleBarcodeField) || null;
            };
            const deliverScannerBurst = function () {
                const field = scannerBurst.target;
                const originalValue = scannerBurst.value;
                const scannedValue = scannerBurst.keys;
                resetScannerBurst();

                const fieldAcceptsValue = field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement;

                const openModalCaptureTarget = findBarcodeTarget(barcodeCaptureOnlySelector);
                if (isWritableBarcodeField(openModalCaptureTarget)) {
                    if (fieldAcceptsValue && field !== openModalCaptureTarget) {
                        field.value = originalValue;
                        field.dispatchEvent(new Event('input', { bubbles: true }));
                    }

                    openModalCaptureTarget.value = scannedValue.trim();
                    openModalCaptureTarget.dispatchEvent(new Event('input', { bubbles: true }));
                    openModalCaptureTarget.focus({ preventScroll: true });
                    return;
                }

                // Some forms collect a barcode as data for a new record. Keep scanner
                // input in that field instead of redirecting it to the page search box.
                if (isWritableBarcodeField(field) && field.matches(barcodeCaptureOnlySelector)) {
                    field.value = scannedValue.trim();
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                    return;
                }

                if (isWritableBarcodeField(field) && isBarcodeInput(field)) {
                    const code = scannedValue.trim();
                    if (!code) return;

                    field.value = code;
                    field.dispatchEvent(new Event('input', { bubbles: true }));

                    if (field.dataset.barcodeSubmitOnScan === 'true' && field.form) {
                        if (typeof field.form.requestSubmit === 'function') {
                            field.form.requestSubmit();
                        } else {
                            field.form.submit();
                        }
                        return;
                    }

                    field.dispatchEvent(new KeyboardEvent('keydown', {
                        key: 'Enter',
                        bubbles: true,
                        cancelable: true,
                    }));
                    return;
                }

                if (fieldAcceptsValue) {
                    field.value = originalValue;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                }

                // A page can declare its primary barcode field as a scan target. This lets a
                // keyboard-mode scanner work even when the page itself happened to have focus.
                const scanTarget = findBarcodeTarget(barcodeScanTargetSelector);
                if (!isWritableBarcodeField(scanTarget)) return;

                const code = scannedValue.trim();
                if (!code) return;

                scanTarget.value = code;
                scanTarget.dispatchEvent(new Event('input', { bubbles: true }));

                if (scanTarget.matches(barcodeCaptureOnlySelector)) {
                    scanTarget.focus({ preventScroll: true });
                    return;
                }

                scanTarget.dispatchEvent(new KeyboardEvent('keydown', {
                    key: 'Enter',
                    bubbles: true,
                    cancelable: true,
                }));

                // Report barcode fields do not have a page-specific Enter handler. Submit
                // their form after a scanner burst so a scan works even when the reader
                // does not append an Enter key.
                if (scanTarget.dataset.barcodeSubmitOnScan === 'true' && scanTarget.form) {
                    if (typeof scanTarget.form.requestSubmit === 'function') {
                        scanTarget.form.requestSubmit();
                    } else {
                        scanTarget.form.submit();
                    }
                }
            };
            const isBarcodeInput = function (element) {
                return element instanceof Element && Boolean(element.closest(barcodeInputSelector));
            };
            const isScannerBurst = function (now) {
                return scannerBurst.keys.length >= 8
                    && now - scannerBurst.startedAt <= 1000
                    && now - scannerBurst.lastKeyAt <= 180;
            };

            document.addEventListener('keydown', function (event) {
                const target = event.target;
                if (!(target instanceof Element)) {
                    resetScannerBurst();
                    return;
                }

                const now = Date.now();
                if (event.key === 'Enter') {
                    if (isScannerBurst(now)) {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                        deliverScannerBurst();
                    } else {
                        resetScannerBurst();
                    }
                    return;
                }

                if (event.ctrlKey || event.altKey || event.metaKey || event.key.length !== 1) {
                    resetScannerBurst();
                    return;
                }

                // The first scanner key can move focus from the page to the declared
                // barcode target. Keep that key in the same burst even though the
                // following keydown events now have a different event target.
                const continuesBurst = scannerBurst.keys !== '' && now - scannerBurst.lastKeyAt <= 75;
                if (!continuesBurst) {
                    resetScannerBurst();
                    scannerBurst.target = target;
                    scannerBurst.value = target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement ? target.value : '';
                    scannerBurst.startedAt = now;
                }

                scannerBurst.keys += event.key;
                scannerBurst.lastKeyAt = now;

                if (scannerBurst.keys.length >= 8) {
                    if (scannerBurst.timer) window.clearTimeout(scannerBurst.timer);
                    scannerBurst.timer = window.setTimeout(function () {
                        if (isScannerBurst(Date.now())) deliverScannerBurst();
                    }, 140);
                }
            }, true);
        })();
    </script>
    <script>
        (() => {
            const thumbnails = document.querySelectorAll('.book-cover-thumbnail');
            if (!thumbnails.length) return;
            const preview = document.createElement('img');
            preview.className = 'catalog-cover-hover-preview';
            preview.alt = 'Product cover preview';
            preview.style.cssText = 'position:fixed;display:none;width:280px;height:360px;padding:8px;object-fit:contain;background:#fff;border:1px solid rgba(15,23,42,.18);border-radius:10px;box-shadow:0 18px 48px rgba(15,23,42,.35);pointer-events:none;z-index:10000;';
            document.body.appendChild(preview);

            const positionPreview = (thumbnail) => {
                const rect = thumbnail.getBoundingClientRect();
                const width = 280;
                const height = 360;
                const left = rect.right + 12 + width <= window.innerWidth
                    ? rect.right + 12
                    : Math.max(8, rect.left - width - 12);
                const top = Math.min(Math.max(8, rect.top - 8), Math.max(8, window.innerHeight - height - 8));
                preview.style.left = `${left}px`;
                preview.style.top = `${top}px`;
            };

            thumbnails.forEach(thumbnail => {
                thumbnail.addEventListener('mouseenter', () => {
                    preview.src = thumbnail.currentSrc || thumbnail.src;
                    positionPreview(thumbnail);
                    preview.style.display = 'block';
                });
                thumbnail.addEventListener('mouseover', () => {
                    preview.src = thumbnail.currentSrc || thumbnail.src;
                    positionPreview(thumbnail);
                    preview.style.display = 'block';
                });
                thumbnail.addEventListener('mousemove', () => positionPreview(thumbnail));
                thumbnail.addEventListener('mouseleave', () => { preview.style.display = 'none'; preview.removeAttribute('src'); });
            });
        })();
    </script>
</body>
</html>
