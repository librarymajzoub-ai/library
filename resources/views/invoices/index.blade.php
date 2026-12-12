@extends('layouts.app')

@section('content')

@php
    $isProductSearchActive = filled(request('product_search'));
    $isInvoiceNumberSearchActive = filled(request('invoice_number'));
    $productSearchMatches = collect($productSearchMatches ?? [])
        ->map(fn ($ids) => collect($ids)->map(fn ($id) => (int) $id)->all())
        ->all();
    $isProductMatch = function ($item) use ($productSearchMatches, $isProductSearchActive) {
        if (! $isProductSearchActive) {
            return false;
        }

        return in_array((int) $item->item_id, $productSearchMatches[$item->item_type] ?? [], true);
    };
@endphp

<div class="detail-shell invoice-ledger-theme">
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1400px;">

        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
                <div class="detail-kicker">FINANCIAL LEDGER</div>
                <h1 class="detail-title">Invoices & Transactions</h1>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('invoices.create', request()->query()) }}" class="action-link action-link-primary">
                    + New Invoice
                </a>
                @can('manage-supplier-adjustments')
                    <a href="{{ route('supplier-discount-adjustments.index') }}" class="action-link action-link-warm">
                        Supplier Adjustments
                    </a>
                @endcan
                <a href="{{ route('dashboard') }}" class="action-link action-link-muted">
                    Back Dashboard
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="glass-panel mb-4 p-4">
            <form method="GET" action="{{ route('invoices.index') }}" id="invoiceFiltersForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="metric-label" for="invoiceNumberSearch">Go to Invoice #</label>
                        <input type="number" name="invoice_number" id="invoiceNumberSearch" class="pro-input w-100" value="{{ request('invoice_number') }}" placeholder="Invoice number" min="1" inputmode="numeric" autocomplete="off">
                        <div class="barcode-input-hint">Type a number to search automatically.</div>
                    </div>
                    <div class="col-md-2">
                        <label class="metric-label">Type</label>
                        <select name="type" class="pro-input pro-select w-100">
                            <option value="">All Types</option>
                            <option value="sale" {{ request('type')=='sale'?'selected':'' }}>Sale</option>
                            <option value="sale_return" {{ request('type')=='sale_return'?'selected':'' }}>Sale Return</option>
                            <option value="purchase" {{ request('type')=='purchase'?'selected':'' }}>Purchase</option>
                            <option value="purchase_return" {{ request('type')=='purchase_return'?'selected':'' }}>Purchase Return</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="metric-label">From</label>
                        <input type="date" name="from_date" class="pro-input w-100" value="{{ request('from_date') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="metric-label">To</label>
                        <input type="date" name="to_date" class="pro-input w-100" value="{{ request('to_date') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="metric-label">Settlement</label>
                        <select name="payment_status" class="pro-input pro-select w-100">
                            <option value="">All</option>
                            <option value="paid" {{ request('payment_status')=='paid'?'selected':'' }}>Paid</option>
                            <option value="unpaid" {{ request('payment_status')=='unpaid'?'selected':'' }}>Unpaid</option>
                            <option value="partial" {{ request('payment_status')=='partial'?'selected':'' }}>Partial</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="metric-label">Customer</label>
                        <select name="customer_id" class="pro-input pro-select w-100">
                            <option value="">All Customers</option>
                            @if($customers->isNotEmpty())
                                <optgroup label="Customers">
                                    @foreach($customers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                        <option value="{{ $customer->id }}" {{ (string) request('customer_id') === (string) $customer->id ? 'selected' : '' }}>
                                            {{ $customer->partner_display_name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if($employeeCustomers->isNotEmpty())
                                <optgroup label="Employees">
                                    @foreach($employeeCustomers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                        <option value="{{ $customer->id }}" {{ (string) request('customer_id') === (string) $customer->id ? 'selected' : '' }}>
                                            {{ $customer->partner_display_name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="metric-label">Supplier</label>
                        <select name="supplier_id" class="pro-input pro-select w-100">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                                <option value="{{ $supplier->id }}" {{ (string) request('supplier_id') === (string) $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->partner_display_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="metric-label">Product / Barcode</label>
                        <input type="text" name="product_search" id="purchasedProductSearch" class="pro-input w-100" value="{{ request('product_search') }}" placeholder="Search product name, code, or scan barcode" autocomplete="off" spellcheck="false" data-barcode-input data-barcode-scan-target autofocus>
                        <div class="barcode-input-hint">Barcode reader ready — scan to search all matching invoices automatically.</div>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button class="action-link action-link-primary border-0 flex-grow-1 justify-content-center">Filter</button>
                        <a href="{{ route('invoices.index', ['reset_filters' => 1]) }}" class="action-link action-link-muted flex-grow-1 justify-content-center">Reset</a>
                    </div>
                </div>
            </form>
        </section>

        <div class="glass-panel p-0 overflow-hidden border-0">
            <div id="bulkDeleteForm" data-delete-url-template="{{ url('invoices/__ID__') }}">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 px-4 py-3 border-bottom border-secondary-subtle">
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <div class="detail-kicker m-0">Bulk Actions</div>
                        <span class="invoice-count-badge">
                            {{ $invoices->count() }} {{ Str::plural('invoice', $invoices->count()) }} on this page
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <label class="bulk-check-label m-0">
                            <input type="checkbox" id="selectAllInvoices" class="bulk-check-input">
                            <span>Select this page</span>
                        </label>
                        <span class="text-white-50 small" id="selectedInvoicesCount">0 selected</span>
                        <button type="button" class="action-link action-link-primary border-0" id="bulkPayButton" disabled>
                            Pay Amount Due
                        </button>
                        <button type="button" class="action-link action-link-danger border-0" id="bulkDeleteButton" disabled>
                            Delete Selected
                        </button>
                    </div>
                </div>

                <div class="invoice-list">
                    @if($invoices->isEmpty())
                        <div class="invoice-empty-state">
                            No invoice found{{ $isInvoiceNumberSearchActive ? ' for #' . request('invoice_number') : '' }}.
                        </div>
                    @endif
                    @foreach($invoices as $invoice)
                        <div class="invoice-card">
                            <button type="button" class="invoice-card-toggle" data-invoice-toggle data-target="invoicePanel{{ $invoice->id }}" aria-expanded="false">
                                <div class="invoice-card-main">
                                    <label class="bulk-check-label m-0" onclick="event.stopPropagation();">
                                        <input type="checkbox" name="invoice_ids[]" value="{{ $invoice->id }}" class="row-check-input invoice-row-checkbox">
                                    </label>
                                    <span class="invoice-number-badge">Invoice #{{ $invoice->id }}</span>
                                    <span class="panel-badge {{ str_contains($invoice->invoice_type, 'purchase') ? 'badge-purchase' : 'badge-sale' }}">
                                        {{ strtoupper(str_replace('_',' ', $invoice->invoice_type)) }}
                                    </span>
                                    @if($invoice->is_daily_sale)
                                        <span class="panel-badge badge-purchase">DAILY SALE</span>
                                    @endif
                                    <span class="invoice-entity">
                                        @if(in_array($invoice->invoice_type, ['sale','sale_return']))
                                            {{ $invoice->customer?->partner_display_name ?? 'Walk-in' }}
                                        @else
                                            {{ $invoice->supplier?->partner_display_name ?? '-' }}
                                        @endif
                                    </span>
                                </div>
                                <div class="invoice-card-side">
                                    <div>
                                        <div class="text-white">{{ $invoice->created_at->format('M d, Y') }}</div>
                                        <div class="detail-kicker m-0" style="font-size: 0.6rem; opacity: 0.6;">{{ $invoice->created_at->format('H:i') }}</div>
                                    </div>
                                    <span class="invoice-toggle-indicator" aria-hidden="true"></span>
                                    <div class="invoice-amount">${{ number_format($invoice->total, 3) }}</div>
                                </div>
                            </button>
                            <div id="invoicePanel{{ $invoice->id }}" class="invoice-card-panel" hidden>
                                <div class="invoice-card-grid">
                                    <div>
                                        <div class="invoice-meta-label">Settled</div>
                                        <div class="text-success fw-bold">${{ number_format($invoice->paid, 3) }}</div>
                                    </div>
                                    <div>
                                        <div class="invoice-meta-label">Outstanding</div>
                                        <div class="{{ $invoice->remaining > 0 ? 'text-danger' : 'text' }} fw-bold">${{ number_format($invoice->remaining, 3) }}</div>
                                    </div>
                                    <div>
                                        <div class="invoice-meta-label">LBP Value</div>
                                        <div class="text">{{ number_format($invoice->total * $invoice->exchange_rate, 0) }} LBP</div>
                                    </div>
                                </div>
                                <div class="invoice-section">
                                    <div class="invoice-meta-label">Manifest</div>
                                    <div class="item-stack">
                                        @foreach($invoice->items as $item)
                                            <div class="item-pill {{ $isProductMatch($item) ? 'item-pill-match' : '' }}">
                                                {{ Str::limit($item->actualItem?->title ?? $item->actualItem?->name, 18) }}
                                                <span class="opacity-50">x{{ $item->quantity }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="invoice-card-actions">
                                    <a href="{{ route('invoices.print', ['invoice' => $invoice->id, 'back' => route('invoices.index', request()->query())]) }}" class="action-link action-link-muted">Print</a>
                                    <a href="{{ route('invoices.edit', array_merge(['invoice' => $invoice->id], request()->query())) }}" class="action-link action-link-primary crud-icon-action" title="Edit" aria-label="Edit">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                    </a>
                                    <form action="{{ route('invoices.destroy', array_merge(['invoice' => $invoice->id], request()->query())) }}" method="POST" data-confirm="Delete record?" data-confirm-title="Delete Invoice" data-confirm-button="Delete">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-link action-link-danger border-0 crud-icon-action" type="submit" title="Delete" aria-label="Delete">
                                            <i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if($invoices->hasPages())
                        <nav class="d-flex justify-content-between align-items-center flex-wrap gap-3 py-3" aria-label="Invoice pages">
                            <div>
                                @if($invoices->previousPageUrl())
                                    <a href="{{ $invoices->previousPageUrl() }}" class="action-link action-link-muted" rel="prev">&larr; Newer Invoices</a>
                                @endif
                            </div>
                            <span class="text-white-50 small">Page {{ $invoices->currentPage() }}</span>
                            <div>
                                @if($invoices->hasMorePages())
                                    <a href="{{ $invoices->nextPageUrl() }}" class="action-link action-link-primary" rel="next">Older Invoices &rarr;</a>
                                @endif
                            </div>
                        </nav>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(14, 165, 233, 0.08), transparent 40%),
                linear-gradient(160deg, #050a0f 0%, #0c121d 100%);
    position: relative;
    overflow: hidden;
    color: #f8fafc;
}

.detail-orb { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.12; pointer-events: none; }
.detail-orb-one { width: 600px; height: 600px; background: #0ea5e9; top: -200px; right: -100px; }
.detail-orb-two { width: 500px; height: 500px; background: #1e293b; bottom: -150px; left: -150px; }

.detail-title { font: 800 2.4rem 'Syne', sans-serif; margin: 0; color: #fff; }
.detail-kicker { color: #38bdf8; font: 600 0.7rem 'DM Mono', monospace; letter-spacing: 0.2em; text-transform: uppercase; }

.glass-panel {
    background: rgba(15, 23, 42, 0.4);
    border: 1px solid rgba(255, 255, 255, 0.05);
    border-radius: 16px;
    backdrop-filter: blur(12px);
}

.invoice-list { padding: 12px; display: grid; gap: 8px; }
.invoice-empty-state { padding: 32px 20px; color: #94a3b8; text-align: center; font: 600 0.82rem 'DM Mono', monospace; }
.invoice-count-badge {
    display: inline-flex;
    align-items: center;
    min-height: 30px;
    padding: 0 12px;
    border: 1px solid rgba(56, 189, 248, 0.25);
    border-radius: 999px;
    background: rgba(56, 189, 248, 0.08);
    color: #bae6fd;
    font-size: 0.78rem;
    font-weight: 700;
}
.invoice-card { border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; background: rgba(255,255,255,0.015); overflow: hidden; }
.invoice-card-muted { background: rgba(15, 23, 42, 0.52); }
.invoice-card-toggle {
    width: 100%;
    border: 0;
    background: transparent;
    color: inherit;
    padding: 12px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    text-align: left;
}
.invoice-card-toggle[aria-expanded="true"] {
    background: rgba(56, 189, 248, 0.04);
}
.invoice-card-main,
.invoice-card-side { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.invoice-card-side { justify-content: flex-end; }
.invoice-number-badge {
    display: inline-flex;
    align-items: center;
    min-height: 30px;
    padding: 0 12px;
    border-radius: 999px;
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.09);
    color: #f8fafc;
    font: 700 0.74rem 'DM Mono', monospace;
    letter-spacing: 0.04em;
}
.invoice-entity { color: #cbd5e1; font-size: 0.82rem; }
.invoice-toggle-indicator {
    display: inline-flex;
    align-items: center;
    min-height: 28px;
    padding: 0 10px;
    border-radius: 999px;
    border: 1px solid rgba(56, 189, 248, 0.18);
    background: rgba(56, 189, 248, 0.08);
    color: #7dd3fc;
    font: 600 0.68rem 'DM Mono', monospace;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.invoice-card-toggle[aria-expanded="true"] .invoice-toggle-indicator {
    background: rgba(16, 185, 129, 0.12);
    border-color: rgba(16, 185, 129, 0.24);
    color: #86efac;
}
.invoice-card-toggle[aria-expanded="true"] .invoice-toggle-indicator::before {
    content: 'Close';
}
.invoice-card-toggle[aria-expanded="false"] .invoice-toggle-indicator::before {
    content: 'Open';
}
.invoice-amount { color: #38bdf8; font-weight: 700; font-size: 0.92rem; }
.invoice-card-panel { padding: 0 16px 14px; border-top: 1px solid rgba(255,255,255,0.05); }
.invoice-card-panel[hidden] { display: none !important; }
.invoice-card-panel.is-open { display: block; }
.invoice-card-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 12px; }
.invoice-section { margin-top: 12px; }
.invoice-meta-label { color: #64748b; font: 600 0.65rem 'DM Mono', monospace; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 8px; }
.invoice-card-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
.invoice-card-actions form { margin: 0; }
.older-invoices-shell { margin-top: 8px; }
.older-invoices-toggle {
    width: 100%;
    border: 1px dashed rgba(255,255,255,0.12);
    background: rgba(15, 23, 42, 0.35);
    color: #cbd5e1;
    padding: 14px 18px;
    border-radius: 14px;
    font: 600 0.78rem 'DM Mono', monospace;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}
.older-invoices-list { display: grid; gap: 8px; margin-top: 10px; }
.barcode-input-hint { margin-top: 6px; color: #7dd3fc; font-size: .68rem; }

.panel-badge { padding: 4px 10px; border-radius: 6px; font: 700 0.6rem 'DM Mono', monospace; }
.badge-sale { background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); }
.badge-purchase { background: rgba(167, 139, 250, 0.1); color: #a78bfa; border: 1px solid rgba(167, 139, 250, 0.2); }

.item-stack { display: flex; flex-wrap: wrap; gap: 4px; }
.item-pill { background: rgba(30, 41, 59, 0.6); padding: 2px 8px; border-radius: 4px; font-size: 0.68rem; border: 1px solid rgba(255, 255, 255, 0.05); color: #94a3b8; }
.item-pill-match { background: rgba(56, 189, 248, 0.16); border-color: rgba(56, 189, 248, 0.45); color: #e0f2fe; }

.metric-label { color: #64748b; font: 600 0.65rem 'DM Mono', monospace; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 8px; display: block; }
.pro-input {
    background: rgba(15, 23, 42, 0.6);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 8px;
    padding: 10px 14px;
    color: #fff;
    font-size: 0.85rem;
}

.action-link { display: inline-flex; align-items: center; padding: 0 20px; min-height: 44px; border-radius: 10px; text-decoration: none; font: 600 0.8rem 'DM Mono', monospace; transition: 0.3s; }
.action-link-primary { background: #38bdf8; color: #0f172a; }
.action-link-warm { background: rgba(249, 115, 22, 0.18); color: #fdba74; border: 1px solid rgba(249, 115, 22, 0.35); }
.action-link-muted { background: rgba(30, 41, 59, 0.5); color: #94a3b8; border: 1px solid rgba(255,255,255,0.08); }
.action-link-danger { background: rgba(239, 68, 68, 0.18); color: #fecaca; border: 1px solid rgba(239, 68, 68, 0.3); }
.action-link:disabled { opacity: 0.45; cursor: not-allowed; }

.bulk-check-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: #cbd5e1;
    font-size: 0.8rem;
}

.bulk-check-input,
.row-check-input {
    width: 16px;
    height: 16px;
    accent-color: #38bdf8;
    cursor: pointer;
}

.text-info { color: #38bdf8 !important; }
.text-success { color: #10b981 !important; }
.text-danger { color: #ef4444 !important; }

@media (max-width: 767px) {
    .invoice-card-toggle { padding: 16px; flex-direction: column; align-items: stretch; }
    .invoice-card-side { justify-content: space-between; }
    .invoice-card-grid { grid-template-columns: 1fr; }
    .invoice-card-actions { display: grid; grid-template-columns: 1fr; }
    .invoice-card-actions .action-link,
    .invoice-card-actions form,
    .invoice-card-actions button { width: 100%; justify-content: center; }
}
</style>

@include('invoices.partials.daily-sales-theme')

@if(session('print_invoice_id'))
<script>
document.addEventListener("DOMContentLoaded", function() {
    const invoiceId = "{{ session('print_invoice_id') }}";
    const backUrl = @json(route('invoices.index', request()->query()));
    setTimeout(function(){
        window.location.href = `/invoices/${invoiceId}/print?back=${encodeURIComponent(backUrl)}`;
    }, 500);
});
</script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const invoiceNumberInput = document.getElementById('invoiceNumberSearch');
    const filtersForm = document.getElementById('invoiceFiltersForm');

    if (!invoiceNumberInput || !filtersForm) {
        return;
    }

    let invoiceSearchTimer = null;
    let previousValue = invoiceNumberInput.value.trim();

    invoiceNumberInput.addEventListener('input', function () {
        window.clearTimeout(invoiceSearchTimer);

        invoiceSearchTimer = window.setTimeout(() => {
            const currentValue = invoiceNumberInput.value.trim();
            if (currentValue === previousValue) {
                return;
            }

            previousValue = currentValue;
            filtersForm.requestSubmit();
        }, 450);
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const productInput = document.getElementById('purchasedProductSearch');
    const invoiceNumberInput = document.getElementById('invoiceNumberSearch');
    const filtersForm = document.getElementById('invoiceFiltersForm');

    if (!productInput || !filtersForm) {
        return;
    }

    let scanStart = 0;
    let scanTimer = null;
    let hasSubmittedScan = false;
    let scanCharacterCount = 0;

    const submitScannedBarcode = () => {
        const barcode = productInput.value.trim();
        if (hasSubmittedScan || barcode === '') {
            return;
        }

        hasSubmittedScan = true;
        filtersForm.requestSubmit();
    };

    productInput.addEventListener('input', function () {
        const now = Date.now();
        if (!scanStart) {
            scanStart = now;
            scanCharacterCount = 0;
        }
        scanCharacterCount += 1;

        window.clearTimeout(scanTimer);
        scanTimer = window.setTimeout(() => {
            // USB barcode readers type the full code very quickly and may not send Enter.
            if (scanCharacterCount >= 3 && Date.now() - scanStart <= 650) {
                submitScannedBarcode();
            }
            scanStart = 0;
            scanCharacterCount = 0;
        }, 180);
    });

    productInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && productInput.value.trim()) {
            event.preventDefault();
            hasSubmittedScan = true;
            filtersForm.requestSubmit();
        }
    });

    // Most USB readers behave like a keyboard. Capture a fast scan even if a
    // date field, dropdown, or button was focused when the scan begins.
    let globalScan = '';
    let globalScanStartedAt = 0;
    let globalScanLastKeyAt = 0;
    let globalScanTimer = null;

    const resetGlobalScan = () => {
        globalScan = '';
        globalScanStartedAt = 0;
        globalScanLastKeyAt = 0;
        window.clearTimeout(globalScanTimer);
    };

    const submitGlobalScan = () => {
        if (globalScan.length < 3 || hasSubmittedScan) {
            resetGlobalScan();
            return;
        }

        productInput.value = globalScan;
        hasSubmittedScan = true;
        filtersForm.requestSubmit();
    };

    document.addEventListener('keydown', function (event) {
        if (event.target === productInput || event.target === invoiceNumberInput || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const now = Date.now();

        if (event.key === 'Enter') {
            if (globalScan.length >= 3 && now - globalScanLastKeyAt <= 180) {
                event.preventDefault();
                submitGlobalScan();
            } else {
                resetGlobalScan();
            }
            return;
        }

        if (event.key.length !== 1) {
            resetGlobalScan();
            return;
        }

        if (!globalScanStartedAt || now - globalScanLastKeyAt > 100) {
            globalScan = '';
            globalScanStartedAt = now;
        }

        globalScan += event.key;
        globalScanLastKeyAt = now;
        window.clearTimeout(globalScanTimer);
        globalScanTimer = window.setTimeout(() => {
            if (globalScan.length >= 3 && Date.now() - globalScanStartedAt <= 650) {
                submitGlobalScan();
            } else {
                resetGlobalScan();
            }
        }, 180);
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAllCheckbox = document.getElementById('selectAllInvoices');
    const rowCheckboxes = Array.from(document.querySelectorAll('.invoice-row-checkbox'));
    const selectedCount = document.getElementById('selectedInvoicesCount');
    const bulkDeleteButton = document.getElementById('bulkDeleteButton');
    const bulkPayButton = document.getElementById('bulkPayButton');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');
    const csrfToken = '{{ csrf_token() }}';

    if (!selectAllCheckbox || rowCheckboxes.length === 0 || !selectedCount || !bulkDeleteButton || !bulkDeleteForm) {
        return;
    }

    const syncSelectionState = () => {
        const checkedCount = rowCheckboxes.filter((checkbox) => checkbox.checked).length;
        const allChecked = checkedCount === rowCheckboxes.length;

        selectAllCheckbox.checked = allChecked;
        selectAllCheckbox.indeterminate = checkedCount > 0 && !allChecked;
        selectedCount.textContent = `${checkedCount} selected`;
        bulkDeleteButton.disabled = checkedCount === 0;
        bulkPayButton.disabled = checkedCount === 0;
    };

    selectAllCheckbox.addEventListener('change', function () {
        rowCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectAllCheckbox.checked;
        });

        syncSelectionState();
    });

    rowCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', syncSelectionState);
    });

    document.querySelectorAll('[data-invoice-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', function () {
            const panel = document.getElementById(this.dataset.target);
            if (!panel) {
                return;
            }

            const isOpen = !panel.hasAttribute('hidden');
            if (isOpen) {
                panel.setAttribute('hidden', '');
                panel.classList.remove('is-open');
                this.setAttribute('aria-expanded', 'false');
            } else {
                panel.removeAttribute('hidden');
                panel.classList.add('is-open');
                this.setAttribute('aria-expanded', 'true');
            }
        });
    });

    bulkPayButton.addEventListener('click', async function () {
        const selectedIds = rowCheckboxes.filter(checkbox => checkbox.checked).map(checkbox => checkbox.value);
        if (!selectedIds.length) return;

        const confirmed = await window.libraryUI.confirm(
            `Pay the full outstanding amount for each of the ${selectedIds.length} selected invoice(s)? Each invoice will be marked paid and its cashbox payment updated. Already settled invoices will be skipped.`,
            { title: 'Pay Amount Due', confirmLabel: 'Pay Selected', cancelLabel: 'Cancel' }
        );
        if (!confirmed) return;

        bulkPayButton.disabled = true;
        bulkDeleteButton.disabled = true;
        selectAllCheckbox.disabled = true;
        rowCheckboxes.forEach(checkbox => checkbox.disabled = true);
        try {
            const response = await fetch(@json(route('invoices.bulk-pay')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                credentials: 'same-origin',
                body: JSON.stringify({ invoice_ids: selectedIds }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Unable to pay the selected invoices.');
            await window.libraryUI.alert(result.message, { title: 'Payment Complete', buttonLabel: 'Close' });
            window.location.reload();
        } catch (error) {
            await window.libraryUI.alert(error.message || 'Payment failed. Please refresh and try again.', { title: 'Payment Failed', variant: 'danger' });
            selectAllCheckbox.disabled = false;
            rowCheckboxes.forEach(checkbox => checkbox.disabled = false);
            syncSelectionState();
        }
    });

    bulkDeleteButton.addEventListener('click', async function () {
        const selectedIds = rowCheckboxes
            .filter((checkbox) => checkbox.checked)
            .map((checkbox) => checkbox.value);

        if (selectedIds.length === 0) {
            return;
        }

        const confirmed = await window.libraryUI.confirm(`Delete ${selectedIds.length} selected invoice(s)?`, {
            title: 'Delete Selected Invoices',
            confirmLabel: 'Delete',
            cancelLabel: 'Cancel',
            variant: 'warning',
        });
        if (!confirmed) {
            return;
        }

        bulkDeleteButton.disabled = true;

        try {
            for (const invoiceId of selectedIds) {
                const deleteUrl = bulkDeleteForm.dataset.deleteUrlTemplate.replace('__ID__', invoiceId);
                const payload = new URLSearchParams({
                    _token: csrfToken,
                    _method: 'DELETE',
                });

                const response = await fetch(deleteUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html,application/xhtml+xml',
                    },
                    body: payload.toString(),
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Delete failed for invoice ${invoiceId}`);
                }
            }

            window.location.reload();
        } catch (error) {
            bulkDeleteButton.disabled = false;
            await window.libraryUI.alert('Bulk delete failed. Please refresh the page and try again.', {
                title: 'Delete Failed',
                buttonLabel: 'Close',
                variant: 'danger',
            });
        }
    });

    syncSelectionState();
});
</script>

@endsection
