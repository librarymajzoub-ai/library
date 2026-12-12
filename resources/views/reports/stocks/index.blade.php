@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1400px;">

        {{-- HEADER SECTION --}}
        <div class="reports-header">
            <div>
                <div class="reports-kicker">INVENTORY ANALYTICS</div>
                <h1 class="reports-title">Stock Reports</h1>
                <p class="reports-copy">Real-time visibility into quantities, sales movement, and remaining inventory valuation.</p>
            </div>
            <a href="{{ route('reports.index') }}" class="reports-back">⬅ Back to Reports</a>
        </div>

        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('reports.stock-adjustments', request()->query()) }}" class="reports-back">Open Stock Adjustment</a>
        </div>

        {{-- FILTER SECTION --}}
        <div class="report-section-card report-filter-card mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="field-label">Supplier</label>
                    <select name="supplier_id" id="supplierFilter" class="inv-input">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $s)
                            <option value="{{ $s->id }}" @selected($supplierId == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="supplierName" class="field-label">Supplier Name</label>
                    <input type="search" name="supplier_name" id="supplierName" class="inv-input" placeholder="Search by supplier name..." value="{{ $supplierName }}">
                </div>
                <div class="col-md-2">
                    <label class="field-label">Categories</label>
                    <details class="filter-dropdown" data-multi-filter data-all-label="All Categories" data-selected-label="categories selected">
                        <summary class="inv-input filter-dropdown-toggle"><span>All Categories</span></summary>
                        <div class="filter-dropdown-panel">
                            <label class="check-row check-row-block"><input type="checkbox" data-select-all><span>All Categories</span></label>
                            <label class="check-row check-row-block"><input type="checkbox" name="types[]" value="book" @checked($types->contains('book'))><span>Books</span></label>
                            <label class="check-row check-row-block"><input type="checkbox" name="types[]" value="stationery" @checked($types->contains('stationery'))><span>Stationery</span></label>
                        </div>
                    </details>
                </div>
                <div class="col-md-3">
                    <label class="field-label">Subcategories</label>
                    <details class="filter-dropdown" data-multi-filter data-all-label="All Subcategories" data-selected-label="subcategories selected">
                        <summary class="inv-input filter-dropdown-toggle"><span>All Subcategories</span></summary>
                        <div class="filter-dropdown-panel">
                            <label class="check-row check-row-block"><input type="checkbox" data-select-all><span>All Subcategories</span></label>
                            @foreach($bookSubcategories as $sub)
                                <label class="check-row check-row-block"><input type="checkbox" name="subcategory_keys[]" value="book:{{ $sub->id }}" @checked($subcategoryKeys->contains('book:' . $sub->id))><span>{{ $sub->name }} (Book)</span></label>
                            @endforeach
                            @foreach($stationerySubcategories as $sub)
                                <label class="check-row check-row-block"><input type="checkbox" name="subcategory_keys[]" value="stationery:{{ $sub->id }}" @checked($subcategoryKeys->contains('stationery:' . $sub->id))><span>{{ $sub->name }} (Stationery)</span></label>
                            @endforeach
                        </div>
                    </details>
                </div>
                <div class="col-md-2">
                    <label class="field-label">Stock Status</label>
                    <select name="stock_status" class="inv-input">
                        <option value="" @selected($stockStatus === '')>All Stock (includes out of stock)</option>
                        <option value="in_stock" @selected($stockStatus === 'in_stock')>In Stock</option>
                        <option value="out_of_stock" @selected($stockStatus === 'out_of_stock')>Out of Stock (zero or negative)</option>
                        <option value="negative_stock" @selected($stockStatus === 'negative_stock')>Minus Quantity Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="field-label">Name / Title</label>
                    <input type="text" name="name" class="inv-input" placeholder="Search name..." value="{{ $nameSearch ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="field-label">Barcode Calculation</label>
                    <input type="text" name="barcode" class="inv-input" placeholder="Scan or enter barcode" value="{{ $barcode ?? $codesInput ?? '' }}" data-barcode-input data-barcode-scan-target data-barcode-submit-on-scan="true" autocomplete="off">
                </div>
                <div class="col-md-3 report-actions">
                    <button type="submit" class="action-btn btn-primary-glass">Filter</button>
                    <a href="{{ route('reports.stocks') }}" class="action-btn btn-dark-glass">Reset</a>
                    <a href="{{ route('reports.stocks.print', ['supplier_id' => $supplierId, 'supplier_name' => $supplierName, 'types' => $types->all(), 'subcategory_keys' => $subcategoryKeys->all(), 'stock_status' => $stockStatus, 'name' => $nameSearch, 'barcode' => $barcode ?? $codesInput]) }}"
                       target="_blank" class="action-btn btn-dark-glass">
                        Print
                    </a>
                </div>
            </form>
        </div>

        @include('reports.partials.barcode-calculation')

        @if(!$reportLoaded)
            <div class="report-section-card text-center py-5">
                <h2 class="reports-title" style="font-size: 1.5rem;">Choose filters to load the stock report</h2>
                <p class="reports-copy mb-0">Search by barcode, supplier, category, name, or stock status, then click Filter.</p>
            </div>
        @else
        {{-- DATA TABLE --}}
        <div class="report-section-card">
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Title / Name</th>
                            <th>Barcode</th>
                            <th>Supplier</th>
                            <th>Category</th>
                            <th>Purchased Qty</th>
                            <th>Returned Qty</th>
                            <th>Net Purchased</th>
                            <th class="text-end">Sale Price</th>
                            <th>Sold</th>
                            <th>Current Stock</th>
                            <th class="text-end">Total Purc.</th>
                            <th class="text-end">Total Sale</th>
                            <th class="text-end">Remaining Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($allProducts->take(250) as $p)
                        <tr>
                            <td><span class="badge-type">{{ $p['type'] ?? '-' }}</span></td>
                            <td class="fw-bold text-white">{{ $p['title'] ?? '-' }}</td>
                            <td class="text-nowrap">{{ $p['code'] ?? '-' }}</td>
                            <td class="text">{{ $p['supplier'] ?? '-' }}</td>
                            <td>{{ $p['subcategory'] ?? '-' }}</td>
                            <td>{{ $p['quantity'] ?? 0 }}</td>
                            <td>{{ $p['returned_quantity'] ?? 0 }}</td>
                            <td>{{ $p['net_quantity'] ?? 0 }}</td>
                            <td class="text-end">${{ number_format($p['sale_price'] ?? 0, 3) }}</td>
                            <td>{{ $p['sales'] ?? 0 }}</td>
                            <td class="text-blue fw-bold">{{ $p['remaining_stock'] ?? 0 }}</td>
                            <td class="text-end text-red">${{ number_format($p['total_purchase'] ?? 0, 3) }}</td>
                            <td class="text-end text-green">${{ number_format($p['total_sales_amount'] ?? 0, 3) }}</td>
                            <td class="text-end text-amber fw-bold">${{ number_format($p['remaining_amount'] ?? 0, 3) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="14" class="text-center py-5">No products matching the criteria found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="total-row">
                        <tr>
                            <th colspan="5" class="text-end">OVERALL TOTALS</th>
                            <th>{{ number_format($totals['quantity'] ?? 0) }}</th>
                            <th>{{ number_format($totals['returned_quantity'] ?? 0) }}</th>
                            <th>{{ number_format($totals['net_quantity'] ?? 0) }}</th>
                            <th colspan="2"></th>
                            <th class="text-blue">{{ $totals['stock'] ?? 0 }}</th>
                            <th class="text-end text-white">${{ number_format($totals['purchase'] ?? 0, 3) }}</th>
                            <th class="text-end text-green">${{ number_format($totals['sales'] ?? 0, 3) }}</th>
                            <th class="text-end text-amber">${{ number_format($totals['remaining_cost'] ?? 0, 3) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @if($allProducts->count() > 250)
                <div class="small text-muted mt-3">Showing the first 250 products for faster loading. Use the filters or Print to view the complete report.</div>
            @endif
        </div>
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');

/* Base Theme */
.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative;
    overflow: hidden;
    color: #f8fafc;
    font-family: 'DM Mono', monospace;
}

.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.reports-spot-one { width: 400px; height: 400px; background: #0ea5e9; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #10b981; left: -100px; bottom: -100px; }

/* Header & Typography */
.reports-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
.reports-kicker { color: #38bdf8; font-size: 0.7rem; letter-spacing: 0.2em; margin-bottom: 8px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.2rem; margin: 0; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; margin-top: 10px; max-width: 600px;}

.reports-back {
    text-decoration: none; color: #dbeafe; background: rgba(255,255,255,0.05);
    padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1);
    font-size: 0.75rem; transition: 0.2s;
}

/* Glass Cards */
.report-section-card {
    background: rgba(30, 41, 59, 0.4);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 24px;
}
.report-filter-card { position: relative; z-index: 40; overflow: visible; }

/* Form Elements */
.field-label { display: block; font-size: 0.65rem; color: #64748b; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.1em; }
.filter-dropdown { position: relative; }
.filter-dropdown-toggle { list-style: none; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none; }
.filter-dropdown-toggle::-webkit-details-marker { display: none; }
.filter-dropdown-toggle::after { content: '▾'; color: #475569; }
.filter-dropdown[open] .filter-dropdown-toggle::after { content: '▴'; }
.filter-dropdown-panel { position: absolute; top: calc(100% + 8px); left: 0; right: 0; z-index: 80; max-height: 280px; overflow-y: auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 16px; padding: 10px; box-shadow: 0 18px 40px rgba(0,0,0,.35); }
.check-row { display: flex; gap: 10px; align-items: center; color: #0f172a; font-size: .78rem; }
.check-row-block { width: 100%; padding: 8px 6px; border-radius: 10px; }
.check-row-block:hover { background: #f1f5f9; }
.check-row input { accent-color: #38bdf8; }
.inv-input {
    width: 100%; background: #0f172a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px; color: #f8fafc; padding: 10px; font-size: 0.8rem;
}
.filter-dropdown-toggle,
select.inv-input {
    background: #fff;
    border-color: #cbd5e1;
    color: #0f172a;
}
select.inv-input option { background: #fff; color: #0f172a; }

/* Table Styling */
.report-table { width: 100%; border-collapse: collapse; min-width: 1000px; }
.report-table th {
    padding: 15px 10px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.65rem; text-transform: uppercase; color: #64748b; text-align: left;
}
.report-table td { padding: 14px 10px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.8rem; vertical-align: middle; }

.badge-type {
    background: rgba(56, 189, 248, 0.1); color: #38bdf8;
    padding: 4px 8px; border-radius: 6px; font-size: 0.7rem; text-transform: uppercase;
}

.total-row th {
    border-top: 2px solid rgba(255,255,255,0.1);
    padding-top: 20px; font-size: 0.9rem; color: #f8fafc;
}

/* Buttons */
.action-btn {
    border: none; border-radius: 12px; padding: 10px; font-weight: 600;
    font-size: 0.8rem; transition: 0.2s; text-decoration: none; text-align: center;
}
.btn-primary-glass { background: #38bdf8; color: #081018; }
.btn-dark-glass { background: rgba(255,255,255,0.1); color: #f8fafc; border: 1px solid rgba(255,255,255,0.1); }

/* Financial Colors */
.text-green { color: #10b981; }
.text-amber { color: #f59e0b; }
.text-blue { color: #3b82f6; }
.text-red { color: #ef4444; }
</style>

<script>
document.querySelectorAll('[data-multi-filter]').forEach(function (dropdown) {
    const all = dropdown.querySelector('[data-select-all]');
    const items = Array.from(dropdown.querySelectorAll('input[name]'));
    const summary = dropdown.querySelector('.filter-dropdown-toggle span');

    function sync() {
        const count = items.filter(input => input.checked).length;
        all.checked = count === 0;
        summary.textContent = count === 0
            ? dropdown.dataset.allLabel
            : `${count} ${dropdown.dataset.selectedLabel}`;
    }

    all.addEventListener('change', function () {
        if (all.checked) items.forEach(input => input.checked = false);
        sync();
    });
    items.forEach(input => input.addEventListener('change', sync));
    sync();
});
</script>
@endsection
