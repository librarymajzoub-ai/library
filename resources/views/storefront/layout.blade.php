<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Al Maaref Majzoub Library'))</title>
    <style>
        :root { --shop-ink:#182230; --shop-muted:#667085; --shop-brand:#198754; --shop-soft:#f4f7f5; --shop-line:#e5e7eb; }
        * { box-sizing:border-box; }
        body { margin:0; color:var(--shop-ink); background:var(--shop-soft); font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif; }
        a { color:inherit; text-decoration:none; }
        .shop-shell { min-height:100vh; }
        .shop-topbar { background:#10271c; color:#d4f2df; text-align:center; padding:7px 16px; font-size:.76rem; letter-spacing:.04em; }
        .shop-header { background:#fff; border-bottom:1px solid var(--shop-line); position:sticky; top:0; z-index:20; }
        .shop-nav { width:min(1180px,calc(100% - 32px)); margin:auto; min-height:76px; display:flex; align-items:center; gap:22px; }
        .shop-brand { font-weight:800; letter-spacing:-.03em; font-size:1.15rem; }
        .shop-brand span { color:var(--shop-brand); }
        .shop-header-search { display:flex; flex:1; max-width:620px; margin-left:auto; border:1px solid var(--shop-line); border-radius:999px; overflow:hidden; background:#fafcfb; }
        .shop-header-search input { border:0; outline:0; background:transparent; flex:1; padding:11px 15px; font:inherit; min-width:0; }
        .shop-header-search button { border:0; background:var(--shop-brand); color:#fff; padding:0 18px; cursor:pointer; }
        .shop-links { display:flex; align-items:center; gap:16px; color:var(--shop-muted); font-size:.92rem; }
        .shop-links a:hover { color:var(--shop-brand); }
        .shop-cart { border:1px solid #b9dfca; color:#116b3f; border-radius:999px; padding:8px 14px; background:#f0faf4; font-weight:700; }
        .shop-category-nav { border-top:1px solid #f0f2f1; background:#fff; }
        .shop-category-links { width:min(1180px,calc(100% - 32px)); margin:auto; display:flex; gap:24px; overflow:auto; white-space:nowrap; padding:12px 0; color:#44505b; font-size:.84rem; font-weight:700; }
        .shop-category-links a:hover { color:var(--shop-brand); }
        .shop-main { width:min(1180px,calc(100% - 32px)); margin:auto; padding:34px 0 64px; }
        .shop-hero { border-radius:24px; padding:48px clamp(24px,5vw,68px); background:radial-gradient(circle at 88% 18%,rgba(169,232,188,.35),transparent 28%),linear-gradient(120deg,#10271c,#198754); color:#fff; margin-bottom:28px; position:relative; overflow:hidden; }
        .shop-hero::after { content:'BOOKS'; position:absolute; right:-12px; bottom:-30px; color:rgba(255,255,255,.08); font-size:8rem; font-weight:900; letter-spacing:-.08em; transform:rotate(-8deg); pointer-events:none; }
        .shop-hero h1 { font-size:clamp(2rem,5vw,4rem); letter-spacing:-.06em; line-height:1; margin:0 0 14px; max-width:680px; }
        .shop-hero p { color:#d4f2df; max-width:600px; font-size:1.05rem; margin:0 0 24px; }
        .shop-search { display:flex; gap:8px; max-width:700px; }
        .shop-search input { flex:1; min-width:0; border:0; border-radius:12px; padding:14px 16px; font:inherit; }
        .shop-button { display:inline-flex; justify-content:center; align-items:center; gap:8px; border:0; border-radius:10px; padding:11px 16px; background:var(--shop-brand); color:#fff; font:inherit; font-weight:700; cursor:pointer; }
        .shop-button:hover { filter:brightness(.94); }
        .shop-button.secondary { background:#fff; color:var(--shop-ink); border:1px solid var(--shop-line); }
        .shop-button.dark { background:var(--shop-ink); }
        .shop-filters { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin:0 0 22px; }
        .shop-section-heading { display:flex; align-items:end; justify-content:space-between; gap:16px; margin:28px 0 14px; }
        .shop-section-heading h2 { margin:0; font-size:1.45rem; letter-spacing:-.04em; }
        .shop-section-heading p { margin:0; color:var(--shop-muted); font-size:.85rem; }
        .shop-category-cards { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin:26px 0 32px; }
        .shop-category-card { padding:20px; border-radius:15px; min-height:115px; color:#fff; display:flex; flex-direction:column; justify-content:end; font-weight:800; }
        .shop-category-card small { font-weight:500; opacity:.85; margin-top:4px; }
        .shop-category-card.books { background:linear-gradient(135deg,#315b43,#198754); }
        .shop-category-card.stationery { background:linear-gradient(135deg,#955e31,#d18a4e); }
        .shop-category-card.school { background:linear-gradient(135deg,#354c70,#6c8fc9); }
        .shop-filter { border:1px solid var(--shop-line); border-radius:999px; background:#fff; padding:8px 14px; color:var(--shop-muted); }
        .shop-filter.active { border-color:#9ed5b5; color:#116b3f; background:#eaf8ef; font-weight:700; }
        .shop-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:18px; }
        .shop-card { background:#fff; border:1px solid var(--shop-line); border-radius:16px; overflow:hidden; display:flex; flex-direction:column; min-width:0; }
        .shop-card-image { display:block; width:100%; height:210px; object-fit:contain; background:#f8faf9; padding:18px; }
        .shop-placeholder { height:210px; display:grid; place-items:center; background:#eaf4ed; color:#2b7b4d; font-size:2.6rem; font-weight:800; }
        .shop-card-body { padding:16px; display:flex; flex-direction:column; gap:8px; flex:1; }
        .shop-card h3 { margin:0; font-size:1rem; line-height:1.3; }
        .shop-meta { color:var(--shop-muted); font-size:.78rem; }
        .shop-price { font-size:1.1rem; font-weight:800; margin-top:auto; }
        .shop-card-form { display:flex; gap:8px; margin-top:6px; }
        .shop-card-form input { width:64px; border:1px solid var(--shop-line); border-radius:8px; text-align:center; font:inherit; }
        .shop-alert { padding:12px 14px; border-radius:10px; background:#eaf8ef; color:#116b3f; margin-bottom:20px; }
        .shop-alert.error { background:#fff0f0; color:#a12b2b; }
        .shop-panel { background:#fff; border:1px solid var(--shop-line); border-radius:16px; padding:22px; }
        .shop-table { width:100%; border-collapse:collapse; }
        .shop-table th,.shop-table td { padding:13px 10px; border-bottom:1px solid var(--shop-line); text-align:left; vertical-align:middle; }
        .shop-table th { color:var(--shop-muted); font-size:.78rem; text-transform:uppercase; letter-spacing:.05em; }
        .shop-number { text-align:right!important; white-space:nowrap; }
        .shop-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:15px; }
        .shop-field { display:flex; flex-direction:column; gap:6px; }
        .shop-field.full { grid-column:1/-1; }
        .shop-field label { font-size:.85rem; font-weight:700; }
        .shop-field input,.shop-field textarea { border:1px solid var(--shop-line); border-radius:9px; padding:11px 12px; font:inherit; width:100%; }
        .shop-field textarea { min-height:95px; resize:vertical; }
        .shop-two-col { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(280px,.65fr); gap:22px; align-items:start; }
        .shop-summary { display:flex; justify-content:space-between; gap:12px; padding-top:16px; margin-top:10px; border-top:2px solid var(--shop-ink); font-weight:800; font-size:1.1rem; }
        .shop-empty { text-align:center; padding:55px 20px; background:#fff; border:1px dashed #cbd5d0; border-radius:16px; color:var(--shop-muted); }
        .shop-footer { border-top:1px solid var(--shop-line); padding:22px 16px; text-align:center; color:var(--shop-muted); font-size:.82rem; background:#fff; }
        @media (max-width:760px) { .shop-links a:not(.shop-cart) { display:none; } .shop-header-search { order:3; flex-basis:100%; max-width:none; } .shop-nav { flex-wrap:wrap; padding:12px 0; } .shop-hero { padding:34px 24px; } .shop-search { flex-direction:column; } .shop-two-col,.shop-form-grid,.shop-category-cards { grid-template-columns:1fr; } .shop-table { display:block; overflow-x:auto; white-space:nowrap; } }
    </style>
</head>
<body>
<div class="shop-shell">
    <div class="shop-topbar">School books, stationery and learning essentials · Order online for staff confirmation</div>
    <header class="shop-header">
        <nav class="shop-nav">
            <a class="shop-brand" href="{{ route('storefront.index') }}">Al Maaref <span>Library</span></a>
            <form class="shop-header-search" method="GET" action="{{ route('storefront.index') }}"><input name="q" value="{{ request('q') }}" placeholder="Search books, stationery and codes..." aria-label="Search shop"><button aria-label="Search">⌕</button></form>
            <div class="shop-links">
                <a href="{{ route('storefront.index') }}">Shop</a>
                <a href="{{ route('login') }}">Staff login</a>
                <a class="shop-cart" href="{{ route('storefront.cart') }}">Cart ({{ collect(session('storefront_cart', []))->sum('quantity') }})</a>
            </div>
        </nav>
        <div class="shop-category-nav"><div class="shop-category-links"><a href="{{ route('storefront.index') }}">All products</a><a href="{{ route('storefront.index', ['type' => 'book']) }}">School books</a><a href="{{ route('storefront.index', ['type' => 'stationery']) }}">Stationery</a><a href="{{ route('storefront.cart') }}">Cart &amp; checkout</a></div></div>
    </header>
    <main class="shop-main">
        @if(session('success')) <div class="shop-alert">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="shop-alert error">{{ session('error') }}</div> @endif
        @if($errors->any()) <div class="shop-alert error">{{ $errors->first() }}</div> @endif
        @yield('content')
    </main>
    <footer class="shop-footer">{{ config('app.name', 'Al Maaref Majzoub Library') }} · School books and stationery</footer>
</div>
</body>
</html>
