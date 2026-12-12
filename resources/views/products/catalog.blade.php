@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="container py-5">
        <div class="reports-header d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
            <div>
                <span class="reports-kicker">Read-only preview</span>
                <h1 class="reports-title">Unified Product Catalog</h1>
                <p class="reports-copy mb-0">Legacy books, stationery, and collections remain the operational source of truth.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="reports-back" href="{{ route('products.taxonomy.index') }}">Manage classification</a>
                <a class="reports-back" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            @foreach([
                ['Active products', $counts['active']],
                ['Historical tombstones', $counts['historical']],
                ['Publishers', $counts['publishers']],
                ['Brands', $counts['brands']],
            ] as [$label, $value])
                <div class="col-6 col-xl-3">
                    <div class="report-section-card h-100 p-3">
                        <span class="field-label">{{ $label }}</span>
                        <div class="fs-3 fw-bold">{{ number_format($value) }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="GET" class="report-section-card p-4 mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3">
                    <label class="field-label" for="catalog-q">Name or barcode</label>
                    <input class="inv-input" id="catalog-q" name="q" value="{{ $search }}" placeholder="Search unified catalog">
                </div>
                <div class="col-md-4 col-lg-2">
                    <label class="field-label" for="catalog-type">Product type</label>
                    <select class="inv-input" id="catalog-type" name="type">
                        <option value="">All types</option>
                        <option value="book" @selected($type === 'book')>Books</option>
                        <option value="stationery" @selected($type === 'stationery')>Stationery</option>
                        <option value="book_collection" @selected($type === 'book_collection')>Book collections</option>
                    </select>
                </div>
                <div class="col-md-4 col-lg-2">
                    <label class="field-label" for="catalog-classification">Classification</label>
                    <select class="inv-input" id="catalog-classification" name="classification_id">
                        <option value="">All classifications</option>
                        @foreach($classifications as $root)
                            <option value="{{ $root->id }}" @selected(request('classification_id') == $root->id)>{{ $root->name }}</option>
                            @foreach($root->children as $child)
                                <option value="{{ $child->id }}" @selected(request('classification_id') == $child->id)>&nbsp;&nbsp;{{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-2">
                    <label class="field-label" for="catalog-publisher">Publisher</label>
                    <select class="inv-input" id="catalog-publisher" name="publisher_id">
                        <option value="">All publishers</option>
                        @foreach($publishers as $publisher)
                            <option value="{{ $publisher->id }}" @selected(request('publisher_id') == $publisher->id)>{{ $publisher->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-2">
                    <label class="field-label" for="catalog-brand">Brand</label>
                    <select class="inv-input" id="catalog-brand" name="brand_id">
                        <option value="">All brands</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-1">
                    <label class="field-label" for="catalog-status">Status</label>
                    <select class="inv-input" id="catalog-status" name="status">
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="historical" @selected($status === 'historical')>Historical</option>
                        <option value="all" @selected($status === 'all')>All</option>
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="action-btn" type="submit">Apply filters</button>
                    <a class="reports-back" href="{{ route('products.catalog') }}">Reset</a>
                </div>
            </div>
        </form>

        <div class="report-section-card overflow-hidden">
            <div class="table-responsive">
                <table class="report-table table align-middle mb-0">
                    <thead><tr><th>Unified ID</th><th>Legacy identity</th><th>Product</th><th>Classification</th><th>Publisher / brand</th><th class="text-end">Purchase</th><th class="text-end">Sale</th><th class="text-end">Stock</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($products as $row)
                        @php($product = $row['product'])
                        <tr>
                            <td>#{{ $product->id }}</td>
                            <td><code>{{ $product->legacyKey?->legacy_type }}:{{ $product->legacyKey?->legacy_id }}</code></td>
                            <td><strong>{{ $row['legacy_name'] }}</strong><div class="small text-muted">{{ $product->code ?: 'No barcode' }} · {{ str_replace('_', ' ', ucfirst($product->product_type)) }}</div></td>
                            <td>{{ $product->classifications->pluck('name')->join(', ') ?: 'Unclassified' }}</td>
                            <td>{{ $product->publishers->pluck('name')->merge($product->brands->pluck('name'))->join(', ') ?: '—' }}</td>
                            <td class="text-end">{{ $row['purchase_price'] === null ? '—' : number_format($row['purchase_price'], 3) }}</td>
                            <td class="text-end">{{ $row['sale_price'] === null ? '—' : number_format($row['sale_price'], 3) }}</td>
                            <td class="text-end">{{ $row['quantity'] === null ? '—' : number_format($row['quantity']) }}</td>
                            <td>{{ $product->is_historical_tombstone ? 'Historical tombstone' : 'Read-only mirror' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-5 text-muted">No unified products match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $products->links() }}</div>
        </div>
    </div>
</div>
@endsection
