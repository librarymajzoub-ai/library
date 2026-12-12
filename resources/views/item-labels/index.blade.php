<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@500;700;800&family=Manrope:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            const storedTheme = localStorage.getItem('library-theme');
            document.documentElement.setAttribute('data-theme', storedTheme || 'dark');
        })();
    </script>
    <style>
        :root {
            --bg: #f7f3ec;
            --surface: rgba(255, 252, 246, 0.76);
            --surface-strong: #fffdf8;
            --ink: #1f2937;
            --muted: #6b7280;
            --line: rgba(120, 113, 108, 0.16);
            --accent: #b45309;
            --accent-strong: #7c2d12;
            --accent-soft: rgba(245, 158, 11, 0.14);
            --success-soft: rgba(22, 163, 74, 0.12);
            --shadow: 0 24px 60px rgba(120, 53, 15, 0.12);
        }

        html[data-theme="dark"] {
            --bg: #081018;
            --surface: rgba(17, 24, 39, 0.82);
            --surface-strong: #111827;
            --ink: #f8fafc;
            --muted: #a8b3c4;
            --line: rgba(148, 163, 184, 0.16);
            --accent: #38bdf8;
            --accent-strong: #dbeafe;
            --accent-soft: rgba(56, 189, 248, 0.16);
            --success-soft: rgba(34, 197, 94, 0.14);
            --shadow: 0 24px 60px rgba(2, 8, 23, 0.28);
        }

        html[data-theme="gray"] {
            --bg: #e7edf4;
            --surface: rgba(248, 250, 252, 0.88);
            --surface-strong: #f8fafc;
            --ink: #17212f;
            --muted: #5f6e80;
            --line: rgba(100, 116, 139, 0.18);
            --accent: #475569;
            --accent-strong: #1e293b;
            --accent-soft: rgba(100, 116, 139, 0.12);
            --success-soft: rgba(22, 163, 74, 0.12);
            --shadow: 0 24px 60px rgba(100, 116, 139, 0.12);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            color: var(--ink);
            font-family: 'Manrope', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(251, 191, 36, 0.26), transparent 28%),
                radial-gradient(circle at bottom right, rgba(180, 83, 9, 0.16), transparent 24%),
                linear-gradient(135deg, var(--bg) 0%, color-mix(in srgb, var(--bg) 82%, white) 52%, color-mix(in srgb, var(--bg) 90%, #d6dee8) 100%);
        }

        html[data-theme="dark"] body {
            background:
                radial-gradient(circle at top left, rgba(56, 189, 248, 0.22), transparent 28%),
                radial-gradient(circle at bottom right, rgba(37, 99, 235, 0.16), transparent 24%),
                linear-gradient(135deg, #081018 0%, #0f172a 52%, #111827 100%);
        }

        html[data-theme="dark"] .hero-card,
        html[data-theme="dark"] .panel-card,
        html[data-theme="dark"] .table-shell,
        html[data-theme="dark"] .selection-panel,
        html[data-theme="dark"] .empty-state {
            background: rgba(15, 23, 42, 0.88);
            border-color: rgba(96, 165, 250, 0.16);
        }

        html[data-theme="dark"] .hero-card::after {
            background:
                linear-gradient(120deg, rgba(255,255,255,0.05), transparent 44%),
                repeating-linear-gradient(
                    90deg,
                    transparent 0,
                    transparent 23px,
                    rgba(96, 165, 250, 0.03) 24px
                );
        }

        html[data-theme="dark"] .eyebrow,
        html[data-theme="dark"] .status-chip,
        html[data-theme="dark"] .action-link {
            background: rgba(96, 165, 250, 0.12);
            border-color: rgba(96, 165, 250, 0.18);
            color: #dbeafe;
        }

        html[data-theme="dark"] .action-button {
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
            box-shadow: 0 18px 30px rgba(59, 130, 246, 0.22);
        }

        html[data-theme="dark"] thead th {
            background: rgba(2, 6, 23, 0.82);
            color: #cbd5e1;
            border-bottom-color: rgba(148, 163, 184, 0.14);
        }

        html[data-theme="dark"] tbody td {
            border-bottom-color: rgba(148, 163, 184, 0.1);
            color: #f8fafc;
        }

        html[data-theme="dark"] .item-meta,
        html[data-theme="dark"] .helper-copy,
        html[data-theme="dark"] .section-copy,
        html[data-theme="dark"] .stat-copy,
        html[data-theme="dark"] .stat-label {
            color: #94a3b8;
        }

        html[data-theme="dark"] .copies-input {
            background: rgba(2, 6, 23, 0.82);
            border-color: rgba(96, 165, 250, 0.16);
            color: #f8fafc;
        }

        html[data-theme="dark"] .copies-input::placeholder {
            color: #94a3b8;
        }

        html[data-theme="dark"] .flash-alert {
            border-color: rgba(96, 165, 250, 0.16);
            background: rgba(96, 165, 250, 0.12);
            color: #dbeafe;
        }

        html[data-theme="dark"] .danger-alert,
        html[data-theme="dark"] .selection-remove-btn {
            border-color: rgba(96, 165, 250, 0.16);
            background: rgba(30, 41, 59, 0.82);
            color: #dbeafe;
        }

        html[data-theme="gray"] body {
            background:
                radial-gradient(circle at top left, rgba(148, 163, 184, 0.18), transparent 28%),
                radial-gradient(circle at bottom right, rgba(71, 85, 105, 0.12), transparent 24%),
                linear-gradient(135deg, #eef2f7 0%, #e4ebf3 52%, #dbe4ee 100%);
        }


        .page-shell {
            max-width: 1280px;
            margin: 0 auto;
            padding: 48px 20px 64px;
        }

        .hero-card,
        .panel-card {
            background: var(--surface);
            border: 1px solid rgba(255, 255, 255, 0.55);
            box-shadow: var(--shadow);
            backdrop-filter: blur(20px);
        }

        .hero-card {
            border-radius: 28px;
            overflow: hidden;
            position: relative;
            padding: 34px;
        }

        .hero-card::after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(120deg, rgba(255,255,255,0.16), transparent 44%),
                repeating-linear-gradient(
                    90deg,
                    transparent 0,
                    transparent 23px,
                    rgba(124, 45, 18, 0.03) 24px
                );
            pointer-events: none;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(255,255,255,0.55);
            color: var(--accent-strong);
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 9px;
            height: 9px;
            border-radius: 999px;
            background: linear-gradient(135deg, #f59e0b, #b45309);
            box-shadow: 0 0 0 6px rgba(245, 158, 11, 0.14);
        }

        .hero-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(2.2rem, 5vw, 4rem);
            line-height: 0.94;
            margin: 20px 0 14px;
            max-width: 760px;
        }

        .hero-copy {
            max-width: 720px;
            font-size: 1rem;
            color: var(--muted);
            line-height: 1.8;
            margin-bottom: 0;
        }

        .top-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 26px;
        }

        .action-link,
        .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 16px;
            text-decoration: none;
            padding: 12px 18px;
            font-weight: 700;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .action-link:hover,
        .action-button:hover {
            transform: translateY(-2px);
        }

        .action-link {
            color: var(--ink);
            background: rgba(255,255,255,0.72);
            border: 1px solid rgba(120, 113, 108, 0.14);
        }

        .action-button {
            color: #fff;
            border: none;
            background: linear-gradient(135deg, #b45309, #7c2d12);
            box-shadow: 0 18px 30px rgba(124, 45, 18, 0.18);
        }

        .stats-grid {
            margin-top: 24px;
        }

        .stat-tile {
            height: 100%;
            padding: 22px;
            border-radius: 22px;
        }

        .stat-label {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: var(--muted);
            margin-bottom: 12px;
        }

        .stat-value {
            font-family: 'Syne', sans-serif;
            font-size: 2rem;
            line-height: 1;
            margin-bottom: 6px;
        }

        .stat-copy {
            color: var(--muted);
            margin: 0;
            font-size: 0.9rem;
        }

        .panel-card {
            border-radius: 24px;
            padding: 28px;
        }

        .section-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.5rem;
            margin: 0 0 8px;
        }

        .section-copy {
            color: var(--muted);
            margin: 0;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 24px;
        }

        .status-chip {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 8px 12px;
            background: rgba(255,255,255,0.65);
            color: var(--accent-strong);
            font-size: 0.78rem;
            font-weight: 700;
        }

        .table-shell {
            border: 1px solid var(--line);
            border-radius: 20px;
            overflow: hidden;
            background: rgba(255,255,255,0.55);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            color: var(--muted);
            padding: 16px 18px;
            background: rgba(255,255,255,0.74);
            border-bottom: 1px solid var(--line);
        }

        tbody td {
            padding: 16px 18px;
            border-bottom: 1px solid rgba(120, 113, 108, 0.1);
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .item-name {
            font-weight: 700;
        }

        .item-meta {
            color: var(--muted);
            font-size: 0.86rem;
            margin-top: 4px;
        }

        .mono {
            font-family: 'DM Mono', monospace;
            font-size: 0.94rem;
        }

        .copies-input {
            width: 90px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: rgba(255,255,255,0.86);
            padding: 10px 12px;
            text-align: center;
            font-weight: 700;
        }

        .empty-state {
            border: 1px dashed rgba(120, 113, 108, 0.26);
            border-radius: 20px;
            padding: 26px;
            background: rgba(255,255,255,0.5);
            color: #4b5563;
        }

        .flash-alert {
            margin-bottom: 22px;
            border-radius: 18px;
            border: 1px solid rgba(22, 163, 74, 0.16);
            background: var(--success-soft);
            color: #166534;
            padding: 16px 18px;
            font-weight: 700;
        }

        .danger-alert {
            margin-bottom: 22px;
            border-radius: 18px;
            border: 1px solid rgba(220, 38, 38, 0.14);
            background: rgba(254, 242, 242, 0.8);
            color: #991b1b;
            padding: 16px 18px;
            font-weight: 700;
        }

        .helper-copy {
            margin: 14px 0 0;
            color: var(--muted);
            font-size: 0.9rem;
        }

        .selection-panel {
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 22px;
            background: rgba(255,255,255,0.5);
        }

        .selection-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 16px;
        }

        .selection-remove-btn {
            border: 1px solid rgba(220, 38, 38, 0.14);
            background: rgba(254, 242, 242, 0.88);
            color: #991b1b;
            border-radius: 12px;
            padding: 8px 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .search-results {
            margin-top: 14px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: rgba(255,255,255,0.56);
            overflow: hidden;
        }

        .search-results:empty {
            display: none;
        }

        .search-result-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 14px 16px;
            border-bottom: 1px solid rgba(120, 113, 108, 0.1);
        }

        .search-result-row:last-child {
            border-bottom: none;
        }

        .search-result-meta {
            color: var(--muted);
            font-size: 0.84rem;
            margin-top: 4px;
        }

        .search-result-action {
            border: none;
            border-radius: 12px;
            padding: 10px 14px;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, #b45309, #7c2d12);
            white-space: nowrap;
        }

        .search-result-action[disabled] {
            cursor: default;
            opacity: 0.6;
        }

        html[data-theme="dark"] .search-results {
            background: rgba(15, 23, 42, 0.88);
            border-color: rgba(96, 165, 250, 0.16);
        }

        html[data-theme="dark"] .search-result-row {
            border-bottom-color: rgba(148, 163, 184, 0.1);
        }

        html[data-theme="dark"] .search-result-action {
            background: linear-gradient(135deg, #3b82f6, #60a5fa);
        }

        @media (max-width: 991px) {
            .section-head {
                flex-direction: column;
            }

            .table-shell {
                overflow-x: auto;
            }

            .selection-panel-head {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
@php
    $missingCount = $missingBooks->count() + $missingStationeries->count();
    $generatedCount = $generatedItems->count();
    $printableCount = $printableItems->count();
    $generatedLabelLookup = collect($generatedLabelKeys ?? [])->flip();
    $printableCatalog = $printableItems->values()->map(fn ($item) => [
        'label' => $item['type'] . ':' . $item['id'],
        'id' => $item['id'],
        'type' => $item['type'],
        'name' => $item['name'],
        'code' => $item['code'],
        'sale_price' => $item['sale_price'],
        'sale_price_display' => '$' . number_format((float) ($item['sale_price'] ?? 0), 3),
        'unit_name' => $item['unit_name'] ?? 'Pcs',
        'unit_multiplier' => $item['unit_multiplier'] ?? 1,
        'units' => collect($item['units'] ?? [])->map(fn ($unit) => [
            'name' => $unit['name'] ?? 'Pcs',
            'multiplier' => (int) ($unit['multiplier'] ?? 1),
            'sale_price' => (float) ($unit['sale_price'] ?? 0),
            'sale_price_display' => '$' . number_format((float) ($unit['sale_price'] ?? 0), 3),
        ])->values(),
        'subcategory' => $item['subcategory'],
        'quantity' => (int) $item['quantity'],
    ]);
@endphp

<div class="page-shell">
    <div class="hero-card mb-4">
        <span class="eyebrow">Dashboard Tool</span>
        <h1 class="hero-title">Generate clean item codes once, then print labels your scanner can read.</h1>
        <p class="hero-copy">
            This studio looks for books and stationery records with an empty code, assigns a unique random code only one time,
            and lets you reprint labels any time later because the generated code stays saved on the item itself.
        </p>
        <div class="top-actions">
            <a href="{{ route('dashboard') }}" class="action-link">Back to Dashboard</a>
            <form action="{{ route('item-labels.generate-missing') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="action-button">Generate Missing Codes</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="flash-alert">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="danger-alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="row g-4 stats-grid mb-4">
        <div class="col-lg-4">
            <div class="panel-card stat-tile">
                <div class="stat-label">Items Missing Codes</div>
                <div class="stat-value">{{ $missingCount }}</div>
                <p class="stat-copy">These products still need a generated identifier before they can be labeled.</p>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="panel-card stat-tile">
                <div class="stat-label">Books Without Codes</div>
                <div class="stat-value">{{ $missingBooks->count() }}</div>
                <p class="stat-copy">Books waiting for their first unique scanner code.</p>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="panel-card stat-tile">
                <div class="stat-label">Printable Coded Items</div>
                <div class="stat-value">{{ $printableCount }}</div>
                <p class="stat-copy">All items with saved codes can be printed again whenever you need new labels.</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-6">
            <section class="panel-card h-100">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">Books Missing a Code</h2>
                        <p class="section-copy">Only records with an empty code appear here.</p>
                    </div>
                    <span class="status-chip">{{ $missingBooks->count() }} pending</span>
                </div>

                @if($missingBooks->isEmpty())
                    <div class="empty-state">Every book already has a code saved.</div>
                @else
                    <div class="table-shell">
                        <table>
                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Subcategory</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($missingBooks as $book)
                                    <tr>
                                        <td>
                                            <div class="item-name">{{ $book->title }}</div>
                                            <div class="item-meta">Book #{{ $book->id }}</div>
                                        </td>
                                        <td>{{ $book->subcategory->name ?? 'Book' }}</td>
                                        <td class="mono">{{ number_format((float) $book->quantity, 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-xl-6">
            <section class="panel-card h-100">
                <div class="section-head">
                    <div>
                        <h2 class="section-title">Stationery Missing a Code</h2>
                        <p class="section-copy">Generate once and keep the identifier permanent.</p>
                    </div>
                    <span class="status-chip">{{ $missingStationeries->count() }} pending</span>
                </div>

                @if($missingStationeries->isEmpty())
                    <div class="empty-state">Every stationery item already has a code saved.</div>
                @else
                    <div class="table-shell">
                        <table>
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Subcategory</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($missingStationeries as $item)
                                    <tr>
                                        <td>
                                            <div class="item-name">{{ $item->name }}</div>
                                            <div class="item-meta">Stationery #{{ $item->id }}</div>
                                        </td>
                                        <td>{{ $item->subcategory->name ?? 'Stationery' }}</td>
                                        <td class="mono">{{ number_format((float) $item->quantity, 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>

    @if($generatedCount > 0)
        <section class="panel-card mt-4">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Latest Generated Batch</h2>
                    <p class="section-copy">These items just received new saved codes in the latest generation step.</p>
                </div>
                <span class="status-chip">{{ $generatedCount }} new</span>
            </div>

            <div class="table-shell">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Code</th>
                            <th>Sale Price</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($generatedItems as $item)
                            <tr>
                                <td>
                                    <div class="item-name">{{ $item['name'] }}</div>
                                    <div class="item-meta">{{ $item['subcategory'] }}</div>
                                </td>
                                <td class="text-capitalize">{{ $item['type'] }}</td>
                                <td class="mono">{{ $item['code'] }}</td>
                                <td class="mono">${{ number_format((float) ($item['sale_price'] ?? 0), 3) }}</td>
                                <td class="mono">{{ number_format((float) $item['quantity'], 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="panel-card mt-4">
        <div class="section-head">
            <div>
                <h2 class="section-title">Print Saved Labels</h2>
                <p class="section-copy">Choose any item that already has a saved code and print labels again whenever you need.</p>
            </div>
            <span class="status-chip">{{ $printableCount }} available</span>
        </div>

        <form class="mb-4" id="labelSearchForm">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Search Saved Codes</label>
                    <input type="text" value="" id="labelSearchInput" class="copies-input" style="width: 100%; text-align: left;" placeholder="Search by code or item name..." autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-scan-target>
                </div>
                <div class="col-lg-2">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Category</label>
                    <select id="labelCategoryFilter" class="copies-input" style="width: 100%; text-align: left;">
                        <option value="">All Categories</option>
                        <option value="book">Books</option>
                        <option value="book_collection">Book Collections</option>
                        <option value="stationery">Stationery</option>
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Subcategory</label>
                    <select id="labelSubcategoryFilter" class="copies-input" style="width: 100%; text-align: left;">
                        <option value="">All Subcategories</option>
                    </select>
                </div>
                <div class="col-lg-3">
                    <div class="top-actions mt-0">
                        <button type="submit" class="action-button">Add Item</button>
                        <button type="button" class="action-button" id="selectAllFilteredLabelsBtn">Select All Results</button>
                        <button type="button" class="action-link" id="labelSearchReset">Clear Search</button>
                    </div>
                </div>
            </div>
            <div id="labelSearchMatches" class="search-results mt-3"></div>
        </form>

        @if($printableItems->isEmpty())
            <div class="empty-state">
                No saved coded items are available yet. Generate missing codes first.
            </div>
        @else
            <form action="{{ route('item-labels.print') }}" method="POST" id="labelPrintForm">
                @csrf
                <input type="hidden" name="selection" id="labelPrintSelection" value="[]">
                <section class="selection-panel mb-4" id="selectedLabelsPanel">
                    <div class="selection-panel-head">
                        <div>
                            <div class="section-title" style="font-size: 1.1rem; margin-bottom: 4px;">Selected Labels To Print</div>
                            <p class="section-copy mb-0">Search individually or select every result from a category and subcategory.</p>
                        </div>
                        <div class="d-flex gap-2 align-items-center flex-wrap justify-content-end">
                            <span class="status-chip" id="selectedLabelsCount">0 selected</span>
                            <button type="button" class="selection-remove-btn" id="clearSelectedLabelsBtn">Clear All</button>
                        </div>
                    </div>
                    <div id="selectedLabelsEmpty" class="empty-state" style="padding: 18px 20px;">
                        No labels selected yet. Search for a product to add it to the print list.
                    </div>
                    <div class="table-shell" id="selectedLabelsTableShell" style="display: none;">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 72px;">Print</th>
                                    <th>Item</th>
                                    <th>Type</th>
                                    <th>Code</th>
                                    <th>Unit</th>
                                    <th>Sale Price</th>
                                    <th>Stock</th>
                                    <th>Copies</th>
                                    <th style="width: 90px;">Remove</th>
                                </tr>
                            </thead>
                            <tbody id="selectedLabelsBody"></tbody>
                        </table>
                    </div>
                    <div id="labelSearchFeedback" class="helper-copy"></div>
                </section>

                <p class="helper-copy">Only checked rows are sent for printing, which keeps large label batches below PHP input limits.</p>

                <div class="row g-3 align-items-end mt-1">
                    <div class="col-lg-4">
                        <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Print Layout</label>
                        <select name="layout" class="copies-input" style="width: 100%; text-align: left;">
                            <option value="classic">Classic Sticker Sheet</option>
                            <option value="card">Card Layout</option>
                            <option value="xp-365b">XP-365B 40mm x 25mm</option>
                            <option value="xp-365b-2up">30*10</option>
                            <option value="cm-5-8x4">5.8 x 4 cm</option>
                        </select>
                        <p class="helper-copy mb-0">
                            Thermal layouts must print at 100% scale with 1 page per sheet. The 30*10 option prints one 30mm x 10mm sticker per page.
                        </p>
                    </div>
                    <div class="col-lg-4">
                        <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Label Content</label>
                        <select name="content_mode" class="copies-input" style="width: 100%; text-align: left;">
                            <option value="barcode">Barcode</option>
                            <option value="price">Name + Sale Price</option>
                        </select>
                        <p class="helper-copy mb-0">
                            Choose whether the printout shows scanner barcodes or item names with prices.
                        </p>
                    </div>
                </div>

                <div class="top-actions mt-4">
                    <button type="submit" class="action-button">Open Print Labels</button>
                </div>
            </form>
        @endif
    </section>

    <section class="panel-card mt-4">
        <div class="section-head">
            <div>
                <h2 class="section-title">Print Custom Price Label</h2>
                <p class="section-copy">Type your own price without adding a saved product, label name, or barcode.</p>
            </div>
            <span class="status-chip">Price Only</span>
        </div>

        <form action="{{ route('item-labels.print') }}" method="POST">
            @csrf
            <input type="hidden" name="custom_label" value="1">
            <input type="hidden" name="content_mode" value="price">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Price</label>
                    <input type="number" name="custom_sale_price" class="copies-input" style="width: 100%;" min="0" max="999999" step="0.0001" value="0.000" required>
                </div>
                <div class="col-lg-3">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Unit</label>
                    <select name="custom_unit_name" class="copies-input" style="width: 100%; text-align: left;">
                        <option value="Pcs">Pcs</option>
                        <option value="Pack">Pack</option>
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Copies</label>
                    <input type="number" name="custom_copies" class="copies-input" style="width: 100%;" min="1" max="500" value="1" required>
                </div>
                <div class="col-lg-3">
                    <label class="field-label mb-2 d-block" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--muted);">Layout</label>
                    <select name="layout" class="copies-input" style="width: 100%; text-align: left;">
                        <option value="xp-365b">XP-365B 40mm x 25mm</option>
                        <option value="cm-5-8x4">5.8 x 4 cm</option>
                        <option value="xp-365b-2up">30*10</option>
                        <option value="classic">Classic Sticker Sheet</option>
                        <option value="card">Card Layout</option>
                    </select>
                </div>
            </div>
            <div class="top-actions mt-4">
                <button type="submit" class="action-button">Open Price Label</button>
            </div>
        </form>
    </section>
</div>
<script>
    (function () {
        const form = document.getElementById('labelPrintForm');
        const selectionField = document.getElementById('labelPrintSelection');
        const contentModeSelect = form?.querySelector('select[name="content_mode"]');
        const searchForm = document.getElementById('labelSearchForm');
        const searchInput = document.getElementById('labelSearchInput');
        const searchResetButton = document.getElementById('labelSearchReset');
        const categoryFilter = document.getElementById('labelCategoryFilter');
        const subcategoryFilter = document.getElementById('labelSubcategoryFilter');
        const selectAllFilteredLabelsBtn = document.getElementById('selectAllFilteredLabelsBtn');
        const searchMatches = document.getElementById('labelSearchMatches');
        const searchFeedback = document.getElementById('labelSearchFeedback');
        const selectedLabelsBody = document.getElementById('selectedLabelsBody');
        const selectedLabelsCount = document.getElementById('selectedLabelsCount');
        const selectedLabelsEmpty = document.getElementById('selectedLabelsEmpty');
        const selectedLabelsTableShell = document.getElementById('selectedLabelsTableShell');
        const clearSelectedLabelsBtn = document.getElementById('clearSelectedLabelsBtn');
        const storageKey = 'library:item-labels:selection';
        const printableCatalog = @json($printableCatalog);
        const initialGeneratedSelection = @json($generatedLabelKeys ?? []);
        const catalogByLabel = new Map(printableCatalog.map((item) => [item.label, item]));

        // This page uses a standalone layout, so capture keyboard-wedge scanners here.
        // Wait for the complete fast burst before filling the search field so the first
        // character is not lost when a scan begins on the page background.
        const scannerBurst = { target: null, originalValue: '', keys: '', startedAt: 0, lastKeyAt: 0, timer: null };
        const resetScannerBurst = () => {
            if (scannerBurst.timer) window.clearTimeout(scannerBurst.timer);
            scannerBurst.target = null;
            scannerBurst.originalValue = '';
            scannerBurst.keys = '';
            scannerBurst.startedAt = 0;
            scannerBurst.lastKeyAt = 0;
            scannerBurst.timer = null;
        };
        const isScannerBurst = (now) => scannerBurst.keys.length >= 8
            && now - scannerBurst.startedAt <= 1000
            && now - scannerBurst.lastKeyAt <= 180;
        const deliverScannerBurst = () => {
            const code = scannerBurst.keys.trim();
            const source = scannerBurst.target;
            const originalValue = scannerBurst.originalValue;
            resetScannerBurst();

            if (!code || !searchInput) return;
            if (source instanceof HTMLInputElement && source !== searchInput) {
                source.value = originalValue;
                source.dispatchEvent(new Event('input', { bubbles: true }));
            }

            searchInput.value = code;
            searchInput.dispatchEvent(new Event('input', { bubbles: true }));
            searchInput.focus({ preventScroll: true });
            searchForm?.requestSubmit();
        };

        document.addEventListener('keydown', function (event) {
            const target = event.target;
            if (!(target instanceof Element)) {
                resetScannerBurst();
                return;
            }

            const isAllowedTarget = target === searchInput
                || target === document.body
                || target === document.documentElement;
            if (!isAllowedTarget) {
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

            // A page-level shortcut can focus the search input after the first
            // character. A scanner burst must survive that target transition.
            const continuesBurst = scannerBurst.keys !== '' && now - scannerBurst.lastKeyAt <= 75;
            if (!continuesBurst) {
                resetScannerBurst();
                scannerBurst.target = target;
                scannerBurst.originalValue = target instanceof HTMLInputElement ? target.value : '';
                scannerBurst.startedAt = now;
            }

            scannerBurst.keys += event.key;
            scannerBurst.lastKeyAt = now;
            if (scannerBurst.keys.length >= 8) {
                if (scannerBurst.timer) window.clearTimeout(scannerBurst.timer);
                scannerBurst.timer = window.setTimeout(() => {
                    if (isScannerBurst(Date.now())) deliverScannerBurst();
                }, 140);
            }
        }, true);

        if (!form || !selectionField) {
            return;
        }

        let selectedEntries = [];

        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const arabicDigitToAscii = (character) => String(character.charCodeAt(0) - 0x0660);
        const easternArabicDigitToAscii = (character) => String(character.charCodeAt(0) - 0x06F0);

        const normalizeArabicSearchCharacters = (value) => String(value ?? '')
            .replace(/[\u0660-\u0669]/gu, arabicDigitToAscii)
            .replace(/[\u06F0-\u06F9]/gu, easternArabicDigitToAscii)
            .replace(/[\u0623\u0625\u0622\u0671]/gu, '\u0627')
            .replace(/[\u0649\u0626]/gu, '\u064A')
            .replace(/\u0624/gu, '\u0648')
            .replace(/\u0629/gu, '\u0647')
            .replace(/[\u064B-\u065F\u0670\u06D6-\u06ED]/gu, '');

        const normalizeSearchValue = (value) => normalizeArabicSearchCharacters(
            String(value ?? '').normalize('NFKC').toLowerCase()
        )
            .replace(/[^\p{L}\p{N}]+/gu, ' ')
            .trim()
            .replace(/\s+/gu, ' ');

        const getDefaultCopies = (label) => (
            Math.max(1, parseInt(catalogByLabel.get(label)?.quantity || 1, 10) || 1)
        );

        const isPriceContentMode = () => contentModeSelect?.value === 'price';

        const getInitialCopies = (label) => (
            isPriceContentMode() ? 1 : getDefaultCopies(label)
        );

        const getUnits = (item) => (Array.isArray(item?.units) && item.units.length)
            ? item.units
            : [{ name: 'Pcs', multiplier: 1, sale_price: item?.sale_price || 0, sale_price_display: item?.sale_price_display || '$0.000' }];

        const isBaseUnitName = (unitName) => ['piece', 'pieces', 'pcs'].includes(String(unitName || '').trim().toLowerCase());
        const combinedPcsPackUnitName = 'Pcs + Pack';

        const getPackUnit = (item) => getUnits(item)
            .find((unit) => String(unit.name || '').trim().toLowerCase() === 'pack');

        const getBaseUnit = (item) => getUnits(item)
            .find((unit) => isBaseUnitName(unit.name)) || getUnits(item)[0];

        const getSelectedUnit = (item, unitName) => {
            const units = getUnits(item);
            if (unitName === combinedPcsPackUnitName) {
                if (!getPackUnit(item)) {
                    return getBaseUnit(item);
                }

                return {
                    name: combinedPcsPackUnitName,
                    sale_price_display: `${getBaseUnit(item)?.sale_price_display || '$0.000'} / ${getPackUnit(item)?.sale_price_display || '$0.000'}`,
                };
            }

            if (isBaseUnitName(unitName)) {
                return getBaseUnit(item);
            }

            return units.find((unit) => unit.name === unitName) || units[0];
        };

        const getSelectableUnits = (item) => {
            const units = getUnits(item);
            return getPackUnit(item)
                ? [...units, { name: combinedPcsPackUnitName, multiplier: 1 }]
                : units;
        };

        const renderUnitOptions = (item, selectedUnitName) => getSelectableUnits(item).map((unit) => {
            const suffix = unit.name === combinedPcsPackUnitName
                ? ''
                : (parseInt(unit.multiplier || 1, 10) > 1 ? ` (${unit.multiplier} pcs)` : '');
            return `<option value="${escapeHtml(unit.name)}" ${unit.name === selectedUnitName ? 'selected' : ''}>${escapeHtml(unit.name + suffix)}</option>`;
        }).join('');

        const buildSelection = () => selectedEntries
            .filter((entry) => entry.selected !== false)
            .map((entry) => ({
                label: entry.label,
                copies: isPriceContentMode() ? 1 : Math.max(1, parseInt(entry.copies || 1, 10) || 1),
                unit_name: entry.unit_name || 'Pcs',
            }));

        const persistSelection = () => {
            window.sessionStorage.setItem(storageKey, JSON.stringify(selectedEntries));
        };

        const clearSelectedLabels = () => {
            selectedEntries = [];
            persistSelection();
            renderSelectedLabels();

            if (searchFeedback) {
                searchFeedback.textContent = 'All selected labels were removed.';
            }
        };

        const renderSelectedLabels = () => {
            if (!selectedLabelsBody || !selectedLabelsCount || !selectedLabelsEmpty || !selectedLabelsTableShell) {
                return;
            }

            const selection = selectedEntries;
            const checkedCount = selection.filter((entry) => entry.selected !== false).length;
            selectedLabelsCount.textContent = `${checkedCount} selected`;

            if (selection.length === 0) {
                selectedLabelsBody.innerHTML = '';
                selectedLabelsEmpty.style.display = '';
                selectedLabelsTableShell.style.display = 'none';
                return;
            }

            selectedLabelsEmpty.style.display = 'none';
            selectedLabelsTableShell.style.display = '';

            selectedLabelsBody.innerHTML = selection.map((entry) => {
                const item = catalogByLabel.get(entry.label);
                const name = item?.name || entry.label;
                const code = item?.code || '';
                const type = item?.type || '';
                const quantity = item?.quantity ?? '';
                const selectedUnit = getSelectedUnit(item, entry.unit_name || 'Pcs');
                const salePrice = selectedUnit?.sale_price_display || item?.sale_price_display || '$0.000';

                return `
                    <tr>
                        <td>
                            <input
                                type="checkbox"
                                style="transform: scale(1.2);"
                                ${entry.selected !== false ? 'checked' : ''}
                                data-selected-toggle="${entry.label}"
                            >
                        </td>
                        <td><div class="item-name">${escapeHtml(name)}</div></td>
                        <td class="text-capitalize">${escapeHtml(type)}</td>
                        <td class="mono">${escapeHtml(code)}</td>
                        <td>
                            <select class="copies-input" style="width: 130px; text-align: left;" data-selected-unit="${entry.label}">
                                ${renderUnitOptions(item, selectedUnit?.name || 'Pcs')}
                            </select>
                        </td>
                        <td class="mono">${escapeHtml(salePrice)}</td>
                        <td class="mono">${escapeHtml(quantity)}</td>
                        <td>
                            <input
                                type="number"
                                class="copies-input"
                                min="1"
                                value="${isPriceContentMode() ? 1 : entry.copies}"
                                data-selected-copies="${entry.label}"
                            >
                        </td>
                        <td>
                            <button type="button" class="selection-remove-btn" data-remove-label="${entry.label}">Remove</button>
                        </td>
                    </tr>
                `;
            }).join('');

            selectedLabelsBody.querySelectorAll('[data-remove-label]').forEach((button) => {
                button.addEventListener('click', function () {
                    const key = this.dataset.removeLabel;

                    selectedEntries = selectedEntries.filter((entry) => entry.label !== key);
                    persistSelection();
                    renderSelectedLabels();
                });
            });

            selectedLabelsBody.querySelectorAll('[data-selected-toggle]').forEach((input) => {
                input.addEventListener('change', function () {
                    const key = this.dataset.selectedToggle;
                    const selected = this.checked;

                    selectedEntries = selectedEntries.map((entry) => (
                        entry.label === key ? { ...entry, selected } : entry
                    ));

                    persistSelection();
                    renderSelectedLabels();
                });
            });

            selectedLabelsBody.querySelectorAll('[data-selected-copies]').forEach((input) => {
                input.addEventListener('input', function () {
                    const key = this.dataset.selectedCopies;
                    const copies = Math.max(1, parseInt(this.value || '1', 10) || 1);

                    selectedEntries = selectedEntries.map((entry) => (
                        entry.label === key ? { ...entry, copies } : entry
                    ));

                    persistSelection();
                });
            });

            selectedLabelsBody.querySelectorAll('[data-selected-unit]').forEach((input) => {
                input.addEventListener('change', function () {
                    const key = this.dataset.selectedUnit;
                    const unitName = this.value || 'Pcs';

                    selectedEntries = selectedEntries.map((entry) => (
                        entry.label === key ? { ...entry, unit_name: unitName } : entry
                    ));

                    persistSelection();
                    renderSelectedLabels();
                });
            });
        };

        const restoreSelection = () => {
            const stored = window.sessionStorage.getItem(storageKey);

            if (!stored) {
                selectedEntries = initialGeneratedSelection
                    .filter((label) => catalogByLabel.has(label))
                    .map((label) => ({
                        label,
                        copies: getInitialCopies(label),
                        unit_name: 'Pcs',
                        selected: true,
                    }));
                persistSelection();
                renderSelectedLabels();
                return;
            }

            let selection = [];

            try {
                selection = JSON.parse(stored);
            } catch (error) {
                window.sessionStorage.removeItem(storageKey);
                persistSelection();
                renderSelectedLabels();
                return;
            }

            if (!Array.isArray(selection)) {
                window.sessionStorage.removeItem(storageKey);
                persistSelection();
                renderSelectedLabels();
                return;
            }

            const selectionMap = new Map(
                selection
                .filter((entry) => entry && typeof entry.label === 'string')
                .map((entry) => [entry.label, {
                    copies: Math.max(1, parseInt(entry.copies || 1, 10) || 1),
                    unit_name: typeof entry.unit_name === 'string' ? entry.unit_name : 'Pcs',
                    selected: entry.selected !== false,
                }])
            );

            selectedEntries = Array.from(selectionMap.entries())
                .filter(([label]) => catalogByLabel.has(label))
                .map(([label, payload]) => ({
                    label,
                    copies: payload.copies,
                    unit_name: getSelectedUnit(catalogByLabel.get(label), payload.unit_name)?.name || 'Pcs',
                    selected: payload.selected,
                }));

            initialGeneratedSelection
                .filter((label) => catalogByLabel.has(label))
                .forEach((label) => {
                    if (selectedEntries.some((entry) => entry.label === label)) {
                        return;
                    }

                    selectedEntries.push({
                        label,
                        copies: getInitialCopies(label),
                        unit_name: 'Pcs',
                        selected: true,
                    });
                });

            persistSelection();

            renderSelectedLabels();
        };

        restoreSelection();

        const scoreSearchMatch = (item, normalizedQuery, queryTokens) => {
            const name = normalizeSearchValue(item.name || '');
            const code = normalizeSearchValue(item.code || '');
            const type = normalizeSearchValue(item.type || '');
            const subcategory = normalizeSearchValue(item.subcategory || '');
            const salePrice = normalizeSearchValue(item.sale_price_display || item.sale_price || '');
            const searchable = `${name} ${code} ${type} ${subcategory} ${salePrice}`.trim();

            if (!normalizedQuery || !queryTokens.every((token) => searchable.includes(token))) {
                return null;
            }

            if (code === normalizedQuery) return 0;
            if (name === normalizedQuery) return 1;
            if (name.startsWith(normalizedQuery)) return 2;
            if (code.startsWith(normalizedQuery)) return 3;

            const nameWords = name.split(' ').filter(Boolean);
            const prefixWordMatches = queryTokens.filter((token) => nameWords.some((word) => word.startsWith(token))).length;
            if (prefixWordMatches === queryTokens.length) return 4;

            if (name.includes(normalizedQuery)) return 5;
            if (subcategory.includes(normalizedQuery)) return 6;
            if (type.includes(normalizedQuery)) return 7;
            if (code.includes(normalizedQuery)) return 8;

            return 9;
        };

        const itemMatchesFilters = (item) => {
            const selectedCategory = categoryFilter?.value || '';
            const selectedSubcategory = subcategoryFilter?.value || '';

            return (!selectedCategory || item.type === selectedCategory)
                && (!selectedSubcategory || item.subcategory === selectedSubcategory);
        };

        const getRankedMatches = (rawQuery) => {
            const normalizedQuery = normalizeSearchValue(rawQuery);
            const queryTokens = normalizedQuery.split(' ').filter(Boolean);

            if (!queryTokens.length && !categoryFilter?.value && !subcategoryFilter?.value) {
                return [];
            }

            return printableCatalog
                .filter(itemMatchesFilters)
                .map((item) => ({
                    item,
                    score: queryTokens.length ? scoreSearchMatch(item, normalizedQuery, queryTokens) : 0,
                }))
                .filter((entry) => entry.score !== null)
                .sort((left, right) => {
                    if (left.score !== right.score) {
                        return left.score - right.score;
                    }

                    return normalizeSearchValue(left.item.name).localeCompare(
                        normalizeSearchValue(right.item.name),
                        ['ar', 'en']
                    );
                });
        };

        const addItemToSelection = (label) => {
            const item = catalogByLabel.get(label);
            if (!item) {
                return false;
            }

            if (selectedEntries.some((entry) => entry.label === label)) {
                if (searchFeedback) {
                    searchFeedback.textContent = `${item.name} is already in the print list.`;
                }

                renderSelectedLabels();
                renderSearchMatches(searchInput?.value || '');
                return false;
            }

            selectedEntries = [...selectedEntries, {
                label,
                copies: getInitialCopies(label),
                unit_name: 'Pcs',
                selected: true,
            }];

            persistSelection();
            renderSelectedLabels();
            renderSearchMatches(searchInput?.value || '');

            if (searchFeedback) {
                searchFeedback.textContent = `${item.name} added to the print list.`;
            }

            return true;
        };

        function renderSearchMatches(rawQuery) {
            if (!searchMatches) {
                return;
            }

            const matches = getRankedMatches(rawQuery);

            if (!matches.length) {
                searchMatches.innerHTML = '';
                return;
            }

            searchMatches.innerHTML = matches.map(({ item }, index) => {
                const alreadyAdded = selectedEntries.some((entry) => entry.label === item.label);
                const badge = index === 0 ? 'Best match' : `Match ${index + 1}`;

                return `
                    <div class="search-result-row">
                        <div>
                            <div class="item-name">${escapeHtml(item.name)}</div>
                            <div class="search-result-meta">${escapeHtml(item.sale_price_display)} · ${escapeHtml(item.code)} · ${escapeHtml(item.subcategory)} · ${escapeHtml(item.type)} · Stock ${escapeHtml(item.quantity)}</div>
                        </div>
                        <button
                            type="button"
                            class="search-result-action"
                            data-search-add="${escapeHtml(item.label)}"
                            ${alreadyAdded ? 'disabled' : ''}
                        >
                            ${alreadyAdded ? 'Added' : escapeHtml(badge)}
                        </button>
                    </div>
                `;
            }).join('');

            searchMatches.querySelectorAll('[data-search-add]').forEach((button) => {
                button.addEventListener('click', function () {
                    addItemToSelection(this.dataset.searchAdd || '');

                    if (searchInput) {
                        searchInput.focus();
                        searchInput.select();
                    }
                });
            });
        }

        searchForm?.addEventListener('submit', function (event) {
            event.preventDefault();

            const query = searchInput?.value || '';
            const rankedMatches = getRankedMatches(query);

            if (!rankedMatches.length) {
                if (searchFeedback) {
                    searchFeedback.textContent = normalizeSearchValue(query)
                        ? 'No items matched that search.'
                        : 'Type a product name or code to see matching items.';
                }
                return;
            }

            addItemToSelection(rankedMatches[0].item.label || '');

            if (searchInput) {
                searchInput.select();
            }
        });

        searchInput?.addEventListener('input', function () {
            if (searchFeedback) {
                searchFeedback.textContent = '';
            }

            renderSearchMatches(this.value || '');
        });

        const refreshSubcategoryOptions = () => {
            if (!subcategoryFilter) {
                return;
            }

            const previousValue = subcategoryFilter.value;
            const category = categoryFilter?.value || '';
            const subcategories = [...new Set(printableCatalog
                .filter((item) => !category || item.type === category)
                .map((item) => item.subcategory)
                .filter(Boolean))]
                .sort((left, right) => normalizeSearchValue(left).localeCompare(normalizeSearchValue(right), ['ar', 'en']));

            subcategoryFilter.innerHTML = '<option value="">All Subcategories</option>'
                + subcategories.map((subcategory) => `<option value="${escapeHtml(subcategory)}">${escapeHtml(subcategory)}</option>`).join('');
            subcategoryFilter.value = subcategories.includes(previousValue) ? previousValue : '';
        };

        const refreshFilteredResults = () => {
            if (searchFeedback) {
                searchFeedback.textContent = '';
            }
            renderSearchMatches(searchInput?.value || '');
        };

        categoryFilter?.addEventListener('change', function () {
            refreshSubcategoryOptions();
            refreshFilteredResults();
        });

        subcategoryFilter?.addEventListener('change', refreshFilteredResults);

        selectAllFilteredLabelsBtn?.addEventListener('click', function () {
            const matches = getRankedMatches(searchInput?.value || '');
            const existingLabels = new Set(selectedEntries.map((entry) => entry.label));
            const additions = matches
                .map(({ item }) => item)
                .filter((item) => !existingLabels.has(item.label))
                .map((item) => ({
                    label: item.label,
                    copies: getInitialCopies(item.label),
                    unit_name: 'Pcs',
                    selected: true,
                }));

            selectedEntries = [...selectedEntries, ...additions];
            persistSelection();
            renderSelectedLabels();
            renderSearchMatches(searchInput?.value || '');

            if (searchFeedback) {
                searchFeedback.textContent = matches.length
                    ? `${additions.length} item(s) added from ${matches.length} filtered result(s).`
                    : 'Choose a category, subcategory, or enter a search to select results.';
            }
        });

        searchResetButton?.addEventListener('click', function () {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }

            if (categoryFilter) {
                categoryFilter.value = '';
            }

            refreshSubcategoryOptions();

            if (subcategoryFilter) {
                subcategoryFilter.value = '';
            }

            if (searchMatches) {
                searchMatches.innerHTML = '';
            }

            if (searchFeedback) {
                searchFeedback.textContent = '';
            }
        });

        refreshSubcategoryOptions();

        clearSelectedLabelsBtn?.addEventListener('click', clearSelectedLabels);

        contentModeSelect?.addEventListener('change', function () {
            if (!isPriceContentMode()) {
                renderSelectedLabels();
                return;
            }

            selectedEntries = selectedEntries.map((entry) => ({
                ...entry,
                copies: 1,
            }));

            persistSelection();
            renderSelectedLabels();
        });

        form.addEventListener('submit', function () {
            if (isPriceContentMode()) {
                selectedEntries = selectedEntries.map((entry) => ({
                    ...entry,
                    copies: 1,
                }));
            }

            const selection = buildSelection();

            selectionField.value = JSON.stringify(selection);
            persistSelection();
            renderSelectedLabels();
        });
    })();
</script>
</body>
</html>
