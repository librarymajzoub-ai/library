@extends('layouts.app')

@section('content')
<div class="reports-shell {{ request()->routeIs('reports.purchases.calculations') ? 'purchase-calculation-mode' : '' }}">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1100px;">

        <div class="reports-header">
            <div>
                <div class="reports-kicker">{{ request()->routeIs('reports.purchases.calculations') ? 'PURCHASE CALCULATIONS' : 'OPERATIONS ANALYTICS' }}</div>
                <h1 class="reports-title">{{ request()->routeIs('reports.purchases.calculations') ? 'Purchase Calculations' : 'Supplier Report' }}</h1>
                <p class="reports-copy">
                    {{ request()->routeIs('reports.purchases.calculations')
                        ? 'Review supplier-based purchases, remaining stock cost reductions, sold-quantity corrections, and realized profit.'
                        : 'Review procurement totals, supplier rebates, and the difference between inventory-cost reductions and realized profit.' }}
                </p>
            </div>
            <a href="{{ request()->routeIs('reports.purchases.calculations') ? route('reports.purchases') : route('reports.index') }}" class="reports-back">
                {{ request()->routeIs('reports.purchases.calculations') ? 'Back to Purchase Pages' : 'Back to Reports' }}
            </a>
        </div>

        <div class="report-section-card report-filter-card mb-4">
            <form method="GET" class="row g-3 align-items-end">
                @if(request()->routeIs('reports.purchases.calculations'))
                    <input type="hidden" name="report_mode" value="purchase_calculations">
                @endif
                <div class="col-lg-2">
                    <label class="field-label">From</label>
                    <input type="date" name="from" class="inv-input" value="{{ $from }}">
                </div>
                <div class="col-lg-2">
                    <label class="field-label">To</label>
                    <input type="date" name="to" class="inv-input" value="{{ $to }}">
                </div>
                <div class="col-lg-2">
                    <label class="field-label">Barcode Calculation</label>
                    <input type="search" name="barcode" class="inv-input" value="{{ $barcode }}" placeholder="Scan or enter barcode" data-barcode-input data-barcode-scan-target data-barcode-submit-on-scan="true" autocomplete="off">
                </div>
                <div class="col-lg-3">
                    <label class="field-label">Suppliers</label>
                    <div class="multi-filter" data-placeholder="All Suppliers">
                        <button type="button" class="multi-filter-trigger" aria-expanded="false"><span>All Suppliers</span><span class="multi-filter-chevron">⌄</span></button>
                        <div class="multi-filter-menu" hidden>
                            <div class="multi-filter-actions"><button type="button" data-multi-action="all">Select all</button><button type="button" data-multi-action="none">Clear all</button></div>
                            @foreach($supplierOptions as $s)
                                <label class="multi-filter-option"><input type="checkbox" name="supplier_ids[]" value="{{ $s->id }}" @checked(in_array($s->id, $supplierIds, true))><span>{{ $s->name }}</span></label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-2">
                    <label class="field-label">Book Subcategories</label>
                    <div class="multi-filter" data-placeholder="All Book Subcategories">
                        <button type="button" class="multi-filter-trigger" aria-expanded="false"><span>All Book Subcategories</span><span class="multi-filter-chevron">⌄</span></button>
                        <div class="multi-filter-menu" hidden>
                            <div class="multi-filter-actions"><button type="button" data-multi-action="all">Select all</button><button type="button" data-multi-action="none">Clear all</button></div>
                        @foreach($bookSubcategories as $subcategory)
                            <label class="multi-filter-option"><input type="checkbox" name="book_subcategory_ids[]" value="{{ $subcategory->id }}" @checked(in_array($subcategory->id, $bookSubcategoryIds, true))><span>{{ $subcategory->name }}</span></label>
                        @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-2">
                    <label class="field-label">Stationery Subcategories</label>
                    <div class="multi-filter" data-placeholder="All Stationery Subcategories">
                        <button type="button" class="multi-filter-trigger" aria-expanded="false"><span>All Stationery Subcategories</span><span class="multi-filter-chevron">⌄</span></button>
                        <div class="multi-filter-menu" hidden>
                            <div class="multi-filter-actions"><button type="button" data-multi-action="all">Select all</button><button type="button" data-multi-action="none">Clear all</button></div>
                        @foreach($stationerySubcategories as $subcategory)
                            <label class="multi-filter-option"><input type="checkbox" name="stationery_subcategory_ids[]" value="{{ $subcategory->id }}" @checked(in_array($subcategory->id, $stationerySubcategoryIds, true))><span>{{ $subcategory->name }}</span></label>
                        @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 report-actions">
                    <button class="action-btn btn-primary-glass">Filter</button>
                    <a href="{{ request()->routeIs('reports.purchases.calculations') ? route('reports.purchases.calculations') : route('reports.suppliers') }}" class="action-btn btn-dark-glass">Reset</a>
                    <button
                        type="submit"
                        formaction="{{ route('reports.suppliers.print') }}"
                        formtarget="_blank"
                        class="action-btn btn-dark-glass border-0"
                    >
                        Print
                    </button>
                </div>
            </form>
        </div>

        @if(!$reportLoaded)
            <div class="report-section-card text-center py-5">
                <h2 class="reports-title" style="font-size: 1.5rem;">Choose filters to load the supplier report</h2>
                <p class="reports-copy mb-0">Select a period, supplier, subcategory, or barcode, then click Filter.</p>
            </div>
        @else
        @include('reports.partials.barcode-calculation')

        @if($barcode === '')
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Purchases</div>
                    <div class="reports-title" style="font-size: 1.5rem;">${{ number_format($summary['total_purchases'] ?? 0, 3) }}</div>
                    <p class="reports-copy mb-0">Net purchase value after invoice discounts in the selected period.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Total Items</div>
                    <div class="reports-title" style="font-size: 1.5rem;">{{ number_format($summary['total_item_count'] ?? 0) }}</div>
                    <p class="reports-copy mb-0">Total purchased item quantity in the visible calculations.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Supplier Rebates</div>
                    <div class="reports-title" style="font-size: 1.5rem;">${{ number_format($summary['total_adjustments'] ?? 0, 3) }}</div>
                    <p class="reports-copy mb-0">Later supplier discount documents recorded in the same period.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Supplier Outstanding</div>
                    <div class="reports-title" style="font-size: 1.5rem;">${{ number_format($summary['total_balance'] ?? 0, 3) }}</div>
                    <p class="reports-copy mb-0">Covers all subcategories for the selected suppliers and dates, after payments and rebates.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Inventory Value Reduction</div>
                    <div class="reports-title" style="font-size: 1.5rem;">${{ number_format($summary['total_inventory_reduction'] ?? 0, 3) }}</div>
                    <p class="reports-copy mb-0">Cost reduction still sitting in remaining stock. This is not profit yet.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Sold Qty Cost Correction</div>
                    <div class="reports-title" style="font-size: 1.5rem;">${{ number_format($summary['total_cogs_correction'] ?? 0, 3) }}</div>
                    <p class="reports-copy mb-0">Only the portion tied to quantities already sold moves realized profit.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="report-section-card h-100">
                    <div class="field-label mb-2">Realized Supplier Profit</div>
                    <div class="reports-title" style="font-size: 1.5rem;">${{ number_format($summary['total_profit'] ?? 0, 3) }}</div>
                    <p class="reports-copy mb-0">Calculated from sold quantities allocated back to supplier purchase layers.</p>
                </div>
            </div>
        </div>

        <div class="report-section-card">
            <div class="glass-accordion" id="supplierReportAccordion">
                @foreach($supplierBalances as $row)
                    <div class="accordion-item bg-transparent border-0 mb-3">
                        <h2 class="accordion-header">
                            <button
                                class="accordion-button collapsed d-flex justify-content-between supplier-report-toggle"
                                type="button"
                                data-supplier-toggle="#supplierCollapse{{ $row->supplier_id }}"
                                aria-expanded="false"
                                aria-controls="supplierCollapse{{ $row->supplier_id }}"
                            >
                                <div class="d-flex justify-content-between w-100 pe-3 flex-wrap gap-3">
                                    <span class="fw-bold text-white">{{ $row->supplier }}</span>
                                    <span class="small text-white">Purchases: ${{ number_format($row->total, 3) }}</span>
                                    <span class="small text-white">Items: {{ number_format($row->item_count ?? 0) }}</span>
                                    <span class="small text-white">Rebates: ${{ number_format($row->adjustments, 3) }}</span>
                                    <span class="small text-white">Stock Impact: ${{ number_format($row->inventory_reduction, 3) }}</span>
                                    <span class="small text-white">Sold Correction: ${{ number_format($row->cogs_correction, 3) }}</span>
                                    <span class="small text-white">Sold: {{ number_format($row->sold_quantity,0) }}</span>
                                    <span class="small {{ $row->profit >= 0 ? 'text-profit' : 'text-loss' }}">Realized Profit: ${{ number_format($row->profit, 3) }}</span>
                                    <span class="small {{ $row->balance > 0 ? 'text-loss' : 'text-profit' }}">Supplier balance (all subcategories) — Balance: ${{ number_format($row->balance, 3) }}</span>
                                </div>
                                <span class="accordion-chevron" aria-hidden="true">⌄</span>
                            </button>
                        </h2>
                        <div id="supplierCollapse{{ $row->supplier_id }}" class="supplier-report-panel" hidden>
                            <div class="accordion-body supplier-accordion-body px-0 pt-3">
                                <div class="table-responsive">
                                    <table class="report-table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Subcategory</th>
                                                <th class="text-center">Type</th>
                                                <th class="text-center">Gross Purchased</th>
                                                <th class="text-center">Returned</th>
                                                <th class="text-center">Net Purchased</th>
                                                <th class="text-center">Remaining Stock</th>
                                                <th class="text-center">Actual Stock</th>
                                                <th class="text-center">Sold</th>
                                                <th class="text-end">Avg Cost</th>
                                                <th class="text-end">Purchase Amount</th>
                                                <th class="text-end">Rebates</th>
                                                <th class="text-end">Remaining Stock Impact</th>
                                                <th class="text-end">Sold Qty Correction</th>
                                                <th class="text-end">Realized Profit</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($row->products as $product)
                                                <tr>
                                                    <td class="text-white">
                                                        <div class="fw-bold">{{ $product->name }}</div>
                                                        <div class="small product-code-text">{{ $product->code ?: 'No code' }}</div>
                                                    </td>
                                                    <td>{{ $product->subcategory }}</td>
                                                    <td class="text-center"><span class="badge-pill">{{ ucfirst($product->item_type) }}</span></td>
                                                    <td class="text-center text-white">{{ number_format($product->purchased_quantity,0) }}</td>
                                                    <td class="text-center text-loss">{{ number_format($product->returned_quantity,0) }}</td>
                                                    <td class="text-center text-white">{{ number_format($product->net_purchased_quantity,0) }}</td>
                                                    <td class="text-center text-white">{{ number_format($product->remaining_quantity,0) }}</td>
                                                    <td class="text-center text-white">{{ number_format($product->current_stock,0) }}</td>
                                                    <td class="text-center text-white">{{ number_format($product->sold_quantity,0) }}</td>
                                                    <td class="text-end">${{ number_format($product->avg_cost, 3) }}</td>
                                                    <td class="text-end">${{ number_format($product->purchase_amount, 3) }}</td>
                                                    <td class="text-end">${{ number_format($product->discount_amount, 3) }}</td>
                                                    <td class="text-end">${{ number_format($product->inventory_reduction, 3) }}</td>
                                                    <td class="text-end">${{ number_format($product->cogs_correction, 3) }}</td>
                                                    <td class="text-end">
                                                        <span class="balance-pill {{ $product->realized_profit >= 0 ? 'pill-green' : 'pill-red' }}">
                                                            ${{ number_format($product->realized_profit, 3) }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="15" class="text-center empty-state-text">No supplier product movement found in this period.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <div class="supplier-footnote">
                                    Net Purchased = Gross Purchased - Returned. Actual Stock is the live product quantity; Remaining Stock is the supplier-cost allocation. Remaining Stock Impact lowers inventory value only. Sold Qty Correction affects realized profit only for quantities already sold.
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.14), transparent 28%),
        radial-gradient(circle at bottom right, rgba(16, 185, 129, 0.12), transparent 24%),
        linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative;
    overflow-x: hidden;
    overflow-y: visible;
    color: #f8fafc;
    font-family: 'DM Mono', monospace;
}

.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.16; pointer-events: none; }
.reports-spot-one { width: 400px; height: 400px; background: #38bdf8; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #22c55e; left: -100px; bottom: -100px; }

.reports-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; margin-bottom: 30px; }
.reports-kicker { color: #38bdf8; font-size: 0.7rem; letter-spacing: 0.2em; margin-bottom: 8px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.2rem; margin: 0; color: #f8fafc !important; }
.reports-copy { color: #94a3b8 !important; font-size: 0.9rem; margin-top: 10px; }

.reports-back {
    text-decoration: none;
    color: #dbeafe !important;
    background: rgba(255,255,255,0.05);
    padding: 10px 20px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    font-size: 0.75rem;
    transition: 0.2s;
}

.report-section-card {
    background: rgba(30, 41, 59, 0.4);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 24px;
}
.report-filter-card { position: relative; z-index: 40; overflow: visible; }

.field-label { display: block; font-size: 0.65rem; color: #64748b; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.1em; }
.inv-input {
    width: 100%;
    background: #0f172a;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px;
    color: #f8fafc;
    padding: 10px;
    font-size: 0.85rem;
}
.inv-input option { color: #f8fafc; background: #0f172a; }

.multi-filter { position: relative; }
.multi-filter-trigger {
    width: 100%; min-height: 42px; display: flex; align-items: center; justify-content: space-between; gap: 8px;
    background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #f8fafc;
    padding: 10px; font: inherit; font-size: 0.85rem; text-align: left;
}
.multi-filter-trigger:hover, .multi-filter.is-open .multi-filter-trigger { border-color: rgba(56, 189, 248, 0.65); }
.multi-filter-trigger > span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.multi-filter-chevron { color: #94a3b8; font-size: 1.2rem; line-height: 1; transition: transform .2s; }
.multi-filter.is-open .multi-filter-chevron { transform: rotate(180deg); }
.multi-filter-menu {
    position: absolute; z-index: 10; top: calc(100% + 6px); left: 0; width: 100%; min-width: 210px; max-height: 245px;
    overflow-y: auto; padding: 6px; background: #111c2d; border: 1px solid rgba(56, 189, 248, 0.35); border-radius: 10px;
    box-shadow: 0 16px 32px rgba(0,0,0,0.32);
}
.multi-filter-option { display: flex; align-items: center; gap: 9px; padding: 8px; border-radius: 7px; color: #e2e8f0; cursor: pointer; font-size: .8rem; }
.multi-filter-option:hover { background: rgba(56, 189, 248, .12); }
.multi-filter-option input { accent-color: #38bdf8; }
.multi-filter-actions { display: flex; gap: 6px; padding: 3px 3px 7px; border-bottom: 1px solid rgba(255,255,255,.1); margin-bottom: 4px; }
.multi-filter-actions button { border: 0; border-radius: 6px; padding: 5px 7px; background: rgba(56, 189, 248, .12); color: #bae6fd; font: inherit; font-size: .72rem; }
.multi-filter-actions button:hover { background: rgba(56, 189, 248, .24); }

/* Keep supplier filter choices readable after the shared application theme is applied. */
.reports-shell:not(.purchase-calculation-mode) .multi-filter-menu,
.reports-shell:not(.purchase-calculation-mode) .multi-filter-option,
.reports-shell:not(.purchase-calculation-mode) .multi-filter-option span {
    color: #f8fafc !important;
    -webkit-text-fill-color: #f8fafc !important;
}
.reports-shell:not(.purchase-calculation-mode) .multi-filter-actions button {
    color: #bae6fd !important;
    -webkit-text-fill-color: #bae6fd !important;
}

/* Purchase Calculations uses the same clear field treatment as invoice forms. */
.purchase-calculation-mode .multi-filter-trigger {
    background: #fff !important;
    color: #20242c !important;
    border: 1px solid #bcc3cc !important;
    border-radius: 2px !important;
    box-shadow: none !important;
}
.purchase-calculation-mode .multi-filter-trigger:hover,
.purchase-calculation-mode .multi-filter.is-open .multi-filter-trigger,
.purchase-calculation-mode .multi-filter-trigger:focus {
    background: #fff !important;
    color: #20242c !important;
    border-color: #6f1028 !important;
    box-shadow: 0 0 0 3px rgba(111, 16, 40, .12) !important;
    outline: none !important;
}
.purchase-calculation-mode .multi-filter-chevron {
    color: #596370 !important;
}
.purchase-calculation-mode .multi-filter-menu {
    background: #fff !important;
    color: #20242c !important;
    border: 1px solid #bcc3cc !important;
    border-radius: 2px !important;
    box-shadow: 0 14px 34px rgba(32, 36, 44, .18) !important;
}
.purchase-calculation-mode .multi-filter-option {
    color: #20242c !important;
    -webkit-text-fill-color: #20242c !important;
    border-radius: 2px !important;
}
.purchase-calculation-mode .multi-filter-option span {
    color: #20242c !important;
    -webkit-text-fill-color: #20242c !important;
}
.purchase-calculation-mode .multi-filter-option:hover {
    background: #fbf5f7 !important;
}
.purchase-calculation-mode .multi-filter-option input {
    accent-color: #6f1028 !important;
}
.purchase-calculation-mode .multi-filter-actions {
    border-color: #d9dde3 !important;
}
.purchase-calculation-mode .multi-filter-actions button {
    background: #f6e9ed !important;
    color: #6f1028 !important;
    border: 1px solid #cda9b4 !important;
    border-radius: 2px !important;
}
.purchase-calculation-mode .multi-filter-actions button:hover {
    background: #ead2da !important;
    color: #430716 !important;
}

.report-table { width: 100%; min-width: 980px; border-collapse: collapse; }
.report-table th {
    padding: 15px 12px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.7rem;
    text-transform: uppercase;
    color: #64748b;
}
.report-table td {
    padding: 18px 12px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    font-size: 0.9rem;
    color: #e2e8f0;
    vertical-align: top;
}

/* Compact grid applies only to Purchase Calculations while the style is being reviewed. */
.purchase-calculation-mode .report-table {
    min-width: 900px;
    border: 1px solid rgba(255,255,255,0.2);
}
.purchase-calculation-mode .report-table th,
.purchase-calculation-mode .report-table td {
    padding: 4px 7px;
    border: 1px solid rgba(255,255,255,0.16);
    font-size: 0.76rem;
    line-height: 1.15;
    vertical-align: middle;
}
.purchase-calculation-mode .report-table th {
    padding: 6px 7px;
    font-size: 0.62rem;
}
.purchase-calculation-mode .report-table td .fw-bold,
.purchase-calculation-mode .report-table td .product-code-text {
    display: inline;
    font-size: inherit;
    line-height: inherit;
}
.purchase-calculation-mode .report-table td .product-code-text::before {
    content: ' · ';
    color: #64748b;
}
.purchase-calculation-mode .report-table .badge-pill {
    padding: 3px 6px;
    font-size: 0.68rem;
}
.purchase-calculation-mode .report-table .balance-pill {
    padding: 3px 6px;
    font-size: 0.72rem;
}

.balance-pill {
    padding: 6px 12px;
    border-radius: 8px;
    font-weight: bold;
    font-size: 0.85rem;
}
.pill-red { background: rgba(239, 68, 68, 0.14); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.22); }
.pill-green { background: rgba(16, 185, 129, 0.14); color: #86efac; border: 1px solid rgba(16, 185, 129, 0.22); }
.text-profit { color: #86efac; }
.text-loss { color: #fca5a5; }
.product-code-text,
.empty-state-text {
    color: #94a3b8 !important;
}

.glass-accordion .accordion-button {
    background: rgba(15, 23, 42, 0.72);
    border: 1px solid rgba(255,255,255,0.08);
    color: #f8fafc;
    border-radius: 12px !important;
    padding: 18px;
    box-shadow: none;
    gap: 12px;
}

.glass-accordion .accordion-button:not(.collapsed) {
    background: rgba(14, 165, 233, 0.14);
    border-color: rgba(56, 189, 248, 0.35);
}

.glass-accordion .accordion-button::after {
    display: none;
}

.accordion-chevron {
    margin-left: auto;
    flex-shrink: 0;
    width: 2rem;
    height: 2rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #e2e8f0;
    font-size: 1.3rem;
    font-weight: 700;
    line-height: 1;
    transition: transform .2s ease-in-out, background-color .2s ease-in-out, border-color .2s ease-in-out;
}

.glass-accordion .accordion-button:not(.collapsed) .accordion-chevron {
    transform: rotate(-180deg);
    background: rgba(56, 189, 248, 0.18);
    border-color: rgba(56, 189, 248, 0.3);
    color: #f8fafc;
}
.glass-accordion .accordion-item,
.glass-accordion .accordion-collapse,
.glass-accordion .accordion-body {
    overflow: visible;
}
.glass-accordion {
    overflow: visible;
}

.supplier-report-panel {
    padding-top: 14px;
}

.supplier-report-toggle .accordion-chevron {
    transition: transform .2s ease-in-out, background-color .2s ease-in-out, border-color .2s ease-in-out;
}

.supplier-report-toggle:not(.collapsed) .accordion-chevron {
    transform: rotate(-180deg);
}

.supplier-accordion-body {
    padding-bottom: 4px;
}

.supplier-footnote {
    margin-top: 12px;
    color: #94a3b8;
    font-size: 0.78rem;
}

.table-responsive {
    overflow-x: auto;
    overflow-y: visible;
}

.action-btn {
    border: none;
    border-radius: 12px;
    padding: 10px;
    font-weight: 600;
    font-size: 0.85rem;
    transition: 0.2s;
    text-decoration: none;
    text-align: center;
}
.btn-primary-glass { background: #38bdf8; color: #081018; }
.btn-dark-glass { background: rgba(255,255,255,0.05); color: #f8fafc; border: 1px solid rgba(255,255,255,0.1); }

.reports-title,
.text-white {
    color: #f8fafc !important;
}

.badge-pill {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.12);
    color: #e2e8f0 !important;
}

@media (max-width: 767px) {
    .reports-header {
        flex-direction: column;
    }

    .report-section-card {
        padding: 18px;
    }

    .glass-accordion .accordion-button {
        padding: 16px;
    }
}
</style>
<script>
window.addEventListener('load', function () {
    document.querySelectorAll('.multi-filter').forEach((filter) => {
        const trigger = filter.querySelector('.multi-filter-trigger');
        const menu = filter.querySelector('.multi-filter-menu');
        const label = trigger.querySelector('span:first-child');
        const updateLabel = () => {
            const selected = Array.from(filter.querySelectorAll('input:checked')).map((input) => input.parentElement.textContent.trim());
            label.textContent = selected.length ? (selected.length <= 2 ? selected.join(', ') : `${selected.length} selected`) : filter.dataset.placeholder;
        };
        const close = () => { filter.classList.remove('is-open'); menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };

        updateLabel();
        trigger.addEventListener('click', () => {
            const willOpen = menu.hidden;
            document.querySelectorAll('.multi-filter.is-open').forEach((openFilter) => {
                openFilter.classList.remove('is-open');
                openFilter.querySelector('.multi-filter-menu').hidden = true;
                openFilter.querySelector('.multi-filter-trigger').setAttribute('aria-expanded', 'false');
            });
            if (willOpen) { filter.classList.add('is-open'); menu.hidden = false; trigger.setAttribute('aria-expanded', 'true'); }
        });
        filter.querySelectorAll('input').forEach((input) => input.addEventListener('change', updateLabel));
        filter.querySelectorAll('[data-multi-action]').forEach((action) => action.addEventListener('click', () => {
            const shouldSelect = action.dataset.multiAction === 'all';
            filter.querySelectorAll('input').forEach((input) => { input.checked = shouldSelect; });
            updateLabel();
        }));
        document.addEventListener('click', (event) => { if (!filter.contains(event.target)) close(); });
    });

    document.querySelectorAll('.supplier-report-toggle').forEach((toggleButton) => {
        toggleButton.addEventListener('click', function () {
            const targetSelector = this.getAttribute('data-supplier-toggle');
            if (!targetSelector) {
                return;
            }

            const targetPanel = document.querySelector(targetSelector);
            if (!targetPanel) {
                return;
            }

            const willOpen = targetPanel.hasAttribute('hidden');

            document.querySelectorAll('.supplier-report-panel').forEach((panel) => {
                panel.hidden = true;
            });

            document.querySelectorAll('.supplier-report-toggle').forEach((button) => {
                button.classList.add('collapsed');
                button.setAttribute('aria-expanded', 'false');
            });

            if (willOpen) {
                targetPanel.hidden = false;
                this.classList.remove('collapsed');
                this.setAttribute('aria-expanded', 'true');

                window.setTimeout(() => {
                    targetPanel.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
                }, 40);
            }
        });
    });
});
</script>
@endsection
