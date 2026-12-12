<!DOCTYPE html>
<html lang="en">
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
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            document.documentElement.setAttribute('data-theme', 'burgundy');
        })();
    </script>
    <style>
        :root {
            --glass: rgba(15, 23, 42, 0.82);
            --glass-border: rgba(255, 255, 255, 0.12);
            --panel-border: rgba(96, 165, 250, 0.16);
            --neon-blue: #60a5fa;
            --accent-blue: #3b82f6;
            --accent-blue-soft: rgba(96, 165, 250, 0.14);
            --text-soft: #cbd5e1;
            --text-muted: #94a3b8;
        }

        html, body {
            height: 100%;
            margin: 0;
            font-family: 'Manrope', sans-serif;
            background: #081018;
            color: #f8fafc;
        }

        body {
            background:
                radial-gradient(circle at top right, rgba(96, 165, 250, 0.14), transparent 24%),
                radial-gradient(circle at bottom left, rgba(255, 255, 255, 0.06), transparent 22%),
                linear-gradient(180deg, #020617 0%, #081018 48%, #020617 100%);
        }

        .reports-spot {
            position: fixed;
            border-radius: 999px;
            filter: blur(120px);
            opacity: 0.12;
            pointer-events: none;
            z-index: -1;
        }

        .spot-1 { width: 500px; height: 500px; background: var(--neon-blue); top: -100px; right: -100px; }
        .spot-2 { width: 400px; height: 400px; background: rgba(255, 255, 255, 0.7); bottom: -50px; left: 100px; }

        .sidebar {
            position: fixed;
            width: 272px;
            height: 100%;
            background: rgba(2, 6, 23, 0.94);
            backdrop-filter: blur(20px);
            border-right: 1px solid rgba(96, 165, 250, 0.14);
            padding: 36px 20px;
            z-index: 10;
            overflow-y: auto;
            box-shadow: 24px 0 60px rgba(2, 8, 23, 0.28);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--neon-blue);
            margin-bottom: 34px;
            padding-left: 12px;
        }

        .sidebar-brand-icon {
            width: 28px;
            height: 28px;
            display: block;
            flex-shrink: 0;
        }

        .sidebar-group {
            margin-bottom: 24px;
        }

        .sidebar-label {
            color: var(--text-muted);
            font-size: 0.68rem;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            padding: 0 14px;
            margin-bottom: 10px;
            display: block;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--text-soft);
            margin-bottom: 8px;
            padding: 12px 16px;
            border-radius: 14px;
            transition: 0.25s ease;
            font-size: 0.92rem;
            border: 1px solid transparent;
        }

        .sidebar a:hover {
            background: rgba(96, 165, 250, 0.12);
            color: #ffffff;
            border-color: rgba(96, 165, 250, 0.22);
            transform: translateX(3px);
        }

        .btn-logout {
            background: rgba(244, 63, 94, 0.1);
            border: 1px solid rgba(244, 63, 94, 0.2);
            color: #f43f5e;
            border-radius: 12px;
            padding: 12px;
            transition: 0.25s ease;
            font-weight: 700;
        }

        .btn-logout:hover {
            background: #f43f5e;
            color: #fff;
        }

        .main-content {
            margin-left: 272px;
            padding: 56px;
        }

        .theme-control {
            position: fixed;
            top: 18px;
            right: 18px;
            z-index: 20;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid rgba(96, 165, 250, 0.16);
            background: rgba(2, 6, 23, 0.88);
            color: #f8fafc;
            border-radius: 18px;
            padding: 10px 14px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            backdrop-filter: blur(14px);
            box-shadow: 0 18px 40px rgba(2, 8, 23, 0.32);
            transition: 0.2s ease;
        }

        .notification-control {
            position: fixed;
            top: 18px;
            right: 220px;
            z-index: 20;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: 1px solid rgba(96, 165, 250, 0.16);
            background: rgba(2, 6, 23, 0.88);
            color: #f8fafc;
            border-radius: 18px;
            padding: 10px 14px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            backdrop-filter: blur(14px);
            box-shadow: 0 18px 40px rgba(2, 8, 23, 0.22);
            transition: 0.2s ease;
            cursor: pointer;
        }

        .notification-control:hover {
            transform: translateY(-1px);
        }

        .notification-count {
            min-width: 24px;
            height: 24px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(96, 165, 250, 0.14);
            color: #dbeafe;
            border: 1px solid rgba(96, 165, 250, 0.2);
            font-size: 0.7rem;
            font-weight: 800;
        }

        .notification-overlay {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.62);
            backdrop-filter: blur(8px);
            z-index: 1100;
            display: none;
        }

        .notification-overlay.is-open {
            display: block;
        }

        .notification-drawer {
            position: fixed;
            top: 0;
            right: 0;
            width: min(540px, 100%);
            height: 100vh;
            height: 100dvh;
            padding: 24px;
            background: rgba(2, 6, 23, 0.97);
            border-left: 1px solid rgba(96, 165, 250, 0.14);
            box-shadow: -24px 0 60px rgba(2, 8, 23, 0.34);
            overflow-y: auto;
            z-index: 1101;
        }

        .notification-drawer-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 18px;
        }

        .notification-close {
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.04);
            color: #f8fafc;
            border-radius: 12px;
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .theme-control:hover {
            transform: translateY(-1px);
        }

        .theme-select {
            border: 1px solid rgba(96, 165, 250, 0.16);
            background: rgba(15, 23, 42, 0.92);
            color: #f8fafc;
            border-radius: 999px;
            padding: 7px 34px 7px 12px;
            font-size: 0.78rem;
            font-weight: 700;
            outline: none;
            cursor: pointer;
        }

        .page-kicker {
            color: var(--neon-blue);
            font-size: 0.75rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .page-title {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: clamp(2.2rem, 5vw, 3rem);
            margin-bottom: 8px;
        }

        .welcome-strip {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 8px;
        }

        .welcome-avatar,
        .user-sales-avatar {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid rgba(96, 165, 250, 0.18);
            background: linear-gradient(135deg, rgba(96, 165, 250, 0.18), rgba(255, 255, 255, 0.08));
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-family: 'Syne', sans-serif;
            font-weight: 800;
        }

        .welcome-avatar {
            width: 64px;
            height: 64px;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .user-sales-avatar {
            width: 40px;
            height: 40px;
            font-size: 0.95rem;
            flex-shrink: 0;
            border-radius: 14px;
        }

        .welcome-avatar img,
        .user-sales-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-fallback {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }

        .page-copy {
            color: var(--text-soft);
            max-width: 760px;
            margin-bottom: 32px;
        }

        .feature-panel,
        .stat-card {
            background: var(--glass);
            backdrop-filter: blur(12px);
            border: 1px solid var(--panel-border);
            border-radius: 24px;
            box-shadow: 0 24px 48px rgba(2, 8, 23, 0.28);
        }

        .feature-panel {
            padding: 30px;
            margin-bottom: 32px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.04), rgba(96, 165, 250, 0.1));
        }

        .feature-kicker,
        .field-label {
            color: var(--neon-blue);
            font-size: 0.72rem;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            font-weight: 700;
        }

        .feature-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.6rem;
            margin: 10px 0 8px;
        }

        .feature-copy {
            color: #cbd5e1;
            max-width: 720px;
            margin-bottom: 18px;
        }

        .feature-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 14px;
            text-decoration: none;
            background: rgba(96, 165, 250, 0.12);
            color: #dbeafe;
            border: 1px solid rgba(96, 165, 250, 0.22);
            font-weight: 700;
            transition: 0.25s ease;
        }

        .feature-link:hover {
            background: rgba(96, 165, 250, 0.2);
            transform: translateY(-2px);
        }

        .stat-card {
            padding: 24px;
            height: 100%;
            transition: 0.25s ease;
        }

        .stat-card:hover {
            border-color: rgba(96, 165, 250, 0.24);
            transform: translateY(-4px);
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            display: block;
        }

        .stat-value {
            font-family: 'Syne', sans-serif;
            font-size: 1.9rem;
            color: #fff;
            margin-top: 6px;
            display: block;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'DM Mono', monospace;
        }

        .custom-table th {
            color: var(--text-muted);
            font-size: 0.7rem;
            text-transform: uppercase;
            padding: 14px 12px;
            border-bottom: 1px solid var(--glass-border);
        }

        .custom-table td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
            font-size: 0.9rem;
        }

        .user-sales-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .custom-table tbody tr:last-child td {
            border-bottom: none;
        }

        .notification-list {
            display: grid;
            gap: 14px;
        }

        .notification-item {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            padding: 16px 18px;
            border-radius: 18px;
            border: 1px solid rgba(96, 165, 250, 0.12);
            background: rgba(255, 255, 255, 0.03);
            text-decoration: none;
            color: inherit;
            transition: 0.2s ease;
        }

        .notification-item:hover {
            transform: translateY(-2px);
            border-color: rgba(96, 165, 250, 0.24);
        }

        .notification-tag {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .notification-tag-request {
            background: rgba(96, 165, 250, 0.14);
            color: #dbeafe;
            border: 1px solid rgba(96, 165, 250, 0.2);
        }

        .notification-tag-stock {
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            border: 1px solid rgba(255, 255, 255, 0.14);
        }

        .notification-title {
            font-weight: 800;
            color: #f8fafc;
            margin-bottom: 6px;
        }

        .notification-copy,
        .notification-meta {
            color: #94a3b8;
            font-size: 0.84rem;
            line-height: 1.5;
        }

        .notification-time {
            color: #64748b;
            font-size: 0.74rem;
            white-space: nowrap;
        }

        .notification-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .notification-summary {
            color: #94a3b8;
            font-size: 0.82rem;
        }

        .notification-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .notification-toolbar-btn {
            border: 1px solid rgba(96, 165, 250, 0.12);
            background: rgba(255, 255, 255, 0.04);
            color: #f8fafc;
            border-radius: 999px;
            padding: 9px 14px;
            font-size: 0.74rem;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s ease;
        }

        .notification-toolbar-btn:hover {
            transform: translateY(-1px);
            border-color: rgba(96, 165, 250, 0.22);
        }

        .notification-toolbar-btn-danger {
            color: #fecaca;
            border-color: rgba(239, 68, 68, 0.18);
            background: rgba(127, 29, 29, 0.18);
        }

        .notification-item-link {
            display: block;
            flex: 1;
            min-width: 0;
            text-decoration: none;
            color: inherit;
        }

        .notification-title,
        .notification-copy,
        .notification-meta {
            overflow-wrap: anywhere;
        }

        .notification-select {
            margin-top: 3px;
        }

        .notification-hidden {
            display: none;
        }

        @media (max-width: 991px) {
            .sidebar {
                position: static;
                width: auto;
                height: auto;
                border-right: none;
                border-bottom: 1px solid var(--glass-border);
            }

            .main-content {
                margin-left: 0;
                padding: 28px 18px 40px;
            }

            .theme-control {
                top: 12px;
                right: 12px;
                font-size: 0.72rem;
                padding: 9px 12px;
            }

            .notification-control {
                top: 68px;
                right: 12px;
                font-size: 0.72rem;
                padding: 9px 12px;
            }
        }

        html[data-theme="light"] body {
            background:
                radial-gradient(circle at top right, rgba(59, 130, 246, 0.1), transparent 22%),
                radial-gradient(circle at bottom left, rgba(255, 255, 255, 0.3), transparent 20%),
                linear-gradient(180deg, #eff5fb 0%, #e4edf7 100%) !important;
            color: #132033 !important;
        }

        html[data-theme="light"] .theme-control {
            background: rgba(255, 255, 255, 0.92) !important;
            border-color: rgba(148, 163, 184, 0.34) !important;
            color: #132033 !important;
        }

        html[data-theme="light"] .notification-control,
        html[data-theme="light"] .notification-drawer {
            background: rgba(255, 255, 255, 0.96) !important;
            border-color: rgba(148, 163, 184, 0.34) !important;
            color: #132033 !important;
        }

        html[data-theme="light"] .theme-select {
            background: #ffffff !important;
            color: #132033 !important;
            border-color: rgba(148, 163, 184, 0.34) !important;
        }

        html[data-theme="light"] .sidebar,
        html[data-theme="light"] .feature-panel,
        html[data-theme="light"] .stat-card {
            background: rgba(255, 255, 255, 0.88) !important;
            color: #132033 !important;
            border-color: rgba(148, 163, 184, 0.22) !important;
            box-shadow: 0 18px 40px rgba(148, 163, 184, 0.14) !important;
        }

        html[data-theme="light"] .sidebar-brand,
        html[data-theme="light"] .page-title,
        html[data-theme="light"] .feature-title,
        html[data-theme="light"] .stat-value,
        html[data-theme="light"] .custom-table,
        html[data-theme="light"] .text-white {
            color: #132033 !important;
        }

        html[data-theme="light"] .sidebar a,
        html[data-theme="light"] .page-copy,
        html[data-theme="light"] .feature-copy,
        html[data-theme="light"] .stat-label,
        html[data-theme="light"] .sidebar-label {
            color: #5b6b82 !important;
        }

        html[data-theme="light"] .sidebar a:hover {
            background: rgba(59, 130, 246, 0.1) !important;
            color: #1d4ed8 !important;
            border-color: rgba(59, 130, 246, 0.18) !important;
        }

        html[data-theme="light"] .custom-table th,
        html[data-theme="light"] .custom-table td {
            border-color: rgba(148, 163, 184, 0.18) !important;
            color: #132033 !important;
        }

        html[data-theme="gray"] body {
            background:
                radial-gradient(circle at top right, rgba(96, 165, 250, 0.08), transparent 22%),
                radial-gradient(circle at bottom left, rgba(255, 255, 255, 0.24), transparent 20%),
                linear-gradient(180deg, #edf2f7 0%, #dfe7f1 100%) !important;
            color: #17212f !important;
        }

        html[data-theme="gray"] .theme-control {
            background: rgba(241, 245, 249, 0.94) !important;
            border-color: rgba(100, 116, 139, 0.28) !important;
            color: #17212f !important;
        }

        html[data-theme="gray"] .notification-control,
        html[data-theme="gray"] .notification-drawer {
            background: rgba(241, 245, 249, 0.96) !important;
            border-color: rgba(100, 116, 139, 0.28) !important;
            color: #17212f !important;
        }

        html[data-theme="gray"] .theme-select {
            background: #f8fafc !important;
            color: #17212f !important;
            border-color: rgba(100, 116, 139, 0.26) !important;
        }

        html[data-theme="gray"] .sidebar,
        html[data-theme="gray"] .feature-panel,
        html[data-theme="gray"] .stat-card {
            background: rgba(248, 250, 252, 0.9) !important;
            color: #17212f !important;
            border-color: rgba(100, 116, 139, 0.2) !important;
            box-shadow: 0 18px 40px rgba(100, 116, 139, 0.12) !important;
        }

        html[data-theme="gray"] .sidebar-brand,
        html[data-theme="gray"] .page-title,
        html[data-theme="gray"] .feature-title,
        html[data-theme="gray"] .stat-value,
        html[data-theme="gray"] .custom-table,
        html[data-theme="gray"] .text-white,
        html[data-theme="gray"] .field-label {
            color: #17212f !important;
        }

        html[data-theme="gray"] .sidebar a,
        html[data-theme="gray"] .page-copy,
        html[data-theme="gray"] .feature-copy,
        html[data-theme="gray"] .stat-label,
        html[data-theme="gray"] .sidebar-label {
            color: #526071 !important;
        }

        html[data-theme="gray"] .sidebar a:hover {
            background: rgba(59, 130, 246, 0.08) !important;
            color: #1d4ed8 !important;
            border-color: rgba(59, 130, 246, 0.18) !important;
        }

        html[data-theme="gray"] .custom-table th,
        html[data-theme="gray"] .custom-table td {
            border-color: rgba(100, 116, 139, 0.16) !important;
            color: #17212f !important;
        }

        /* Approved burgundy application concept. */
        html[data-theme="burgundy"] {
            --burgundy-950: #430716;
            --burgundy-900: #5a0b20;
            --burgundy-800: #6f1028;
            --burgundy-100: #f6e9ed;
            --burgundy-50: #fbf5f7;
            --ui-canvas: #f4f5f7;
            --ui-line: #d9dde3;
            --ui-line-strong: #bcc3cc;
            --ui-text: #20242c;
            --ui-muted: #66707d;
            color-scheme: light;
            min-height: 100%;
            background: var(--ui-canvas);
        }

        html[data-theme="burgundy"] body {
            height: auto;
            min-height: 100vh;
            min-height: 100dvh;
            padding-top: 64px;
            background: var(--ui-canvas) !important;
            color: var(--ui-text) !important;
        }

        html[data-theme="burgundy"] .dashboard-topbar {
            position: fixed;
            inset: 0 0 auto 0;
            z-index: 1050;
            height: 64px;
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 0 22px;
            color: #fff;
            background: #7a2030;
            border-bottom: 1px solid rgba(255,255,255,.18);
            box-shadow: 0 3px 14px rgba(67,7,22,.22);
        }

        .dashboard-menu-toggle { display:none;border:0;background:transparent;color:#fff;font-size:1.65rem;padding:4px; }
        .dashboard-brand { display:flex;align-items:center;color:#fff;text-decoration:none;min-width:250px;height:100%; }
        .dashboard-brand:hover { color:#fff; }
        .dashboard-brand-logo { display:block;width:auto;height:54px;object-fit:contain;object-position:left center; }
        .dashboard-brand i { font-size:1.7rem; }
        .dashboard-brand strong { display:block;font-size:.92rem;line-height:1.1;letter-spacing:.06em;color:#fff !important; }
        .dashboard-brand small { display:block;color:rgba(255,255,255,.72);font-size:.65rem;margin-top:3px; }
        .dashboard-topbar-spacer { flex:1; }
        .dashboard-topbar-meta { display:flex;align-items:center;height:100%; }
        .dashboard-topbar-meta > span,.dashboard-topbar-meta > a { height:100%;display:flex;align-items:center;gap:8px;padding:0 16px;border-left:1px solid rgba(255,255,255,.16);color:#fff;text-decoration:none;font-size:.78rem;font-weight:650; }

        html[data-theme="burgundy"] .sidebar {
            inset: 64px auto 0 0;
            width: 224px;
            height: auto;
            padding: 14px 0 10px;
            display: flex;
            flex-direction: column;
            background: #fff !important;
            border-right: 1px solid var(--ui-line) !important;
            box-shadow: 3px 0 12px rgba(32,36,44,.05) !important;
            backdrop-filter: none;
            z-index: 1040;
        }

        html[data-theme="burgundy"] .sidebar-brand { display:none; }
        html[data-theme="burgundy"] .sidebar-group { margin:0;padding:0; }
        html[data-theme="burgundy"] .sidebar-label { display:block;margin:14px 18px 5px;color:#9299a3 !important;font-size:.6rem;letter-spacing:.12em; }
        html[data-theme="burgundy"] .sidebar a {
            display:flex;align-items:center;gap:12px;margin:0;padding:10px 18px;border:0;border-left:4px solid transparent;border-radius:0;
            color:#3f4650 !important;font-size:.8rem;font-weight:650;text-decoration:none;background:transparent !important;
        }
        html[data-theme="burgundy"] .sidebar a i { width:20px;text-align:center;color:#707985;font-size:1rem; }
        html[data-theme="burgundy"] .sidebar a:hover { background:var(--burgundy-50) !important;color:var(--burgundy-800) !important;transform:none; }
        html[data-theme="burgundy"] .sidebar a.dashboard-active { background:var(--burgundy-100) !important;border-left-color:var(--burgundy-800);color:var(--burgundy-800) !important;font-weight:800; }
        html[data-theme="burgundy"] .sidebar-subnav { margin: -2px 0 6px 20px; padding: 3px 0 3px 12px; border-left: 1px solid var(--ui-line); }
        html[data-theme="burgundy"] .sidebar-subnav a { gap: 9px; padding: 8px 12px; border-left: 3px solid transparent; font-size: .74rem; font-weight: 600; }
        html[data-theme="burgundy"] .sidebar-subnav a i { width: 17px; font-size: .85rem; }
        html[data-theme="burgundy"] .sidebar-subnav a.dashboard-active { background:var(--burgundy-50) !important;border-left-color:var(--burgundy-700);color:var(--burgundy-800) !important; }
        html[data-theme="burgundy"] .sidebar form { margin-top:auto !important;padding-top:10px;border-top:1px solid var(--ui-line); }
        html[data-theme="burgundy"] .btn-logout { border:0;border-left:4px solid transparent;border-radius:0;background:#fff;color:#3f4650;padding:10px 18px;text-align:left;font-size:.8rem;font-weight:650; }
        html[data-theme="burgundy"] .btn-logout:hover { background:#fff1f2;color:#b42335; }
        .dashboard-sidebar-overlay { display:none;position:fixed;inset:64px 0 0;z-index:1040;background:rgba(32,36,44,.45); }

        html[data-theme="burgundy"] .main-content { min-height:calc(100vh - 64px);min-height:calc(100dvh - 64px);margin-left:224px;max-width:none;padding:28px 34px 44px; }
        html[data-theme="burgundy"] .reports-spot,.theme-control { display:none !important; }
        html[data-theme="burgundy"] .page-kicker,.feature-kicker,.field-label,.stat-label { color:var(--burgundy-800) !important;letter-spacing:.08em; }
        html[data-theme="burgundy"] .page-title,.feature-title,.stat-value,.custom-table,.text-white { color:var(--ui-text) !important; }
        html[data-theme="burgundy"] .page-title { font-family:'Manrope',sans-serif;font-size:clamp(2rem,4vw,3.35rem);letter-spacing:-.045em; }
        html[data-theme="burgundy"] .feature-title { font-family:'Manrope',sans-serif;letter-spacing:-.025em; }
        html[data-theme="burgundy"] .stat-value { font-family:'Manrope',sans-serif;font-size:2rem;letter-spacing:-.035em; }
        html[data-theme="burgundy"] .page-copy,.feature-copy,.text-white-50 { color:var(--ui-muted) !important; }
        html[data-theme="burgundy"] .welcome-strip { padding:0;margin:8px 0 12px; }
        html[data-theme="burgundy"] .welcome-avatar { border-color:#fff;box-shadow:0 0 0 1px var(--ui-line); }

        html[data-theme="burgundy"] .feature-panel,
        html[data-theme="burgundy"] .stat-card {
            background:#fff !important;
            color:var(--ui-text) !important;
            border:1px solid var(--ui-line) !important;
            border-radius:2px !important;
            box-shadow:0 4px 16px rgba(32,36,44,.06) !important;
            backdrop-filter:none;
        }
        html[data-theme="burgundy"] .stat-card:hover { border-color:#cda9b4 !important;transform:translateY(-1px);box-shadow:0 7px 20px rgba(67,7,22,.08) !important; }
        html[data-theme="burgundy"] .feature-link { background:var(--burgundy-800) !important;color:#fff !important;border:1px solid var(--burgundy-800) !important;border-radius:2px !important;box-shadow:none !important; }
        html[data-theme="burgundy"] .feature-link:hover { background:var(--burgundy-900) !important;transform:none; }
        html[data-theme="burgundy"] .form-control { background:#fff !important;color:var(--ui-text) !important;border-color:var(--ui-line-strong) !important;border-radius:2px !important;box-shadow:none !important; }
        html[data-theme="burgundy"] select,
        html[data-theme="burgundy"] select option,
        html[data-theme="burgundy"] select optgroup {
            background:#fff !important;
            color:#000 !important;
            -webkit-text-fill-color:#000 !important;
        }
        html[data-theme="burgundy"] .form-control:focus { border-color:var(--burgundy-800) !important;box-shadow:0 0 0 3px rgba(111,16,40,.12) !important; }
        html[data-theme="burgundy"] .custom-table th { background:#f0f1f3 !important;color:#343a43 !important;border-color:var(--ui-line-strong) !important;font-size:.7rem;letter-spacing:.04em; }
        html[data-theme="burgundy"] .custom-table td { color:var(--ui-text) !important;border-color:var(--ui-line) !important; }
        html[data-theme="burgundy"] .custom-table tbody tr:hover td { background:var(--burgundy-50) !important; }
        html[data-theme="burgundy"] .notification-control { top:12px;right:196px;z-index:1060;background:rgba(255,255,255,.1) !important;border:1px solid rgba(255,255,255,.25) !important;color:#fff !important;box-shadow:none;border-radius:2px; }
        html[data-theme="burgundy"] .notification-drawer { background:#fff !important;color:var(--ui-text) !important;border-left:1px solid var(--ui-line) !important; }
        html[data-theme="burgundy"] .notification-drawer .field-label,
        html[data-theme="burgundy"] .notification-title { color:#202630 !important; }
        html[data-theme="burgundy"] .notification-summary,
        html[data-theme="burgundy"] .notification-copy,
        html[data-theme="burgundy"] .notification-meta { color:#596574 !important; }
        html[data-theme="burgundy"] .notification-time { color:#737e8c !important; }
        html[data-theme="burgundy"] .notification-item {
            background:#f8f9fb !important;
            border-color:#d9dde3 !important;
            color:#202630 !important;
        }
        html[data-theme="burgundy"] .notification-item:hover {
            background:#fff5f7 !important;
            border-color:#cda9b4 !important;
        }
        html[data-theme="burgundy"] .notification-close,
        html[data-theme="burgundy"] .notification-toolbar-btn {
            background:#fff !important;
            border-color:#b9c0ca !important;
            color:#343a43 !important;
        }
        html[data-theme="burgundy"] .notification-toolbar-btn-danger {
            background:#fff1f2 !important;
            border-color:#e5a7ae !important;
            color:#991b2e !important;
        }
        html[data-theme="burgundy"] .notification-tag-request {
            background:#f3e8ec !important;
            border-color:#d8b8c2 !important;
            color:#6f1028 !important;
        }
        html[data-theme="burgundy"] .notification-tag-stock {
            background:#fff4df !important;
            border-color:#e7c98b !important;
            color:#754b00 !important;
        }

        @media (max-width: 991.98px) {
            html[data-theme="burgundy"] body { padding-top:56px; }
            html[data-theme="burgundy"] .dashboard-topbar { display:grid;height:56px;padding:0 12px;gap:8px;grid-template-columns:40px minmax(0,1fr) auto; }
            .dashboard-menu-toggle { display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0; }
            .dashboard-brand { min-width:0;max-width:100%;overflow:hidden; }.dashboard-brand-logo { height:46px;max-width:100%; }
            .dashboard-topbar-spacer { display:none; }
            .dashboard-topbar-meta { min-width:40px;justify-content:flex-end; }
            .dashboard-topbar-meta > span:not(.dashboard-user) { display:none; }
            .dashboard-user { border-left:0 !important;padding:0 4px !important;font-size:0 !important; }.dashboard-user i { font-size:1.2rem; }
            html[data-theme="burgundy"] .sidebar { position:fixed;inset:56px auto 0 0;z-index:1045;transform:translateX(-100%);transition:transform .2s ease;width:min(285px,84vw);height:auto;box-shadow:10px 0 28px rgba(32,36,44,.2) !important; }
            html[data-theme="burgundy"] .sidebar.is-open { transform:translateX(0); }
            .dashboard-sidebar-overlay { inset:56px 0 0; }.dashboard-sidebar-overlay.is-open { display:block; }
            html[data-theme="burgundy"] .main-content { min-height:calc(100vh - 56px);min-height:calc(100dvh - 56px);margin-left:0;padding:20px 14px 36px; }
            html[data-theme="burgundy"] .notification-control { top:9px;right:56px;padding:8px 10px; }
            html[data-theme="burgundy"] .notification-control > span:first-child { display:none; }
        }

        @media (max-width: 767.98px) {
            html, body { width:100%;max-width:100%;overflow-x:hidden; }
            html[data-theme="burgundy"] .dashboard-topbar {
                padding-inline:max(10px, env(safe-area-inset-left)) max(10px, env(safe-area-inset-right));
            }
            .dashboard-brand-logo { height:42px;max-width:min(100%, 180px); }
            html[data-theme="burgundy"] .main-content {
                width:100%;max-width:100%;margin-left:0;padding:18px 12px 30px;
                overflow-x:hidden;
            }
            .main-content > *, .main-content .row > * { min-width:0;max-width:100%; }
            html[data-theme="burgundy"] .page-title { font-size:clamp(1.65rem, 8vw, 2.2rem);overflow-wrap:anywhere; }
            .welcome-strip { align-items:flex-start;gap:12px; }
            .feature-panel,.stat-card { padding:18px; }
            .feature-title { font-size:1.3rem;overflow-wrap:anywhere; }
            .notification-drawer { padding:18px 14px; }
            .notification-item { flex-wrap:wrap;padding:14px; }
            .notification-time { width:100%;padding-left:34px;white-space:normal; }
            .feature-link { width:100%;min-height:44px;justify-content:center;text-align:center; }
            .main-content .d-flex.flex-md-row { width:100%; }
            .main-content input,.main-content select,.main-content textarea,.main-content button { max-width:100%; }
            .main-content .table-responsive { max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch; }
            .notification-drawer { width:100%;max-width:100%;height:100dvh;padding:18px 12px; }
            .notification-drawer-head,.notification-item { min-width:0; }
            .notification-item { flex-direction:column; }
            .notification-time { white-space:normal; }
            .notification-tools,.notification-tools > * { width:100%; }
            .notification-toolbar-btn { display:flex;justify-content:center; }
        }

        @media (max-width: 420px) {
            .dashboard-topbar { gap:6px !important; }
            .dashboard-brand-logo { max-width:48vw; }
            html[data-theme="burgundy"] .notification-control { right:48px;padding-inline:7px; }
            .feature-panel,.stat-card { padding:16px; }
            .welcome-avatar { flex:0 0 auto; }
        }
    </style>
</head>
<body>
    <header class="dashboard-topbar">
        <button class="dashboard-menu-toggle" id="dashboardMenuToggle" type="button" aria-label="Open navigation" aria-controls="dashboardSidebar" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>
        <a class="dashboard-brand" href="{{ route('dashboard') }}">
            <img class="dashboard-brand-logo" src="{{ asset('images/almaaref-majzoub-navbar.png') }}" alt="Al Maaref Majzoub Library">
        </a>
        <div class="dashboard-topbar-spacer"></div>
        <div class="dashboard-topbar-meta">
            <span><i class="bi bi-calendar3"></i>{{ now()->format('M d, Y') }}</span>
            <span class="dashboard-user"><i class="bi bi-person-circle"></i>{{ auth()->user()->name }}</span>
        </div>
    </header>
    @if(auth()->user()->role === 'admin')
        <button type="button" class="notification-control" id="openNotificationsBtn" aria-expanded="false" aria-controls="notificationOverlay">
            <span>Notifications</span>
            <span class="notification-count">{{ ($adminNotifications ?? collect())->count() }}</span>
        </button>
    @endif
    <label class="theme-control" for="themeSelect">
        <span>Theme</span>
        <select id="themeSelect" class="theme-select" aria-label="Theme">
            <option value="dark">Dark</option>
            <option value="light">Light</option>
            <option value="gray">Gray</option>
        </select>
    </label>
    <div class="reports-spot spot-1"></div>
    <div class="reports-spot spot-2"></div>

    <div class="dashboard-sidebar-overlay" id="dashboardSidebarOverlay"></div>
    <nav class="sidebar" id="dashboardSidebar">
        <div class="sidebar-brand">
            <img src="{{ asset('gemini-svg.svg') }}" alt="Project Icon" class="sidebar-brand-icon">
            <span>LIBRA.IO</span>
        </div>

        <div class="sidebar-group">
            <span class="sidebar-label">{{ __('Registry') }}</span>
            <a href="{{ route('dashboard') }}" class="dashboard-active"><i class="bi bi-house-door"></i>{{ __('Dashboard') }}</a>
            @can('manage-customers') <a href="{{ route('customers.index') }}"><i class="bi bi-people"></i>{{ __('Customers') }}</a> @endcan
            @can('manage-suppliers') <a href="{{ route('suppliers.index') }}"><i class="bi bi-building"></i>{{ __('Suppliers') }}</a> @endcan
            @can('manage-partners')
                <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.*') ? 'dashboard-active' : '' }}"><i class="bi bi-people-fill"></i>{{ __('Business Partners') }}</a>
                @if(request()->routeIs('partners.*'))
                    <div class="sidebar-subnav" aria-label="Business Partners actions">
                        <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.index', 'partners.show', 'partners.edit') ? 'dashboard-active' : '' }}"><i class="bi bi-list-ul"></i>{{ __('All Partners') }}</a>
                        <a href="{{ route('partners.create') }}" class="{{ request()->routeIs('partners.create') ? 'dashboard-active' : '' }}"><i class="bi bi-person-plus"></i>{{ __('Add New Partner') }}</a>
                        <a href="{{ route('partners.association') }}" class="{{ request()->routeIs('partners.association') ? 'dashboard-active' : '' }}"><i class="bi bi-link-45deg"></i>{{ __('Link Existing Accounts') }}</a>
                    </div>
                @endif
            @endcan
            @can('manage-books') <a href="{{ route('books.index') }}"><i class="bi bi-journal-bookmark"></i>{{ __('Books') }}</a> @endcan
            @can('manage-books') <a href="{{ route('legacy-publisher-cleanup.index') }}"><i class="bi bi-search"></i>{{ __('Publisher / Imprint Cleanup') }}</a> @endcan
            @can('manage-stationery') <a href="{{ route('stationeries.index') }}"><i class="bi bi-pencil-square"></i>{{ __('Stationery') }}</a> @endcan
            @if(config('features.unified_product_catalog'))
                @can('view-unified-catalog') <a href="{{ route('products.catalog') }}"><i class="bi bi-grid-3x3-gap"></i>{{ __('Unified Catalog') }}</a> @endcan
            @endif
        </div>

        <div class="sidebar-group">
            <span class="sidebar-label">{{ __('Operations') }}</span>
            @can('manage-invoices') <a href="{{ route('daily-sales.index') }}"><i class="bi bi-calendar2-check"></i>{{ __('Daily Customer Sales') }}</a> @endcan
            <a href="{{ route('price-check.index') }}"><i class="bi bi-upc-scan"></i>{{ __('Price Check') }}</a>
            @can('manage-invoices') <a href="{{ route('invoices.index') }}"><i class="bi bi-receipt"></i>{{ __('Invoices') }}</a> @endcan
            @can('manage-cashbox') <a href="{{ route('cashbox.index') }}"><i class="bi bi-cash-stack"></i>{{ __('Cashbox') }}</a> @endcan
            @can('manage-currency') <a href="{{ route('currencies.index') }}"><i class="bi bi-currency-exchange"></i>{{ __('Currencies') }}</a> @endcan
            <a href="{{ route('inventory.index') }}"><i class="bi bi-box-seam"></i>{{ __('Inventory') }}</a>
        </div>

        <div class="sidebar-group">
            <span class="sidebar-label">{{ __('Insights') }}</span>
            @can('manage-reports')
                <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-line"></i>{{ __('Reports') }}</a>
            @endcan
            @can('manage-books')
                <a href="{{ route('item-labels.index') }}"><i class="bi bi-upc-scan"></i>{{ __('Label Studio') }}</a>
            @endcan
        </div>

        @can('manage-users')
            <div class="sidebar-group">
                <span class="sidebar-label">{{ __('Admin') }}</span>
                <a href="{{ route('users.index') }}"><i class="bi bi-person-gear"></i>{{ __('User Management') }}</a>
            </div>
        @endcan

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button class="btn-logout w-100"><i class="bi bi-box-arrow-left me-2"></i>{{ __('Logout') }}</button>
        </form>
    </nav>

    <main class="main-content">
        <div class="page-kicker">{{ __('System Overview') }}</div>
        <div class="welcome-strip">
            @include('partials.avatar', [
                'name' => auth()->user()->name,
                'imageUrl' => auth()->user()->profile_image_url,
                'wrapperClass' => 'welcome-avatar',
                'imageClass' => '',
                'fallbackClass' => 'avatar-fallback',
            ])
            <div>
                <h1 class="page-title mb-0">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
                <a href="{{ route('profile.image.edit') }}" class="feature-link mt-3" style="padding: 10px 14px; font-size: 0.78rem;">{{ __('Change Profile Image') }}</a>
            </div>
        </div>
        <p class="page-copy">{{ __('A single control center for inventory, invoices, finance, and reporting across the library workflow.') }}</p>

        @if(auth()->user()->can('manage-books') || auth()->user()->can('manage-stationery'))
            <div class="row g-3 mb-4">
                @can('manage-books')
                    <div class="col-lg-6">
                        <div class="feature-panel h-100">
                            <div class="feature-kicker">{{ __('Temporary Book Catalog Tool') }}</div>
                            <div class="feature-title">{{ __('Review legacy publishers and Antoine book matches') }}</div>
                            <p class="feature-copy">{{ __('Find books by their legacy publisher, review Antoine titles and covers, and approve changes one book at a time.') }}</p>
                            <a href="{{ route('legacy-publisher-cleanup.index') }}" class="feature-link">{{ __('Open Publisher Cleanup') }}</a>
                        </div>
                    </div>
                @endcan
            </div>
        @endif

        @can('manage-currency')
            @if(($currenciesCount ?? 0) === 0)
                <div class="feature-panel">
                    <div class="feature-kicker">{{ __('Currency Setup') }}</div>
                    <div class="feature-title">{{ __('No currency rates are configured yet.') }}</div>
                    <p class="feature-copy">{{ __('Open Currency Management to create USD and LBP rates after a fresh database reset.') }}</p>
                    <a href="{{ route('currencies.index') }}" class="feature-link">{{ __('Open Currency Management') }}</a>
                </div>
            @endif
        @endcan

        @can('manage-reports')
            <div class="mb-3">
                <div class="feature-kicker">TODAY'S SALES</div>
                <div class="feature-title">Daily sales by product group</div>
            </div>
            <div class="row g-4 mb-5" aria-label="Today's sales summary">
                <div class="col-md-4">
                    <div class="stat-card h-100">
                        <span class="stat-label">Cash Customer Books</span>
                        <span class="stat-label d-block mt-3">Total Sale</span>
                        <strong class="stat-value" data-today-sales="books">${{ number_format($todaySales['books']['sales'] ?? 0, 3) }}</strong>
                        <div class="d-flex justify-content-between mt-3 pt-3 border-top border-secondary">
                            <span class="stat-label">Total Cost</span>
                            <strong data-today-cost="books">${{ number_format($todaySales['books']['cost'] ?? 0, 3) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <span class="stat-label">Total Profit</span>
                            <strong class="{{ ($todaySales['books']['profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}" data-today-profit="books">${{ number_format($todaySales['books']['profit'] ?? 0, 3) }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card h-100">
                        <span class="stat-label">Stationery (Excluding Bags)</span>
                        <span class="stat-label d-block mt-3">Total Sale</span>
                        <strong class="stat-value" data-today-sales="stationery">${{ number_format($todaySales['stationery']['sales'] ?? 0, 3) }}</strong>
                        <div class="d-flex justify-content-between mt-3 pt-3 border-top border-secondary">
                            <span class="stat-label">Total Cost</span>
                            <strong data-today-cost="stationery">${{ number_format($todaySales['stationery']['cost'] ?? 0, 3) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <span class="stat-label">Total Profit</span>
                            <strong class="{{ ($todaySales['stationery']['profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}" data-today-profit="stationery">${{ number_format($todaySales['stationery']['profit'] ?? 0, 3) }}</strong>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card h-100">
                        <span class="stat-label">Bags Only</span>
                        <span class="stat-label d-block mt-3">Total Sale</span>
                        <strong class="stat-value" data-today-sales="bags">${{ number_format($todaySales['bags']['sales'] ?? 0, 3) }}</strong>
                        <div class="d-flex justify-content-between mt-3 pt-3 border-top border-secondary">
                            <span class="stat-label">Total Cost</span>
                            <strong data-today-cost="bags">${{ number_format($todaySales['bags']['cost'] ?? 0, 3) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <span class="stat-label">Total Profit</span>
                            <strong class="{{ ($todaySales['bags']['profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}" data-today-profit="bags">${{ number_format($todaySales['bags']['profit'] ?? 0, 3) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mb-5" aria-label="Today's total sales">
                <div class="col-12">
                    <div class="stat-card">
                        <span class="stat-label">Total of All Product Groups</span>
                        <span class="stat-label d-block mt-3">Total Sale</span>
                        <strong class="stat-value" data-today-sales="total">${{ number_format($todaySales['total']['sales'] ?? 0, 3) }}</strong>
                        <div class="d-flex justify-content-between mt-3 pt-3 border-top border-secondary">
                            <span class="stat-label">Total Cost</span>
                            <strong data-today-cost="total">${{ number_format($todaySales['total']['cost'] ?? 0, 3) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <span class="stat-label">Total Profit</span>
                            <strong class="{{ ($todaySales['total']['profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}" data-today-profit="total">${{ number_format($todaySales['total']['profit'] ?? 0, 3) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        @endcan

        @can('manage-reports')
            <div class="row g-4 mb-5">
                <div class="col-lg-8">
                    <div class="stat-card">
                        <span class="field-label mb-3 d-inline-block">{{ __('Sales Performance (Last 12 Months)') }}</span>
                        <div style="height: 300px;">
                            <canvas id="salesChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="stat-card">
                        <span class="field-label mb-3 d-inline-block">{{ __('Sales per User') }}</span>
                        <div class="table-responsive">
                            <table class="custom-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('User') }}</th>
                                        <th class="text-end">{{ __('Sales') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($usersSales as $userSale)
                                        <tr>
                                            <td>
                                                <div class="user-sales-cell">
                                                    @include('partials.avatar', [
                                                        'name' => $userSale['name'],
                                                        'imageUrl' => $userSale['profile_image_url'],
                                                        'wrapperClass' => 'user-sales-avatar',
                                                        'imageClass' => '',
                                                        'fallbackClass' => 'avatar-fallback',
                                                    ])
                                                    <span class="text-white fw-bold">{{ $userSale['name'] }}</span>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold">${{ number_format($userSale['total_sales'], 3) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endcan

    </main>

    @if(auth()->user()->role === 'admin')
        <div class="notification-overlay" id="notificationOverlay">
            <div class="notification-drawer">
                <div class="notification-drawer-head">
                    <div>
                        <span class="field-label d-inline-block mb-2">{{ __('Admin Notifications') }}</span>
                        <div class="notification-summary">
                            {{ __(':count active notification(s)', ['count' => ($adminNotifications ?? collect())->count()]) }}
                        </div>
                    </div>
                    <button type="button" class="notification-close" id="closeNotificationsBtn" aria-label="{{ __('Close notifications') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                @if(($adminNotifications ?? collect())->isEmpty())
                    <div class="page-copy mb-0">{{ __('No pending approval requests or out-of-stock follow-ups right now.') }}</div>
                @else
                    <div class="notification-panel-header">
                        <div class="notification-tools">
                            <button type="button" id="selectAllNotificationsBtn" class="notification-toolbar-btn">{{ __('Select All') }}</button>
                            <form method="POST" action="{{ route('dashboard.notifications.dismiss-selected') }}" id="dismissSelectedNotificationsForm" class="d-inline">
                                @csrf
                                <div id="selectedNotificationsContainer"></div>
                                <button type="submit" class="notification-toolbar-btn notification-toolbar-btn-danger">{{ __('Clear Selected') }}</button>
                            </form>
                            <form method="POST" action="{{ route('dashboard.notifications.dismiss-all') }}" class="d-inline" data-confirm="{{ __('Clear all visible notifications from the dashboard?') }}" data-confirm-title="{{ __('Clear Notifications') }}" data-confirm-button="{{ __('Clear All') }}">
                                @csrf
                                <button type="submit" class="notification-toolbar-btn notification-toolbar-btn-danger">{{ __('Clear All') }}</button>
                            </form>
                        </div>
                    </div>
                    <div class="notification-list" id="adminNotificationsList">
                        @foreach($adminNotifications as $notification)
                            <div class="notification-item" data-notification-item>
                                <input type="checkbox" class="form-check-input notification-select" value="{{ $notification['key'] }}" data-notification-selector>
                                <a href="{{ $notification['url'] }}" class="notification-item-link">
                                    <div>
                                        <span class="notification-tag {{ $notification['type'] === 'out_of_stock' ? 'notification-tag-stock' : 'notification-tag-request' }}">
                                            {{ $notification['type'] === 'out_of_stock' ? __('Stock Alert') : __('Approval Request') }}
                                        </span>
                                        <div class="notification-title mt-2">{{ $notification['title'] }}</div>
                                        <div class="notification-copy">{{ $notification['message'] }}</div>
                                        @if(!empty($notification['meta']))
                                            <div class="notification-meta mt-1">{{ $notification['meta'] }}</div>
                                        @endif
                                    </div>
                                </a>
                                <div class="notification-time">{{ optional($notification['created_at'])->diffForHumans() }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        (function () {
            const themeSelect = document.getElementById('themeSelect');
            const root = document.documentElement;

            function syncThemeSelect() {
                const theme = root.getAttribute('data-theme') || 'dark';
                themeSelect.value = theme;
            }

            themeSelect.addEventListener('change', function () {
                root.setAttribute('data-theme', themeSelect.value);
                localStorage.setItem('library-theme', themeSelect.value);
                window.location.reload();
            });

            syncThemeSelect();
        })();

        (function () {
            const openBtn = document.getElementById('openNotificationsBtn');
            const closeBtn = document.getElementById('closeNotificationsBtn');
            const overlay = document.getElementById('notificationOverlay');
            const selectAllBtn = document.getElementById('selectAllNotificationsBtn');
            const selectedContainer = document.getElementById('selectedNotificationsContainer');
            const dismissForm = document.getElementById('dismissSelectedNotificationsForm');
            const selectors = Array.from(document.querySelectorAll('[data-notification-selector]'));

            function syncSelectedNotifications() {
                if (!selectedContainer) {
                    return;
                }

                selectedContainer.innerHTML = '';

                selectors
                    .filter((checkbox) => checkbox.checked)
                    .forEach((checkbox) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'notification_keys[]';
                        input.value = checkbox.value;
                        selectedContainer.appendChild(input);
                    });
            }

            function setNotificationPanel(open) {
                if (!overlay || !openBtn) {
                    return;
                }

                overlay.classList.toggle('is-open', open);
                openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.style.overflow = open ? 'hidden' : '';
            }

            if (openBtn) {
                openBtn.addEventListener('click', function () {
                    setNotificationPanel(true);
                });
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    setNotificationPanel(false);
                });
            }

            if (overlay) {
                overlay.addEventListener('click', function (event) {
                    if (event.target === overlay) {
                        setNotificationPanel(false);
                    }
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setNotificationPanel(false);
                }
            });

            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', function () {
                    const shouldSelectAll = selectors.some((checkbox) => !checkbox.checked);
                    selectors.forEach((checkbox) => {
                        checkbox.checked = shouldSelectAll;
                    });
                    syncSelectedNotifications();
                });
            }

            selectors.forEach((checkbox) => {
                checkbox.addEventListener('change', syncSelectedNotifications);
            });

            if (dismissForm) {
                dismissForm.addEventListener('submit', async function (event) {
                    syncSelectedNotifications();

                    if (!selectedContainer.children.length) {
                        event.preventDefault();
                        return;
                    }

                    const confirmed = await window.libraryUI.confirm(@js(__('Clear the selected notifications from the dashboard?')), {
                        title: @js(__('Clear Notifications')),
                        confirmLabel: @js(__('Clear Selected')),
                        cancelLabel: @js(__('Cancel')),
                    });

                    if (!confirmed) {
                        event.preventDefault();
                    }
                });
            }
        })();

        (function () {
            const toggle = document.getElementById('dashboardMenuToggle');
            const sidebar = document.getElementById('dashboardSidebar');
            const overlay = document.getElementById('dashboardSidebarOverlay');
            const setOpen = (open) => {
                sidebar?.classList.toggle('is-open', open);
                overlay?.classList.toggle('is-open', open);
                toggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.style.overflow = open ? 'hidden' : '';
            };
            toggle?.addEventListener('click', () => setOpen(!sidebar?.classList.contains('is-open')));
            overlay?.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });
        })();

        const ctx = document.getElementById('salesChart')?.getContext('2d');
        if (ctx) {
            const gradient = ctx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(111, 16, 40, 0.28)');
            gradient.addColorStop(1, 'rgba(111, 16, 40, 0.04)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($months ?? []),
                    datasets: [{
                        label: @json(__('Revenue')),
                        data: @json($totals ?? []),
                        borderColor: '#6f1028',
                        borderWidth: 3,
                        fill: true,
                        backgroundColor: gradient,
                        pointBackgroundColor: '#6f1028',
                        pointBorderColor: '#f8fafc',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        tension: 0.35,
                        cubicInterpolationMode: 'monotone'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            grid: { color: 'rgba(148, 163, 184, 0.22)' },
                            ticks: { color: '#66707d' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#66707d' }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
