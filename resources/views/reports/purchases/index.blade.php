@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1480px;">
        <div class="reports-header no-print">
            <div>
                <div class="reports-kicker">PURCHASE ORDERS</div>
                <h1 class="reports-title">Order Builder</h1>
                <p class="reports-copy">Prepare low-stock supplier orders, adjust reorder quantities, and print a clean purchasing order sheet.</p>
            </div>
            <div class="reports-header-actions">
                <a href="{{ route('reports.purchases') }}" class="reports-back">Back to Purchase Pages</a>
                <button
                    type="submit"
                    id="printPurchaseReportBtn"
                    form="purchaseReportFilterForm"
                    formaction="{{ route('reports.purchases.orders.print') }}"
                    formmethod="POST"
                    formtarget="_blank"
                    onclick="handleOrderQuantityChange()"
                    class="action-btn btn-dark-glass">
                    Print Report
                </button>
            </div>
        </div>

        <div class="report-section-card mb-4 no-print">
            <form method="GET" id="purchaseReportFilterForm" class="row g-3 align-items-end">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" data-print-csrf disabled>
                <div class="col-lg-2 col-md-4">
                    <label class="field-label">Item Type</label>
                    <select name="type" id="typeFilter" class="inv-input" onchange="handleTypeChange(this)">
                        <option value="book" @selected($type === 'book')>Books</option>
                        <option value="stationery" @selected($type === 'stationery')>Stationery</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="field-label">Supplier</label>
                    <select name="supplier_id" class="inv-input">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                            <option value="{{ $supplier->id }}" @selected($supplierId === $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="field-label">Barcode</label>
                    <input type="search" name="barcode" class="inv-input" value="{{ $barcode }}" placeholder="Scan or enter barcode" data-barcode-input data-barcode-scan-target data-barcode-submit-on-scan="true" autocomplete="off">
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="field-label">Subcategories</label>
                    <details class="filter-dropdown" id="subcategoryFilter">
                        <summary class="inv-input filter-dropdown-toggle">
                            <span>
                                @if($subcategoryIds->isNotEmpty())
                                    {{ $subcategoryIds->count() }} subcategor{{ $subcategoryIds->count() === 1 ? 'y' : 'ies' }} selected
                                @else
                                    All Subcategories
                                @endif
                            </span>
                        </summary>
                        <div class="filter-dropdown-panel">
                            <label class="check-row check-row-block">
                                <input type="checkbox" data-select-all-subcategories {{ $subcategoryIds->isEmpty() ? 'checked' : '' }}>
                                <span>All Subcategories</span>
                            </label>
                            @foreach($subcategories as $subcategory)
                                <label class="check-row check-row-block">
                                    <input
                                        type="checkbox"
                                        name="subcategory_ids[]"
                                        value="{{ $subcategory->id }}"
                                        @checked($subcategoryIds->contains($subcategory->id))
                                    >
                                    <span>{{ $subcategory->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </details>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="field-label">Layout</label>
                    <select name="layout" class="inv-input">
                        <option value="subcategory" @selected($layout === 'subcategory')>Subcategory View</option>
                        <option value="supplier" @selected($layout === 'supplier')>Supplier View</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="check-row">
                        <input type="checkbox" name="include_unlinked_products" value="1" @checked($includeUnlinkedProducts)>
                        <span>Include products that are not currently linked to the selected supplier.</span>
                    </label>
                </div>
                <div class="col-12 d-flex gap-2">
                    <label class="check-row" style="color: var(--ui-text, #1f2937)">
                        <input type="checkbox" name="include_sufficient_stock" value="1" @checked($includeSufficientStock)>
                        <span>Include products with sufficient stock ({{ $threshold }} or more). By default, only stock below {{ $threshold }} is shown.</span>
                    </label>
                </div>
                <div class="col-12 report-actions">
                    <button type="submit" class="action-btn btn-primary-glass">Generate Report</button>
                    <a href="{{ route('reports.purchases.orders') }}" class="action-btn btn-dark-glass">Reset</a>
                </div>
            </form>
        </div>

        @if(!$reportLoaded)
            <div class="report-section-card text-center py-5">
                <h2 class="reports-title" style="font-size: 1.5rem;">Choose filters to build purchase orders</h2>
                <p class="reports-copy mb-0">Select a supplier, barcode, stock threshold, or category, then click Generate Report.</p>
            </div>
        @else
        <div class="summary-grid mb-4">
            <div class="summary-card">
                <span class="summary-label">Order Lines</span>
                <strong>{{ number_format($summary['product_count']) }}</strong>
                <span class="summary-note">One line per product included in the order.</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Out of Stock</span>
                <strong class="text-amber">{{ number_format($summary['out_of_stock_count']) }}</strong>
                <span class="summary-note">Items with zero quantity that need urgent replenishment.</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Order Qty</span>
                <strong class="text-blue" data-summary-order-qty>{{ number_format($summary['total_order_quantity']) }}</strong>
                <span class="summary-note">This total updates as you adjust order quantities below.</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Order Amount</span>
                <strong class="text-green" data-summary-order-amount>${{ number_format($summary['total_order_amount'], 3) }}</strong>
                <span class="summary-note">This total reflects the live quantities in the order section.</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Printable Rows</span>
                <strong class="text-blue" data-selected-print-count>{{ number_format($selectedPrintRowKeys->isNotEmpty() ? $selectedPrintRowKeys->count() : $summary['product_count']) }}</strong>
                <span class="summary-note">Choose the products you want to include in the printable paper order.</span>
            </div>
        </div>

        <div class="report-section-card mb-4">
            <div class="section-head">
                <div>
                    <span class="field-label mb-2">Order Scope</span>
                    <h2 class="section-title">{{ $layout === 'subcategory' ? 'Subcategory View' : 'Supplier View' }}</h2>
                </div>
                <div class="scope-meta">
                    <span>{{ $selectedSupplier?->name ?? 'All Suppliers' }}</span>
                    <span>{{ $type === 'book' ? 'Books' : 'Stationery' }}</span>
                </div>
            </div>
            <p class="section-copy">Adjust quantities below to prepare the purchase order. Totals update live based on your changes.</p>
        </div>

        @forelse($groupSummaries as $group)
            <div class="report-section-card mb-4">
                <div class="group-head">
                    <div>
                        <span class="field-label mb-2">{{ $layout === 'subcategory' ? 'Subcategory' : 'Supplier Bucket' }}</span>
                        <h3 class="group-title">{{ $group['group'] }}</h3>
                    </div>
                    <div class="group-stats">
                        <span>Low Stock: {{ number_format($group['low_stock_count']) }}</span>
                        <span>Order Qty: <strong data-group-order-qty>{{ number_format($group['total_order_quantity']) }}</strong></span>
                        <span>Amount: <strong data-group-order-amount>${{ number_format($group['total_order_amount'], 3) }}</strong></span>
                    </div>
                </div>

                <div class="table-responsive" data-group-card>
                    <table class="report-table reorder-table">
                        <thead>
                            <tr>
                                <th class="text-center">
                                    <input type="checkbox" class="print-select-all" checked aria-label="Select all printable rows">
                                </th>
                                <th>Code</th>
                                <th>Product Name</th>
                                <th>Supplier</th>
                                <th class="text-end">Purchase Price</th>
                                <th class="text-center">Order Qty</th>
                                <th class="text-end">Total Order Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group['items'] as $item)
                                <tr class="{{ $item['is_out_of_stock'] ? 'row-out' : ($item['is_low_stock'] ? 'row-low' : '') }}">
                                    <td class="text-center">
                                        <input
                                            type="checkbox"
                                            class="print-select-input"
                                            name="selected_print_rows[]"
                                            form="purchaseReportFilterForm"
                                            value="{{ $item['row_key'] }}"
                                            @checked($selectedPrintRowKeys->isEmpty() || $selectedPrintRowKeys->contains($item['row_key']))
                                        >
                                    </td>
                                    <td>{{ $item['code'] }}</td>
                                    <td class="text-white fw-bold">
                                        {{ $item['product_name'] }}
                                        <div class="row-note row-note-muted">Current Qty: {{ number_format($item['current_quantity']) }}</div>
                                        @if($supplierId && ! $item['linked_to_selected_supplier'])
                                            <div class="row-note">Not previously linked to selected supplier</div>
                                        @endif
                                    </td>
                                    <td>{{ $item['supplier_name'] }}</td>
                                    <td class="text-end" data-unit-price="{{ number_format($item['purchase_price'], 2, '.', '') }}">${{ number_format($item['purchase_price'], 3) }}</td>
                                    <td class="text-center order-qty">
                                        <input
                                            type="number"
                                            min="0"
                                            step="1"
                                            class="order-qty-input"
                                            name="order_quantities[{{ $item['row_key'] }}]"
                                            form="purchaseReportFilterForm"
                                            value="{{ $item['order_quantity'] }}"
                                            data-row-key="{{ $item['row_key'] }}"
                                            data-unit-price="{{ number_format($item['purchase_price'], 2, '.', '') }}"
                                            data-group="{{ $loop->parent->index }}"
                                            oninput="handleOrderQuantityChange()"
                                            onchange="handleOrderQuantityChange()"
                                        >
                                    </td>
                                    <td class="text-end fw-bold" data-row-order-amount>${{ number_format($item['order_amount'], 3) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <th colspan="5" class="text-end">Group Totals</th>
                                <th class="text-center" data-group-total-qty>{{ number_format($group['total_order_quantity']) }}</th>
                                <th class="text-end" data-group-total-amount>${{ number_format($group['total_order_amount'], 3) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @empty
            <div class="report-section-card">
                <div class="empty-state">
                    <h3>No products found for this filter combination.</h3>
                    @unless($includeSufficientStock)
                        <p>Only products with stock below {{ $threshold }} are shown. To order products with higher stock, select “Include products with sufficient stock” and generate the report again.</p>
                    @endunless
                    <p>Try another supplier, switch between books and stationery, or enable the option to include products that are not linked to the selected supplier.</p>
                </div>
            </div>
        @endforelse
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');
.reports-shell { min-height: 100vh; background: linear-gradient(160deg, #07131c 0%, #111827 55%, #1f2937 100%); position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace; }
.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.18; pointer-events: none; }
.reports-spot-one { width: 420px; height: 420px; background: #f59e0b; right: -80px; top: -80px; }
.reports-spot-two { width: 420px; height: 420px; background: #22c55e; left: -80px; bottom: -80px; }
.reports-header { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; margin-bottom: 30px; }
.reports-kicker { color: #f59e0b; font-size: 0.72rem; letter-spacing: 0.24em; margin-bottom: 10px; }
.reports-title { margin: 0; font-family: 'Syne', sans-serif; font-size: 2.4rem; font-weight: 800; }
.reports-copy { color: #94a3b8; font-size: 0.92rem; max-width: 720px; margin-top: 12px; line-height: 1.7; }
.reports-back, .action-btn { text-decoration: none; border-radius: 999px; padding: 12px 18px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(255, 255, 255, 0.12); }
.reports-back, .btn-dark-glass { background: rgba(255, 255, 255, 0.05); color: #f8fafc; }
.btn-primary-glass { background: #f59e0b; color: #111827; border-color: transparent; }
.report-section-card, .summary-card { background: rgba(15, 23, 42, 0.58); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; backdrop-filter: blur(14px); }
.report-section-card { position: relative; padding: 24px; }
.report-section-card.no-print { overflow: visible; z-index: 40; }
.field-label { display: block; margin-bottom: 8px; color: #64748b; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.12em; }
.inv-input { width: 100%; background: #0f172a; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; color: #f8fafc; padding: 11px 12px; font-size: 0.86rem; }
.filter-dropdown { position: relative; }
.filter-dropdown-toggle { list-style: none; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none; }
.filter-dropdown-toggle::-webkit-details-marker { display: none; }
.filter-dropdown-toggle::after { content: '▾'; color: #94a3b8; font-size: 0.9rem; }
.filter-dropdown[open] .filter-dropdown-toggle::after { content: '▴'; }
.filter-dropdown-panel { position: absolute; top: calc(100% + 8px); left: 0; right: 0; z-index: 80; max-height: 280px; overflow-y: auto; background: #0f172a; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 16px; padding: 10px; box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35); }
.check-row { display: inline-flex; gap: 10px; align-items: center; color: #cbd5e1; font-size: 0.82rem; }
.check-row-block { display: flex; width: 100%; padding: 8px 6px; border-radius: 10px; }
.check-row-block:hover { background: rgba(255, 255, 255, 0.04); }
#subcategoryFilter .filter-dropdown-panel { background: #fff; color: #1f2937; border-color: #9ca3af; border-radius: 4px; padding: 8px; max-height: min(360px, 60vh); }
#subcategoryFilter .check-row-block { min-height: 44px; margin: 0; padding: 10px; gap: 12px; color: #1f2937; font-size: 0.9rem; line-height: 1.5; cursor: pointer; border-radius: 4px; }
#subcategoryFilter .check-row-block span { min-width: 0; overflow-wrap: anywhere; }
#subcategoryFilter input[type="checkbox"] { width: 18px; height: 18px; flex: 0 0 18px; accent-color: var(--burgundy-800, #701a35); cursor: pointer; }
#subcategoryFilter .check-row-block:hover { background: #f3f4f6; }
#subcategoryFilter .check-row-block:has(input:checked) { background: #fce7ee; color: #701a35; font-weight: 700; }
#subcategoryFilter .check-row-block:focus-within,
#subcategoryFilter .filter-dropdown-toggle:focus-visible { outline: 2px solid #701a35; outline-offset: -2px; }
#subcategoryFilter .filter-dropdown-toggle::after { content: ''; width: 8px; height: 8px; flex: 0 0 8px; margin-left: 12px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg); }
#subcategoryFilter[open] .filter-dropdown-toggle::after { content: ''; transform: rotate(225deg); }
.summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.summary-card { padding: 18px 20px; }
.summary-label { display: block; color: #94a3b8; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 10px; }
.summary-card strong { display: block; font-size: 1.8rem; color: #f8fafc; }
.summary-note { display: block; margin-top: 10px; color: #64748b; font-size: 0.76rem; line-height: 1.6; }
.section-head, .group-head { display: flex; justify-content: space-between; gap: 18px; align-items: flex-start; }
.section-title, .group-title { margin: 0; font-family: 'Syne', sans-serif; font-size: 1.4rem; }
.section-copy { margin: 16px 0 0; color: #94a3b8; font-size: 0.82rem; line-height: 1.7; }
.scope-meta, .group-stats { display: flex; flex-wrap: wrap; gap: 10px; }
.scope-meta span, .group-stats span { padding: 8px 10px; border-radius: 999px; background: rgba(255, 255, 255, 0.06); color: #cbd5e1; font-size: 0.72rem; }
.report-table { width: 100%; min-width: 1120px; border-collapse: collapse; }
.report-table th, .report-table td { padding: 13px 12px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); font-size: 0.8rem; vertical-align: middle; }
.report-table th { color: #64748b; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.08em; }
.row-low { background: rgba(245, 158, 11, 0.08); }
.row-out { background: rgba(239, 68, 68, 0.12); }
.qty-cell { font-weight: 700; }
.qty-alert { color: #fbbf24; }
.order-qty { color: #38bdf8; font-weight: 700; }
.row-note { margin-top: 6px; color: #fca5a5; font-size: 0.68rem; }
.row-note-muted { color: #94a3b8; }
.order-qty-input { width: 92px; background: #0f172a; border: 1px solid rgba(255,255,255,0.12); border-radius: 10px; color: #f8fafc; padding: 8px 10px; text-align: center; }
.print-select-input,
.print-select-all { width: 16px; height: 16px; accent-color: #f59e0b; cursor: pointer; }
.total-row th { border-top: 2px solid rgba(255, 255, 255, 0.12); border-bottom: none; padding-top: 18px; color: #f8fafc; }
.text-blue { color: #38bdf8; }
.text-amber { color: #f59e0b !important; }
.text-green { color: #22c55e !important; }
.empty-state { text-align: center; padding: 32px 18px; }
.empty-state h3 { font-family: 'Syne', sans-serif; margin-bottom: 10px; }
.empty-state p { color: #94a3b8; margin: 0; }
@media (max-width: 1100px) { .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 768px) { .reports-header, .section-head, .group-head { flex-direction: column; } .summary-grid { grid-template-columns: 1fr; } }
</style>

<script>
function setOrderStateInputsEnabled(enabled) {
    document.querySelectorAll('.order-qty-input, .print-select-input').forEach(function (input) {
        input.disabled = !enabled;
    });
}

function setPrintCsrfEnabled(enabled) {
    var csrfInput = document.querySelector('[data-print-csrf]');
    if (csrfInput) {
        csrfInput.disabled = !enabled;
    }
}

function handleTypeChange(select) {
    const form = select.form;
    if (!form) {
        return;
    }

    const subcategoryFilter = form.querySelector('#subcategoryFilter');
    if (subcategoryFilter) {
        subcategoryFilter.querySelectorAll('input[type="checkbox"]').forEach(input => {
            input.checked = false;
        });

        const selectAllCheckbox = subcategoryFilter.querySelector('[data-select-all-subcategories]');
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = true;
        }
    }

    setOrderStateInputsEnabled(false);
    form.requestSubmit();
}

function syncSubcategoryFilterState() {
    const dropdown = document.getElementById('subcategoryFilter');
    if (!dropdown) {
        return;
    }

    const summaryText = dropdown.querySelector('.filter-dropdown-toggle span');
    const selectAllCheckbox = dropdown.querySelector('[data-select-all-subcategories]');
    const itemCheckboxes = Array.from(dropdown.querySelectorAll('input[name="subcategory_ids[]"]'));
    const selectedCount = itemCheckboxes.filter(input => input.checked).length;

    if (selectAllCheckbox) {
        selectAllCheckbox.checked = selectedCount === 0;
    }

    if (summaryText) {
        summaryText.textContent = selectedCount === 0
            ? 'All Subcategories'
            : `${selectedCount} subcategor${selectedCount === 1 ? 'y' : 'ies'} selected`;
    }
}

window.addEventListener('load', () => {
    const dropdown = document.getElementById('subcategoryFilter');
    if (dropdown) {
        const selectAllCheckbox = dropdown.querySelector('[data-select-all-subcategories]');
        const itemCheckboxes = Array.from(dropdown.querySelectorAll('input[name="subcategory_ids[]"]'));

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', () => {
                if (selectAllCheckbox.checked) {
                    itemCheckboxes.forEach(input => {
                        input.checked = false;
                    });
                }

                syncSubcategoryFilterState();
            });
        }

        itemCheckboxes.forEach(input => {
            input.addEventListener('change', () => {
                syncSubcategoryFilterState();
            });
        });

        syncSubcategoryFilterState();
    }
});

function formatMoney(value) {
    return `$${Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 3, maximumFractionDigits: 3 })}`;
}

function formatInteger(value) {
    return Number(value || 0).toLocaleString();
}

function recalculateOrderTotals() {
    var overallQty = 0;
    var overallAmount = 0;
    var groupCards = document.querySelectorAll('[data-group-card]');

    groupCards.forEach(function (groupCard) {
        var groupQty = 0;
        var groupAmount = 0;
        var sectionCard = groupCard.closest('.report-section-card');

        groupCard.querySelectorAll('.order-qty-input').forEach(function (input) {
            var quantity = Math.max(0, parseInt(input.value || '0', 10) || 0);
            var unitPrice = parseFloat(input.getAttribute('data-unit-price') || '0') || 0;
            var rowAmount = quantity * unitPrice;
            var row = input.closest('tr');
            var rowAmountCell = row ? row.querySelector('[data-row-order-amount]') : null;

            input.value = String(quantity);

            if (rowAmountCell) {
                rowAmountCell.textContent = formatMoney(rowAmount);
            }

            groupQty += quantity;
            groupAmount += rowAmount;
        });

        if (sectionCard) {
            var groupQtyBadge = sectionCard.querySelector('[data-group-order-qty]');
            var groupAmountBadge = sectionCard.querySelector('[data-group-order-amount]');

            if (groupQtyBadge) {
                groupQtyBadge.textContent = formatInteger(groupQty);
            }

            if (groupAmountBadge) {
                groupAmountBadge.textContent = formatMoney(groupAmount);
            }
        }

        var groupTotalQty = groupCard.querySelector('[data-group-total-qty]');
        var groupTotalAmount = groupCard.querySelector('[data-group-total-amount]');

        if (groupTotalQty) {
            groupTotalQty.textContent = formatInteger(groupQty);
        }

        if (groupTotalAmount) {
            groupTotalAmount.textContent = formatMoney(groupAmount);
        }

        overallQty += groupQty;
        overallAmount += groupAmount;
    });

    var summaryQty = document.querySelector('[data-summary-order-qty]');
    var summaryAmount = document.querySelector('[data-summary-order-amount]');

    if (summaryQty) {
        summaryQty.textContent = formatInteger(overallQty);
    }

    if (summaryAmount) {
        summaryAmount.textContent = formatMoney(overallAmount);
    }
}

function handleOrderQuantityChange() {
    recalculateOrderTotals();
    syncOrderQuantityHiddenInputs();
}

function syncOrderQuantityHiddenInputs() {
    document.querySelectorAll('.order-qty-input').forEach(function (input) {
        input.value = String(Math.max(0, parseInt(input.value || '0', 10) || 0));
    });
}

function syncPrintableSelectionCount() {
    var countNode = document.querySelector('[data-selected-print-count]');
    if (!countNode) {
        return;
    }

    var selectedCount = document.querySelectorAll('.print-select-input:checked').length;
    countNode.textContent = formatInteger(selectedCount);
}

function bindPrintableSelectionEvents() {
    document.querySelectorAll('.print-select-all').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            document.querySelectorAll('.print-select-input').forEach(function (input) {
                input.checked = toggle.checked;
            });

            document.querySelectorAll('.print-select-all').forEach(function (otherToggle) {
                otherToggle.checked = toggle.checked;
            });

            syncPrintableSelectionCount();
        });
    });

    document.querySelectorAll('.print-select-input').forEach(function (input) {
        input.addEventListener('change', function () {
            var allSelected = document.querySelectorAll('.print-select-input').length === document.querySelectorAll('.print-select-input:checked').length;

            document.querySelectorAll('.print-select-all').forEach(function (toggle) {
                toggle.checked = allSelected;
            });

            syncPrintableSelectionCount();
        });
    });

    syncPrintableSelectionCount();
}

window.handleOrderQuantityChange = handleOrderQuantityChange;

window.addEventListener('DOMContentLoaded', function () {
    var sourceForm = document.getElementById('purchaseReportFilterForm');
    var printButton = document.getElementById('printPurchaseReportBtn');

    if (sourceForm) {
        sourceForm.addEventListener('submit', function (event) {
            handleOrderQuantityChange();

            var isPrintSubmit = printButton && event.submitter === printButton;
            setOrderStateInputsEnabled(isPrintSubmit);
            setPrintCsrfEnabled(isPrintSubmit);
        });
    }

    document.addEventListener('input', function (event) {
        if (event.target && event.target.matches('.order-qty-input')) {
            handleOrderQuantityChange();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target && event.target.matches('.order-qty-input')) {
            handleOrderQuantityChange();
        }
    });

    recalculateOrderTotals();
    syncOrderQuantityHiddenInputs();
    bindPrintableSelectionEvents();
    setOrderStateInputsEnabled(true);
    setPrintCsrfEnabled(false);
});
</script>
@endsection
