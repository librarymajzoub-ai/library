@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="container py-5 position-relative" style="z-index:2;max-width:1500px;">
        <div class="reports-header">
            <div>
                <div class="reports-kicker">INVENTORY CONTROL</div>
                <h1 class="reports-title">Stock Overview</h1>
                <p class="reports-copy">Review current book and stationery quantities, prices, and category details.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('stocks.pdf.all', request()->query()) }}" class="action-link action-link-primary">Export All PDF</a>
                <a href="{{ route('dashboard') }}" class="reports-back">Back to Dashboard</a>
            </div>
        </div>

        <section class="report-section-card mb-4">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                <div>
                    <div class="reports-kicker mb-1">BOOK INVENTORY</div>
                    <h2 class="stock-section-title">Books <span class="stock-count">{{ number_format($books->total()) }}</span></h2>
                </div>
                <a href="{{ route('stocks.pdf.books', request()->query()) }}" class="action-link action-link-muted">Export Books PDF</a>
            </div>

            <form method="GET" action="{{ route('stocks.index') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-5">
                    <label class="field-label" for="book_search">Book title or code</label>
                    <input class="inv-input" id="book_search" name="book_search" value="{{ request('book_search') }}" placeholder="Search books...">
                </div>
                <div class="col-md-4">
                    <label class="field-label" for="book_subcategory">Book subcategory</label>
                    <select class="inv-input" id="book_subcategory" name="book_subcategory">
                        <option value="">All book subcategories</option>
                        @foreach($bookSubcategories as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected((string) request('book_subcategory') === (string) $subcategory->id)>{{ $subcategory->name }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach(request()->only(['st_search','st_subcategory']) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <div class="col-md-3 d-flex gap-2">
                    <button class="action-link action-link-primary border-0 flex-grow-1 justify-content-center" type="submit">Filter</button>
                    <a class="action-link action-link-muted flex-grow-1 justify-content-center" href="{{ route('stocks.index') }}">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="report-table stock-table">
                    <thead><tr><th>Code</th><th>Book</th><th>Subcategory</th><th class="text-end">Purchase Price</th><th class="text-end">Sale Price</th><th class="text-end">Quantity</th><th class="text-end">Sold</th></tr></thead>
                    <tbody>
                    @forelse($books as $book)
                        <tr><td>{{ $book->code ?: '-' }}</td><td class="fw-bold">{{ $book->title }}</td><td>{{ $book->subcategory?->name ?? '-' }}</td><td class="text-end">${{ number_format($book->purchase_price ?? 0, 3) }}</td><td class="text-end">${{ number_format($book->sale_price ?? 0, 3) }}</td><td class="text-end fw-bold">{{ number_format($book->quantity ?? 0) }}</td><td class="text-end">{{ number_format($book->sold_quantity ?? 0) }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4">No books match the selected filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $books->links() }}</div>
        </section>

        <section class="report-section-card">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                <div>
                    <div class="reports-kicker mb-1">STATIONERY INVENTORY</div>
                    <h2 class="stock-section-title">Stationery <span class="stock-count">{{ number_format($stationeries->total()) }}</span></h2>
                </div>
                <a href="{{ route('stocks.pdf.stationery', request()->query()) }}" class="action-link action-link-muted">Export Stationery PDF</a>
            </div>

            <form method="GET" action="{{ route('stocks.index') }}" class="row g-3 align-items-end mb-4">
                <div class="col-md-5">
                    <label class="field-label" for="st_search">Stationery name or code</label>
                    <input class="inv-input" id="st_search" name="st_search" value="{{ request('st_search') }}" placeholder="Search stationery...">
                </div>
                <div class="col-md-4">
                    <label class="field-label" for="st_subcategory">Stationery subcategory</label>
                    <select class="inv-input" id="st_subcategory" name="st_subcategory">
                        <option value="">All stationery subcategories</option>
                        @foreach($stSubcategories as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected((string) request('st_subcategory') === (string) $subcategory->id)>{{ $subcategory->name }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach(request()->only(['book_search','book_subcategory']) as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <div class="col-md-3 d-flex gap-2">
                    <button class="action-link action-link-primary border-0 flex-grow-1 justify-content-center" type="submit">Filter</button>
                    <a class="action-link action-link-muted flex-grow-1 justify-content-center" href="{{ route('stocks.index') }}">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="report-table stock-table">
                    <thead><tr><th>Code</th><th>Stationery</th><th>Subcategory</th><th class="text-end">Purchase Price</th><th class="text-end">Sale Price</th><th class="text-end">Quantity</th><th class="text-end">Sold</th></tr></thead>
                    <tbody>
                    @forelse($stationeries as $item)
                        <tr><td>{{ $item->code ?: '-' }}</td><td class="fw-bold">{{ $item->name }}</td><td>{{ $item->subcategory?->name ?? '-' }}</td><td class="text-end">${{ number_format($item->purchase_price ?? 0, 3) }}</td><td class="text-end">${{ number_format($item->sale_price ?? 0, 3) }}</td><td class="text-end fw-bold">{{ number_format($item->quantity ?? 0) }}</td><td class="text-end">{{ number_format($item->sold_quantity ?? 0) }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4">No stationery matches the selected filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $stationeries->links() }}</div>
        </section>
    </div>
</div>

<style>
.reports-header{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:26px}.reports-title{margin:0;font:800 clamp(2rem,3vw,2.5rem) 'Manrope',sans-serif}.reports-copy{margin:8px 0 0;max-width:680px}.report-section-card{padding:24px}.action-link,.reports-back{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 16px;text-decoration:none;font-weight:700;font-size:.78rem;border-radius:2px}.stock-section-title{margin:0;color:var(--ui-text);font:700 1.25rem 'Manrope',sans-serif}.stock-count{display:inline-flex;margin-left:8px;padding:3px 8px;background:var(--burgundy-100);border:1px solid #cda9b4;color:var(--burgundy-800);font-size:.72rem}.stock-table{min-width:1050px;table-layout:auto}.stock-table th,.stock-table td{padding:10px 12px!important;vertical-align:middle}.stock-table th{white-space:nowrap}.stock-table td{color:var(--ui-text)!important}.stock-table th:nth-child(1){width:145px}.stock-table th:nth-child(3){width:170px}.stock-table th:nth-child(n+4){width:110px}.pagination{margin:0;gap:3px}.page-link{color:var(--burgundy-800);border-color:var(--ui-line);border-radius:2px!important}.active>.page-link,.page-link.active{background:var(--burgundy-800);border-color:var(--burgundy-800)}
@media(max-width:767px){.reports-header{flex-direction:column}.reports-header>div:last-child,.reports-header .action-link,.reports-header .reports-back{width:100%}.report-section-card{padding:16px}}
</style>
@endsection
