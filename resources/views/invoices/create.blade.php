@extends('layouts.app')

@section('content')

@php
    // Keep the submitted array keys. Dynamic invoice rows can have gaps after a
    // row is removed, and Laravel attaches validation errors to those original
    // keys (for example, items.90.quantity).
    // Invoice lines submit only values required to save the invoice. Restore
    // display-only product information from the catalog after validation so a
    // failed save does not require several extra POST variables per line.
    $submittedItems = collect(old('items', []));
    $restoredBooks = \App\Models\Book::query()
        ->with('subcategory')
        ->whereIn('id', $submittedItems->where('item_type', 'book')->pluck('item_id')->filter()->unique())
        ->get()
        ->keyBy('id');
    $restoredStationeries = \App\Models\Stationery::query()
        ->with('subcategory')
        ->whereIn('id', $submittedItems->where('item_type', 'stationery')->pluck('item_id')->filter()->unique())
        ->get()
        ->keyBy('id');
    $restoredCollections = \App\Models\BookCollection::query()
        ->whereIn('id', $submittedItems->where('item_type', 'book_collection')->pluck('item_id')->filter()->unique())
        ->get()
        ->keyBy('id');

    $restoredItems = $submittedItems->map(function ($item, $rowIndex) use ($restoredBooks, $restoredStationeries, $restoredCollections) {
        $type = $item['item_type'] ?? null;
        $product = match ($type) {
            'book' => $restoredBooks->get($item['item_id'] ?? null),
            'stationery' => $restoredStationeries->get($item['item_id'] ?? null),
            'book_collection' => $restoredCollections->get($item['item_id'] ?? null),
            default => null,
        };

        return [
            'row_index' => (int) $rowIndex,
            'id' => $item['item_id'] ?? null,
            'type' => $type,
            'code' => $product?->code ?? $item['code'] ?? '',
            'desc' => $type === 'book'
                ? ($product?->title ?? $item['description'] ?? 'Unknown Item')
                : ($product?->name ?? $item['description'] ?? 'Unknown Item'),
            'subcategory' => $product?->subcategory?->name
                ?? ($type === 'book_collection' ? 'Book Collection' : ($item['subcategory'] ?? '-')),
            'quantity' => (float) ($item['quantity'] ?? 1),
            'discount' => (float) ($item['discount'] ?? 0),
            'sale_price' => (float) ($item['sale_price'] ?? 0),
            'purchase_price' => (float) ($item['purchase_price'] ?? 0),
            'remaining_stock' => (int) ($product?->quantity ?? $item['remaining_stock'] ?? 0),
        ];
    });
    $itemConflicts = collect($errors->getMessages())
        ->filter(fn ($messages, $key) => str_starts_with($key, 'items.') && str_ends_with($key, '.quantity'))
        ->map(fn ($messages) => $messages[0] ?? '')
        ->all();
    $hasStockConflict = collect($itemConflicts)->contains(function ($message) {
        return str_contains(strtolower($message), 'stock')
            || str_contains(strtolower($message), 'returnable')
            || str_contains(strtolower($message), 'unused units');
    });
@endphp

<div class="background-pattern"></div>
<div class="ambient-glow"></div>

<div class="container py-4 py-xl-5 position-relative invoice-screen-shell" style="z-index:2;">
    <a href="{{ ($isDailySale ?? false) ? route('daily-sales.index', ['date' => $dailySaleDate]) : ($invoiceBackUrl ?? route('invoices.index', request()->query())) }}" class="back-btn mb-4 d-inline-flex align-items-center gap-2" id="backToInvoicesLink">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        {{ ($isDailySale ?? false)
            ? 'Back to Daily Customer Sales'
            : (!empty($stockAdjustmentDraftToken) ? 'Back to Stock Adjustment' : 'Back to Invoices') }}
    </a>

    <div class="inv-card">
        <div class="inv-card-header">
            <div class="header-label">NEW DOCUMENT</div>
            <h2 class="header-title">{{ ($isDailySale ?? false) ? 'Create Daily Customer Invoice' : 'Create Invoice' }}</h2>
            <div class="header-ornament"></div>
        </div>

        <div class="inv-card-body">
            @if ($errors->any())
                <div class="alert alert-danger mb-4">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ preg_match('/^The items\.\d+\.quantity field is required\.$/i', $error) ? 'Enter a quantity for the highlighted item.' : $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (!empty($itemConflicts))
                <div class="alert alert-warning mb-4">
                    {{ $hasStockConflict
                        ? 'Stock changed on another device. Adjust the highlighted quantity and save again.'
                        : 'Please correct the highlighted item quantities and save again.' }}
                </div>
            @endif
            <div class="invoice-bubble-stack" aria-live="polite">
                <div id="invoiceStatusBanner" class="invoice-status-banner invoice-bubble" hidden>
                    <div class="invoice-bubble-head">
                        <div id="invoiceStatusText" class="invoice-bubble-text"></div>
                        <button type="button" class="invoice-bubble-close" data-close-target="invoiceStatusBanner" aria-label="Close notification">x</button>
                    </div>
                </div>
                <div id="invoiceDraftPrompt" class="invoice-draft-prompt invoice-bubble" hidden>
                    <div class="invoice-bubble-head">
                        <div id="invoiceDraftCopy" class="invoice-draft-copy">Unsaved invoice data was found on this device. Restore your last saved draft?</div>
                        <button type="button" class="invoice-bubble-close" data-close-target="invoiceDraftPrompt" aria-label="Close notification">x</button>
                    </div>
                    <div id="invoiceDraftActions" class="invoice-draft-actions">
                        <button type="button" id="restoreInvoiceDraftBtn" class="icon-btn">Restore Draft</button>
                        <button type="button" id="discardInvoiceDraftBtn" class="icon-btn">Discard Draft</button>
                    </div>
                </div>
            </div>

            <div class="invoice-overview-strip">
                <div class="overview-chip">
                    <span class="overview-chip-label">Workspace</span>
                    <strong class="overview-chip-value">Landscape Entry</strong>
                </div>
                <div class="overview-chip">
                    <span class="overview-chip-label">Flow</span>
                    <strong class="overview-chip-value">Type, Items, Totals</strong>
                </div>
                <div class="overview-chip">
                    <span class="overview-chip-label">Optimized</span>
                    <strong class="overview-chip-value">Create Screen</strong>
                </div>
            </div>

            <form action="{{ route('invoices.store', request()->query()) }}" method="POST" id="invoiceForm">
                @csrf
                @if($isDailySale ?? false)
                    <input type="hidden" name="is_daily_sale" value="1">
                    <input type="hidden" name="daily_sale_date" value="{{ $dailySaleDate }}">
                    <div class="alert alert-info mb-4">
                        Daily customer sale for <strong>{{ \Illuminate\Support\Carbon::parse($dailySaleDate)->format('d/m/Y') }}</strong>.
                        Saving creates this customer's single daily invoice and applies the normal sale, stock, cashbox, and reporting rules.
                    </div>
                @endif
                <input type="hidden" name="allow_out_of_stock" id="allow_out_of_stock" value="{{ old('allow_out_of_stock', 0) }}">
                <input type="hidden" name="currency" value="USD">
                <input type="hidden" name="exchange_rate" value="{{ (float) ($usd->rate_to_lbp ?? 90000) }}">
                @if(!\App\Models\Currency::query()->where('name', 'USD')->exists())
                    <div class="alert alert-warning mb-4">
                        USD currency is missing from the database. This screen is using the fallback rate
                        `{{ number_format((float) ($usd->rate_to_lbp ?? 90000), 3) }}` LBP until you update it in
                        <a href="{{ route('currencies.index') }}" class="alert-link">Currency Management</a>.
                    </div>
                @endif
                @if(!empty($inventorySessionId))
                    <input type="hidden" name="inventory_session_id" value="{{ $inventorySessionId }}">
                @endif

                @if(!empty($inventoryDraft) && count($inventoryDraft))
                    <div class="alert alert-info mb-4">
                        {{ $inventoryDraftMessage ?? 'Approved inventory session detected. Complete the invoice details before saving.' }}
                    </div>
                @endif

                @php
                    $renderStockAdjustmentDraft = !empty($stockAdjustmentDraftToken) && !empty($inventoryDraft) && count($inventoryDraft);
                    $serverInvoiceType = $preferredInvoiceType ?? old('invoice_type');
                    $serverIsSale = in_array($serverInvoiceType, ['sale', 'sale_return'], true);
                    $serverIsPurchase = in_array($serverInvoiceType, ['purchase', 'purchase_return'], true);
                    $serverDraftQuantity = $renderStockAdjustmentDraft
                        ? collect($inventoryDraft)->sum(fn ($item) => (float) ($item['quantity'] ?? 0))
                        : 0;
                    $serverDraftTotal = $renderStockAdjustmentDraft
                        ? collect($inventoryDraft)->sum(function ($item) use ($serverIsSale) {
                            $price = $serverIsSale ? ($item['sale_price'] ?? 0) : ($item['purchase_price'] ?? 0);
                            return (float) ($item['quantity'] ?? 0) * (float) $price;
                        })
                        : 0;
                @endphp

                <div class="invoice-workspace">
                    <div class="invoice-main-column">
                {{-- SECTION 01: Invoice Info --}}
                <div class="section-block invoice-side-card">
                    <div class="section-label"><span>01</span> DOCUMENT TYPE & PARTY</div>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="field-label">Invoice Type</label>
                            <select name="invoice_type" id="invoice_type" class="inv-select" required>
                                <option value="">Select Type</option>
                                @if(auth()->user()->role === 'admin')
                                    <option value="sale" @selected(($preferredInvoiceType ?? old('invoice_type')) === 'sale')>Sale</option>
                                    <option value="sale_return" @selected(($preferredInvoiceType ?? old('invoice_type')) === 'sale_return')>Sale Return</option>
                                    <option value="purchase" @selected(($preferredInvoiceType ?? old('invoice_type')) === 'purchase')>Purchase</option>
                                    <option value="purchase_return" @selected(($preferredInvoiceType ?? old('invoice_type')) === 'purchase_return')>Purchase Return</option>
                                @else
                                    <option value="sale" @selected(($preferredInvoiceType ?? old('invoice_type')) === 'sale')>Sale</option>
                                    <option value="sale_return" @selected(($preferredInvoiceType ?? old('invoice_type')) === 'sale_return')>Sale Return</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-4 customer-col" style="display:{{ $serverIsSale ? 'block' : 'none' }};">
                            <label class="field-label">Customer</label>
                            <select name="customer_id" id="customer_id" class="inv-select" @disabled(!$serverIsSale) @required($serverIsSale)>
                                <option value="" disabled @selected(blank($preferredCustomerId ?? old('customer_id')))>Select Customer</option>
                                @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $customerOptions)
                                    @if($customerOptions->isNotEmpty())
                                        <optgroup label="{{ $group }}">
                                            @foreach($customerOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                                <option value="{{ $customer->id }}" @selected((string) ($preferredCustomerId ?? old('customer_id')) === (string) $customer->id)>{{ $customer->partner_display_name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 supplier-col" style="display:{{ $serverIsPurchase ? 'block' : 'none' }};">
                            <label class="field-label">Supplier</label>
                            <select name="supplier_id" id="supplier_select" class="inv-select" @disabled(!$serverIsPurchase) @required($serverIsPurchase)>
                                <option value="">Select Supplier</option>
                                @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $s)
                                    <option value="{{ $s->id }}" @selected((string) ($prefillSupplierId ?? old('supplier_id')) === (string) $s->id)>{{ $s->partner_display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- SECTION 02: Add Item --}}
                <div class="section-block">
                    <div class="section-label"><span>02</span> ADD ITEM</div>
                    @if(($bookLists ?? collect())->isNotEmpty())
                        <div class="border rounded p-3 mb-3" style="background:rgba(25,135,84,.06);">
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-8">
                                    <label class="field-label" for="bookListSelect">School book list</label>
                                    <select id="bookListSelect" class="inv-select">
                                        <option value="">Select a school / class list...</option>
                                        @foreach($bookLists as $bookList)
                                            <option value="{{ $bookList->id }}">{{ $bookList->name ?: $bookList->school->name.' / '.$bookList->bookClass->name }} ({{ $bookList->items_count }} books)</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-lg-4">
                                    <button type="button" id="loadBookListBtn" class="btn btn-success w-100">Add list to invoice</button>
                                </div>
                            </div>
                            <div id="bookListStatus" class="small text-muted mt-2" aria-live="polite">The list adds regular editable invoice rows. Shared books increase the existing quantity; you can change quantities or remove any row.</div>
                        </div>
                    @else
                        <div class="alert alert-light border mb-3 py-2 small">
                            No school book lists are saved yet. <a href="{{ route('book-lists.index') }}">Organize a school book list</a> first, then it can be added here.
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="d-flex align-items-start gap-2" style="cursor:pointer; max-width:760px;">
                            <input type="checkbox" id="autoAddBarcode" class="form-check-input mt-1" checked>
                            <span>
                                <strong style="color:var(--text-primary);">Auto-add scanned barcode</strong>
                                <small class="d-block text-muted">When enabled, an exact barcode match is added immediately and the barcode field is prepared for the next scan. Disable it to review the product and click Add.</small>
                            </span>
                        </label>
                    </div>
                    @can('create-inventory-items')
                    <div id="antoineBarcodeModeRow" class="mb-3" hidden>
                        <label class="d-flex align-items-start gap-2" style="cursor:pointer; max-width:760px;">
                            <input type="checkbox" id="antoineBarcodeMode" class="form-check-input mt-1">
                            <span>
                                <strong style="color:var(--text-primary);">Create missing books</strong>
                                <small class="d-block text-muted">When a purchase barcode is not in this catalog, let me choose the book, create it locally, and continue this invoice.</small>
                            </span>
                        </label>
                    </div>
                    @endcan
                    <div class="add-item-stack">
                        <div class="row g-2 align-items-end add-item-info-row">
                            <div class="col-lg-4">
                                <label class="field-label">Product Code</label>
                                <div class="d-flex gap-1">
                                    <input type="text" id="single-item-code" class="inv-input" placeholder="Code or name..." data-barcode-input data-barcode-scan-target autofocus>
                                    <button type="button" id="scanBtn" class="icon-btn" title="Scan Barcode">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3m0 4h4v-4m-4 0h-3"/></svg>
                                    </button>
                                    <button type="button" id="searchItemBtn" class="icon-btn" title="Search">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                    </button>
                                    <input type="hidden" id="single-item-id">
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <label class="field-label">Description</label>
                                <textarea id="single-item-desc" class="inv-input inv-textarea" placeholder="Description" rows="2" readonly></textarea>
                            </div>
                            <div class="col-lg-3">
                                <label class="field-label">Subcategory</label>
                                <input type="text" id="single-item-subcategory" class="inv-input" placeholder="Subcategory" readonly>
                            </div>
                            <div class="col-lg-4">
                                <label class="field-label">School / Class</label>
                                <input type="text" id="single-item-education" class="inv-input" placeholder="School / Class" readonly>
                            </div>
                        </div>

                        <div class="row g-2 align-items-end add-item-price-row">
                            <div class="col-sm-3 col-lg-2">
                                <label class="field-label">Qty</label>
                                <input type="number" id="single-item-qty" class="inv-input text-center" value="1" disabled>
                            </div>
                            <div class="col-sm-3 col-lg-2">
                                <label class="field-label">Unit</label>
                                <select id="single-item-unit" class="inv-select" disabled>
                                    <option value="Piece" data-multiplier="1">Piece</option>
                                </select>
                            </div>
                            <div class="col-sm-3 col-lg-2">
                                <label class="field-label">Stock</label>
                                <div id="remaining-qty" class="inv-input add-item-stock" aria-live="polite">Stock: 0</div>
                            </div>
                            <div id="sale-price-wrapper" class="col-sm-3 col-lg-2">
                                <label class="field-label">Sale Price</label>
                                <input type="number" step="0.0001" id="single-item-sale-price" class="inv-input text-end" disabled>
                            </div>
                            <div id="purchase-price-wrapper" class="col-sm-3 col-lg-2">
                                <label class="field-label">Purchase Price</label>
                                <input type="number" step="0.0001" id="single-item-purchase-price" class="inv-input text-end" disabled>
                            </div>
                            <div class="col-lg-2 d-grid">
                                <button type="button" id="addItemBtn" class="add-btn" disabled>Add</button>
                            </div>
                        </div>
                    </div>
                    <div id="price-difference-box" class="mt-2"></div>
                </div>

                {{-- SECTION 03: Items Table --}}
                <div class="section-block section-block-table">
                    <div class="section-label"><span>03</span> LINE ITEMS</div>
                    <div class="table-responsive landscape-table-shell">
                        <table class="inv-table" id="items-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Subcategory</th>
                                    <th style="width:70px;">Qty</th>
                                    <th style="width:90px;">Unit</th>
                                    {{-- Purchase Price: always shown --}}
                                    <th id="purchase-header">Purchase Price</th>
                                    {{-- Sale Price: always shown --}}
                                    <th id="sale-header">Sale Price</th>
                                    <th style="width:95px;">Disc %</th>
                                    <th style="width:90px;">Total</th>
                                    <th style="width:60px;"></th>
                                </tr>
                            </thead>
                            <tbody id="items-container">
                                @if($renderStockAdjustmentDraft)
                                    @foreach($inventoryDraft as $draftIndex => $draftItem)
                                        @php
                                            $draftQuantity = (float) ($draftItem['quantity'] ?? 0);
                                            $draftUnit = collect($draftItem['units'] ?? [])->first() ?? [];
                                            $draftUnitName = $draftUnit['name'] ?? 'Piece';
                                            $draftUnitMultiplier = max((float) ($draftUnit['multiplier'] ?? 1), 1);
                                            $draftPurchasePrice = (float) ($draftUnit['purchase_price'] ?? $draftItem['purchase_price'] ?? 0);
                                            $draftSalePrice = (float) ($draftUnit['sale_price'] ?? $draftItem['sale_price'] ?? 0);
                                            $draftRowTotal = $draftQuantity * ($serverIsSale ? $draftSalePrice : $draftPurchasePrice);
                                        @endphp
                                        <tr class="item-row">
                                            <td class="item-description-cell">
                                                @if(!empty($draftItem['image_url']))<img src="{{ $draftItem['image_url'] }}" alt="" style="width:34px;height:44px;object-fit:contain;float:left;margin:0 8px 4px 0;border-radius:4px">@endif
                                                <div class="item-full-name">{{ $draftItem['desc'] ?? 'Unknown Item' }}</div>
                                                @if(!empty($draftItem['code']))
                                                    <div class="item-barcode">Barcode: {{ $draftItem['code'] }}</div>
                                                @endif
                                                <input type="hidden" name="items[{{ $draftIndex }}][item_id]" value="{{ $draftItem['id'] }}">
                                                <input type="hidden" name="items[{{ $draftIndex }}][item_type]" value="{{ $draftItem['type'] }}">
                                                <input type="hidden" name="items[{{ $draftIndex }}][unit_name]" value="{{ $draftUnitName }}">
                                                <input type="hidden" name="items[{{ $draftIndex }}][unit_multiplier]" value="{{ $draftUnitMultiplier }}">
                                            </td>
                                            <td>{{ $draftItem['subcategory'] ?? '-' }}</td>
                                            <td><input type="number" name="items[{{ $draftIndex }}][quantity]" value="{{ $draftQuantity }}" class="item-qty"></td>
                                            <td>{{ $draftUnitName }}</td>
                                            <td>
                                                @if($serverIsSale)
                                                    <span style="color:var(--locked-text);">-</span>
                                                @else
                                                    <input type="number" step="0.0001" name="items[{{ $draftIndex }}][purchase_price]" value="{{ number_format($draftPurchasePrice, 3, '.', '') }}" class="inv-input item-price text-end">
                                                @endif
                                            </td>
                                            <td><input type="number" step="0.0001" name="items[{{ $draftIndex }}][sale_price]" value="{{ number_format($draftSalePrice, 3, '.', '') }}" class="inv-input item-price text-end"></td>
                                            <td><input type="number" step="0.01" min="0" max="100" name="items[{{ $draftIndex }}][discount]" value="0.00" class="inv-input item-discount text-end"></td>
                                            <td class="row-total">{{ number_format($draftRowTotal, 3, '.', '') }}</td>
                                            <td><button type="button" class="del-btn" onclick="removeItem(this)">X</button></td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                        <div class="line-items-quantity-total" style="color:#24191d!important;-webkit-text-fill-color:#24191d!important;">
                            Total Quantity: <strong id="total-item-quantity" style="color:#6f1028!important;-webkit-text-fill-color:#6f1028!important;">{{ $renderStockAdjustmentDraft ? $serverDraftQuantity : 0 }}</strong>
                        </div>
                    </div>
                </div>

                    </div>

                    <aside class="invoice-side-column">
                {{-- SECTION 04: Totals --}}
                <div class="section-block">
                    <div class="section-label"><span>04</span> TOTALS & SETTLEMENT</div>
                    <div class="row g-3 totals-grid">
                        @include('invoices.partials.accepted-total')
                        <div class="col-md-2">
                            <label class="field-label">Discount (%)</label>
                            <input type="number" name="discount" id="discount" class="inv-input" value="{{ old('discount', 0) }}" step="any" min="0" max="100">
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Total USD</label>
                            <input type="text" id="total" class="inv-input total-field" value="{{ $renderStockAdjustmentDraft ? number_format($serverDraftTotal, 3, '.', '') : '' }}" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Total LBP</label>
                            <input type="text" id="totalLBP" class="inv-input total-field" value="{{ $renderStockAdjustmentDraft ? number_format($serverDraftTotal * (float) ($usd->rate_to_lbp ?? 90000), 3, '.', ',') : '' }}" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Received USD</label>
                            <input type="number" name="received_usd" id="received_usd" class="inv-input text-end" value="{{ old('received_usd') }}" placeholder="0" step="0.0001">
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Received LBP</label>
                            <input type="number" name="received_lbp" id="received_lbp" class="inv-input text-end" value="{{ old('received_lbp') }}" placeholder="0" step="0.0001">
                            <input type="hidden" name="paid" id="paid" value="{{ old('paid', 0) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Applied USD</label>
                            <input type="text" id="paidApplied" class="inv-input total-field" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Remaining USD</label>
                            <input type="text" id="remaining" class="inv-input remaining-field" value="{{ $renderStockAdjustmentDraft ? number_format($serverDraftTotal, 3, '.', '') : '' }}" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Remaining LBP</label>
                            <input type="text" id="remainingLBP" class="inv-input remaining-field" value="{{ $renderStockAdjustmentDraft ? number_format($serverDraftTotal * (float) ($usd->rate_to_lbp ?? 90000), 3, '.', ',') : '' }}" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Change USD</label>
                            <input type="text" id="changeUSD" class="inv-input total-field" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Change LBP</label>
                            <input type="text" id="changeLBP" class="inv-input total-field" readonly>
                        </div>
                    </div>
                </div>

                <button type="submit" class="save-btn w-100 mt-3">
                    <span>Save Invoice</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                </button>
                    </aside>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Scanner Modal --}}
<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content inv-modal">
            <div class="modal-header inv-modal-header">
                <h6 class="modal-title">Scan Barcode</h6>
                <button type="button" class="inv-modal-close" data-bs-dismiss="modal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body p-3">
                <div id="reader" style="width:100%"></div>
            </div>
        </div>
    </div>
</div>

{{-- Product Selection Modal --}}
<div class="modal fade" id="productSelectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content inv-modal">
            <div class="modal-header inv-modal-header">
                <h6 class="modal-title">Select Product</h6>
                <button type="button" class="inv-modal-close" data-bs-dismiss="modal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body p-3">
                <table class="inv-table" id="productSelectTable">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Barcode</th>
                            <th>Stock</th>
                            <th>Prices</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('create-inventory-items')
<div class="modal fade" id="createItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content inv-modal">
            <div class="modal-header inv-modal-header">
                <h6 class="modal-title">Create Missing Item</h6>
                <button type="button" class="inv-modal-close" data-bs-dismiss="modal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="product-select-meta mb-3">Create the missing product directly from the purchase invoice. The code is optional, and the new item will be added to the invoice lines right away.</div>
                <div id="createItemError" class="alert alert-danger d-none py-2 px-3 mb-3"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="field-label">Item Type</label>
                        <select id="createItemType" class="inv-input">
                            <option value="stationery">Stationery</option>
                            <option value="book">Book</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Code <span class="text-muted" style="text-transform:none;">optional</span></label>
                        <input type="text" id="createItemCode" class="inv-input" placeholder="Scan, type, or leave empty to generate later" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-capture-only>
                    </div>
                    <div class="col-12">
                        <label class="field-label" id="createItemNameLabel">Item Name</label>
                        <input type="text" id="createItemName" class="inv-input" placeholder="Enter the new item name">
                    </div>
                    <div class="col-12">
                        <label class="field-label" id="createItemSubcategoryLabel">Stationery Subcategory</label>
                        <select id="createItemSubcategory" class="inv-input"></select>
                    </div>
                    <div class="col-12">
                        <label class="field-label" for="createItemImage">Product Image <span class="text-muted" style="text-transform:none;">optional · JPG/PNG/WebP · 5 MB max</span></label>
                        <input type="file" id="createItemImage" class="inv-input" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="col-12">
                        <button type="button" id="createItemSubmit" class="add-btn w-100">Create Item And Add To Invoice</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endcan

@can('create-inventory-items')
<div class="modal fade" id="antoineInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content inv-modal">
            <div class="modal-header inv-modal-header">
                <h6 class="modal-title">Select Book From Antoine</h6>
                <button type="button" class="inv-modal-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body p-3">
                <div id="antoineInvoiceStatus" class="product-select-meta mb-3">Searching Antoine...</div>
                <div id="antoineInvoiceResults" class="table-responsive"></div>
            </div>
        </div>
    </div>
</div>
@endcan

<style>

:root {
    --bg-base:       #0b0d11;
    --bg-card:       #13161d;
    --bg-section:    #1a1e28;
    --bg-input:      #0f1218;
    --bg-input-lock: #0c0e13;
    --border:        rgba(255,255,255,0.07);
    --border-accent: rgba(245,166,35,0.35);
    --amber:         #f5a623;
    --amber-dim:     rgba(245,166,35,0.15);
    --amber-glow:    rgba(245,166,35,0.06);
    --emerald:       #22c55e;
    --red:           #ef4444;
    --blue:          #3b82f6;
    --text-primary:  #e8eaf0;
    --text-muted:    #6b7280;
    --text-label:    #9ca3af;
    --locked-bg:     #0c0e13;
    --locked-border: rgba(255,255,255,0.04);
    --locked-text:   #3a3f4a;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    background: var(--bg-base);
    color: var(--text-primary);
    font-family: 'DM Mono', monospace;
    min-height: 100vh;
}

/* Background */
.background-pattern {
    position: fixed; inset: 0; z-index: 0;
    background-image:
        radial-gradient(circle at 20% 20%, rgba(245,166,35,0.04) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(59,130,246,0.04) 0%, transparent 50%);
    background-color: var(--bg-base);
}
.background-pattern::before {
    content: '';
    position: absolute; inset: 0;
    background-image: radial-gradient(circle, rgba(255,255,255,0.025) 1px, transparent 1px);
    background-size: 28px 28px;
}
.ambient-glow {
    position: fixed; top: -200px; left: 50%;
    transform: translateX(-50%);
    width: 800px; height: 400px;
    background: radial-gradient(ellipse, rgba(245,166,35,0.05) 0%, transparent 70%);
    z-index: 0; pointer-events: none;
}
.invoice-screen-shell {
    max-width: 1520px;
}

/* Back Button */
.back-btn {
    font-family: 'DM Mono', monospace;
    font-size: 0.75rem;
    color: var(--text-muted);
    text-decoration: none;
    letter-spacing: 0.05em;
    transition: color 0.2s;
}
.back-btn:hover { color: var(--amber); }

/* Card */
.inv-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 32px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(245,166,35,0.05);
}
.inv-card-header {
    background: linear-gradient(135deg, #1a1e2e 0%, #12151f 100%);
    border-bottom: 1px solid var(--border);
    padding: 24px 32px;
    position: relative;
    overflow: hidden;
}
.inv-card-header::after {
    content: '';
    position: absolute; bottom: 0; left: 32px; right: 32px;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--amber), transparent);
    opacity: 0.4;
}
.header-label {
    font-family: 'DM Mono', monospace;
    font-size: 0.65rem;
    letter-spacing: 0.2em;
    color: var(--amber);
    margin-bottom: 6px;
}
.header-title {
    font-family: 'Syne', sans-serif;
    font-size: 1.6rem;
    font-weight: 800;
    color: var(--text-primary);
    letter-spacing: -0.02em;
}
.header-ornament {
    position: absolute; right: 32px; top: 50%; transform: translateY(-50%);
    width: 60px; height: 60px;
    border: 1px solid var(--border-accent);
    border-radius: 50%;
    opacity: 0.3;
}
.header-ornament::before {
    content: '';
    position: absolute; inset: 8px;
    border: 1px solid var(--amber);
    border-radius: 50%;
    opacity: 0.5;
}
.inv-card-body { padding: 28px 32px; }
.invoice-overview-strip {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
.overview-chip {
    padding: 14px 16px;
    border-radius: 14px;
    border: 1px solid rgba(255,255,255,0.08);
    background: linear-gradient(180deg, rgba(26,30,40,0.92), rgba(15,18,24,0.86));
    box-shadow: inset 0 1px 0 rgba(255,255,255,0.04);
}
.overview-chip-label {
    display: block;
    margin-bottom: 6px;
    color: var(--text-muted);
    font-size: 0.62rem;
    letter-spacing: 0.18em;
    text-transform: uppercase;
}
.overview-chip-value {
    font-family: 'Syne', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    color: var(--text-primary);
}
.invoice-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(320px, 0.8fr);
    gap: 20px;
    align-items: start;
}
.invoice-main-column,
.invoice-side-column {
    min-width: 0;
}
.invoice-side-column {
    position: sticky;
    top: 24px;
}
.invoice-side-column .section-block {
    margin-bottom: 0;
}
.landscape-table-shell {
    border-radius: 14px;
    overflow: auto;
}
.totals-grid {
    --bs-gutter-x: 0.9rem;
    --bs-gutter-y: 0.9rem;
}
.totals-grid > [class*="col-"] {
    width: 50%;
}

/* Section Blocks */
.section-block {
    background: var(--bg-section);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 16px;
}
.section-label {
    font-family: 'DM Mono', monospace;
    font-size: 0.6rem;
    letter-spacing: 0.18em;
    color: var(--text-muted);
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.section-label span {
    font-size: 0.65rem;
    color: var(--amber);
    font-weight: 600;
}
.section-label::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* Labels */
.field-label {
    display: block;
    font-family: 'DM Mono', monospace;
    font-size: 0.65rem;
    letter-spacing: 0.1em;
    color: var(--text-label);
    margin-bottom: 5px;
    text-transform: uppercase;
}

/* Inputs & Selects */
.inv-input, .inv-select {
    width: 100%;
    background: var(--bg-input);
    border: 1px solid var(--border);
    border-radius: 6px;
    color: var(--text-primary);
    font-family: 'DM Mono', monospace;
    font-size: 0.8rem;
    padding: 7px 10px;
    transition: border-color 0.2s, box-shadow 0.2s;
    appearance: none;
    -webkit-appearance: none;
}
.inv-input:focus, .inv-select:focus {
    outline: none;
    border-color: var(--amber);
    box-shadow: 0 0 0 3px var(--amber-dim);
}
.inv-input::placeholder { color: var(--text-muted); }
.inv-input[readonly] { cursor: default; }
.inv-input:disabled, .inv-select:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.inv-textarea {
    min-height: 62px;
    resize: vertical;
    white-space: normal;
    line-height: 1.45;
}
.add-item-stack {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.add-item-stock {
    display: flex;
    align-items: center;
    min-height: 38px;
    color: var(--text-muted);
    white-space: nowrap;
}
/* Locked / blocked price input */
.inv-input.price-locked {
    background: var(--locked-bg) !important;
    border-color: var(--locked-border) !important;
    color: var(--locked-text) !important;
    cursor: not-allowed;
    pointer-events: none;
    box-shadow: none !important;
}
/* Frozen select (step complete) */
.frozen {
    pointer-events: none;
    opacity: 0.55;
    border-color: rgba(255,255,255,0.04) !important;
}

/* Icon Buttons */
.icon-btn {
    background: var(--bg-section);
    border: 1px solid var(--border);
    border-radius: 6px;
    color: var(--text-muted);
    padding: 7px 9px;
    cursor: pointer;
    transition: border-color 0.2s, color 0.2s;
    flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
}
.icon-btn:hover { border-color: var(--amber); color: var(--amber); }

/* Add Button */
.add-btn {
    background: linear-gradient(135deg, #16a34a, #15803d);
    border: none;
    border-radius: 6px;
    color: #fff;
    font-family: 'DM Mono', monospace;
    font-size: 0.75rem;
    font-weight: 500;
    letter-spacing: 0.05em;
    padding: 7px 12px;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.15s;
    width: 100%;
}
.add-btn:hover:not(:disabled) { opacity: 0.85; transform: translateY(-1px); }
.add-btn:disabled { opacity: 0.3; cursor: not-allowed; }

/* Table */
.inv-table {
    width: 100%;
    border-collapse: collapse;
    font-family: 'DM Mono', monospace;
    font-size: 0.78rem;
    table-layout: fixed;
}
.inv-table th {
    background: rgba(255,255,255,0.03);
    border-bottom: 1px solid var(--border);
    padding: 9px 10px;
    text-align: left;
    font-size: 0.62rem;
    letter-spacing: 0.1em;
    color: var(--text-muted);
    font-weight: 500;
    text-transform: uppercase;
}
.inv-table td {
    border-bottom: 1px solid rgba(255,255,255,0.04);
    padding: 8px 10px;
    color: var(--text-primary);
    vertical-align: middle;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.conflict-row td { background: rgba(239,68,68,0.08) !important; }
.item-row.item-row-out-of-stock td {
    background: rgba(239, 68, 68, 0.16) !important;
    border-top: 1px solid rgba(248, 113, 113, 0.55);
    border-bottom: 1px solid rgba(248, 113, 113, 0.55);
}
.stock-shortage-badge {
    display: inline-flex;
    margin-top: 7px;
    padding: 4px 8px;
    border: 1px solid rgba(248, 113, 113, 0.55);
    border-radius: 999px;
    background: #991b1b;
    color: #fff;
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.row-input-conflict {
    border-color: rgba(239,68,68,0.8) !important;
    box-shadow: 0 0 0 3px rgba(239,68,68,0.16) !important;
}
.line-conflict {
    margin-top: 6px;
    font-size: 0.68rem;
    color: #fca5a5;
    line-height: 1.35;
    white-space: normal;
}
.item-barcode {
    margin-top: 4px;
    font-size: 0.68rem;
    color: #93c5fd;
    line-height: 1.35;
    white-space: normal;
    word-break: break-all;
}
.product-select-description {
    white-space: normal !important;
    word-break: break-word;
    line-height: 1.45;
}
.product-select-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.product-select-title {
    color: var(--text-primary);
    font-weight: 600;
    line-height: 1.45;
    white-space: normal;
    overflow: visible;
    text-overflow: clip;
    overflow-wrap: anywhere;
}
.product-select-meta {
    color: var(--text-muted);
    font-size: 0.68rem;
    line-height: 1.4;
    white-space: normal;
    word-break: break-word;
}
.product-select-prices {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.product-select-price-line {
    color: var(--text-primary);
    line-height: 1.45;
}
.product-select-price-label {
    color: var(--text-muted);
    margin-right: 6px;
}
.item-description-cell {
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    overflow-wrap: anywhere;
    word-break: normal;
    line-height: 1.45;
}
.item-full-name {
    display: block;
    width: 100%;
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    overflow-wrap: anywhere;
}
.product-select-action {
    width: 34px !important;
    min-width: 34px;
    padding: 4px 0 !important;
    font-size: 0.95rem !important;
    font-weight: 700;
    line-height: 1;
}
.inv-table tbody tr:hover td { background: rgba(245,166,35,0.03); }

.line-items-quantity-total {
    padding: 12px 16px;
    border-top: 1px solid var(--border);
    color: var(--text-muted);
    text-align: right;
    font-size: 0.78rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.line-items-quantity-total strong {
    color: var(--text-primary);
    font-size: 0.9rem;
}

/* Row total cell */
.row-total { color: var(--amber) !important; font-weight: 600; text-align: right; }

/* Quantity input inside table */
.item-qty {
    background: var(--bg-input) !important;
    border: 1px solid var(--border) !important;
    border-radius: 4px;
    color: var(--text-primary) !important;
    font-family: 'DM Mono', monospace;
    font-size: 0.78rem;
    padding: 4px 6px;
    width: 100%;
    text-align: center;
}
.item-qty:focus {
    outline: none;
    border-color: var(--amber) !important;
    box-shadow: 0 0 0 2px var(--amber-dim);
}

/* Delete Button */
.del-btn {
    background: transparent;
    border: 1px solid rgba(239,68,68,0.3);
    border-radius: 5px;
    color: #ef4444;
    padding: 4px 7px;
    cursor: pointer;
    transition: background 0.15s;
    display: flex; align-items: center; justify-content: center;
}
.del-btn:hover { background: rgba(239,68,68,0.12); }

/* Total / Remaining Fields */
.total-field {
    background: rgba(59,130,246,0.1) !important;
    border-color: rgba(59,130,246,0.3) !important;
    color: #93c5fd !important;
    font-weight: 600;
    text-align: right;
}
.remaining-field {
    background: rgba(239,68,68,0.1) !important;
    border-color: rgba(239,68,68,0.3) !important;
    color: #fca5a5 !important;
    font-weight: 600;
    text-align: right;
}
.invoice-side-card {
    background: linear-gradient(180deg, rgba(127,29,29,0.28), rgba(69,10,10,0.78));
    border-color: rgba(248,113,113,0.34);
    box-shadow: inset 0 1px 0 rgba(255,255,255,0.04), 0 18px 36px rgba(69,10,10,0.24);
}
.invoice-side-card,
.invoice-side-card * {
    color: #fff1f2;
}
.invoice-side-card .section-label,
.invoice-side-card .field-label {
    color: #fecaca;
}
.invoice-side-card .inv-input {
    color: #fff1f2 !important;
    -webkit-text-fill-color: #fff1f2;
    caret-color: #fff1f2;
}
.invoice-side-card input.inv-input,
.invoice-side-card input.inv-input[readonly],
.invoice-side-card input.inv-input:read-only,
.invoice-side-card input.inv-input:not(:focus) {
    color: #fff1f2 !important;
    -webkit-text-fill-color: #fff1f2 !important;
    opacity: 1 !important;
}
.invoice-side-card input.inv-input:-webkit-autofill,
.invoice-side-card input.inv-input:-webkit-autofill:hover,
.invoice-side-card input.inv-input:-webkit-autofill:focus,
.invoice-side-card input.inv-input:-webkit-autofill:active {
    -webkit-text-fill-color: #fff1f2 !important;
    box-shadow: 0 0 0 1000px rgba(127,29,29,0.58) inset !important;
    transition: background-color 9999s ease-in-out 0s;
}
.invoice-side-card input[type="text"],
.invoice-side-card input[type="number"] {
    background: rgba(127,29,29,0.58) !important;
    border-color: rgba(252,165,165,0.34) !important;
    color: #fff1f2 !important;
    -webkit-text-fill-color: #fff1f2 !important;
}
.invoice-side-card .inv-input::placeholder {
    color: #fecaca;
    -webkit-text-fill-color: #fecaca;
}
.invoice-side-card .section-label::after {
    background: linear-gradient(90deg, rgba(248,113,113,0.16), rgba(248,113,113,0.48), rgba(248,113,113,0.16));
}
.invoice-side-card .section-label span {
    color: #fca5a5;
}
.invoice-side-card .total-field {
    background: rgba(127,29,29,0.58) !important;
    border-color: rgba(252,165,165,0.34) !important;
    color: #fff1f2 !important;
    -webkit-text-fill-color: #fff1f2;
    opacity: 1;
}
.invoice-side-card .remaining-field {
    background: rgba(153,27,27,0.72) !important;
    border-color: rgba(254,202,202,0.34) !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff;
    opacity: 1;
}

/* Remaining Stock Badge */
.remaining-badge {
    display: block;
    font-family: 'DM Mono', monospace;
    font-size: 0.62rem;
    color: var(--text-muted);
    letter-spacing: 0.05em;
    white-space: nowrap;
}

/* Price Difference Alert */
#price-difference-box .price-alert {
    background: rgba(245,166,35,0.08);
    border: 1px solid rgba(245,166,35,0.25);
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 0.72rem;
    color: var(--amber);
    letter-spacing: 0.03em;
}

#price-difference-box .price-alert-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 8px;
    margin-top: 10px;
}

#price-difference-box .price-alert-grid div {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 8px;
    background: rgba(255,255,255,0.04);
}

#price-difference-box .price-alert-grid span {
    color: #f8fafc;
}

/* Save Button */
.save-btn {
    background: linear-gradient(135deg, #d97706, #f5a623);
    border: none;
    border-radius: 8px;
    color: #0b0d11;
    font-family: 'Syne', sans-serif;
    font-size: 0.9rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    padding: 14px 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: opacity 0.2s, transform 0.15s, box-shadow 0.2s;
    position: relative;
    overflow: hidden;
}
.save-btn::before {
    content: '';
    position: absolute;
    top: 0; left: -100%;
    width: 60%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.18), transparent);
    transition: left 0.5s ease;
}
.save-btn:hover::before { left: 140%; }
.save-btn:hover { opacity: 0.92; transform: translateY(-1px); box-shadow: 0 8px 24px rgba(245,166,35,0.25); }
.save-btn:active { transform: translateY(0); }
.invoice-bubble-stack {
    position: fixed;
    top: 22px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1300;
    width: min(320px, calc(100vw - 28px));
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    pointer-events: none;
}
.invoice-bubble {
    width: 100%;
    border-radius: 14px;
    border: 1px solid rgba(255,255,255,0.08);
    padding: 10px 12px;
    backdrop-filter: blur(14px);
    box-shadow: 0 10px 28px rgba(0,0,0,0.28);
    pointer-events: auto;
}
.invoice-bubble-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
}
.invoice-bubble-text,
.invoice-draft-copy {
    min-width: 0;
    flex: 1;
}
.invoice-bubble-close {
    flex: 0 0 auto;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,0.12);
    background: rgba(255,255,255,0.06);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    cursor: pointer;
}
.invoice-status-banner {
    background: rgba(15, 23, 42, 0.84);
    color: #dbeafe;
}
.invoice-status-banner.is-offline {
    background: rgba(127, 29, 29, 0.36);
    border-color: rgba(248, 113, 113, 0.28);
    color: #fecaca;
}
.invoice-status-banner.is-success {
    background: rgba(22, 101, 52, 0.92);
    border-color: rgba(74, 222, 128, 0.48);
    color: #ecfdf5;
}
.invoice-draft-prompt {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 9px;
    overflow: hidden;
    background: rgba(19, 22, 29, 0.9);
    color: #e5e7eb;
    transition: opacity 0.18s ease, transform 0.18s ease, max-height 0.18s ease, margin-bottom 0.18s ease, padding 0.18s ease, border-color 0.18s ease, background 0.18s ease;
    max-height: 150px;
}
.invoice-inline-warning,
.invoice-bubble-warning {
    background: rgba(120, 53, 15, 0.9);
    border-color: rgba(251, 191, 36, 0.24);
    color: #fde68a;
    line-height: 1.6;
}
.invoice-draft-prompt.is-success {
    background: rgba(6, 95, 70, 0.34);
    border-color: rgba(16, 185, 129, 0.24);
    color: #d1fae5;
}
.invoice-draft-prompt.is-dismissed {
    opacity: 0;
    transform: translateY(-4px);
    pointer-events: none;
    visibility: hidden;
}
.invoice-draft-copy {
    line-height: 1.35;
    font-size: .82rem;
}
.invoice-draft-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    width: 100%;
}
.invoice-draft-actions .icon-btn { width:auto; min-height:32px; padding:6px 10px; font-size:.75rem; }
.invoice-draft-actions[hidden] {
    display: none !important;
}
@media (max-width: 991px) {
    .invoice-overview-strip,
    .invoice-workspace {
        grid-template-columns: 1fr;
    }

    .invoice-side-column {
        position: static;
    }

    .totals-grid > [class*="col-"] {
        width: 50%;
    }
}

@media (max-width: 767px) {
    .invoice-bubble-stack {
        right: 14px;
        left: 14px;
        top: 14px;
        width: auto;
        transform: none;
    }

    .invoice-screen-shell {
        padding-top: 1.2rem !important;
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    .invoice-overview-strip {
        grid-template-columns: 1fr;
        gap: 10px;
        margin-bottom: 18px;
    }

    .overview-chip {
        padding: 12px 14px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        padding: 10px 12px;
        border-radius: 12px;
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.06);
        margin-bottom: 14px !important;
    }

    .inv-card {
        border-radius: 18px;
    }

    .header-ornament {
        display: none;
    }

    .header-label {
        font-size: 0.58rem;
    }

    .section-block {
        padding: 16px;
        border-radius: 16px;
    }

    .section-label {
        margin-bottom: 12px;
        flex-wrap: wrap;
        row-gap: 6px;
    }

    .section-label::after {
        width: 100%;
        flex-basis: 100%;
    }

    #invoiceForm .row.g-3,
    #invoiceForm .row.g-2 {
        --bs-gutter-x: 0.8rem;
        --bs-gutter-y: 0.8rem;
    }

    #invoiceForm .customer-col,
    #invoiceForm .supplier-col {
        margin-top: 0 !important;
    }

    #invoiceForm .icon-btn,
    #invoiceForm .add-btn,
    .save-btn {
        min-height: 46px;
    }

    #invoiceForm .d-flex.gap-1 {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) 46px 46px;
        align-items: stretch;
    }

    #invoiceForm #single-item-code,
    #invoiceForm #single-item-desc,
    #invoiceForm #single-item-subcategory,
    #invoiceForm #single-item-qty,
    #invoiceForm #single-item-sale-price,
    #invoiceForm #single-item-purchase-price,
    #invoiceForm .inv-select,
    #invoiceForm .inv-input {
        min-height: 46px;
    }

    #invoiceForm #remaining-qty {
        display: inline-flex;
        align-items: center;
        min-height: 40px;
        padding: 0 12px;
        border-radius: 999px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.06);
        white-space: normal;
    }

    .totals-grid > [class*="col-"] {
        width: 100%;
    }

    .invoice-draft-prompt {
        flex-direction: column;
        align-items: stretch;
    }

    .invoice-draft-actions {
        display: grid;
        grid-template-columns: 1fr;
    }

    #items-table {
        min-width: 0;
    }

    #items-table thead {
        display: none;
    }

    #items-table tbody {
        display: grid;
        gap: 14px;
    }

    #items-table tbody tr {
        display: grid;
        gap: 10px;
        padding: 14px;
        border-radius: 16px;
        border: 1px solid rgba(255,255,255,0.08);
        background: rgba(15,18,24,0.82);
    }

    #items-table tbody td {
        display: block;
        padding: 0;
        border-bottom: 0;
        white-space: normal;
        overflow: visible;
        text-overflow: initial;
    }

    #items-table tbody td::before {
        display: block;
        margin-bottom: 6px;
        font-size: 0.62rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--text-label);
    }

    #items-table tbody td:nth-child(1)::before { content: "Item"; }
    #items-table tbody td:nth-child(2)::before { content: "Subcategory"; }
    #items-table tbody td:nth-child(3)::before { content: "Quantity"; }
    #items-table tbody td:nth-child(4)::before { content: "Unit"; }
    #items-table tbody td:nth-child(5)::before { content: "Purchase Price"; }
    #items-table tbody td:nth-child(6)::before { content: "Sale Price"; }
    #items-table tbody td:nth-child(7)::before { content: "Line Discount (%)"; }
    #items-table tbody td:nth-child(8)::before { content: "Line Total"; }
    #items-table tbody td:nth-child(9)::before { content: "Remove"; }

    #items-table tbody td:nth-child(8) {
        text-align: left;
    }

    #items-table tbody td:nth-child(9) {
        padding-top: 4px;
    }

    #items-table input:not([type="hidden"]) { width: 100%; min-height: 46px; }
    #items-table .del-btn {
        width: 100%;
        min-height: 42px;
    }

    .save-btn {
        width: 100%;
        justify-content: center;
        margin-top: 6px !important;
    }
}

/* Modal */
.inv-modal {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 12px;
    color: var(--text-primary);
}
.inv-modal-header {
    background: var(--bg-section);
    border-bottom: 1px solid var(--border);
    padding: 14px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-family: 'Syne', sans-serif;
    font-size: 0.85rem;
    font-weight: 600;
}
.inv-modal-close {
    background: transparent;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    padding: 4px;
    transition: color 0.15s;
}
.inv-modal-close:hover { color: var(--red); }
</style>

@include('invoices.partials.daily-sales-theme')

<script src="{{ asset('js/invoice-accepted-total.js') }}"></script>
<script>
/* =======================================================
   CONFIGURATION
======================================================= */
const userRole    = "{{ auth()->user()->role }}";
const exchangeRate = {{ (float) ($usd->rate_to_lbp ?? 90000) }};
const inventoryDraft = {!! json_encode($inventoryDraft ?? []) !!};
const restoredItems = {!! json_encode($restoredItems ?? []) !!};
const itemConflicts = {!! json_encode($itemConflicts ?? []) !!};
const hasInvoiceErrors = @json($errors->any());
const isDailySale = @json($isDailySale ?? false);
const preferredInvoiceType = @json($preferredInvoiceType ?? null);
const stockAdjustmentDraftRendered = @json(!empty($stockAdjustmentDraftToken) && !empty($inventoryDraft) && count($inventoryDraft));
const invoiceDraftStorageKey = @json(($isDailySale ?? false)
    ? 'invoice-create-daily-' . ($preferredCustomerId ?? 'customer') . '-' . ($dailySaleDate ?? now()->toDateString())
    : 'invoice-create-' . ($inventorySessionId ?? ($stockAdjustmentDraftToken ?? 'default')));
const canCreateInventoryItems = @json(auth()->user()->can('create-inventory-items'));
const preferredCustomerId = @json($preferredCustomerId ?? null);
const bookSubcategories = @json(($bookSubcategories ?? collect())->values());
const stationerySubcategories = @json(($stationerySubcategories ?? collect())->values());
const bookListItemsUrlTemplate = @json(url('/book-lists/BOOK_LIST_ID/items'));

/* =======================================================
   DOM REFERENCES
======================================================= */
const invoiceForm = document.getElementById('invoiceForm');
const invoiceTypeSelect  = document.getElementById('invoice_type');
const customerSelect     = document.getElementById('customer_id');
const supplierSelect     = document.getElementById('supplier_select');
const bookListSelect     = document.getElementById('bookListSelect');
const loadBookListBtn    = document.getElementById('loadBookListBtn');
const bookListStatus     = document.getElementById('bookListStatus');

const singleItemCode          = document.getElementById('single-item-code');
const singleItemDesc          = document.getElementById('single-item-desc');
const singleItemSub           = document.getElementById('single-item-subcategory');
const singleItemEducation     = document.getElementById('single-item-education');
const singleItemId            = document.getElementById('single-item-id');
const singleItemQty           = document.getElementById('single-item-qty');
const singleItemUnit          = document.getElementById('single-item-unit');
const singleItemSalePrice     = document.getElementById('single-item-sale-price');
const singleItemPurchasePrice = document.getElementById('single-item-purchase-price');
const saleWrapper             = document.getElementById('sale-price-wrapper');
const purchaseWrapper         = document.getElementById('purchase-price-wrapper');

const addItemBtn   = document.getElementById('addItemBtn');
const autoAddBarcode = document.getElementById('autoAddBarcode');
const discountInput = document.getElementById('discount');
const paidInput    = document.getElementById('paid');
const totalInput = document.getElementById('total');
const totalLBPInput = document.getElementById('totalLBP');
const receivedUsdInput = document.getElementById('received_usd');
const receivedLbpInput = document.getElementById('received_lbp');
const paidAppliedInput = document.getElementById('paidApplied');
const remainingInput = document.getElementById('remaining');
const remainingLBPInput = document.getElementById('remainingLBP');
const changeUsdInput = document.getElementById('changeUSD');
const changeLbpInput = document.getElementById('changeLBP');
const searchItemBtn = document.getElementById('searchItemBtn');
const invoiceStatusBanner = document.getElementById('invoiceStatusBanner');
const invoiceStatusText = document.getElementById('invoiceStatusText');
const invoiceDraftPrompt = document.getElementById('invoiceDraftPrompt');
const invoiceDraftCopy = document.getElementById('invoiceDraftCopy');
const invoiceDraftActions = document.getElementById('invoiceDraftActions');
const restoreInvoiceDraftBtn = document.getElementById('restoreInvoiceDraftBtn');
const discardInvoiceDraftBtn = document.getElementById('discardInvoiceDraftBtn');
const backToInvoicesLink = document.getElementById('backToInvoicesLink');

const productSelectModalEl        = document.getElementById('productSelectModal');
const BootstrapModal              = window.bootstrap?.Modal ?? null;
const productSelectModal          = productSelectModalEl && BootstrapModal ? new BootstrapModal(productSelectModalEl) : null;
const productSelectTableBody      = document.querySelector('#productSelectTable tbody');
const createItemModalElement      = document.getElementById('createItemModal');
const createItemModal             = createItemModalElement && BootstrapModal ? new BootstrapModal(createItemModalElement, { focus: false }) : null;
const createItemType              = document.getElementById('createItemType');
const createItemCode              = document.getElementById('createItemCode');
const createItemName              = document.getElementById('createItemName');
const createItemImage             = document.getElementById('createItemImage');
const createItemSubcategory       = document.getElementById('createItemSubcategory');
const createItemSubcategoryLabel  = document.getElementById('createItemSubcategoryLabel');
const createItemNameLabel         = document.getElementById('createItemNameLabel');
const createItemSubmit            = document.getElementById('createItemSubmit');
const createItemError             = document.getElementById('createItemError');
const antoineBarcodeModeRow       = document.getElementById('antoineBarcodeModeRow');
const antoineBarcodeMode          = document.getElementById('antoineBarcodeMode');
const antoineInvoiceModalElement  = document.getElementById('antoineInvoiceModal');
const antoineInvoiceModal         = antoineInvoiceModalElement && BootstrapModal ? new BootstrapModal(antoineInvoiceModalElement, { focus: false }) : null;
const antoineInvoiceStatus        = document.getElementById('antoineInvoiceStatus');
const antoineInvoiceResults       = document.getElementById('antoineInvoiceResults');
const flashSuccessMessage         = @json(session('success'));
const canUseProductUnits          = @json($canUseProductUnits ?? false);

[
    totalInput,
    totalLBPInput,
    paidAppliedInput,
    remainingInput,
    remainingLBPInput,
    changeUsdInput,
    changeLbpInput,
].forEach((field) => {
    if (!field) return;
    field.style.color = '#fff1f2';
    field.style.webkitTextFillColor = '#fff1f2';
    field.style.opacity = '1';
});

let index = 0;
let invoiceStatusTimer = null;
let isInvoiceSubmitting = false;
let invoiceDraftSaveTimer = null;
let invoiceDraftPromptTimer = null;
let isSubmittingCreateItem = false;
let isLeavingInvoiceCreate = false;

/* =======================================================
   PRODUCT SEARCH CACHE
======================================================= */
const productSearchUrl = @json(route('invoices.products.search'));
const antoineSearchUrl = @json(route('books.antoine.search'));
const itemCache = new Map();
let productSearchTimer = null;
let lastAutoAddedQuery = '';
let lastAutoAddedAt = 0;
let pendingMissingBarcode = '';
let pendingAntoineBook = null;

function getItemKey(itemId, itemType) {
    return `${itemType}:${itemId}`;
}

function normalizeProduct(item) {
    if (!item) {
        return null;
    }

    return {
        id: item.id ?? item.item_id ?? null,
        type: item.type ?? item.item_type ?? null,
        code: String(item.code ?? '').trim(),
        desc: item.desc ?? item.description ?? item.name ?? 'Unknown Item',
        image_url: item.image_url ?? item.image ?? null,
        sale_price: Number(item.sale_price ?? 0),
        purchase_price: Number(item.purchase_price ?? 0),
        subcategory: item.subcategory ?? '-',
        schools: Array.isArray(item.schools) ? item.schools : [],
        grades: Array.isArray(item.grades) ? item.grades : [],
        remaining_stock: Number(item.remaining_stock ?? 0),
        is_exact_barcode_match: item.is_exact_barcode_match === true,
        units: Array.isArray(item.units) && item.units.length
            ? item.units
            : [{ name: 'Piece', multiplier: 1, sale_price: item.sale_price ?? 0, purchase_price: item.purchase_price ?? 0, can_sell: true, can_purchase: true }],
    };
}

function cacheItem(item) {
    const normalized = normalizeProduct(item);

    if (!normalized?.id || !normalized?.type) {
        return normalized;
    }

    itemCache.set(getItemKey(normalized.id, normalized.type), normalized);
    return normalized;
}

function cacheItems(items) {
    return (Array.isArray(items) ? items : [])
        .map((item) => cacheItem(item))
        .filter(Boolean);
}

function findItem(itemId, itemType = null) {
    if (itemId === null || itemId === undefined || !itemType) {
        return null;
    }

    return itemCache.get(getItemKey(itemId, itemType)) ?? null;
}

function normalizeAutoAddQuery(query) {
    return String(query ?? '').trim().toLowerCase();
}

function wasRecentlyAutoAddedQuery(query) {
    const normalizedQuery = normalizeAutoAddQuery(query);
    if (!normalizedQuery) {
        return false;
    }

    return lastAutoAddedQuery === normalizedQuery && (Date.now() - lastAutoAddedAt) < 500;
}

function markRecentlyAutoAddedQuery(query) {
    const normalizedQuery = normalizeAutoAddQuery(query);
    if (!normalizedQuery) {
        return;
    }

    lastAutoAddedQuery = normalizedQuery;
    lastAutoAddedAt = Date.now();
}

async function fetchProductMatches(query) {
    const trimmedQuery = String(query ?? '').trim();

    if (!trimmedQuery) {
        return [];
    }

    const response = await fetch(`${productSearchUrl}?query=${encodeURIComponent(trimmedQuery)}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        },
    });

    if (!response.ok) {
        throw new Error('Product search failed.');
    }

    return cacheItems(await response.json());
}

/* =======================================================
   PRICE COLUMNS VISIBILITY
   - purchase-header and sale-header are ALWAYS visible.
   - For sale/sale_return: lock purchase price input (read-only dim).
   - For purchase/purchase_return: both inputs are editable.
======================================================= */
function applyPriceColumnMode(type) {
    // Both column headers are always rendered â€” no display toggling needed.
    // Just control the locked state of the purchase price input.
    if (type === 'sale' || type === 'sale_return') {
        // Lock purchase price: visually blocked, non-editable
        singleItemPurchasePrice.classList.add('price-locked');
        singleItemPurchasePrice.readOnly = true;
        singleItemPurchasePrice.value = '';
    } else {
        // purchase / purchase_return: both are editable
        singleItemPurchasePrice.classList.remove('price-locked');
        singleItemPurchasePrice.readOnly = false;
    }
}

/* =======================================================
   HELPERS
======================================================= */
function freezeSelect(el) {
    el.classList.add('frozen');
    el.style.pointerEvents = 'none';
}

function disableItemInputs() {
    customerSelect.disabled = true;
    customerSelect.required = false;
    supplierSelect.disabled = true;
    supplierSelect.required = false;
    singleItemCode.disabled = true;
    singleItemQty.disabled  = true;
    singleItemUnit.disabled = true;
    singleItemSalePrice.disabled     = true;
    singleItemPurchasePrice.disabled = true;
    addItemBtn.disabled  = true;
    discountInput.disabled = true;
    receivedUsdInput.disabled = true;
    receivedLbpInput.disabled = true;
}

function enableItemInputs() {
    singleItemCode.disabled = false;
    discountInput.disabled  = false;
    receivedUsdInput.disabled = false;
    receivedLbpInput.disabled = false;

    if (userRole === 'admin') {
        singleItemQty.disabled          = false;
        singleItemUnit.disabled         = false;
        singleItemSalePrice.disabled    = false;
        singleItemPurchasePrice.disabled = false;
        addItemBtn.disabled             = false;
        addItemBtn.style.display        = 'block';
    } else {
        singleItemQty.disabled          = true;
        singleItemUnit.disabled         = true;
        singleItemSalePrice.disabled    = true;
        singleItemPurchasePrice.disabled = true;
        addItemBtn.style.display        = isAutoAddBarcodeEnabled() ? 'none' : 'block';
    }
}

function resetSingleItemFields() {
    singleItemCode.value          = '';
    singleItemDesc.value          = '';
    singleItemEducation.value     = '';
    singleItemSub.value           = '';
    singleItemId.value            = '';
    delete singleItemId.dataset.itemType;
    singleItemQty.value           = 1;
    singleItemUnit.innerHTML      = '<option value="Piece" data-multiplier="1">Piece</option>';
    singleItemUnit.disabled       = true;
    singleItemSalePrice.value     = '';
    singleItemPurchasePrice.value = '';
    document.getElementById('remaining-qty').textContent = 'Stock: 0';
}

function isAutoAddBarcodeEnabled() {
    return Boolean(autoAddBarcode?.checked);
}

function applyAutoAddBarcodeMode() {
    if (userRole !== 'admin') {
        addItemBtn.style.display = isAutoAddBarcodeEnabled() ? 'none' : 'block';
    }

    if (isAutoAddBarcodeEnabled()) {
        resetSingleItemFields();
        refocusCodeInput({ preserveViewport: true });
    }
}

function refocusCodeInput(options = {}) {
    if (options.preserveViewport) {
        setTimeout(() => {
            singleItemCode.focus({ preventScroll: true });
            singleItemCode.select();
        }, 0);
        return;
    }

    if (window.libraryUI?.focusField) {
        window.libraryUI.focusField(singleItemCode, { delay: 0, select: true });
        return;
    }

    setTimeout(() => {
        singleItemCode.focus();
        singleItemCode.select();
    }, 0);
}

function revealInvoiceRow(row) {
    if (!row) return;
    window.setTimeout(() => row.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' }), 0);
}

function initializeDefaultSaleFlow() {
    if (userRole === 'admin' && !isDailySale) {
        return false;
    }

    if (invoiceTypeSelect.value !== 'sale') {
        return false;
    }

    invoiceTypeSelect.dispatchEvent(new Event('change'));

    const customerValue = customerSelect.value || String(preferredCustomerId || '');
    if (!customerValue) {
        return false;
    }

    customerSelect.value = customerValue;
    customerSelect.dispatchEvent(new Event('change'));
    return true;
}

function isPurchaseCreateShortcutEnabled() {
    return canCreateInventoryItems && invoiceTypeSelect.value === 'purchase';
}

function getCreateSubcategoriesByType(type) {
    return type === 'book' ? bookSubcategories : stationerySubcategories;
}

function fillCreateSubcategoryOptions(type) {
    if (!createItemSubcategory) {
        return;
    }

    const options = getCreateSubcategoriesByType(type);
    if (createItemSubcategoryLabel) {
        createItemSubcategoryLabel.textContent = type === 'book' ? 'Book Subcategory' : 'Stationery Subcategory';
    }
    createItemSubcategory.innerHTML = '<option value="">No subcategory</option>';

    options.forEach((subcategory) => {
        const option = document.createElement('option');
        option.value = subcategory.id;
        option.textContent = subcategory.name;
        createItemSubcategory.appendChild(option);
    });
}

function resetCreateItemError() {
    if (!createItemError) {
        return;
    }

    createItemError.classList.add('d-none');
    createItemError.textContent = '';
}

function showCreateItemError(message) {
    if (!createItemError) {
        return;
    }

    createItemError.textContent = message;
    createItemError.classList.remove('d-none');
}

function openCreateItemModal(code = '') {
    if (!isPurchaseCreateShortcutEnabled() || !createItemModal) {
        setInvoiceStatus('Missing item creation with "." is available for purchase invoices only.', 'default', { autoHide: true, duration: 2600 });
        return;
    }

    resetCreateItemError();
    pendingAntoineBook = null;
    createItemType.disabled = false;
    createItemSubmit.textContent = 'Create Item And Add To Invoice';
    const itemType = createItemType.value === 'book' ? 'book' : 'stationery';
    createItemType.value = itemType;
    createItemCode.value = code;
    if (createItemImage) createItemImage.value = '';
    createItemName.value = '';
    createItemNameLabel.textContent = itemType === 'book' ? 'Book Title' : 'Item Name';
    createItemName.placeholder = itemType === 'book' ? 'Enter the new book title' : 'Enter the new item name';
    fillCreateSubcategoryOptions(itemType);
    createItemModal.show();
}

function handleCreateItemShortcut() {
    if (singleItemCode.value.trim() !== '.') {
        return false;
    }

    if (productSearchTimer) {
        clearTimeout(productSearchTimer);
        productSearchTimer = null;
    }

    singleItemCode.value = '';
    openCreateItemModal('');
    return true;
}

function closeCreateItemModal() {
    if (!createItemModal) {
        return;
    }

    createItemModal.hide();
}

async function submitCreateItem() {
    if (!createItemSubmit || isSubmittingCreateItem) {
        return;
    }

    resetCreateItemError();

    const payload = {
        type: createItemType.value,
        code: createItemCode.value.trim(),
        name: createItemName.value.trim(),
        subcategory_id: createItemSubcategory.value || null,
        sale_price: pendingAntoineBook && createItemType.value === 'book' ? pendingAntoineBook.price : null,
        description: pendingAntoineBook?.url ? `Antoine source: ${pendingAntoineBook.url}` : null,
        antoine_image_url: pendingAntoineBook?.image || null,
    };
    const formData = new FormData();
    Object.entries(payload).forEach(([key, value]) => {
        if (value !== null && value !== undefined) formData.append(key, value);
    });
    if (createItemImage?.files?.[0]) formData.append('image', createItemImage.files[0]);

    if (!payload.name) {
        showCreateItemError('Name is required. Code is optional.');
        return;
    }

    isSubmittingCreateItem = true;
    createItemSubmit.disabled = true;
    createItemSubmit.textContent = 'Creating...';

    try {
        const response = await fetch(@json(route('inventory.create-missing-product')), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': @json(csrf_token()),
                'Accept': 'application/json',
            },
            body: formData,
        });

        const responseText = await response.text();
        let data = {};

        try {
            data = responseText ? JSON.parse(responseText) : {};
        } catch (error) {
            // Keep the modal useful when middleware or the web server returns
            // an HTML error page instead of the requested JSON response.
        }

        if (!response.ok) {
            const message = Object.values(data.errors || {}).flat()[0]
                || data.message
                || `Unable to create the item (server returned ${response.status}).`;
            showCreateItemError(message);
            return;
        }

        const selectedSubcategoryLabel = payload.subcategory_id
            ? (createItemSubcategory.options[createItemSubcategory.selectedIndex]?.textContent || '-')
            : '-';

        const createdItem = cacheItem({
            ...data,
            desc: data.name,
            subcategory: selectedSubcategoryLabel,
            remaining_stock: Number(data.remaining_stock ?? 0),
            sale_price: Number(data.sale_price ?? 0),
            purchase_price: Number(data.purchase_price ?? 0),
        });

        closeCreateItemModal();
        resetSingleItemFields();
        // Start with quantity for books created from Antoine; the purchase price is next in the row.
        autoAddItem(createdItem, { focusField: 'quantity' });
        if (pendingAntoineBook) {
            setInvoiceStatus('Book created from Antoine with its selected subcategory and added to this purchase invoice.', 'success', { autoHide: true, duration: 3600 });
        }
        pendingAntoineBook = null;
    } catch (error) {
        showCreateItemError('Unable to create the item right now.');
    } finally {
        isSubmittingCreateItem = false;
        createItemSubmit.disabled = false;
        createItemSubmit.textContent = 'Create Item And Add To Invoice';
    }
}

function loadInvoiceDraft() {
    try {
        const payload = window.localStorage.getItem(invoiceDraftStorageKey);
        return payload ? JSON.parse(payload) : null;
    } catch (error) {
        return null;
    }
}

function saveInvoiceDraft(payload) {
    try {
        window.localStorage.setItem(invoiceDraftStorageKey, JSON.stringify(payload));
    } catch (error) {
        // Ignore storage errors.
    }
}

function persistInvoiceDraftNow() {
    if (isInvoiceSubmitting) {
        return;
    }

    if (invoiceDraftSaveTimer) {
        clearTimeout(invoiceDraftSaveTimer);
        invoiceDraftSaveTimer = null;
    }

    saveInvoiceDraft(collectInvoiceDraft());
}

function clearInvoiceDraft() {
    try {
        window.localStorage.removeItem(invoiceDraftStorageKey);
    } catch (error) {
        // Ignore storage errors.
    }
}

function setInvoiceStatus(message, tone = 'default', options = {}) {
    if (!invoiceStatusBanner) {
        return;
    }

    if (invoiceStatusTimer) {
        clearTimeout(invoiceStatusTimer);
        invoiceStatusTimer = null;
    }

    invoiceStatusBanner.hidden = false;
    if (invoiceStatusText) {
        invoiceStatusText.textContent = message;
    }
    invoiceStatusBanner.classList.remove('is-offline', 'is-success');

    if (tone === 'offline') {
        invoiceStatusBanner.classList.add('is-offline');
    } else if (tone === 'success') {
        invoiceStatusBanner.classList.add('is-success');
    }

    if (options.autoHide) {
        invoiceStatusTimer = window.setTimeout(() => {
            if (navigator.onLine) {
                invoiceStatusBanner.hidden = true;
            }
        }, options.duration ?? 2600);
    }
}

function hideInvoiceDraftPrompt() {
    if (invoiceDraftPrompt) {
        if (invoiceDraftPromptTimer) {
            clearTimeout(invoiceDraftPromptTimer);
            invoiceDraftPromptTimer = null;
        }

        invoiceDraftPrompt.classList.add('is-dismissed');
    }
}

document.addEventListener('click', function (event) {
    const closeButton = event.target.closest('.invoice-bubble-close');
    if (!closeButton) {
        return;
    }

    const targetId = closeButton.dataset.closeTarget;
    if (!targetId) {
        return;
    }

    if (targetId === 'invoiceDraftPrompt') {
        hideInvoiceDraftPrompt();
        return;
    }

    const target = document.getElementById(targetId);
    if (target) {
        target.hidden = true;
    }
});

function showInvoiceDraftPromptMessage(message, tone = 'default', options = {}) {
    if (!invoiceDraftPrompt || !invoiceDraftCopy) {
        return;
    }

    if (invoiceDraftPromptTimer) {
        clearTimeout(invoiceDraftPromptTimer);
        invoiceDraftPromptTimer = null;
    }

    invoiceDraftPrompt.hidden = false;
    invoiceDraftPrompt.classList.remove('is-dismissed', 'is-success');
    invoiceDraftCopy.textContent = message;

    if (invoiceDraftActions) {
        invoiceDraftActions.hidden = true;
    }

    if (tone === 'success') {
        invoiceDraftPrompt.classList.add('is-success');
    }

    if (options.autoHide) {
        invoiceDraftPromptTimer = window.setTimeout(() => {
            hideInvoiceDraftPrompt();
        }, options.duration ?? 2600);
    }
}

function serializeInvoiceItems() {
    return Array.from(document.querySelectorAll('.item-row')).map((row) => {
        const itemId = row.querySelector('input[name$="[item_id]"]')?.value ?? '';
        const itemType = row.querySelector('input[name$="[item_type]"]')?.value ?? '';
        const item = findItem(itemId, itemType) ?? getRowItemSnapshot(row);

        return {
            item_id: itemId,
            item_type: itemType,
            code: item?.code ?? '',
            quantity: row.querySelector('input[name$="[quantity]"]')?.value ?? '',
            unit_name: row.querySelector('input[name$="[unit_name]"]')?.value ?? 'Piece',
            unit_multiplier: row.querySelector('input[name$="[unit_multiplier]"]')?.value ?? 1,
            discount: row.querySelector('input[name$="[discount]"]')?.value ?? '',
            sale_price: row.querySelector('input[name$="[sale_price]"]')?.value ?? '',
            purchase_price: row.querySelector('input[name$="[purchase_price]"]')?.value ?? '',
            description: item?.desc ?? row.querySelector('input[name$="[description]"]')?.value ?? row.children[0]?.childNodes[0]?.textContent?.trim() ?? '',
            subcategory: item?.subcategory ?? row.querySelector('input[name$="[subcategory]"]')?.value ?? row.children[1]?.textContent?.trim() ?? '-',
            remaining_stock: item?.remaining_stock ?? row.querySelector('input[name$="[remaining_stock]"]')?.value ?? 0,
        };
    }).filter((item) => isUsableInvoiceLine(item.item_id, item.item_type, item.quantity));
}

function isValidInvoiceItemReference(itemId, itemType) {
    return Number(itemId) > 0
        && ['book', 'stationery', 'book_collection'].includes(String(itemType || ''));
}

function isUsableInvoiceLine(itemId, itemType, quantity) {
    return isValidInvoiceItemReference(itemId, itemType)
        && String(quantity ?? '').trim() !== ''
        && Number(quantity) !== 0;
}

function removeInvalidInvoiceRows() {
    document.querySelectorAll('.item-row').forEach((row) => {
        const itemId = row.querySelector('input[name$="[item_id]"]')?.value;
        const itemType = row.querySelector('input[name$="[item_type]"]')?.value;
        const quantity = row.querySelector('input[name$="[quantity]"]')?.value;

        if (!isUsableInvoiceLine(itemId, itemType, quantity)) {
            row.remove();
        }
    });
}

function collectInvoiceDraft() {
    const currentSingleItem = findItem(singleItemId.value, singleItemId.dataset.itemType || null);

    return {
        invoice_type: invoiceTypeSelect.value || '',
        customer_id: customerSelect.value || '',
        supplier_id: supplierSelect.value || '',
        accepted_total: document.getElementById('accepted_total').value || '', discount: discountInput.value || '',
        paid: paidInput.value || '',
        received_usd: receivedUsdInput.value || '',
        received_lbp: receivedLbpInput.value || '',
        single_item: {
            code: singleItemCode.value || '',
            description: singleItemDesc.value || '',
            subcategory: singleItemSub.value || '',
            item_id: singleItemId.value || '',
            item_type: singleItemId.dataset.itemType || '',
            quantity: singleItemQty.value || '',
            unit_name: singleItemUnit.value || 'Piece',
            unit_multiplier: singleItemUnit.options[singleItemUnit.selectedIndex]?.dataset.multiplier || 1,
            sale_price: singleItemSalePrice.value || '',
            purchase_price: singleItemPurchasePrice.value || '',
            remaining_stock: currentSingleItem?.remaining_stock ?? 0,
        },
        items: serializeInvoiceItems(),
    };
}

function isDefaultQuickSaleDraft(draft) {
    if (userRole === 'admin' || !draft) {
        return false;
    }

    const normalizedInvoiceType = String(draft.invoice_type || '').trim();
    const normalizedCustomerId = String(draft.customer_id || '').trim();
    const normalizedPreferredCustomerId = String(preferredCustomerId || '').trim();
    const items = Array.isArray(draft.items) ? draft.items : [];

    return normalizedInvoiceType === 'sale'
        && normalizedCustomerId !== ''
        && normalizedCustomerId === normalizedPreferredCustomerId
        && !draft.supplier_id
        && !draft.discount
        && !draft.paid
        && !draft.received_usd
        && !draft.received_lbp
        && !draft.single_item?.code
        && !draft.single_item?.item_id
        && items.length === 0;
}

function formatLbpDisplay(value) {
    return Number(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 3,
        maximumFractionDigits: 3,
    });
}

function hasInvoiceDraftContent(draft) {
    if (!draft) {
        return false;
    }

    if (isDefaultQuickSaleDraft(draft)) {
        return false;
    }

    const items = Array.isArray(draft.items) ? draft.items : [];
    return Boolean(draft.invoice_type)
        || Boolean(draft.customer_id)
        || Boolean(draft.supplier_id)
        || Boolean(draft.discount)
        || Boolean(draft.paid)
        || Boolean(draft.received_usd)
        || Boolean(draft.received_lbp)
        || Boolean(draft.single_item?.code)
        || Boolean(draft.single_item?.item_id)
        || items.length > 0;
}

function restoreSingleItemDraft(singleItemDraft) {
    if (!singleItemDraft) {
        return;
    }

    singleItemCode.value = singleItemDraft.code ?? '';
    singleItemDesc.value = singleItemDraft.description ?? '';
    singleItemSub.value = singleItemDraft.subcategory ?? '';
    singleItemId.value = singleItemDraft.item_id ?? '';
    singleItemQty.value = singleItemDraft.quantity || 1;
    singleItemSalePrice.value = singleItemDraft.sale_price ?? '';
    singleItemPurchasePrice.value = singleItemDraft.purchase_price ?? '';

    if (singleItemDraft.item_type) {
        singleItemId.dataset.itemType = singleItemDraft.item_type;
    } else {
        delete singleItemId.dataset.itemType;
    }

    cacheItem({
        id: singleItemDraft.item_id,
        type: singleItemDraft.item_type,
        code: singleItemDraft.code,
        desc: singleItemDraft.description,
        subcategory: singleItemDraft.subcategory,
        sale_price: singleItemDraft.sale_price,
        purchase_price: singleItemDraft.purchase_price,
        remaining_stock: singleItemDraft.remaining_stock ?? 0,
    });

    if (singleItemDraft.item_id && singleItemDraft.item_type) {
        const product = findItem(singleItemDraft.item_id, singleItemDraft.item_type);
        if (product) {
            const remaining = product.remaining_stock - getCurrentRequestedQty(product);
            document.getElementById('remaining-qty').textContent = remaining >= 0 ? 'Stock: ' + remaining : 'Out by ' + Math.abs(remaining);
            addItemBtn.disabled = false;
        }
    }
}

function queueInvoiceDraftSave() {
    if (isInvoiceSubmitting) {
        return;
    }

    if (invoiceDraftSaveTimer) {
        clearTimeout(invoiceDraftSaveTimer);
    }

    invoiceDraftSaveTimer = window.setTimeout(() => {
        saveInvoiceDraft(collectInvoiceDraft());
    }, 500);
}

function getLineConflict(rowIndex) {
    return itemConflicts[`items.${rowIndex}.quantity`] || '';
}

function getRowConflictMarkup(rowIndex) {
    const message = getLineConflict(rowIndex);
    if (!message) {
        return '';
    }

    const displayMessage = /^The items\.\d+\.quantity field is required\.$/i.test(message)
        ? 'Enter a quantity for this item.'
        : message;

    return `<div class="line-conflict">${escapeHtml(displayMessage)}</div>`;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function getRowItemSnapshot(row) {
    return normalizeProduct({
        item_id: row.querySelector('input[name$="[item_id]"]')?.value ?? '',
        item_type: row.querySelector('input[name$="[item_type]"]')?.value ?? '',
        code: row.querySelector('input[name$="[code]"]')?.value ?? '',
        description: row.querySelector('input[name$="[description]"]')?.value ?? row.children[0]?.childNodes[0]?.textContent?.trim() ?? '',
        subcategory: row.querySelector('input[name$="[subcategory]"]')?.value ?? row.children[1]?.textContent?.trim() ?? '-',
        remaining_stock: row.querySelector('input[name$="[remaining_stock]"]')?.value ?? 0,
    });
}

function getSelectedSingleUnit() {
    const selected = singleItemUnit.options[singleItemUnit.selectedIndex];
    return {
        name: selected?.value || 'Piece',
        multiplier: Math.max(Number(selected?.dataset.multiplier || 1), 1),
    };
}

function getDefaultUnitForItem(item) {
    const type = invoiceTypeSelect.value || '';
    const isPurchase = type === 'purchase' || type === 'purchase_return';

    if (isPurchase && !canUseProductUnits) {
        return {
            name: 'Piece',
            multiplier: 1,
            sale_price: item.sale_price,
            purchase_price: item.purchase_price,
        };
    }

    const units = (item.units || []).filter((unit) => isPurchase ? unit.can_purchase !== false : unit.can_sell !== false);
    const unit = units.find((candidate) => isPurchase ? candidate.is_default_purchase : candidate.is_default_sale) || units[0];

    return {
        name: unit?.name || 'Piece',
        multiplier: Math.max(Number(unit?.multiplier || 1), 1),
        sale_price: unit?.sale_price ?? item.sale_price,
        purchase_price: unit?.purchase_price ?? item.purchase_price,
    };
}

function populateSingleItemUnits(item) {
    const type = invoiceTypeSelect.value || '';
    const isPurchase = type === 'purchase' || type === 'purchase_return';

    if (isPurchase && !canUseProductUnits) {
        singleItemUnit.innerHTML = '<option value="Piece" data-multiplier="1">Piece</option>';
        singleItemUnit.disabled = true;
        return;
    }

    const units = (item.units || []).filter((unit) => isPurchase ? unit.can_purchase !== false : unit.can_sell !== false);
    const usableUnits = units.length ? units : [{ name: 'Piece', multiplier: 1, sale_price: item.sale_price, purchase_price: item.purchase_price }];

    singleItemUnit.innerHTML = usableUnits.map((unit) => {
        return `<option value="${escapeHtml(unit.name || 'Piece')}" data-multiplier="${escapeHtml(unit.multiplier || 1)}" data-sale-price="${escapeHtml(unit.sale_price ?? '')}" data-purchase-price="${escapeHtml(unit.purchase_price ?? '')}">${escapeHtml(unit.name || 'Piece')} (${escapeHtml(unit.multiplier || 1)})</option>`;
    }).join('');
    singleItemUnit.disabled = false;
}

function renderRowUnitControl(item, selectedUnitName = 'Piece') {
    const type = invoiceTypeSelect.value || '';
    if (type !== 'sale' && type !== 'sale_return') return escapeHtml(selectedUnitName);

    const units = (item.units || []).filter((unit) => unit.can_sell !== false);
    const usableUnits = units.length ? units : [{ name: 'Piece', multiplier: 1, sale_price: item.sale_price }];
    if (usableUnits.length === 1) return escapeHtml(usableUnits[0].name || 'Piece');

    return `<select class="inv-select row-unit-select" aria-label="Sale unit">${usableUnits.map((unit) =>
        `<option value="${escapeHtml(unit.name || 'Piece')}" data-multiplier="${escapeHtml(unit.multiplier || 1)}" data-sale-price="${escapeHtml(unit.sale_price ?? item.sale_price ?? 0)}" ${String(unit.name) === String(selectedUnitName) ? 'selected' : ''}>${escapeHtml(unit.name || 'Piece')}</option>`
    ).join('')}</select>`;
}

function applySelectedSingleUnitPrices(item) {
    const selected = singleItemUnit.options[singleItemUnit.selectedIndex];
    const salePrice = selected?.dataset.salePrice;
    const purchasePrice = selected?.dataset.purchasePrice;

    if (salePrice !== undefined && salePrice !== '') {
        singleItemSalePrice.value = Number(salePrice).toFixed(3);
    }

    if (purchasePrice !== undefined && purchasePrice !== '') {
        singleItemPurchasePrice.value = Number(purchasePrice).toFixed(3);
    }

    if (invoiceTypeSelect.value === 'purchase' && item.type === 'book') {
        singleItemPurchasePrice.value = singleItemSalePrice.value;
    }

    const unit = getSelectedSingleUnit();
    const addedQty = getCurrentRequestedQty(item);
    const remaining = item.remaining_stock - addedQty;
    document.getElementById('remaining-qty').textContent = remaining >= 0
        ? `Stock: ${remaining} pcs`
        : `Out by ${Math.abs(remaining)} pcs`;
}

function renderItemDescriptionCell(description, code, rowIndex, itemId, itemType, subcategory = '-', remainingStock = 0, unitName = 'Piece', unitMultiplier = 1) {
    const safeDescription = escapeHtml(description || 'Unknown Item');
    const safeCode = escapeHtml(code || '');
    const barcodeMarkup = safeCode ? `<div class="item-barcode">Barcode: ${safeCode}</div>` : '';
    const item = findItem(itemId, itemType);
    const imageMarkup = item?.image_url ? `<img src="${escapeHtml(item.image_url)}" alt="" style="width:34px;height:44px;object-fit:contain;float:left;margin:0 8px 4px 0;border-radius:4px">` : '';
    const education = item?.type === 'book'
        ? [item.schools?.length ? `Schools: ${item.schools.join(', ')}` : '', item.grades?.length ? `Classes: ${item.grades.join(', ')}` : ''].filter(Boolean).join(' · ')
        : '';
    const educationMarkup = education ? `<div class="item-barcode">${escapeHtml(education)}</div>` : '';

    return `${imageMarkup}<div class="item-full-name">${safeDescription}</div>${barcodeMarkup}${educationMarkup}
            <input type="hidden" name="items[${rowIndex}][item_id]" value="${escapeHtml(itemId)}">
            <input type="hidden" name="items[${rowIndex}][item_type]" value="${escapeHtml(itemType)}">
            <input type="hidden" name="items[${rowIndex}][unit_name]" value="${escapeHtml(unitName)}">
            <input type="hidden" name="items[${rowIndex}][unit_multiplier]" value="${escapeHtml(unitMultiplier)}">`;
}

function applyZebraColors() {
    document.querySelectorAll('#items-table tbody tr').forEach((row, i) => {
        row.style.background = i % 2 === 0
            ? 'rgba(255,255,255,0.01)'
            : 'rgba(255,255,255,0.025)';
    });
}

function getCurrentRequestedQty(item, excludeRow = null) {
    return Array.from(document.querySelectorAll('.item-row'))
        .filter((row) => !excludeRow || row !== excludeRow)
        .filter((row) => {
            const rowItemId = row.querySelector('input[name$="[item_id]"]')?.value;
            const rowItemType = row.querySelector('input[name$="[item_type]"]')?.value;

            return rowItemId == item.id && rowItemType === item.type;
        })
        .reduce((sum, row) => {
            const qty = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value) || 0;
            const multiplier = parseFloat(row.querySelector('input[name$="[unit_multiplier]"]')?.value) || 1;
            return sum + (qty * multiplier);
        }, 0);
}

function getSaleShortages() {
    const type = invoiceTypeSelect.value;
    if (type !== 'sale') {
        return [];
    }

    const grouped = {};

    Array.from(document.querySelectorAll('.item-row')).forEach((row) => {
        const itemId = row.querySelector('input[name$="[item_id]"]')?.value;
        const itemType = row.querySelector('input[name$="[item_type]"]')?.value;
        const qty = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value) || 0;
        const multiplier = parseFloat(row.querySelector('input[name$="[unit_multiplier]"]')?.value) || 1;
        const key = `${itemType}:${itemId}`;

        if (!itemId || !itemType || qty <= 0) {
            return;
        }

        grouped[key] = (grouped[key] || 0) + (qty * multiplier);
    });

    return Object.entries(grouped).map(([key, requestedQty]) => {
        const [itemType, itemId] = key.split(':');
        const item = findItem(itemId, itemType);

        if (!item) {
            return null;
        }

        const availableQty = Number(item.remaining_stock || 0);
        const shortageQty = Number(requestedQty) - availableQty;

        if (shortageQty <= 0) {
            return null;
        }

        return {
            item,
            requestedQty: Number(requestedQty),
            availableQty,
            shortageQty,
        };
    }).filter(Boolean);
}

function refreshOutOfStockNotice() {
    const allowInput = document.getElementById('allow_out_of_stock');
    const shortages = getSaleShortages();

    const shortageMap = new Map(shortages.map((shortage) => [
        `${shortage.item.type}:${shortage.item.id}`,
        shortage,
    ]));

    document.querySelectorAll('.item-row').forEach((row) => {
        const itemId = row.querySelector('input[name$="[item_id]"]')?.value;
        const itemType = row.querySelector('input[name$="[item_type]"]')?.value;
        const shortage = shortageMap.get(`${itemType}:${itemId}`);
        const descriptionCell = row.querySelector('.item-description-cell');
        row.classList.toggle('item-row-out-of-stock', Boolean(shortage));
        descriptionCell?.querySelector('.stock-shortage-badge')?.remove();

        if (shortage && descriptionCell) {
            const badge = document.createElement('span');
            badge.className = 'stock-shortage-badge';
            badge.textContent = `Out of stock — missing ${shortage.shortageQty}`;
            descriptionCell.appendChild(badge);
        }
    });

    allowInput.value = shortages.length ? '1' : '0';
}

/* =======================================================
   INITIAL STATE: disable everything
======================================================= */
if (stockAdjustmentDraftRendered) {
    enableItemInputs();
} else {
    disableItemInputs();
}

/* =======================================================
   STEP 1: Invoice Type
======================================================= */
invoiceTypeSelect.addEventListener('change', function () {
    if (!this.value) return;
    freezeSelect(this);

    if (antoineBarcodeModeRow) {
        antoineBarcodeModeRow.hidden = this.value !== 'purchase';
    }
    if (this.value !== 'purchase' && antoineBarcodeMode) {
        antoineBarcodeMode.checked = false;
    }

    // Show/hide customer or supplier col
    document.querySelector('.customer-col').style.display = 'none';
    document.querySelector('.supplier-col').style.display = 'none';
    customerSelect.disabled = true;
    customerSelect.required = false;
    supplierSelect.disabled = true;
    supplierSelect.required = false;

    if (this.value === 'sale' || this.value === 'sale_return') {
        document.querySelector('.customer-col').style.display = 'block';
        customerSelect.disabled = false;
        customerSelect.required = true;
    }
    if (this.value === 'purchase' || this.value === 'purchase_return') {
        document.querySelector('.supplier-col').style.display = 'block';
        supplierSelect.disabled = false;
        supplierSelect.required = true;
    }

    // Apply price column locking
    applyPriceColumnMode(this.value);
    calculateTotals();
});

/* =======================================================
   STEP 2: Customer / Supplier
======================================================= */
customerSelect.addEventListener('change', function () {
    if (!this.value) return;
    freezeSelect(this);
    enableItemInputs();
    // Re-apply lock after enabling (sale context)
    applyPriceColumnMode(invoiceTypeSelect.value);
    refocusCodeInput();
});

supplierSelect.addEventListener('change', function () {
    if (!this.value) return;
    freezeSelect(this);
    enableItemInputs();
    // purchase context â€” no lock needed
    applyPriceColumnMode(invoiceTypeSelect.value);
    if (singleItemId.value && singleItemId.dataset.itemType) {
        loadPriceDifference(singleItemId.value, singleItemId.dataset.itemType);
    }
    refocusCodeInput();
});

/* =======================================================
   PRICE DIFFERENCE LOADER
======================================================= */
function loadPriceDifference(itemId, itemType = null) {
    const invoiceType = invoiceTypeSelect.value;
    const item = findItem(itemId, itemType);
    const supplierId = supplierSelect?.value || '';
    const box = document.getElementById('price-difference-box');

    if (invoiceType !== 'purchase' && invoiceType !== 'purchase_return') {
        box.innerHTML = '';
        return;
    }

    if (!item) {
        box.innerHTML = '';
        return;
    }

    fetch(`/price-comparison/history/${itemId}/${item.type}?supplier_id=${encodeURIComponent(supplierId)}`)
        .then(res => res.json())
        .then(payload => {
            if (!payload?.summary?.has_history) {
                const debug = payload?.debug || {};
                box.innerHTML = `<div class="price-alert">No previous purchase history found for this item yet.<br><small>Debug: item ${itemId} / type ${item.type} / code ${debug.product_code ?? '-'} / supplier rows ${debug.supplier_rows_count ?? 0}</small></div>`;
                return;
            }

            const summary = payload.summary || {};
            const rows = payload.suppliers || [];
            const selected = summary.selected_supplier;
            const lowest = summary.lowest;
            const highest = summary.highest;

            let html = `<div class="price-alert"><strong>Purchase comparison before save</strong><br>`;

            if (selected) {
                html += `Selected supplier <strong>${selected.supplier_name}</strong>: latest ${Number(selected.latest_price || 0).toFixed(3)} USD`;
                if (selected.last_purchased_at) {
                    html += ` / last purchased ${selected.last_purchased_at}`;
                }
                html += `<br>`;
            } else if (supplierId) {
                html += `Selected supplier has no previous purchase history for this item.<br>`;
            }

            if (lowest) {
                html += `Lowest known latest price: <strong>${lowest.supplier_name}</strong> at ${Number(lowest.latest_price || 0).toFixed(3)} USD<br>`;
            }

            if (highest) {
                html += `Highest known latest price: <strong>${highest.supplier_name}</strong> at ${Number(highest.latest_price || 0).toFixed(3)} USD<br>`;
            }

            html += `<div class="price-alert-grid">`;
            rows.forEach(row => {
                html += `<div><span>${row.supplier_name}</span><strong>${Number(row.latest_price || 0).toFixed(3)} USD</strong></div>`;
            });
            html += `</div></div>`;
            box.innerHTML = html;
        })
        .catch(() => {});
}

/* =======================================================
   FILL SINGLE ITEM FIELDS
======================================================= */
function fillSingleItemFields(item) {
    singleItemId.value   = item.id;
    singleItemId.dataset.itemType = item.type;
    singleItemDesc.value = item.desc;
    singleItemSub.value  = item.subcategory;
    singleItemEducation.value = item.type === 'book'
        ? [item.schools?.length ? `Schools: ${item.schools.join(', ')}` : '', item.grades?.length ? `Classes: ${item.grades.join(', ')}` : ''].filter(Boolean).join(' · ')
        : '';
    populateSingleItemUnits(item);

    const addedQty = Array.from(document.querySelectorAll('.item-row'))
        .filter((row) => {
            const rowItemId = row.querySelector('input[name$="[item_id]"]')?.value;
            const rowItemType = row.querySelector('input[name$="[item_type]"]')?.value;

            return rowItemId == item.id && rowItemType === item.type;
        })
        .reduce((sum, r) => sum + (parseFloat(r.querySelector('input[name$="[quantity]"]').value) || 0), 0);

    const remaining = item.remaining_stock - addedQty;
    document.getElementById('remaining-qty').textContent = remaining >= 0 ? 'Stock: ' + remaining + ' pcs' : 'Out by ' + Math.abs(remaining) + ' pcs';

    const type = invoiceTypeSelect.value;

    if (type === 'sale' || type === 'sale_return') {
        singleItemQty.removeAttribute('max');
        singleItemQty.value = 1;
        if (userRole === 'admin') singleItemQty.disabled = false;

        // Sale price: editable (if admin)
        singleItemSalePrice.value = item.sale_price;
        if (userRole === 'admin') singleItemSalePrice.disabled = false;

        // Purchase price: always locked/blocked for sale types
        singleItemPurchasePrice.value = '';
        singleItemPurchasePrice.classList.add('price-locked');
        singleItemPurchasePrice.readOnly = true;

    } else {
        // purchase / purchase_return
        singleItemQty.removeAttribute('max');
        singleItemQty.value = 1;
        if (userRole === 'admin') singleItemQty.disabled = false;

        singleItemSalePrice.value     = item.sale_price;
        singleItemPurchasePrice.value = item.purchase_price;
        // Remove lock
        singleItemPurchasePrice.classList.remove('price-locked');
        singleItemPurchasePrice.readOnly = false;
        if (userRole === 'admin') {
            singleItemSalePrice.disabled     = false;
            singleItemPurchasePrice.disabled = false;
        }
    }

    applySelectedSingleUnitPrices(item);

    if (userRole === 'admin') {
        addItemBtn.disabled = false;
    } else {
        addItemBtn.disabled = false;
    }

    loadPriceDifference(item.id, item.type);
}

singleItemUnit.addEventListener('change', function () {
    const item = findItem(singleItemId.value, singleItemId.dataset.itemType || null);
    if (item) {
        applySelectedSingleUnitPrices(item);
    }
});

/* =======================================================
   SEARCH / PRODUCT SELECTION
======================================================= */
function isAntoineBarcodeLookupEnabled() {
    return Boolean(antoineBarcodeMode?.checked && invoiceTypeSelect.value === 'purchase');
}

function isBarcodeQuery(value) {
    return /^\d{8,14}$/.test(String(value || '').trim());
}

function renderAntoineInvoiceResults(results) {
    if (!antoineInvoiceResults) return;

    if (!results.length) {
        antoineInvoiceResults.innerHTML = '<div class="alert alert-warning mb-0">No Antoine book matched this barcode. <button type="button" class="btn btn-sm btn-warning ms-2" id="antoineCreateManual">Create it manually</button></div>';
        document.getElementById('antoineCreateManual')?.addEventListener('click', () => createBookFromAntoine({ barcode: pendingMissingBarcode }));
        return;
    }

    antoineInvoiceResults.innerHTML = `<table class="inv-table">
        <thead><tr><th>Cover</th><th>Book</th><th>ISBN / Barcode</th><th>Antoine Price</th><th></th></tr></thead>
        <tbody>${results.map((item, resultIndex) => `<tr>
            <td>${item.image ? `<img src="${escapeHtml(item.image)}" alt="" style="width:52px;height:72px;object-fit:cover;border-radius:6px;">` : '-'}</td>
            <td><strong>${escapeHtml(item.title || 'Untitled')}</strong></td>
            <td>${escapeHtml(item.barcode || pendingMissingBarcode || '-')}</td>
            <td>${typeof item.price === 'number' ? Number(item.price).toFixed(3) : '-'}</td>
            <td><button type="button" class="add-btn antoine-invoice-use" data-index="${resultIndex}">Use This Book</button></td>
        </tr>`).join('')}</tbody>
    </table>`;

    antoineInvoiceResults.querySelectorAll('.antoine-invoice-use').forEach((button) => {
        button.addEventListener('click', () => createBookFromAntoine(results[Number(button.dataset.index)]));
    });
}

async function searchMissingBarcodeOnAntoine(barcode) {
    if (!antoineInvoiceModal) return;

    pendingMissingBarcode = String(barcode || '').trim();
    antoineInvoiceStatus.textContent = `Barcode ${pendingMissingBarcode} is not in your catalog. Searching Antoine...`;
    antoineInvoiceResults.innerHTML = '';
    antoineInvoiceModal.show();

    try {
        const response = await fetch(`${antoineSearchUrl}?scope=search&limit=20&q=${encodeURIComponent(pendingMissingBarcode)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.message || 'Antoine lookup failed.');

        const results = Array.isArray(payload.results) ? payload.results : [];
        antoineInvoiceStatus.textContent = results.length === 1
            ? 'One match found. Select it to create the book and add it to this invoice.'
            : results.length > 1
                ? `${results.length} choices found. Select your book to create it and add it to this invoice.`
                : 'No Antoine match was found. You can create this book manually.';
        renderAntoineInvoiceResults(results);
    } catch (error) {
        antoineInvoiceStatus.textContent = error.message || 'Antoine lookup is unavailable right now.';
        renderAntoineInvoiceResults([]);
    }
}

function createBookFromAntoine(result) {
    const parsedPrice = Number(result.price);
    pendingAntoineBook = {
        ...result,
        price: Number.isFinite(parsedPrice) && parsedPrice >= 0 && parsedPrice <= 9999999.999
            ? parsedPrice
            : null,
    };

    resetCreateItemError();
    createItemType.value = 'book';
    createItemType.disabled = true;
    createItemCode.value = result.barcode || pendingMissingBarcode;
    if (createItemImage) createItemImage.value = '';
    createItemName.value = result.title || '';
    createItemNameLabel.textContent = 'Book Title';
    createItemName.placeholder = 'Enter the new book title';
    fillCreateSubcategoryOptions('book');
    createItemSubcategoryLabel.textContent = 'Choose Book Subcategory';
    createItemSubmit.textContent = 'Create Book And Add To Invoice';

    antoineInvoiceModal.hide();
    window.setTimeout(() => {
        createItemModal.show();
        createItemSubcategory?.focus();
    }, 180);
}

async function performProductSearch() {
    if (handleCreateItemShortcut()) {
        return;
    }

    const query = singleItemCode.value.trim();
    if (!query) { resetSingleItemFields(); return; }

    if (productSearchTimer) {
        clearTimeout(productSearchTimer);
        productSearchTimer = null;
    }

    let matches = [];

    try {
        matches = await fetchProductMatches(query);
    } catch (error) {
        setInvoiceStatus('Product search failed. Please try again.', 'default', { autoHide: true, duration: 2600 });
        return;
    }

    const exactBarcodeMatches = matches.filter((item) => item.is_exact_barcode_match === true
        || String(item.code || '').trim().toLowerCase() === query.toLowerCase());

    if (isAntoineBarcodeLookupEnabled() && isBarcodeQuery(query) && exactBarcodeMatches.length === 0) {
        resetSingleItemFields();
        await searchMissingBarcodeOnAntoine(query);
        return;
    }

    if (matches.length === 0) {
        resetSingleItemFields();
        setInvoiceStatus('No products found for that search.', 'default', { autoHide: true, duration: 2200 });
        return;
    }

    if (isAutoAddBarcodeEnabled() && exactBarcodeMatches.length === 1) {
        if (!wasRecentlyAutoAddedQuery(query)) {
            autoAddItem(exactBarcodeMatches[0], { matchedQuery: query });
        }
        resetSingleItemFields();
        refocusCodeInput({ preserveViewport: true });
        return;
    }

    if (userRole !== 'admin' && isAutoAddBarcodeEnabled()) {
        if (matches.length === 1) {
            if (!wasRecentlyAutoAddedQuery(query)) {
                autoAddItem(matches[0], { matchedQuery: query });
            }
        } else {
            showProductSelection(matches, true);
        }
        singleItemCode.value = '';
        return;
    }

    if (matches.length === 1) {
        fillSingleItemFields(matches[0]);
        return;
    }

    showProductSelection(matches);
}

searchItemBtn.addEventListener('click', performProductSearch);
singleItemCode.addEventListener('keydown', function (e) {
    if (e.key === '.') {
        window.setTimeout(handleCreateItemShortcut, 0);
    }

    if (e.key === 'Enter') { e.preventDefault(); performProductSearch(); }
});
// Cashier shortcut: pressing the backtick key (beside 1) prepares the barcode field for the next scan.
document.addEventListener('keydown', function (event) {
    if (event.code !== 'Backquote' || event.ctrlKey || event.altKey || event.shiftKey || event.metaKey || document.querySelector('.modal.show')) {
        return;
    }

    event.preventDefault();
    singleItemCode.focus({ preventScroll: true });
    singleItemCode.select();
});
singleItemCode.addEventListener('change', function () {
    if (handleCreateItemShortcut()) {
        return;
    }

    if (!isAutoAddBarcodeEnabled() && userRole === 'admin' && this.value.trim() && !singleItemId.value) {
        performProductSearch();
    }
});
singleItemCode.addEventListener('blur', function () {
    if (handleCreateItemShortcut()) {
        return;
    }

    if (!isAutoAddBarcodeEnabled() && userRole === 'admin' && this.value.trim() && !singleItemId.value) {
        performProductSearch();
    }
});
singleItemCode.addEventListener('input', function () {
    if (handleCreateItemShortcut()) {
        return;
    }

    if (!isAutoAddBarcodeEnabled()) return;

    if (productSearchTimer) {
        clearTimeout(productSearchTimer);
        productSearchTimer = null;
    }

    const code = this.value.trim();
    if (!code) return;

    productSearchTimer = window.setTimeout(async () => {
        try {
            const matches = await fetchProductMatches(code);
            const exactMatches = matches.filter((item) => item.is_exact_barcode_match === true
                || String(item.code || '').trim().toLowerCase() === code.toLowerCase());

            if (exactMatches.length === 1) {
                if (!wasRecentlyAutoAddedQuery(code)) {
                    autoAddItem(exactMatches[0], { matchedQuery: code });
                }
                singleItemCode.value = '';
                refocusCodeInput({ preserveViewport: true });
            }
        } catch (error) {
            // Ignore transient exact-match lookup failures while typing.
        } finally {
            productSearchTimer = null;
        }
    }, 180);
});

autoAddBarcode?.addEventListener('change', applyAutoAddBarcodeMode);

if (createItemType) {
    createItemType.addEventListener('change', function () {
        const itemType = this.value;
        createItemNameLabel.textContent = itemType === 'book' ? 'Book Title' : 'Item Name';
        createItemName.placeholder = itemType === 'book' ? 'Enter the new book title' : 'Enter the new item name';
        fillCreateSubcategoryOptions(itemType);
    });
}

if (createItemSubmit) {
    createItemSubmit.addEventListener('click', function (event) {
        event.preventDefault();
        submitCreateItem();
    });
}

if (createItemModalElement) {
    createItemModalElement.addEventListener('shown.bs.modal', function () {
        singleItemCode.removeAttribute('data-barcode-scan-target');
        createItemCode.setAttribute('data-barcode-scan-target', '');
        setTimeout(() => createItemCode?.focus({ preventScroll: true }), 120);
    });

    createItemModalElement.addEventListener('hidden.bs.modal', function () {
        createItemCode.removeAttribute('data-barcode-scan-target');
        singleItemCode.setAttribute('data-barcode-scan-target', '');
        resetCreateItemError();
        createItemType.disabled = false;
        createItemSubmit.textContent = 'Create Item And Add To Invoice';
        if (!isSubmittingCreateItem) {
            pendingAntoineBook = null;
        }
        if (singleItemCode.value === '.') {
            singleItemCode.value = '';
        }
    });
}

createItemCode?.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter') {
        return;
    }

    event.preventDefault();
    createItemName?.focus();
});

createItemName?.addEventListener('keydown', function (event) {
    if (event.key === 'Enter') {
        event.preventDefault();
        submitCreateItem();
    }
});

function showProductSelection(matches, autoAdd = false) {
    productSelectTableBody.innerHTML = '';
    matches.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="product-select-description">
                <div class="product-select-info">
                    <div class="product-select-title">${item.image_url ? `<img src="${escapeHtml(item.image_url)}" alt="" style="width:34px;height:44px;object-fit:contain;float:left;margin:0 8px 4px 0;border-radius:4px">` : ''}${escapeHtml(item.desc || 'Unknown Item')}</div>
                    <div class="product-select-meta">Subcategory: ${escapeHtml(item.subcategory || '-')}${item.type === 'book' && (item.schools?.length || item.grades?.length) ? ` | ${escapeHtml([item.schools?.length ? `Schools: ${item.schools.join(', ')}` : '', item.grades?.length ? `Classes: ${item.grades.join(', ')}` : ''].filter(Boolean).join(' · '))}` : ''}</div>
                </div>
            </td>
            <td>${escapeHtml(item.code || '-')}</td>
            <td>${Number(item.remaining_stock || 0)}</td>
            <td>
                <div class="product-select-prices">
                    <div class="product-select-price-line"><span class="product-select-price-label">Sale:</span>${Number(item.sale_price || 0).toFixed(3)}</div>
                    <div class="product-select-price-line"><span class="product-select-price-label">Purchase:</span>${Number(item.purchase_price || 0).toFixed(3)}</div>
                </div>
            </td>
            <td>
                <button type="button" class="add-btn product-select-action" aria-label="Add product">+</button>
            </td>`;
        tr.querySelector('button').addEventListener('click', () => {
            autoAdd && isAutoAddBarcodeEnabled() ? autoAddItem(item) : fillSingleItemFields(item);
            productSelectModal?.hide();
            if (autoAdd && isAutoAddBarcodeEnabled()) refocusCodeInput({ preserveViewport: true });
        });
        productSelectTableBody.appendChild(tr);
    });
    productSelectModal?.show();
}

function renderRowDiscountInput(rowIndex, discount = 0) {
    return `<input type="number" step="0.01" min="0" max="100" name="items[${rowIndex}][discount]" value="${Number(discount || 0).toFixed(2)}" class="inv-input item-discount text-end">`;
}

function calculateRowNetTotal(row, invoiceType) {
    const qty = parseFloat(row.querySelector('input[name$="[quantity]"]')?.value) || 0;
    const salePrice = parseFloat(row.querySelector('input[name$="[sale_price]"]')?.value) || 0;
    const purchasePrice = parseFloat(row.querySelector('input[name$="[purchase_price]"]')?.value) || 0;
    const discount = Math.min(Math.max(parseFloat(row.querySelector('input[name$="[discount]"]')?.value) || 0, 0), 100);
    const price = invoiceType.includes('sale') ? salePrice : purchasePrice;
    return InvoiceAcceptedTotal.lineTotal(qty, price, discount);
}

/* =======================================================
   AUTO ADD ITEM (USER ROLE / BARCODE SCAN)
======================================================= */
function autoAddItem(item, options = {}) {
    cacheItem(item);
    loadPriceDifference(item.id, item.type);
    markRecentlyAutoAddedQuery(options.matchedQuery ?? item.code ?? '');
    const unit = getDefaultUnitForItem(item);
    const requestedQty = Math.max(Number(options.quantity ?? 1), 1);

    const type = invoiceTypeSelect.value;
    const salePriceValue = Number(unit.sale_price ?? item.sale_price ?? 0);
    const purchasePriceValue = type === 'purchase' && item.type === 'book'
        ? salePriceValue
        : Number(unit.purchase_price ?? item.purchase_price ?? 0);

    const tr = document.createElement('tr');
    tr.classList.add('item-row');

    // Always render BOTH price cells; purchase cell is empty/blocked for sale types
    let purchaseCellContent = '';
    let saleCellContent     = '';

    if (type.includes('sale')) {
        purchaseCellContent = `<span style="color:var(--locked-text);">-</span>`;
        saleCellContent     = `<input type="number" step="0.0001" name="items[${index}][sale_price]" value="${salePriceValue.toFixed(3)}" class="inv-input item-price text-end">`;
    } else {
        purchaseCellContent = userRole === 'admin'
            ? `<input type="number" step="0.0001" name="items[${index}][purchase_price]" value="${purchasePriceValue.toFixed(3)}" class="inv-input item-price text-end">`
            : `${purchasePriceValue.toFixed(3)}<input type="hidden" name="items[${index}][purchase_price]" value="${purchasePriceValue}">`;
        saleCellContent     = `<input type="number" step="0.0001" name="items[${index}][sale_price]" value="${salePriceValue.toFixed(3)}" class="inv-input item-price text-end">`;
    }

    const rowTotal = requestedQty * (type.includes('sale') ? salePriceValue : purchasePriceValue);

    tr.innerHTML = `
        <td>${renderItemDescriptionCell(item.desc, item.code, index, item.id, item.type, item.subcategory, item.remaining_stock, unit.name, unit.multiplier)}</td>
        <td>${item.subcategory}</td>
        <td>
            <input type="number" name="items[${index}][quantity]" value="${requestedQty}"
                class="item-qty">
        </td>
        <td>${renderRowUnitControl(item, unit.name)}</td>
        <td>${purchaseCellContent}</td>
        <td>${saleCellContent}</td>
        <td>${renderRowDiscountInput(index, item.discount ?? 0)}</td>
        <td class="row-total">${parseFloat(rowTotal).toFixed(3)}</td>
        <td>
            <button type="button" class="del-btn" onclick="removeItem(this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </td>`;

    document.getElementById('items-container').appendChild(tr);
    index++;
    calculateTotals();
    refreshOutOfStockNotice();
    applyZebraColors();
    resetSingleItemFields();

    const focusField = options.focusField || '';
    if (focusField === 'purchase_price') {
        const purchaseInput = tr.querySelector('input[name$="[purchase_price]"]');
        if (purchaseInput) {
            setTimeout(() => {
                purchaseInput.focus();
                purchaseInput.select?.();
            }, 0);
            return;
        }
    }

    if (focusField === 'quantity') {
        const qtyInput = tr.querySelector('input[name$="[quantity]"]');
        if (qtyInput) {
            setTimeout(() => {
                qtyInput.focus();
                qtyInput.select?.();
            }, 0);
            return;
        }
    }

    revealInvoiceRow(tr);
    refocusCodeInput({ preserveViewport: true });
}

function mergeBookListEducation(item) {
    const existing = findItem(item.id, item.type);
    if (!existing) return;

    cacheItem({
        ...existing,
        schools: Array.from(new Set([...(existing.schools || []), ...(item.schools || [])])),
        grades: Array.from(new Set([...(existing.grades || []), ...(item.grades || [])])),
    });
}

function adjustExistingBookListItem(item) {
    const row = Array.from(document.querySelectorAll('.item-row')).find((candidate) => {
        const itemId = candidate.querySelector('input[name$="[item_id]"]')?.value;
        const itemType = candidate.querySelector('input[name$="[item_type]"]')?.value;
        const multiplier = Number(candidate.querySelector('input[name$="[unit_multiplier]"]')?.value || 1);

        return itemId == item.id && itemType === item.type && multiplier === 1;
    });

    if (!row) return false;

    const quantityInput = row.querySelector('input[name$="[quantity]"]');
    if (!quantityInput) return false;

    const currentQuantity = Number(quantityInput.value || 0);
    const addedQuantity = Math.max(Number(item.quantity || 1), 1);
    quantityInput.value = String(currentQuantity + addedQuantity);
    quantityInput.dispatchEvent(new Event('input', { bubbles: true }));
    mergeBookListEducation(item);

    return true;
}

async function addSelectedBookList() {
    const listId = bookListSelect?.value;
    if (!listId) {
        if (bookListStatus) bookListStatus.textContent = 'Select a school / class list first.';
        return;
    }

    const type = invoiceTypeSelect?.value || '';
    if (!type) {
        alert('Select an invoice type first.');
        return;
    }
    if (type.includes('sale') && !customerSelect?.value) {
        alert('Select a customer before adding a school book list.');
        customerSelect?.focus();
        return;
    }
    if (type.includes('purchase') && !supplierSelect?.value) {
        alert('Select a supplier before adding a school book list.');
        supplierSelect?.focus();
        return;
    }

    const originalLabel = loadBookListBtn?.textContent;
    if (loadBookListBtn) {
        loadBookListBtn.disabled = true;
        loadBookListBtn.textContent = 'Loading...';
    }
    if (bookListStatus) bookListStatus.textContent = 'Loading books...';

    try {
        const url = bookListItemsUrlTemplate.replace('BOOK_LIST_ID', encodeURIComponent(listId));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.message || 'Could not load this book list.');

        let added = 0;
        let adjusted = 0;
        (payload.items || []).forEach((item) => {
            if (adjustExistingBookListItem(item)) {
                adjusted++;
                return;
            }
            autoAddItem(item, { quantity: item.quantity || 1 });
            added++;
        });
        calculateTotals();
        refreshOutOfStockNotice();
        applyZebraColors();

        const listName = payload.name || 'book list';
        if (bookListStatus) {
            bookListStatus.textContent = `${listName}: ${added} new book${added === 1 ? '' : 's'} added${adjusted ? `, ${adjusted} shared book${adjusted === 1 ? '' : 's'} quantity adjusted` : ''}. Edit quantities or remove rows as needed.`;
        }
        bookListSelect.value = '';
    } catch (error) {
        if (bookListStatus) bookListStatus.textContent = error.message || 'Could not load this book list.';
        alert(error.message || 'Could not load this book list.');
    } finally {
        if (loadBookListBtn) {
            loadBookListBtn.disabled = false;
            loadBookListBtn.textContent = originalLabel || 'Add list to invoice';
        }
    }
}

loadBookListBtn?.addEventListener('click', addSelectedBookList);

/* =======================================================
   ADD ITEM BUTTON (ADMIN)
======================================================= */
addItemBtn.addEventListener('click', function () {
    const id  = singleItemId.value;
    const qty = parseFloat(singleItemQty.value) || 1;
    if (!id) { alert('Enter valid product'); return; }

    const type = invoiceTypeSelect.value;
    const selectedItemType = singleItemId.dataset.itemType;
    const itemData = findItem(id, selectedItemType);

    if (!itemData) { alert('Selected product could not be resolved. Please scan or search again.'); return; }

    const selectedUnit = getSelectedSingleUnit();
    const salePrice     = parseFloat(singleItemSalePrice.value) || 0;
    const purchasePrice = parseFloat(singleItemPurchasePrice.value) || 0;
    const rowTotal      = type.includes('sale') ? qty * salePrice : qty * purchasePrice;

    const tr = document.createElement('tr');
    tr.classList.add('item-row');

    // Always render BOTH price cells; purchase blocked for sale types
    let purchaseCellContent = '';
    let saleCellContent     = '';

    if (type.includes('sale')) {
        purchaseCellContent = `<span style="color:var(--locked-text);">-</span>`;
        saleCellContent     = `<input type="number" step="0.0001" name="items[${index}][sale_price]" value="${salePrice.toFixed(3)}" class="inv-input item-price text-end">`;
    } else {
        purchaseCellContent = userRole === 'admin'
            ? `<input type="number" step="0.0001" name="items[${index}][purchase_price]" value="${purchasePrice.toFixed(3)}" class="inv-input item-price text-end">`
            : `${purchasePrice.toFixed(3)}<input type="hidden" name="items[${index}][purchase_price]" value="${purchasePrice}">`;
        saleCellContent     = `<input type="number" step="0.0001" name="items[${index}][sale_price]" value="${salePrice.toFixed(3)}" class="inv-input item-price text-end">`;
    }

    tr.innerHTML = `
        <td>${renderItemDescriptionCell(singleItemDesc.value, itemData?.code || singleItemCode.value, index, id, itemData.type, singleItemSub.value, itemData.remaining_stock, selectedUnit.name, selectedUnit.multiplier)}</td>
        <td>${singleItemSub.value}</td>
        <td>
            <input type="number" name="items[${index}][quantity]" value="${qty}"
                class="item-qty">
        </td>
        <td>${renderRowUnitControl(itemData, selectedUnit.name)}</td>
        <td>${purchaseCellContent}</td>
        <td>${saleCellContent}</td>
        <td>${renderRowDiscountInput(index, 0)}</td>
        <td class="row-total">${rowTotal.toFixed(3)}</td>
        <td>
            <button type="button" class="del-btn" onclick="removeItem(this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </td>`;

    document.getElementById('items-container').appendChild(tr);
    index++;
    resetSingleItemFields();
    // Re-apply lock state after reset
    applyPriceColumnMode(invoiceTypeSelect.value);
    calculateTotals();
    refreshOutOfStockNotice();
    applyZebraColors();
    revealInvoiceRow(tr);
    refocusCodeInput({ preserveViewport: true });
});

function appendImportedDraftRow(item) {
    const qty = parseFloat(item.quantity) || 0;
    if (!qty) return;

    cacheItem(item);

    const tr = document.createElement('tr');
    tr.classList.add('item-row');

    const unit = getDefaultUnitForItem(item);
    const purchasePrice = Number(unit.purchase_price || item.purchase_price || 0);
    const salePrice = Number(unit.sale_price || item.sale_price || 0);
    const isSaleRow = invoiceTypeSelect.value === 'sale' || invoiceTypeSelect.value === 'sale_return';
    const purchaseCellContent = isSaleRow
        ? `<span style="color:var(--locked-text);">-</span>`
        : userRole === 'admin'
            ? `<input type="number" step="0.0001" name="items[${index}][purchase_price]" value="${purchasePrice.toFixed(3)}" class="inv-input item-price text-end">`
            : `${purchasePrice.toFixed(3)}<input type="hidden" name="items[${index}][purchase_price]" value="${purchasePrice}">`;
    const saleCellContent = `<input type="number" step="0.0001" name="items[${index}][sale_price]" value="${salePrice.toFixed(3)}" class="inv-input item-price text-end">`;

    tr.innerHTML = `
        <td>${renderItemDescriptionCell(item.desc, item.code, index, item.id, item.type, item.subcategory, item.remaining_stock, unit.name, unit.multiplier)}</td>
        <td>${item.subcategory}</td>
        <td>
            <input type="number" name="items[${index}][quantity]" value="${qty}"
                class="item-qty">
        </td>
        <td>${escapeHtml(unit.name)}</td>
        <td>${purchaseCellContent}</td>
        <td>${saleCellContent}</td>
        <td>${renderRowDiscountInput(index, item.discount ?? 0)}</td>
        <td class="row-total">${(qty * (isSaleRow ? salePrice : purchasePrice)).toFixed(3)}</td>
        <td>
            <button type="button" class="del-btn" onclick="removeItem(this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </td>`;

    document.getElementById('items-container').appendChild(tr);
    index++;
}

function appendRestoredDraftRow(item) {
    if (!isUsableInvoiceLine(item.id, item.type, item.quantity)) {
        return;
    }

    const rowIndex = Number(item.row_index ?? index);
    index = Math.max(index, rowIndex + 1);
    const product = findItem(item.id, item.type);
    const restoredItem = product ? { ...item, ...product } : item;
    cacheItem(restoredItem);

    const invoiceType = invoiceTypeSelect.value || '';
    const isSaleRow = invoiceType === 'sale' || invoiceType === 'sale_return';
    const qty = Number(item.quantity || 1);
    const discount = Number(item.discount || 0);
    const salePrice = Number(item.sale_price || 0);
    const purchasePrice = Number(item.purchase_price || 0);
    const rowTotal = qty * (isSaleRow ? salePrice : purchasePrice);
    const purchaseCellContent = isSaleRow
        ? `<span style="color:var(--locked-text);">-</span>`
        : userRole === 'admin'
            ? `<input type="number" step="0.0001" name="items[${rowIndex}][purchase_price]" value="${purchasePrice.toFixed(3)}" class="inv-input item-price text-end">`
            : `${purchasePrice.toFixed(3)}<input type="hidden" name="items[${rowIndex}][purchase_price]" value="${purchasePrice}">`;
    const saleCellContent = `<input type="number" step="0.0001" name="items[${rowIndex}][sale_price]" value="${salePrice.toFixed(3)}" class="inv-input item-price text-end">`;
    const conflictClass = getLineConflict(rowIndex) ? ' conflict-row' : '';

    const tr = document.createElement('tr');
    tr.className = `item-row${conflictClass}`;
    tr.innerHTML = `
        <td class="item-description-cell">${renderItemDescriptionCell(restoredItem.desc, restoredItem.code, rowIndex, restoredItem.id, restoredItem.type, restoredItem.subcategory, restoredItem.remaining_stock, item.unit_name || 'Piece', item.unit_multiplier || 1)}</td>
        <td>${restoredItem.subcategory ?? '-'}</td>
        <td>
            <input type="number" name="items[${rowIndex}][quantity]" value="${qty}" class="item-qty ${getLineConflict(rowIndex) ? 'row-input-conflict' : ''}">
            ${getRowConflictMarkup(rowIndex)}
        </td>
        <td>${renderRowUnitControl(restoredItem, item.unit_name || 'Piece')}</td>
        <td>${purchaseCellContent}</td>
        <td>${saleCellContent}</td>
        <td>${renderRowDiscountInput(rowIndex, discount)}</td>
        <td class="row-total">${rowTotal.toFixed(3)}</td>
        <td>
            <button type="button" class="del-btn" onclick="removeItem(this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </td>`;

    document.getElementById('items-container').appendChild(tr);
}

function appendLocalDraftRow(item) {
    if (!isUsableInvoiceLine(item.item_id, item.item_type, item.quantity)) {
        return;
    }

    const rowIndex = index++;
    cacheItem(item);
    const product = findItem(item.item_id, item.item_type);
    const invoiceType = invoiceTypeSelect.value || '';
    const isSaleRow = invoiceType === 'sale' || invoiceType === 'sale_return';
    const qty = Number(item.quantity || 1);
    const discount = Number(item.discount || 0);
    const salePrice = Number(item.sale_price || 0);
    const purchasePrice = Number(item.purchase_price || 0);
    const description = product?.desc ?? item.description ?? 'Unknown Item';
    const subcategory = product?.subcategory ?? item.subcategory ?? '-';
    const code = product?.code ?? item.code ?? '';
    const purchaseCellContent = isSaleRow
        ? `<span style="color:var(--locked-text);">-</span>`
        : userRole === 'admin'
            ? `<input type="number" step="0.0001" name="items[${rowIndex}][purchase_price]" value="${purchasePrice.toFixed(3)}" class="inv-input item-price text-end">`
            : `${purchasePrice.toFixed(3)}<input type="hidden" name="items[${rowIndex}][purchase_price]" value="${purchasePrice}">`;
    const saleCellContent = `<input type="number" step="0.0001" name="items[${rowIndex}][sale_price]" value="${salePrice.toFixed(3)}" class="inv-input item-price text-end">`;
    const rowTotal = qty * (isSaleRow ? salePrice : purchasePrice);
    const tr = document.createElement('tr');

    tr.className = 'item-row';
    tr.innerHTML = `
        <td class="item-description-cell">${renderItemDescriptionCell(description, code, rowIndex, item.item_id, item.item_type, subcategory, item.remaining_stock ?? product?.remaining_stock ?? 0, item.unit_name || 'Piece', item.unit_multiplier || 1)}</td>
        <td>${subcategory}</td>
        <td>
            <input type="number" name="items[${rowIndex}][quantity]" value="${qty}" class="item-qty">
        </td>
        <td>${renderRowUnitControl(product || item, item.unit_name || 'Piece')}</td>
        <td>${purchaseCellContent}</td>
        <td>${saleCellContent}</td>
        <td>${renderRowDiscountInput(rowIndex, discount)}</td>
        <td class="row-total">${rowTotal.toFixed(3)}</td>
        <td>
            <button type="button" class="del-btn" onclick="removeItem(this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </td>`;

    document.getElementById('items-container').appendChild(tr);
}

function applyLocalInvoiceDraft(draft) {
    if (!draft) {
        return;
    }

    if (draft.invoice_type) {
        invoiceTypeSelect.value = draft.invoice_type;
        invoiceTypeSelect.dispatchEvent(new Event('change'));
    }

    if (draft.customer_id) {
        customerSelect.value = draft.customer_id;
        customerSelect.dispatchEvent(new Event('change'));
    }

    if (draft.supplier_id) {
        supplierSelect.value = draft.supplier_id;
        supplierSelect.dispatchEvent(new Event('change'));
    }

    document.getElementById('accepted_total').value = draft.accepted_total ?? ''; discountInput.value = draft.discount ?? '';
    paidInput.value = draft.paid ?? '';
    receivedUsdInput.value = draft.received_usd ?? '';
    receivedLbpInput.value = draft.received_lbp ?? '';
    document.getElementById('items-container').innerHTML = '';
    index = 0;
    (draft.items ?? []).forEach(appendLocalDraftRow);
    restoreSingleItemDraft(draft.single_item);
    calculateTotals();
    refreshOutOfStockNotice();
    applyZebraColors();
    refocusCodeInput();
}

function removeItem(btn) {
    btn.closest('tr').remove();
    calculateTotals();
    refreshOutOfStockNotice();
    applyZebraColors();
}

/* =======================================================
   TOTALS
======================================================= */
function calculateTotals() {
    let totalUSD = 0;
    let totalQuantity = 0;
    const type = invoiceTypeSelect.value;

    document.querySelectorAll('.item-row').forEach(row => {
        totalQuantity += parseFloat(row.querySelector('.item-qty')?.value) || 0;
        const rowTotal = calculateRowNetTotal(row, type);
        totalUSD += rowTotal;

        const cell = row.querySelector('.row-total');
        if (cell) cell.textContent = rowTotal.toFixed(3);
    });

    document.getElementById('total-item-quantity').textContent = Number.isInteger(totalQuantity)
        ? totalQuantity.toString()
        : totalQuantity.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');

    InvoiceAcceptedTotal.update(totalUSD, type);
    const discount = parseFloat(discountInput.value) || 0;
    if (discount > 0) totalUSD -= totalUSD * discount / 100;

    document.getElementById('total').value    = totalUSD.toFixed(3);
    document.getElementById('totalLBP').value = formatLbpDisplay(totalUSD * exchangeRate);

    const receivedUsd = parseFloat(receivedUsdInput.value) || 0;
    const receivedLbp = parseFloat(receivedLbpInput.value) || 0;
    const receivedTotalUsd = receivedUsd + (receivedLbp / exchangeRate);
    const appliedPaidUsd = type === 'sale'
        ? Math.min(receivedTotalUsd, totalUSD)
        : receivedTotalUsd;
    const remainingUSD = totalUSD - appliedPaidUsd;
    const changeUSD = type === 'sale'
        ? Math.max(receivedTotalUsd - totalUSD, 0)
        : 0;

    paidInput.value = appliedPaidUsd.toFixed(3);
    paidAppliedInput.value = appliedPaidUsd.toFixed(3);
    document.getElementById('remaining').value    = remainingUSD.toFixed(3);
    document.getElementById('remainingLBP').value = formatLbpDisplay(remainingUSD * exchangeRate);
    changeUsdInput.value = changeUSD.toFixed(3);
    changeLbpInput.value = formatLbpDisplay(changeUSD * exchangeRate);
    refreshOutOfStockNotice();
}

document.addEventListener('input', function (e) {
    if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price') || e.target.classList.contains('item-discount')) calculateTotals();
});
document.addEventListener('change', function (e) {
    if (!e.target.classList.contains('row-unit-select')) return;

    const row = e.target.closest('.item-row');
    const selected = e.target.options[e.target.selectedIndex];
    const unitNameInput = row?.querySelector('input[name$="[unit_name]"]');
    const unitMultiplierInput = row?.querySelector('input[name$="[unit_multiplier]"]');
    const salePriceInput = row?.querySelector('input[name$="[sale_price]"]');

    if (unitNameInput) unitNameInput.value = selected?.value || 'Piece';
    if (unitMultiplierInput) unitMultiplierInput.value = Math.max(Number(selected?.dataset.multiplier || 1), 1);
    if (salePriceInput && selected?.dataset.salePrice !== undefined && selected.dataset.salePrice !== '') {
        salePriceInput.value = Number(selected.dataset.salePrice || 0).toFixed(3);
    }

    calculateTotals();
    refreshOutOfStockNotice();
});
discountInput.addEventListener('input', calculateTotals);
receivedUsdInput.addEventListener('input', calculateTotals);
receivedLbpInput.addEventListener('input', calculateTotals);

document.getElementById('invoiceForm').addEventListener('submit', function () {
    removeInvalidInvoiceRows();
    const allowInput = document.getElementById('allow_out_of_stock');
    const shortages = getSaleShortages();
    allowInput.value = shortages.length ? '1' : '0';

    // Keep the current lines available if server-side validation sends the
    // user back to this form. This must happen before cancelling the debounce.
    saveInvoiceDraft(collectInvoiceDraft());

    // PHP's max_input_vars limit can otherwise truncate a long invoice midway
    // through a row. Submit all line values as one payload instead.
    const itemPayload = Array.from(document.querySelectorAll('.item-row')).map((row) => {
        const valueFor = (field, fallback = '') => row.querySelector(`input[name$="[${field}]"]`)?.value ?? fallback;

        return {
            item_id: valueFor('item_id'),
            item_type: valueFor('item_type'),
            unit_name: valueFor('unit_name', 'Piece'),
            unit_multiplier: valueFor('unit_multiplier', '1'),
            quantity: valueFor('quantity'),
            sale_price: valueFor('sale_price', '0'),
            purchase_price: valueFor('purchase_price', '0'),
            discount: valueFor('discount', '0'),
        };
    });
    let payloadInput = document.getElementById('invoice_items_payload');
    if (!payloadInput) {
        payloadInput = document.createElement('input');
        payloadInput.type = 'hidden';
        payloadInput.name = 'invoice_items_payload';
        payloadInput.id = 'invoice_items_payload';
        this.appendChild(payloadInput);
    }
    payloadInput.value = JSON.stringify(itemPayload);
    this.querySelectorAll('[name^="items["]').forEach((input) => {
        input.disabled = true;
    });

    isInvoiceSubmitting = true;
    if (invoiceDraftSaveTimer) {
        clearTimeout(invoiceDraftSaveTimer);
        invoiceDraftSaveTimer = null;
    }
});

function initializeInvoiceCreateForm() {
    if (Array.isArray(restoredItems) && restoredItems.length > 0) {
        if (invoiceTypeSelect.value) {
            invoiceTypeSelect.dispatchEvent(new Event('change'));
        }

        if (customerSelect.value) {
            customerSelect.dispatchEvent(new Event('change'));
        }

        if (supplierSelect.value) {
            supplierSelect.dispatchEvent(new Event('change'));
        }

        restoredItems.forEach(appendRestoredDraftRow);
        calculateTotals();
        refreshOutOfStockNotice();
        applyZebraColors();
        // Replace any older browser draft with the cleaned server-restored rows
        // so an incomplete line cannot reappear on the next refresh.
        saveInvoiceDraft(collectInvoiceDraft());
        setInvoiceStatus('Your previous invoice entries were restored after the form error.', 'success', { autoHide: true, duration: 3600 });
        refocusCodeInput();
        return;
    }

    initializeDefaultSaleFlow();

    const localDraft = loadInvoiceDraft();
    if (isDefaultQuickSaleDraft(localDraft)) {
        clearInvoiceDraft();
    }

    if (hasInvoiceDraftContent(localDraft)) {
        invoiceDraftPrompt.classList.remove('is-dismissed', 'is-success');
        if (invoiceDraftCopy) {
            invoiceDraftCopy.textContent = 'Unsaved invoice data was found on this device. Restore your last saved draft?';
        }
        if (invoiceDraftActions) {
            invoiceDraftActions.hidden = false;
        }
        invoiceDraftPrompt.hidden = false;

        restoreInvoiceDraftBtn?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            applyLocalInvoiceDraft(localDraft);
            showInvoiceDraftPromptMessage('Invoice draft restored successfully.', 'success', { autoHide: true, duration: 2200 });
        }, { once: true });

        discardInvoiceDraftBtn?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            clearInvoiceDraft();
            showInvoiceDraftPromptMessage('Saved invoice draft was discarded.', 'default', { autoHide: true, duration: 2200 });
            refocusCodeInput();
        }, { once: true });
        return;
    }

    if (!Array.isArray(inventoryDraft) || inventoryDraft.length === 0) {
        refocusCodeInput();
        return;
    }

    invoiceTypeSelect.value = preferredInvoiceType || 'purchase';
    invoiceTypeSelect.dispatchEvent(new Event('change'));

    if (invoiceTypeSelect.value === 'sale' && customerSelect.value) {
        customerSelect.dispatchEvent(new Event('change'));
    } else if (supplierSelect.value) {
        supplierSelect.dispatchEvent(new Event('change'));
    }
    applyPriceColumnMode(invoiceTypeSelect.value);

    if (stockAdjustmentDraftRendered) {
        cacheItems(inventoryDraft);
        index = document.querySelectorAll('#items-container .item-row').length;
    } else {
        inventoryDraft.forEach(appendImportedDraftRow);
    }
    calculateTotals();
    refreshOutOfStockNotice();
    applyZebraColors();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeInvoiceCreateForm, { once: true });
} else {
    initializeInvoiceCreateForm();
}

invoiceForm?.addEventListener('input', function () {
    queueInvoiceDraftSave();
});

invoiceForm?.addEventListener('change', function () {
    queueInvoiceDraftSave();
});

if (!navigator.onLine) {
    setInvoiceStatus('Connection lost. Your invoice draft will stay saved on this device until you reconnect.', 'offline');
}

window.addEventListener('offline', function () {
    setInvoiceStatus('Connection lost. Your invoice draft will stay saved on this device until you reconnect.', 'offline');
});

window.addEventListener('online', function () {
    setInvoiceStatus('Connection restored. You can keep working and save when ready.', 'success', { autoHide: true, duration: 3200 });
});

if (flashSuccessMessage) {
    clearInvoiceDraft();
    setInvoiceStatus(flashSuccessMessage, 'success', { autoHide: true, duration: 3200 });
}

window.addEventListener('beforeunload', function () {
    if (!isInvoiceSubmitting) persistInvoiceDraftNow();
});

backToInvoicesLink?.addEventListener('click', function () {
    persistInvoiceDraftNow();
    isLeavingInvoiceCreate = true;
});
</script>

{{-- Barcode Scanner --}}
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
window.addEventListener('load', function () {
    const scanBtn    = document.getElementById('scanBtn');
    const modalEl    = document.getElementById('scannerModal');
    const ScannerBootstrapModal = window.bootstrap?.Modal;
    if (!ScannerBootstrapModal) return;
    const scanModal  = new ScannerBootstrapModal(modalEl);
    let html5QrCode;
    let scanHandled = false;

    scanBtn.addEventListener('click', async function () {
        if (!window.isSecureContext) {
            if (window.libraryUI?.explainCameraAccess) {
                await window.libraryUI.explainCameraAccess();
            } else {
                alert('Camera access requires HTTPS or localhost.');
            }
            return;
        }

        scanHandled = false;
        scanModal.show();
        setTimeout(async () => {
            html5QrCode = new Html5Qrcode("reader");
            try {
                const devices = await Html5Qrcode.getCameras();
                if (devices && devices.length > 0) {
                    const backCamera = devices.find(d => d.label.toLowerCase().includes('back'));
                    const cameraId   = backCamera ? backCamera.id : devices[0].id;
                    await html5QrCode.start(cameraId, { fps: 10, qrbox: 250 }, async function (decodedText) {
                        const normalizedCode = String(decodedText || '').trim();
                        if (!normalizedCode || scanHandled) {
                            return;
                        }

                        scanHandled = true;
                        document.getElementById('single-item-code').value = normalizedCode;

                        try {
                            await performProductSearch();
                        } finally {
                            html5QrCode.stop()
                                .catch(() => {})
                                .finally(() => scanModal.hide());
                        }
                    });
                }
            } catch (err) {
                if (window.libraryUI?.explainCameraAccess) {
                    await window.libraryUI.explainCameraAccess(err);
                } else {
                    alert('Camera error: ' + err);
                }
            }
        }, 500);
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        scanHandled = false;
        if (html5QrCode) { html5QrCode.stop().catch(() => {}); document.getElementById('reader').innerHTML = ''; }
    });
});
</script>
@endsection
