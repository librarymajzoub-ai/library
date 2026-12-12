@extends('layouts.app')

@section('content')

@php
    $isSaleContext = in_array($invoice->invoice_type, ['sale', 'sale_return']);
    $originalItems = $invoice->items->map(fn ($item) => [
        'item_id' => $item->item_id,
        'item_type' => $item->item_type,
        'quantity' => $item->quantity,
        'unit_name' => $item->unit_name ?? 'Piece',
        'unit_multiplier' => $item->unit_multiplier ?? 1,
    ])->values();
    // Preserve submitted row keys so validation errors still point at the
    // matching dynamic row after a failed save.
    $formItems = collect(old('items', []));
    if ($formItems->isEmpty()) {
        $formItems = $invoice->items->values()->map(function ($line) {
            $actualItem = $line->actualItem;

            return [
                'item_id' => $line->item_id,
                'item_type' => $line->item_type,
                'code' => $actualItem->code ?? '',
                'quantity' => $line->quantity,
                'unit_name' => $line->unit_name ?? 'Piece',
                'unit_multiplier' => $line->unit_multiplier ?? 1,
                'discount' => $line->discount,
                'purchase_price' => $line->purchase_price,
                'sale_price' => $line->sale_price,
                'description' => $actualItem->title ?? $actualItem->name ?? '-',
                'subcategory' => $actualItem->subcategory->name ?? '-',
            ];
        });
    } else {
        $formItems = $formItems->map(function ($line) use ($books, $stationeries) {
            $itemType = $line['item_type'] ?? null;
            $itemId = $line['item_id'] ?? null;
            $product = $itemType === 'book'
                ? $books->firstWhere('id', $itemId)
                : $stationeries->firstWhere('id', $itemId);

            return [
                'item_id' => $itemId,
                'item_type' => $itemType,
                'code' => $product?->code ?? '',
                'quantity' => $line['quantity'] ?? 1,
                'unit_name' => $line['unit_name'] ?? 'Piece',
                'unit_multiplier' => $line['unit_multiplier'] ?? 1,
                'discount' => $line['discount'] ?? 0,
                'purchase_price' => $line['purchase_price'] ?? 0,
                'sale_price' => $line['sale_price'] ?? 0,
                'description' => $product?->title ?? $product?->name ?? 'Unknown Item',
                'subcategory' => $product?->subcategory?->name ?? '-',
            ];
        });
    }
@endphp

<div class="background-pattern"></div>
<div class="ambient-glow"></div>

<div class="container py-4 py-xl-5 position-relative invoice-screen-shell invoice-edit-shell" style="z-index:2;">
    <a href="{{ $invoice->is_daily_sale ? route('daily-sales.index', ['date'=>$invoice->daily_sale_date?->toDateString(),'invoice'=>$invoice->id]) : $invoiceBackUrl }}" class="back-btn mb-4 d-inline-flex align-items-center gap-2">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        {{ $invoice->is_daily_sale ? 'Back to Daily Customer Sales' : 'Back' }}
    </a>

    <div class="inv-card">
        <div class="inv-card-header">
            <div class="header-label">{{ $invoice->is_daily_sale ? 'DAILY CUSTOMER SALE' : 'UPDATE DOCUMENT' }}</div>
            <h2 class="header-title">{{ $invoice->is_daily_sale ? 'Daily Invoice' : 'Edit Invoice' }} #{{ $invoice->id }}</h2>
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
            @php
                $quantityErrors = collect($errors->getMessages())
                    ->filter(fn ($messages, $key) => str_starts_with($key, 'items.') && str_ends_with($key, '.quantity'))
                    ->flatten();
                $hasStockConflict = $quantityErrors->contains(function ($message) {
                    $message = strtolower($message);

                    return str_contains($message, 'stock')
                        || str_contains($message, 'returnable')
                        || str_contains($message, 'unused units');
                });
            @endphp
            @if ($quantityErrors->isNotEmpty())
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
                        <div class="invoice-draft-copy">Unsaved invoice changes were found on this device. Restore your last saved draft?</div>
                        <button type="button" class="invoice-bubble-close" data-close-target="invoiceDraftPrompt" aria-label="Close notification">x</button>
                    </div>
                    <div class="invoice-draft-actions">
                        <button type="button" id="restoreInvoiceDraftBtn" class="icon-btn">Restore Draft</button>
                        <button type="button" id="discardInvoiceDraftBtn" class="icon-btn">Discard Draft</button>
                    </div>
                </div>
            </div>

            <div class="invoice-overview-strip">
                <div class="overview-chip">
                    <span class="overview-chip-label">Document</span>
                    <strong class="overview-chip-value">Invoice #{{ $invoice->id }}</strong>
                </div>
                <div class="overview-chip">
                    <span class="overview-chip-label">Context</span>
                    <strong class="overview-chip-value">{{ ucfirst(str_replace('_', ' ', $invoice->invoice_type)) }}</strong>
                </div>
                <div class="overview-chip">
                    <span class="overview-chip-label">Optimized</span>
                    <strong class="overview-chip-value">Edit Screen</strong>
                </div>
            </div>

            <form action="{{ route('invoices.update', array_merge(['invoice' => $invoice->id], request()->query())) }}" method="POST" id="invoiceForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="invoice_updated_at" value="{{ optional($invoice->updated_at)->timestamp }}">
                <input type="hidden" name="allow_out_of_stock" id="allow_out_of_stock" value="{{ old('allow_out_of_stock', 0) }}">
                <input type="hidden" name="delete_when_empty" id="delete_when_empty" value="0">

                <div class="invoice-workspace">
                    <div class="invoice-main-column">
                <div class="section-block invoice-side-card">
                    <div class="section-label"><span>01</span> DOCUMENT OVERVIEW</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="field-label">Invoice Type</label>
                            <select name="invoice_type" id="invoice_type" class="inv-select" required>
                                <option value="sale" @selected(old('invoice_type', $invoice->invoice_type) === 'sale')>Sale</option>
                                <option value="sale_return" @selected(old('invoice_type', $invoice->invoice_type) === 'sale_return')>Sale Return</option>
                                <option value="purchase" @selected(old('invoice_type', $invoice->invoice_type) === 'purchase')>Purchase</option>
                                <option value="purchase_return" @selected(old('invoice_type', $invoice->invoice_type) === 'purchase_return')>Purchase Return</option>
                            </select>
                            @error('invoice_type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <div id="customer_field">
                                <label class="field-label">Customer</label>
                                <select name="customer_id" id="customer_id" class="inv-select">
                                    <option value="">Select Customer</option>
                                    @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $customerOptions)
                                        @if($customerOptions->isNotEmpty())
                                            <optgroup label="{{ $group }}">
                                                @foreach($customerOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $invoice->customer_id) === (string) $customer->id)>{{ $customer->partner_display_name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div id="supplier_field">
                                <label class="field-label">Supplier</label>
                                <select name="supplier_id" id="supplier_id" class="inv-select">
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $invoice->supplier_id) === (string) $supplier->id)>{{ $supplier->partner_display_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="field-label">Created At</label>
                            <input type="text" class="inv-input field-static" value="{{ $invoice->created_at->format('Y-m-d H:i') }}" readonly>
                        </div>
                    </div>
                </div>

                <div class="section-block">
                    <div class="section-label"><span>02</span> ADD ITEM</div>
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
                    @if($invoice->invoice_type === 'purchase')
                    <div class="mb-3">
                        <label class="d-flex align-items-start gap-2" style="cursor:pointer; max-width:760px;">
                            <input type="checkbox" id="antoineBarcodeMode" class="form-check-input mt-1">
                            <span><strong style="color:var(--text-primary);">Create missing books</strong><small class="d-block text-muted">Search Antoine when a purchase barcode is not in the catalog, then create and add the selected book.</small></span>
                        </label>
                    </div>
                    @endif
                    @endcan
                    <div class="add-item-stack">
                        <div class="row g-2 align-items-end add-item-info-row">
                            <div class="col-lg-4">
                                <label class="field-label">Product Code</label>
                                <div class="d-flex gap-1">
                                    <input type="text" id="single-item-code" class="inv-input" placeholder="Code or name..." data-barcode-input data-barcode-scan-target autofocus>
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
                        </div>
                        <div class="row g-2 align-items-end add-item-price-row">
                            <div class="col-sm-3 col-lg-2">
                                <label class="field-label">Qty</label>
                                <input type="number" id="single-item-qty" class="inv-input text-center" value="1">
                            </div>
                            <div class="col-sm-3 col-lg-2">
                                <label class="field-label">Stock</label>
                                <div id="remaining-qty" class="inv-input add-item-stock" aria-live="polite">Stock: 0</div>
                            </div>
                            <div id="sale-price-wrapper" class="col-sm-3 col-lg-3">
                                <label class="field-label">Sale Price</label>
                                <input type="number" step="0.0001" id="single-item-sale-price" class="inv-input text-end">
                            </div>
                            <div id="purchase-price-wrapper" class="col-sm-3 col-lg-3">
                                <label class="field-label">Purchase Price</label>
                                <input type="number" step="0.0001" id="single-item-purchase-price" class="inv-input text-end">
                            </div>
                            <div class="col-lg-2 d-grid">
                                <button type="button" id="addItemBtn" class="add-btn">Add</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section-block section-block-table">
                    <div class="section-label"><span>03</span> LINE ITEMS</div>
                    <div class="table-responsive landscape-table-shell">
                        <table class="inv-table" id="items-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Subcategory</th>
                                    <th style="width:110px;">Unit</th>
                                    <th style="width:70px;">Qty</th>
                                    <th>Purchase Price</th>
                                    <th>Sale Price</th>
                                    <th style="width:95px;">Disc %</th>
                                    <th style="width:90px;">Total</th>
                                    <th style="width:60px;"></th>
                                </tr>
                            </thead>
                            <tbody id="items-container">
                                @foreach($formItems as $index => $line)
                                    @php
                                        $lineProduct = match ($line['item_type'] ?? null) {
                                            'book' => $books->firstWhere('id', $line['item_id'] ?? null),
                                            'stationery' => $stationeries->firstWhere('id', $line['item_id'] ?? null),
                                            'book_collection' => $bookCollections->firstWhere('id', $line['item_id'] ?? null),
                                            default => null,
                                        };
                                        $isPurchaseFlow = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true);
                                        $lineUnits = collect($lineProduct?->units ?? [])->filter(
                                            fn ($unit) => $isPurchaseFlow ? $unit->can_purchase : $unit->can_sell
                                        )->values();
                                        $mayChooseUnit = !$isPurchaseFlow || ($canUseProductUnits ?? false);
                                    @endphp
                                    <tr class="item-row {{ $errors->has("items.$index.quantity") ? 'conflict-row' : '' }}" data-original-qty="{{ $originalItems[$index]['quantity'] ?? 0 }}">
                                        <td class="item-description-cell">
                                            @if($lineProduct?->image_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($lineProduct->image_path) }}" alt="" style="width:34px;height:44px;object-fit:contain;float:left;margin:0 8px 4px 0;border-radius:4px">@endif
                                            <div class="item-full-name">{{ $line['description'] }}</div>
                                            @if(!empty($line['code']))
                                                <div class="item-barcode">Barcode: {{ $line['code'] }}</div>
                                            @endif
                                            <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $line['item_id'] }}">
                                            <input type="hidden" name="items[{{ $index }}][item_type]" value="{{ $line['item_type'] }}">
                                            <input type="hidden" name="items[{{ $index }}][unit_name]" value="{{ $line['unit_name'] ?? 'Piece' }}">
                                            <input type="hidden" name="items[{{ $index }}][unit_multiplier]" value="{{ $line['unit_multiplier'] ?? 1 }}">
                                        </td>
                                        <td>{{ $line['subcategory'] }}</td>
                                        <td>
                                            @if($mayChooseUnit && $lineUnits->count() > 1)
                                                <select class="inv-select row-unit-select" aria-label="Item unit">
                                                    @foreach($lineUnits as $unit)
                                                        <option value="{{ $unit->name }}"
                                                            data-multiplier="{{ $unit->multiplier }}"
                                                            data-sale-price="{{ $unit->sale_price }}"
                                                            data-purchase-price="{{ $unit->purchase_price }}"
                                                            @selected(strcasecmp((string) $unit->name, (string) ($line['unit_name'] ?? 'Piece')) === 0)>{{ $unit->name }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="row-unit-label">{{ $line['unit_name'] ?? 'Piece' }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <input type="number" name="items[{{ $index }}][quantity]" value="{{ $line['quantity'] }}" class="item-qty row-input text-center {{ $errors->has("items.$index.quantity") ? 'row-input-conflict' : '' }}">
                                            @error("items.$index.quantity")
                                                <div class="line-conflict">{{ preg_match('/^The items\.\d+\.quantity field is required\.$/i', $message) ? 'Enter a quantity for this item.' : $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input type="number" name="items[{{ $index }}][purchase_price]" value="{{ $line['purchase_price'] ?? 0 }}" class="item-purchase-price row-input text-end" step="0.0001" @if($isSaleContext) hidden @endif>
                                            <span class="purchase-price-placeholder" @if(!$isSaleContext) hidden @endif>-</span>
                                        </td>
                                        <td><input type="number" name="items[{{ $index }}][sale_price]" value="{{ $line['sale_price'] ?? 0 }}" class="item-sale-price row-input text-end" step="0.0001"></td>
                                        <td><input type="number" name="items[{{ $index }}][discount]" value="{{ $line['discount'] ?? 0 }}" class="item-discount row-input text-end" step="0.01" min="0" max="100"></td>
                                        <td class="row-total">0.000</td>
                                        <td><button type="button" class="del-btn remove-item">X</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="line-items-quantity-total" style="color:#24191d!important;-webkit-text-fill-color:#24191d!important;">
                            Total Quantity: <strong id="total-item-quantity" style="color:#6f1028!important;-webkit-text-fill-color:#6f1028!important;">0</strong>
                        </div>
                    </div>
                </div>

                    </div>

                    <aside class="invoice-side-column">
                <div class="section-block">
                    <div class="section-label"><span>04</span> TOTALS & SETTLEMENT</div>
                    <div class="row g-3 totals-grid">
                        @include('invoices.partials.accepted-total')
                        <div class="col-md-2">
                            <label class="field-label">Discount (%)</label>
                            <input type="number" name="discount" id="discount" class="inv-input" value="{{ old('discount', $invoice->discount) }}" step="any" min="0" max="100">
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Total USD</label>
                            <input type="text" id="total" class="inv-input total-field" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Total LBP</label>
                            <input type="text" id="totalLBP" class="inv-input total-field" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Received USD</label>
                            <input type="number" name="received_usd" id="received_usd" class="inv-input text-end" value="{{ old('received_usd', $invoice->paid) }}" step="0.0001">
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Received LBP</label>
                            <input type="number" name="received_lbp" id="received_lbp" class="inv-input text-end" value="{{ old('received_lbp', 0) }}" step="0.0001">
                            <input type="hidden" name="paid" id="paid" value="{{ old('paid', $invoice->paid) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Applied USD</label>
                            <input type="text" id="paidApplied" class="inv-input total-field" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Remaining USD</label>
                            <input type="text" id="remaining" class="inv-input remaining-field" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="field-label">Remaining LBP</label>
                            <input type="text" id="remainingLBP" class="inv-input remaining-field" readonly>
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

                <button type="submit" class="save-btn w-100 mt-3">Update Invoice</button>
                    </aside>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="productSelectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content inv-modal">
            <div class="modal-header inv-modal-header">
                <h6 class="modal-title">Select Product</h6>
                <button type="button" class="inv-modal-close" data-bs-dismiss="modal">X</button>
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
<div class="modal fade" id="createItemModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content inv-modal">
    <div class="modal-header inv-modal-header"><h6 class="modal-title">Create Missing Item</h6><button type="button" class="inv-modal-close" data-bs-dismiss="modal">&times;</button></div>
    <div class="modal-body p-3"><div id="createItemError" class="alert alert-danger d-none py-2 px-3 mb-3"></div><div class="row g-3">
        <div class="col-md-6"><label class="field-label">Item Type</label><select id="createItemType" class="inv-input"><option value="stationery">Stationery</option><option value="book">Book</option></select></div>
        <div class="col-md-6"><label class="field-label">Code <span class="text-muted" style="text-transform:none;">optional</span></label><input type="text" id="createItemCode" class="inv-input" placeholder="Scan, type, or leave empty" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-capture-only></div>
        <div class="col-12"><label class="field-label" id="createItemNameLabel">Item Name</label><input type="text" id="createItemName" class="inv-input"></div>
        <div class="col-12"><label class="field-label" id="createItemSubcategoryLabel">Stationery Subcategory</label><select id="createItemSubcategory" class="inv-input"></select></div>
        <div class="col-12"><label class="field-label" for="createItemImage">Product Image <span class="text-muted" style="text-transform:none;">optional · JPG/PNG/WebP · 5 MB max</span></label><input type="file" id="createItemImage" class="inv-input" accept="image/jpeg,image/png,image/webp"></div>
        <div class="col-12"><button type="button" id="createItemSubmit" class="add-btn w-100">Create Item And Add To Invoice</button></div>
    </div></div>
</div></div></div>
<div class="modal fade" id="antoineInvoiceModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content inv-modal">
    <div class="modal-header inv-modal-header"><h6 class="modal-title">Select Book From Antoine</h6><button type="button" class="inv-modal-close" data-bs-dismiss="modal">&times;</button></div>
    <div class="modal-body p-3"><div id="antoineInvoiceStatus" class="product-select-meta mb-3">Searching Antoine...</div><div id="antoineInvoiceResults" class="table-responsive"></div></div>
</div></div></div>
@endcan
<style>
:root { --bg-base:#0b0d11; --bg-card:#13161d; --bg-section:#1a1e28; --bg-input:#0f1218; --border:rgba(255,255,255,0.07); --amber:#f5a623; --amber-dim:rgba(245,166,35,0.15); --text-primary:#e8eaf0; --text-muted:#6b7280; --text-label:#9ca3af; --red:#ef4444; --blue:#3b82f6; --locked-text:#576173; }
body { background:var(--bg-base); color:var(--text-primary); font-family:'DM Mono', monospace; }
.background-pattern { position:fixed; inset:0; z-index:0; background-image:radial-gradient(circle at 20% 20%, rgba(245,166,35,0.04) 0%, transparent 50%), radial-gradient(circle at 80% 80%, rgba(59,130,246,0.04) 0%, transparent 50%); background-color:var(--bg-base); }
.background-pattern::before { content:''; position:absolute; inset:0; background-image:radial-gradient(circle, rgba(255,255,255,0.025) 1px, transparent 1px); background-size:28px 28px; }
.ambient-glow { position:fixed; top:-200px; left:50%; transform:translateX(-50%); width:820px; height:420px; background:radial-gradient(ellipse, rgba(245,166,35,0.06) 0%, transparent 70%); z-index:0; pointer-events:none; }
.invoice-screen-shell { max-width:1520px; }
.back-btn { color:var(--text-muted); text-decoration:none; font-size:0.75rem; letter-spacing:0.05em; }
.inv-card { background:var(--bg-card); border:1px solid var(--border); border-radius:16px; overflow:hidden; box-shadow:0 32px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(245,166,35,0.05); }
.inv-card-header { background:linear-gradient(135deg, #1a1e2e 0%, #12151f 100%); border-bottom:1px solid var(--border); padding:24px 32px; position:relative; }
.inv-card-header::after { content:''; position:absolute; left:32px; right:32px; bottom:0; height:1px; background:linear-gradient(90deg, transparent, var(--amber), transparent); opacity:0.4; }
.header-label { font-size:0.65rem; letter-spacing:0.2em; color:var(--amber); margin-bottom:6px; }
.header-title { margin:0; font-family:'Syne', sans-serif; font-size:1.6rem; font-weight:800; }
.header-ornament { position:absolute; right:32px; top:50%; transform:translateY(-50%); width:60px; height:60px; border:1px solid rgba(245,166,35,0.35); border-radius:50%; opacity:0.3; }
.inv-card-body { padding:28px 32px; }
.invoice-overview-strip { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; margin-bottom:22px; }
.overview-chip { padding:14px 16px; border-radius:14px; border:1px solid rgba(255,255,255,0.08); background:linear-gradient(180deg, rgba(26,30,40,0.92), rgba(15,18,24,0.86)); box-shadow:inset 0 1px 0 rgba(255,255,255,0.04); }
.overview-chip-label { display:block; margin-bottom:6px; color:var(--text-muted); font-size:0.62rem; letter-spacing:0.18em; text-transform:uppercase; }
.overview-chip-value { font-family:'Syne', sans-serif; font-size:1rem; font-weight:700; color:var(--text-primary); }
.invoice-workspace { display:grid; grid-template-columns:minmax(0, 1.65fr) minmax(320px, 0.8fr); gap:20px; align-items:start; }
.invoice-main-column, .invoice-side-column { min-width:0; }
.invoice-side-column { position:sticky; top:24px; }
.invoice-side-column .section-block { margin-bottom:0; }
.section-block { background:var(--bg-section); border:1px solid var(--border); border-radius:10px; padding:20px; margin-bottom:16px; }
.section-label { font-size:0.6rem; letter-spacing:0.18em; color:var(--text-muted); margin-bottom:14px; display:flex; align-items:center; gap:8px; }
.section-label span { font-size:0.65rem; color:var(--amber); font-weight:600; }
.section-label::after { content:''; flex:1; height:1px; background:var(--border); }
.field-label { display:block; font-size:0.65rem; letter-spacing:0.1em; color:var(--text-label); margin-bottom:5px; text-transform:uppercase; }
.inv-input, .row-input { width:100%; background:var(--bg-input); border:1px solid var(--border); border-radius:6px; color:var(--text-primary); font-size:0.8rem; padding:7px 10px; }
.inv-textarea { min-height:62px; resize:vertical; white-space:normal; line-height:1.45; }
.add-item-stack { display:flex; flex-direction:column; gap:12px; }
.add-item-stock { display:flex; align-items:center; min-height:38px; color:var(--text-muted); white-space:nowrap; }
.inv-input:focus, .row-input:focus { outline:none; border-color:var(--amber); box-shadow:0 0 0 3px var(--amber-dim); }
.field-static { background:rgba(255,255,255,0.04); color:#dbe4ef; }
.icon-btn { background:var(--bg-section); border:1px solid var(--border); border-radius:6px; color:var(--text-muted); padding:7px 9px; display:flex; align-items:center; justify-content:center; }
.add-btn { background:linear-gradient(135deg, #16a34a, #15803d); color:#fff; padding:7px 12px; font-size:0.75rem; border:none; border-radius:8px; }
.save-btn { background:linear-gradient(135deg, #d97706, #f5a623); color:#0b0d11; padding:14px 24px; border:none; border-radius:8px; font:700 0.92rem 'Syne', sans-serif; letter-spacing:0.08em; }
.landscape-table-shell { border-radius:14px; overflow:auto; }
.totals-grid { --bs-gutter-x:0.9rem; --bs-gutter-y:0.9rem; }
.totals-grid > [class*="col-"] { width:50%; }
.inv-table { width:100%; border-collapse:collapse; font-size:0.78rem; }
.inv-table th { background:rgba(255,255,255,0.03); border-bottom:1px solid var(--border); padding:9px 10px; text-align:left; font-size:0.62rem; letter-spacing:0.1em; color:var(--text-muted); font-weight:500; text-transform:uppercase; }
.inv-table td { border-bottom:1px solid rgba(255,255,255,0.04); padding:8px 10px; color:var(--text-primary); vertical-align:middle; }
.line-items-quantity-total { padding:12px 16px; border-top:1px solid var(--border); color:var(--text-muted); text-align:right; font-size:0.78rem; letter-spacing:0.04em; text-transform:uppercase; }
.line-items-quantity-total strong { color:var(--text-primary); font-size:0.9rem; }
.conflict-row { background: rgba(239, 68, 68, 0.08) !important; }
.item-row.item-row-out-of-stock td { background: rgba(239, 68, 68, 0.16) !important; border-top: 1px solid rgba(248, 113, 113, 0.55); border-bottom: 1px solid rgba(248, 113, 113, 0.55); }
.stock-shortage-badge { display:inline-flex; margin-top:7px; padding:4px 8px; border:1px solid rgba(248,113,113,.55); border-radius:999px; background:#991b1b; color:#fff; font-size:.68rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
.row-input-conflict { border-color: rgba(239,68,68,0.8) !important; box-shadow: 0 0 0 3px rgba(239,68,68,0.16) !important; }
.line-conflict { margin-top: 6px; font-size: 0.68rem; color: #fca5a5; line-height: 1.35; }
.item-barcode { margin-top: 4px; font-size: 0.68rem; color: #93c5fd; line-height: 1.35; word-break: break-all; }
.product-select-description { white-space:normal !important; word-break:break-word; line-height:1.45; }
.product-select-info { display:flex; flex-direction:column; gap:4px; }
.product-select-title { color:var(--text-primary); font-weight:600; line-height:1.45; white-space:normal; overflow:visible; text-overflow:clip; overflow-wrap:anywhere; }
.product-select-meta { color:var(--text-muted); font-size:0.68rem; line-height:1.4; white-space:normal; word-break:break-word; }
.product-select-prices { display:flex; flex-direction:column; gap:4px; }
.product-select-price-line { color:var(--text-primary); line-height:1.45; }
.product-select-price-label { color:var(--text-muted); margin-right:6px; }
.item-description-cell { white-space:normal !important; overflow:visible !important; text-overflow:clip !important; overflow-wrap:anywhere; word-break:normal; line-height:1.45; }
.item-full-name { display:block; width:100%; white-space:normal !important; overflow:visible !important; text-overflow:clip !important; overflow-wrap:anywhere; }
.product-select-action { width:34px !important; min-width:34px; padding:4px 0 !important; font-size:0.95rem !important; font-weight:700; line-height:1; }
.row-total { color:#fcd34d; font-weight:600; }
.del-btn { background:transparent; border:1px solid rgba(239,68,68,0.3); border-radius:5px; color:var(--red); padding:4px 7px; }
.total-field { background:rgba(59,130,246,0.1) !important; border-color:rgba(59,130,246,0.3) !important; color:#93c5fd !important; font-weight:600; }
.remaining-field { background:rgba(239,68,68,0.1) !important; border-color:rgba(239,68,68,0.3) !important; color:#fca5a5 !important; font-weight:600; }
.invoice-side-card { background:linear-gradient(180deg, rgba(127,29,29,0.28), rgba(69,10,10,0.78)); border-color:rgba(248,113,113,0.34); box-shadow:inset 0 1px 0 rgba(255,255,255,0.04), 0 18px 36px rgba(69,10,10,0.24); }
.invoice-side-card, .invoice-side-card * { color:#fff1f2; }
.invoice-side-card .section-label, .invoice-side-card .field-label { color:#fecaca; }
.invoice-side-card .inv-input { color:#fff1f2 !important; -webkit-text-fill-color:#fff1f2; caret-color:#fff1f2; }
.invoice-side-card input.inv-input,
.invoice-side-card input.inv-input[readonly],
.invoice-side-card input.inv-input:read-only,
.invoice-side-card input.inv-input:not(:focus) { color:#fff1f2 !important; -webkit-text-fill-color:#fff1f2 !important; opacity:1 !important; }
.invoice-side-card input.inv-input:-webkit-autofill,
.invoice-side-card input.inv-input:-webkit-autofill:hover,
.invoice-side-card input.inv-input:-webkit-autofill:focus,
.invoice-side-card input.inv-input:-webkit-autofill:active { -webkit-text-fill-color:#fff1f2 !important; box-shadow:0 0 0 1000px rgba(127,29,29,0.58) inset !important; transition:background-color 9999s ease-in-out 0s; }
.invoice-side-card input[type="text"],
.invoice-side-card input[type="number"] { background:rgba(127,29,29,0.58) !important; border-color:rgba(252,165,165,0.34) !important; color:#fff1f2 !important; -webkit-text-fill-color:#fff1f2 !important; }
.invoice-side-card .inv-input::placeholder { color:#fecaca; -webkit-text-fill-color:#fecaca; }
.invoice-side-card .section-label::after { background:linear-gradient(90deg, rgba(248,113,113,0.16), rgba(248,113,113,0.48), rgba(248,113,113,0.16)); }
.invoice-side-card .section-label span { color:#fca5a5; }
.invoice-side-card .total-field { background:rgba(127,29,29,0.58) !important; border-color:rgba(252,165,165,0.34) !important; color:#fff1f2 !important; -webkit-text-fill-color:#fff1f2; opacity:1; }
.invoice-side-card .remaining-field { background:rgba(153,27,27,0.72) !important; border-color:rgba(254,202,202,0.34) !important; color:#ffffff !important; -webkit-text-fill-color:#ffffff; opacity:1; }
.remaining-badge { display:block; color:var(--text-muted); font-size:0.62rem; white-space:nowrap; }
.locked-dash { color:var(--locked-text); }
.invoice-bubble-stack { position:fixed; top:22px; left:50%; transform:translateX(-50%); z-index:1300; width:min(320px, calc(100vw - 28px)); display:flex; flex-direction:column; align-items:stretch; gap:9px; pointer-events:none; }
.invoice-bubble { width:100%; border-radius:14px; border:1px solid rgba(255,255,255,0.08); padding:10px 12px; backdrop-filter:blur(14px); box-shadow:0 10px 28px rgba(0,0,0,0.28); pointer-events:auto; }
.invoice-bubble-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; width:100%; }
.invoice-bubble-text, .invoice-draft-copy { min-width:0; flex:1; }
.invoice-bubble-close { flex:0 0 auto; width:30px; height:30px; border-radius:999px; border:1px solid rgba(255,255,255,0.12); background:rgba(255,255,255,0.06); color:inherit; display:inline-flex; align-items:center; justify-content:center; line-height:1; cursor:pointer; }
.invoice-status-banner { background:rgba(15,23,42,0.84); color:#dbeafe; }
.invoice-status-banner.is-offline { background:rgba(127,29,29,0.36); border-color:rgba(248,113,113,0.28); color:#fecaca; }
.invoice-status-banner.is-success { background:rgba(22,101,52,0.92); border-color:rgba(74,222,128,0.48); color:#ecfdf5; }
.invoice-draft-prompt { display:flex; flex-direction:column; align-items:stretch; gap:9px; max-height:150px; background:rgba(19,22,29,0.9); color:#e5e7eb; }
.invoice-draft-copy { line-height:1.35; font-size:.82rem; }
.invoice-draft-actions { display:flex; gap:10px; flex-wrap:wrap; width:100%; }
.invoice-draft-actions .icon-btn { width:auto; min-height:32px; padding:6px 10px; font-size:.75rem; }
.invoice-inline-warning, .invoice-bubble-warning { background:rgba(120,53,15,0.9); border-color:rgba(251,191,36,0.24); color:#fde68a; line-height:1.6; }
.inv-modal { background:var(--bg-card); border:1px solid var(--border); border-radius:12px; color:var(--text-primary); }
.inv-modal-header { background:var(--bg-section); border-bottom:1px solid var(--border); padding:14px 20px; display:flex; align-items:center; justify-content:space-between; }
.inv-modal-close { background:transparent; border:none; color:var(--text-muted); }
@media (max-width: 991px) {
    .invoice-overview-strip, .invoice-workspace { grid-template-columns:1fr; }
    .invoice-side-column { position:static; }
}
@media (max-width: 767px) {
    .invoice-bubble-stack { right:14px; left:14px; top:14px; width:auto; transform:none; }
    .invoice-screen-shell { padding-top:1.2rem !important; padding-left:14px !important; padding-right:14px !important; }
    .invoice-overview-strip { grid-template-columns:1fr; gap:10px; margin-bottom:18px; }
    .overview-chip { padding:12px 14px; }
    .back-btn { display:inline-flex; align-items:center; padding:10px 12px; border-radius:12px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.06); margin-bottom:14px !important; }
    .inv-card { border-radius:18px; }
    .inv-card-body, .inv-card-header { padding:22px 18px; }
    .header-title { font-size:1.35rem; }
    .header-ornament { display:none; }
    .section-block { padding:16px; border-radius:16px; }
    .section-label { margin-bottom:12px; flex-wrap:wrap; row-gap:6px; }
    .section-label::after { width:100%; flex-basis:100%; }
    #invoiceForm .row.g-3, #invoiceForm .row.g-2 { --bs-gutter-x:0.8rem; --bs-gutter-y:0.8rem; }
    #invoiceForm .d-flex.gap-1 { display:grid !important; grid-template-columns:minmax(0, 1fr) 46px; align-items:stretch; }
    #invoiceForm .inv-input, #invoiceForm .row-input, .save-btn, .icon-btn, .add-btn { min-height:46px; }
    #invoiceForm #remaining-qty { display:inline-flex; align-items:center; min-height:40px; padding:0 12px; border-radius:999px; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.06); white-space:normal; }
    .totals-grid > [class*="col-"] { width:100%; }
    .invoice-draft-prompt { flex-direction:column; align-items:stretch; }
    .invoice-draft-actions { display:grid; grid-template-columns:1fr; }
    #items-table { min-width:0; }
    #items-table thead { display:none; }
    #items-table tbody { display:grid; gap:14px; }
    #items-table tbody tr { display:grid; gap:10px; padding:14px; border-radius:16px; border:1px solid rgba(255,255,255,0.08); background:rgba(15,18,24,0.82); }
    #items-table tbody td { display:block; padding:0; border-bottom:0; white-space:normal; overflow:visible; text-overflow:initial; }
    #items-table tbody td::before { display:block; margin-bottom:6px; font-size:0.62rem; letter-spacing:0.12em; text-transform:uppercase; color:var(--text-label); }
    #items-table tbody td:nth-child(1)::before { content:"Item"; }
    #items-table tbody td:nth-child(2)::before { content:"Subcategory"; }
    #items-table tbody td:nth-child(3)::before { content:"Unit"; }
    #items-table tbody td:nth-child(4)::before { content:"Quantity"; }
    #items-table tbody td:nth-child(5)::before { content:"Purchase Price"; }
    #items-table tbody td:nth-child(6)::before { content:"Sale Price"; }
    #items-table tbody td:nth-child(7)::before { content:"Line Discount (%)"; }
    #items-table tbody td:nth-child(8)::before { content:"Line Total"; }
    #items-table tbody td:nth-child(9)::before { content:"Remove"; }
    #items-table tbody td:nth-child(8) { text-align:left; }
    #items-table tbody td:nth-child(9) { padding-top:4px; }
    #items-table input:not([type="hidden"]) { width:100%; min-height:46px; }
    #items-table .del-btn { width:100%; min-height:42px; }
    .save-btn { width:100%; justify-content:center; }
}
</style>

<style>
    #invoiceForm.sale-context .item-purchase-price { display:none; }
</style>

@include('invoices.partials.daily-sales-theme')

<script src="{{ asset('js/invoice-accepted-total.js') }}"></script>
<script>
const invoiceTypeSelect = document.getElementById('invoice_type');
let invoiceType = invoiceTypeSelect?.value || @json($invoice->invoice_type);
const userRole = @json(auth()->user()->role);
const exchangeRate = {{ (float) ($usd->rate_to_lbp ?? 90000) }};
const originalRows = @json($originalItems);
const hasInvoiceErrors = @json($errors->any());
const invoiceDraftStorageKey = @json('invoice-edit-' . $invoice->id);
const flashSuccessMessage = @json(session('success'));
const canUseProductUnits = @json($canUseProductUnits ?? false);
let isSaleContext = invoiceType === 'sale' || invoiceType === 'sale_return';
let isPurchaseReturnContext = invoiceType === 'purchase_return';
const itemsDB = {!! json_encode(array_merge($books->map(fn($b) => ['id'=>$b->id,'code'=>strtoupper(trim($b->code)),'desc'=>$b->title,'image_url'=>$b->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($b->image_path) : null,'sale_price'=>$b->sale_price,'purchase_price'=>$b->purchase_price,'type'=>'book','subcategory'=>$b->subcategory->name ?? '-','schools'=>$b->school_names ?? [],'grades'=>$b->grade_names ?? [],'remaining_stock'=>$b->quantity,'units'=>$b->units->map(fn($u)=>['name'=>$u->name,'multiplier'=>$u->multiplier,'sale_price'=>$u->sale_price,'purchase_price'=>$u->purchase_price,'can_sell'=>$u->can_sell,'can_purchase'=>$u->can_purchase])->values()])->toArray(), $stationeries->map(fn($s) => ['id'=>$s->id,'code'=>strtoupper(trim($s->code)),'desc'=>$s->name,'image_url'=>$s->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->image_path) : null,'sale_price'=>$s->sale_price,'purchase_price'=>$s->purchase_price,'type'=>'stationery','subcategory'=>$s->subcategory->name ?? '-','remaining_stock'=>$s->quantity,'units'=>$s->units->map(fn($u)=>['name'=>$u->name,'multiplier'=>$u->multiplier,'sale_price'=>$u->sale_price,'purchase_price'=>$u->purchase_price,'can_sell'=>$u->can_sell,'can_purchase'=>$u->can_purchase])->values()])->toArray(), $bookCollections->map(fn($c) => ['id'=>$c->id,'code'=>strtoupper(trim($c->code)),'desc'=>$c->name,'sale_price'=>$c->sale_price,'purchase_price'=>$c->purchase_price,'type'=>'book_collection','subcategory'=>'Book Collection','remaining_stock'=>$c->quantity,'units'=>[['name'=>'Collection','multiplier'=>1,'sale_price'=>$c->sale_price,'purchase_price'=>$c->purchase_price,'can_sell'=>true,'can_purchase'=>true]]])->toArray())) !!};
const originalQtyMap = {};
originalRows.forEach((row) => { const key = `${row.item_type}:${row.item_id}`; originalQtyMap[key] = (originalQtyMap[key] || 0) + (Number(row.quantity || 0) * Math.max(Number(row.unit_multiplier || 1), 1)); });
const invoiceForm = document.getElementById('invoiceForm'); const singleItemCode = document.getElementById('single-item-code'); const singleItemDesc = document.getElementById('single-item-desc'); const singleItemSubcategory = document.getElementById('single-item-subcategory'); const singleItemId = document.getElementById('single-item-id'); const singleItemQty = document.getElementById('single-item-qty'); const singleItemSalePrice = document.getElementById('single-item-sale-price'); const singleItemPurchasePrice = document.getElementById('single-item-purchase-price'); const addItemBtn = document.getElementById('addItemBtn'); const autoAddBarcode = document.getElementById('autoAddBarcode'); const searchItemBtn = document.getElementById('searchItemBtn'); const supplierSelect = document.getElementById('supplier_id'); const discountInput = document.getElementById('discount'); const paidInput = document.getElementById('paid'); const receivedUsdInput = document.getElementById('received_usd'); const receivedLbpInput = document.getElementById('received_lbp'); const paidAppliedInput = document.getElementById('paidApplied'); const changeUsdInput = document.getElementById('changeUSD'); const changeLbpInput = document.getElementById('changeLBP'); const totalInput = document.getElementById('total'); const totalLBPInput = document.getElementById('totalLBP'); const remainingInput = document.getElementById('remaining'); const remainingLBPInput = document.getElementById('remainingLBP'); const remainingQtyLabel = document.getElementById('remaining-qty'); const itemsContainer = document.getElementById('items-container'); const invoiceStatusBanner = document.getElementById('invoiceStatusBanner'); const invoiceStatusText = document.getElementById('invoiceStatusText'); const invoiceDraftPrompt = document.getElementById('invoiceDraftPrompt'); const restoreInvoiceDraftBtn = document.getElementById('restoreInvoiceDraftBtn'); const discardInvoiceDraftBtn = document.getElementById('discardInvoiceDraftBtn'); const productSelectModal = new bootstrap.Modal(document.getElementById('productSelectModal')); const productSelectTableBody = document.querySelector('#productSelectTable tbody');

invoiceForm?.addEventListener('submit', async function (event) {
    const deleteWhenEmpty = document.getElementById('delete_when_empty');
    if (document.querySelectorAll('.item-row').length > 0 || deleteWhenEmpty.value === '1') return;

    event.preventDefault();
    const confirmed = await window.libraryUI.confirm(
        'This invoice has no items. Saving now will permanently delete the invoice and reverse its stock and payment movements.',
        { title: 'Delete Empty Invoice', confirmLabel: 'Delete Invoice', cancelLabel: 'Keep Editing', variant: 'danger' }
    );
    if (!confirmed) return;

    deleteWhenEmpty.value = '1';
    this.requestSubmit();
}, true);
const canCreateInventoryItems = @json(auth()->user()->can('create-inventory-items')); const bookSubcategories = @json(($bookSubcategories ?? collect())->values()); const stationerySubcategories = @json(($stationerySubcategories ?? collect())->values()); const createItemModalElement = document.getElementById('createItemModal'); const createItemModal = createItemModalElement ? new bootstrap.Modal(createItemModalElement, { focus: false }) : null; const createItemType = document.getElementById('createItemType'); const createItemCode = document.getElementById('createItemCode'); const createItemName = document.getElementById('createItemName'); const createItemSubcategory = document.getElementById('createItemSubcategory'); const createItemSubcategoryLabel = document.getElementById('createItemSubcategoryLabel'); const createItemNameLabel = document.getElementById('createItemNameLabel'); const createItemSubmit = document.getElementById('createItemSubmit'); const createItemError = document.getElementById('createItemError'); const antoineBarcodeMode = document.getElementById('antoineBarcodeMode'); const antoineInvoiceModalElement = document.getElementById('antoineInvoiceModal'); const antoineInvoiceModal = antoineInvoiceModalElement ? new bootstrap.Modal(antoineInvoiceModalElement, { focus: false }) : null; const antoineInvoiceStatus = document.getElementById('antoineInvoiceStatus'); const antoineInvoiceResults = document.getElementById('antoineInvoiceResults'); const antoineSearchUrl = @json(route('books.antoine.search'));
const createItemImage = document.getElementById('createItemImage');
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
let nextIndex = {{ $invoice->items->count() }};
let invoiceStatusTimer = null;
let isInvoiceSubmitting = false;
let invoiceDraftSaveTimer = null;
let isSubmittingCreateItem = false;
let pendingMissingBarcode = '';
let pendingAntoineBook = null;
let barcodeAutoAddTimer = null;
let productSearchVersion = 0;
let lastAutoAddedQuery = '';
let lastAutoAddedAt = 0;
const productSearchUrl = @json(route('invoices.products.search'));
const itemCache = new Map();
function normalizeProduct(item) {
    if (!item) {
        return null;
    }

    return {
        id: item.id ?? item.item_id ?? null,
        type: item.type ?? item.item_type ?? null,
        code: String(item.code ?? '').trim(),
        desc: item.desc ?? item.description ?? item.name ?? 'Unknown Item',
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


cacheItems(itemsDB);
async function appendSearchItem(item, query) {
    if (wasRecentlyAutoAddedQuery(query)) return;
    markRecentlyAutoAddedQuery(query);
    appendItemRow(item, 1, item.sale_price ?? 0, await getSuggestedPurchasePrice(item));
}
function getItemKey(itemId, itemType) { return `${itemType}:${itemId}`; }
function findItem(itemId, itemType = null) { return itemCache.get(getItemKey(itemId, itemType)) ?? itemsDB.find((item) => item.id == itemId && (itemType ? item.type === itemType : true)); }
function getMaxAvailable(item) { return Number(item.remaining_stock || 0) + Number(originalQtyMap[getItemKey(item.id, item.type)] || 0); }
function getUsedQty(item, excludeRow = null) { return Array.from(document.querySelectorAll('.item-row')).reduce((sum, row) => { if (excludeRow && row === excludeRow) return sum; const rowItemId = row.querySelector('input[name$="[item_id]"]')?.value; const rowItemType = row.querySelector('input[name$="[item_type]"]')?.value; if (rowItemId == item.id && rowItemType === item.type) { const multiplier = Math.max(Number(row.querySelector('input[name$="[unit_multiplier]"]')?.value || 1), 1); return sum + ((parseFloat(row.querySelector('.item-qty')?.value) || 0) * multiplier); } return sum; }, 0); }
async function getSuggestedPurchasePrice(item) { const fallbackPrice = Number(item?.purchase_price || 0); const currentSupplierId = Number(supplierSelect?.value || 0); if (isSaleContext || !item || !currentSupplierId) return fallbackPrice; try { const response = await fetch(`/price-comparison/history/${item.id}/${item.type}?supplier_id=${encodeURIComponent(currentSupplierId)}`); const payload = await response.json(); const latestSupplierPrice = payload?.summary?.selected_supplier?.latest_price; return latestSupplierPrice !== null && latestSupplierPrice !== undefined ? Number(latestSupplierPrice || 0) : fallbackPrice; } catch (error) { return fallbackPrice; } }
function updateAvailabilityLabel(item) { if (!item) { remainingQtyLabel.textContent = 'Stock: 0'; return; } if (isPurchaseReturnContext) { remainingQtyLabel.textContent = `Returnable: ${getMaxAvailable(item)}`; return; } if (!isSaleContext) { remainingQtyLabel.textContent = `Stock: ${Number(item.remaining_stock || 0)}`; return; } const available = getMaxAvailable(item) - getUsedQty(item); remainingQtyLabel.textContent = available >= 0 ? `Stock: ${available}` : `Out by ${Math.abs(available)}`; }
function resetSingleItemFields() { singleItemCode.value=''; singleItemDesc.value=''; singleItemSubcategory.value=''; singleItemId.value=''; delete singleItemId.dataset.itemType; singleItemQty.value=1; singleItemSalePrice.value=''; singleItemPurchasePrice.value=''; remainingQtyLabel.textContent='Stock: 0'; }
function isAutoAddBarcodeEnabled() { return Boolean(autoAddBarcode?.checked); }
function applyAutoAddBarcodeMode() { if (barcodeAutoAddTimer) { clearTimeout(barcodeAutoAddTimer); barcodeAutoAddTimer = null; } if (isAutoAddBarcodeEnabled()) { resetSingleItemFields(); refocusCodeInput({ preserveViewport: true }); } }
function refocusCodeInput(options = {}) { setTimeout(() => { singleItemCode.focus({ preventScroll: Boolean(options.preserveViewport) }); singleItemCode.select(); }, 0); }
function revealInvoiceRow(row) { if (!row) return; setTimeout(() => row.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' }), 0); }
function loadInvoiceDraft() { try { const payload = window.localStorage.getItem(invoiceDraftStorageKey); return payload ? JSON.parse(payload) : null; } catch (error) { return null; } }
function saveInvoiceDraft(payload) { try { window.localStorage.setItem(invoiceDraftStorageKey, JSON.stringify(payload)); } catch (error) {} }
function clearInvoiceDraft() { try { window.localStorage.removeItem(invoiceDraftStorageKey); } catch (error) {} }
function persistInvoiceDraftNow() { if (isInvoiceSubmitting) return; if (invoiceDraftSaveTimer) { clearTimeout(invoiceDraftSaveTimer); invoiceDraftSaveTimer = null; } saveInvoiceDraft(collectInvoiceDraft()); }
function setInvoiceStatus(message, tone = 'default', options = {}) { if (!invoiceStatusBanner) return; if (invoiceStatusTimer) { clearTimeout(invoiceStatusTimer); invoiceStatusTimer = null; } invoiceStatusBanner.hidden = false; if (invoiceStatusText) invoiceStatusText.textContent = message; invoiceStatusBanner.classList.remove('is-offline', 'is-success'); if (tone === 'offline') invoiceStatusBanner.classList.add('is-offline'); else if (tone === 'success') invoiceStatusBanner.classList.add('is-success'); if (options.autoHide) { invoiceStatusTimer = window.setTimeout(() => { if (navigator.onLine) invoiceStatusBanner.hidden = true; }, options.duration ?? 2600); } }
function hideInvoiceDraftPrompt() { if (invoiceDraftPrompt) invoiceDraftPrompt.hidden = true; }
document.addEventListener('click', (event) => { const closeButton = event.target.closest('.invoice-bubble-close'); if (!closeButton) return; const targetId = closeButton.dataset.closeTarget; if (!targetId) return; if (targetId === 'invoiceDraftPrompt') { hideInvoiceDraftPrompt(); return; } document.getElementById(targetId)?.setAttribute('hidden', 'hidden'); });
function serializeInvoiceItems() { return Array.from(document.querySelectorAll('.item-row')).map((row) => { const itemId = row.querySelector('input[name$="[item_id]"]')?.value ?? ''; const itemType = row.querySelector('input[name$="[item_type]"]')?.value ?? ''; const item = findItem(itemId, itemType); return { item_id: itemId, item_type: itemType, code: item?.code ?? '', quantity: row.querySelector('input[name$="[quantity]"]')?.value ?? '', unit_name: row.querySelector('input[name$="[unit_name]"]')?.value ?? 'Piece', unit_multiplier: row.querySelector('input[name$="[unit_multiplier]"]')?.value ?? 1, discount: row.querySelector('input[name$="[discount]"]')?.value ?? '', sale_price: row.querySelector('input[name$="[sale_price]"]')?.value ?? '', purchase_price: row.querySelector('input[name$="[purchase_price]"]')?.value ?? '', description: item?.desc ?? row.children[0]?.childNodes[0]?.textContent?.trim() ?? '', subcategory: item?.subcategory ?? row.children[1]?.textContent?.trim() ?? '-' }; }); }
function escapeHtml(value) { return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); }
function getUsableUnits(item) { const isPurchase = invoiceType === 'purchase' || invoiceType === 'purchase_return'; if (isPurchase && !canUseProductUnits) return [{ name: 'Piece', multiplier: 1, sale_price: item?.sale_price, purchase_price: item?.purchase_price }]; const units = (item?.units || []).filter((unit) => isPurchase ? unit.can_purchase !== false : unit.can_sell !== false); return units.length ? units : [{ name: 'Piece', multiplier: 1, sale_price: item?.sale_price, purchase_price: item?.purchase_price }]; }
function getDefaultUnit(item) { return getUsableUnits(item)[0]; }
function renderRowUnitControl(item, selectedUnitName = 'Piece') { const units = getUsableUnits(item); const selected = units.find((unit) => String(unit.name).toLowerCase() === String(selectedUnitName).toLowerCase()) || units[0]; if (units.length === 1) return `<span class="row-unit-label">${escapeHtml(selected.name || 'Piece')}</span>`; return `<select class="inv-select row-unit-select" aria-label="Item unit">${units.map((unit) => `<option value="${escapeHtml(unit.name || 'Piece')}" data-multiplier="${escapeHtml(unit.multiplier || 1)}" data-sale-price="${escapeHtml(unit.sale_price ?? '')}" data-purchase-price="${escapeHtml(unit.purchase_price ?? '')}" ${unit === selected ? 'selected' : ''}>${escapeHtml(unit.name || 'Piece')}</option>`).join('')}</select>`; }
function renderItemDescriptionCell(description, code, rowIndex, itemId, itemType, unitName = 'Piece', unitMultiplier = 1) { const safeDescription = escapeHtml(description || 'Unknown Item'); const safeCode = escapeHtml(code || ''); const barcodeMarkup = safeCode ? `<div class="item-barcode">Barcode: ${safeCode}</div>` : ''; const item = findItem(itemId, itemType); const imageMarkup = item?.image_url ? `<img src="${escapeHtml(item.image_url)}" alt="" style="width:34px;height:44px;object-fit:contain;float:left;margin:0 8px 4px 0;border-radius:4px">` : ''; const education = item?.type === 'book' ? [item.schools?.length ? `Schools: ${item.schools.join(', ')}` : '', item.grades?.length ? `Classes: ${item.grades.join(', ')}` : ''].filter(Boolean).join(' · ') : ''; const educationMarkup = education ? `<div class="item-barcode">${escapeHtml(education)}</div>` : ''; return `${imageMarkup}<div class="item-full-name">${safeDescription}</div>${barcodeMarkup}${educationMarkup}<input type="hidden" name="items[${rowIndex}][item_id]" value="${escapeHtml(itemId)}"><input type="hidden" name="items[${rowIndex}][item_type]" value="${escapeHtml(itemType)}"><input type="hidden" name="items[${rowIndex}][unit_name]" value="${escapeHtml(unitName)}"><input type="hidden" name="items[${rowIndex}][unit_multiplier]" value="${escapeHtml(unitMultiplier)}">`; }
function renderRowDiscountInput(rowIndex, discount = 0) { return `<input type="number" name="items[${rowIndex}][discount]" value="${Number(discount || 0).toFixed(2)}" class="item-discount row-input text-end" step="0.01" min="0" max="100">`; }
function collectInvoiceDraft() { return { invoice_type: invoiceTypeSelect?.value || '', customer_id: document.getElementById('customer_id')?.value || '', supplier_id: supplierSelect?.value || '', accepted_total: document.getElementById('accepted_total').value || '', discount: discountInput.value || '', paid: paidInput.value || '', received_usd: receivedUsdInput.value || '', received_lbp: receivedLbpInput.value || '', single_item: { code: singleItemCode.value || '', description: singleItemDesc.value || '', subcategory: singleItemSubcategory.value || '', item_id: singleItemId.value || '', item_type: singleItemId.dataset.itemType || '', quantity: singleItemQty.value || '', sale_price: singleItemSalePrice.value || '', purchase_price: singleItemPurchasePrice.value || '' }, items: serializeInvoiceItems() }; }
function formatLbpDisplay(value) { return Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 }); }
function hasInvoiceDraftContent(draft) { if (!draft) return false; const items = Array.isArray(draft.items) ? draft.items : []; return Boolean(draft.discount) || Boolean(draft.paid) || Boolean(draft.received_usd) || Boolean(draft.received_lbp) || Boolean(draft.single_item?.code) || Boolean(draft.single_item?.item_id) || items.length > 0; }
function restoreSingleItemDraft(singleItemDraft) { if (!singleItemDraft) return; singleItemCode.value = singleItemDraft.code ?? ''; singleItemDesc.value = singleItemDraft.description ?? ''; singleItemSubcategory.value = singleItemDraft.subcategory ?? ''; singleItemId.value = singleItemDraft.item_id ?? ''; if (singleItemDraft.item_type) singleItemId.dataset.itemType = singleItemDraft.item_type; else delete singleItemId.dataset.itemType; singleItemQty.value = singleItemDraft.quantity || 1; singleItemSalePrice.value = singleItemDraft.sale_price ?? ''; singleItemPurchasePrice.value = singleItemDraft.purchase_price ?? ''; if (singleItemDraft.item_id && singleItemDraft.item_type) { const product = findItem(singleItemDraft.item_id, singleItemDraft.item_type); if (product) { updateAvailabilityLabel(product); } } }
function queueInvoiceDraftSave() { if (isInvoiceSubmitting) return; if (invoiceDraftSaveTimer) clearTimeout(invoiceDraftSaveTimer); invoiceDraftSaveTimer = window.setTimeout(() => { saveInvoiceDraft(collectInvoiceDraft()); }, 500); }
async function fillSingleItemFields(item) {
    singleItemId.value = item.id;
    singleItemId.dataset.itemType = item.type;
    singleItemDesc.value = item.desc;
    singleItemSubcategory.value = item.subcategory;
    singleItemQty.value = 1;
    singleItemQty.removeAttribute('max');
    singleItemSalePrice.value = item.sale_price ?? 0;
    singleItemPurchasePrice.value = isSaleContext ? '' : (await getSuggestedPurchasePrice(item));
    updateAvailabilityLabel(item);
}
function calculateRowNetTotal(row) { const finalQty = parseFloat(row.querySelector('.item-qty')?.value) || 0; const salePrice = parseFloat(row.querySelector('.item-sale-price')?.value) || 0; const purchasePrice = parseFloat(row.querySelector('.item-purchase-price')?.value) || 0; const discount = Math.min(Math.max(parseFloat(row.querySelector('.item-discount')?.value) || 0, 0), 100); const activePrice = isSaleContext ? salePrice : purchasePrice; return InvoiceAcceptedTotal.lineTotal(finalQty, activePrice, discount); }
function getSaleShortages() { if (!isSaleContext || invoiceType !== 'sale') return []; const grouped = {}; Array.from(document.querySelectorAll('.item-row')).forEach((row) => { const itemId = row.querySelector('input[name$=\"[item_id]\"]')?.value; const itemType = row.querySelector('input[name$=\"[item_type]\"]')?.value; const qty = parseFloat(row.querySelector('.item-qty')?.value) || 0; const multiplier = Math.max(Number(row.querySelector('input[name$=\"[unit_multiplier]\"]')?.value || 1), 1); if (!itemId || !itemType || qty <= 0) return; const key = `${itemType}:${itemId}`; grouped[key] = (grouped[key] || 0) + (qty * multiplier); }); return Object.entries(grouped).map(([key, requestedQty]) => { const [itemType, itemId] = key.split(':'); const item = findItem(itemId, itemType); if (!item) return null; const availableQty = getMaxAvailable(item); const shortageQty = Number(requestedQty) - availableQty; if (shortageQty <= 0) return null; return { item, requestedQty: Number(requestedQty), availableQty, shortageQty }; }).filter(Boolean); }
function refreshOutOfStockNotice() { const allowInput = document.getElementById('allow_out_of_stock'); const shortages = getSaleShortages(); const shortageMap = new Map(shortages.map((shortage) => [`${shortage.item.type}:${shortage.item.id}`, shortage])); document.querySelectorAll('.item-row').forEach((row) => { const itemId = row.querySelector('input[name$="[item_id]"]')?.value; const itemType = row.querySelector('input[name$="[item_type]"]')?.value; const shortage = shortageMap.get(`${itemType}:${itemId}`); const descriptionCell = row.querySelector('.item-description-cell'); row.classList.toggle('item-row-out-of-stock', Boolean(shortage)); descriptionCell?.querySelector('.stock-shortage-badge')?.remove(); if (shortage && descriptionCell) { const badge = document.createElement('span'); badge.className = 'stock-shortage-badge'; badge.textContent = `Out of stock — missing ${shortage.shortageQty}`; descriptionCell.appendChild(badge); } }); allowInput.value = shortages.length ? '1' : '0'; }
function openProductModal(matches, autoAdd = false) { productSelectTableBody.innerHTML=''; matches.forEach((item) => { const tr = document.createElement('tr'); tr.innerHTML = `<td class="product-select-description"><div class="product-select-info"><div class="product-select-title">${item.image_url ? `<img src="${escapeHtml(item.image_url)}" alt="" style="width:34px;height:44px;object-fit:contain;float:left;margin:0 8px 4px 0;border-radius:4px">` : ''}${escapeHtml(item.desc ?? 'Unknown Item')}</div><div class="product-select-meta">Subcategory: ${escapeHtml(item.subcategory ?? '-')}</div></div></td><td>${escapeHtml(item.code ?? '-')}</td><td>${Number(item.remaining_stock ?? 0)}</td><td><div class="product-select-prices"><div class="product-select-price-line"><span class="product-select-price-label">Sale:</span>${Number(item.sale_price ?? 0).toFixed(3)}</div><div class="product-select-price-line"><span class="product-select-price-label">Purchase:</span>${Number(item.purchase_price ?? 0).toFixed(3)}</div></div></td><td><button type="button" class="add-btn product-select-action" aria-label="Add product">+</button></td>`; tr.querySelector('button').addEventListener('click', async () => { if (autoAdd && isAutoAddBarcodeEnabled()) { appendItemRow(item, 1, item.sale_price ?? 0, await getSuggestedPurchasePrice(item)); } else { await fillSingleItemFields(item); singleItemCode.value = item.code ?? ''; } productSelectModal.hide(); if (autoAdd && isAutoAddBarcodeEnabled()) refocusCodeInput({ preserveViewport: true }); }); productSelectTableBody.appendChild(tr); }); productSelectModal.show(); }
function isPurchaseCreateShortcutEnabled() { return canCreateInventoryItems && invoiceType === 'purchase'; }
function fillCreateSubcategoryOptions(type) { if (!createItemSubcategory) return; createItemSubcategoryLabel.textContent = type === 'book' ? 'Book Subcategory' : 'Stationery Subcategory'; createItemSubcategory.innerHTML = '<option value="">No subcategory</option>'; (type === 'book' ? bookSubcategories : stationerySubcategories).forEach((subcategory) => { const option = document.createElement('option'); option.value = subcategory.id; option.textContent = subcategory.name; createItemSubcategory.appendChild(option); }); }
function resetCreateItemError() { if (createItemError) { createItemError.textContent = ''; createItemError.classList.add('d-none'); } }
function showCreateItemError(message) { if (createItemError) { createItemError.textContent = message; createItemError.classList.remove('d-none'); } }
function openCreateItemModal(code = '') { if (!isPurchaseCreateShortcutEnabled() || !createItemModal) { setInvoiceStatus('Missing item creation with "." is available for purchase invoices only.', 'default', { autoHide: true }); return; } pendingAntoineBook = null; if (createItemImage) createItemImage.value = ''; resetCreateItemError(); createItemType.disabled = false; createItemType.value = createItemType.value === 'book' ? 'book' : 'stationery'; createItemCode.value = code; createItemName.value = ''; createItemNameLabel.textContent = createItemType.value === 'book' ? 'Book Title' : 'Item Name'; fillCreateSubcategoryOptions(createItemType.value); createItemModal.show(); }
function handleCreateItemShortcut() { if (singleItemCode.value.trim() !== '.') return false; singleItemCode.value = ''; openCreateItemModal(); return true; }
async function submitCreateItem() {
    if (!createItemSubmit || isSubmittingCreateItem) return;
    const isAntoineBook = Boolean(pendingAntoineBook);
    const payload = {
        type: createItemType.value,
        code: createItemCode.value.trim(),
        name: createItemName.value.trim(),
        subcategory_id: createItemSubcategory.value || null,
        sale_price: pendingAntoineBook?.price ?? null,
        description: pendingAntoineBook?.url ? `Antoine source: ${pendingAntoineBook.url}` : null,
        antoine_image_url: pendingAntoineBook?.image || null,
    };
    if (!payload.name) { showCreateItemError('Name is required. Code is optional.'); return; }
    const formData = new FormData();
    Object.entries(payload).forEach(([key, value]) => {
        if (value !== null && value !== undefined) formData.append(key, value);
    });
    if (createItemImage?.files?.[0]) formData.append('image', createItemImage.files[0]);
    isSubmittingCreateItem = true;
    createItemSubmit.disabled = true;
    try {
        const response = await fetch(@json(route('inventory.create-missing-product')), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' },
            body: formData,
        });
        const responseText = await response.text();
        let data = {};
        try { data = responseText ? JSON.parse(responseText) : {}; } catch (error) {}
        if (!response.ok) {
            showCreateItemError(Object.values(data.errors || {}).flat()[0] || data.message || `Unable to create the item (server returned ${response.status}).`);
            return;
        }
        const subcategory = payload.subcategory_id ? createItemSubcategory.options[createItemSubcategory.selectedIndex]?.textContent || '-' : '-';
        const item = { id: data.id, type: data.type, code: data.code || '', desc: data.name, image_url: data.image_url || null, subcategory, remaining_stock: 0, sale_price: Number(data.sale_price || 0), purchase_price: Number(data.purchase_price || 0) };
        itemsDB.push(item);
        cacheItem(item);
        createItemModal.hide();
        appendItemRow(item, 1, item.sale_price, item.purchase_price);
        if (isAntoineBook) setTimeout(() => { const qtyInput = itemsContainer.querySelector('.item-row:last-child .item-qty'); qtyInput?.focus(); qtyInput?.select?.(); }, 0);
        pendingAntoineBook = null;
    } catch (error) { showCreateItemError('Unable to create the item right now.'); }
    finally { isSubmittingCreateItem = false; createItemSubmit.disabled = false; }
}
function createBookFromAntoine(result = {}) { const parsedPrice = Number(result.price); pendingAntoineBook = { ...result, price: Number.isFinite(parsedPrice) && parsedPrice >= 0 && parsedPrice <= 9999999.999 ? parsedPrice : null }; if (createItemImage) createItemImage.value = ''; resetCreateItemError(); createItemType.value = 'book'; createItemType.disabled = true; createItemCode.value = result.barcode || pendingMissingBarcode; createItemName.value = result.title || ''; createItemNameLabel.textContent = 'Book Title'; fillCreateSubcategoryOptions('book'); createItemSubmit.textContent = 'Create Book And Add To Invoice'; antoineInvoiceModal.hide(); setTimeout(() => createItemModal.show(), 180); }
function renderAntoineInvoiceResults(results) { if (!antoineInvoiceResults) return; if (!results.length) { antoineInvoiceResults.innerHTML = '<div class="alert alert-warning mb-0">No Antoine book matched this barcode. <button type="button" class="btn btn-sm btn-warning ms-2" id="antoineCreateManual">Create it manually</button></div>'; document.getElementById('antoineCreateManual')?.addEventListener('click', () => createBookFromAntoine({ barcode: pendingMissingBarcode })); return; } antoineInvoiceResults.innerHTML = `<table class="inv-table"><thead><tr><th>Cover</th><th>Book</th><th>ISBN / Barcode</th><th>Price</th><th></th></tr></thead><tbody>${results.map((item, index) => `<tr><td>${item.image ? `<img src="${escapeHtml(item.image)}" alt="" style="width:52px;height:72px;object-fit:contain;border-radius:6px">` : '-'}</td><td><strong>${escapeHtml(item.title || 'Untitled')}</strong></td><td>${escapeHtml(item.barcode || pendingMissingBarcode)}</td><td>${typeof item.price === 'number' ? Number(item.price).toFixed(3) : '-'}</td><td><button type="button" class="add-btn antoine-invoice-use" data-index="${index}">Use This Book</button></td></tr>`).join('')}</tbody></table>`; antoineInvoiceResults.querySelectorAll('.antoine-invoice-use').forEach((button) => button.addEventListener('click', () => createBookFromAntoine(results[Number(button.dataset.index)]))); }
async function searchMissingBarcodeOnAntoine(barcode) { if (!antoineInvoiceModal) return; pendingMissingBarcode = String(barcode || '').trim(); antoineInvoiceStatus.textContent = `Barcode ${pendingMissingBarcode} is not in your catalog. Searching Antoine...`; antoineInvoiceResults.innerHTML = ''; antoineInvoiceModal.show(); try { const response = await fetch(`${antoineSearchUrl}?scope=search&limit=20&q=${encodeURIComponent(pendingMissingBarcode)}`, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } }); const payload = await response.json(); if (!response.ok) throw new Error(payload.message || 'Antoine lookup failed.'); const results = Array.isArray(payload.results) ? payload.results : []; antoineInvoiceStatus.textContent = results.length ? 'Select a book to create and add it to this invoice.' : 'No Antoine match was found.'; renderAntoineInvoiceResults(results); } catch (error) { antoineInvoiceStatus.textContent = error.message || 'Antoine lookup is unavailable right now.'; renderAntoineInvoiceResults([]); } }
async function searchProduct() {
    if (barcodeAutoAddTimer) { clearTimeout(barcodeAutoAddTimer); barcodeAutoAddTimer = null; }
    const version = ++productSearchVersion;
    if (handleCreateItemShortcut()) return;
    const query = singleItemCode.value.trim();
    if (!query) { resetSingleItemFields(); return; }
    let matches;
    try {
        matches = await fetchProductMatches(query);
    } catch (error) {
        if (version === productSearchVersion) setInvoiceStatus('Product search failed. Please try again.', 'default', { autoHide: true });
        return;
    }
    if (version !== productSearchVersion || singleItemCode.value.trim() !== query) return;
    const exactMatches = matches.filter((item) => item.is_exact_barcode_match === true
        || String(item.code || '').trim().toLowerCase() === query.toLowerCase());
    if (antoineBarcodeMode?.checked && /^\d{8,14}$/.test(query) && !exactMatches.length) {
        resetSingleItemFields();
        await searchMissingBarcodeOnAntoine(query);
        return;
    }
    if (!matches.length) {
        resetSingleItemFields();
        setInvoiceStatus('No products found for that search.', 'default', { autoHide: true });
        return;
    }
    if (isAutoAddBarcodeEnabled() && exactMatches.length === 1) {
        await appendSearchItem(exactMatches[0], query);
        return;
    }
    if (userRole !== 'admin' && isAutoAddBarcodeEnabled()) {
        if (matches.length === 1) { await appendSearchItem(matches[0], query); return; }
        openProductModal(matches, true);
        return;
    }
    if (matches.length === 1) { await fillSingleItemFields(matches[0]); return; }
    openProductModal(matches);
}
function appendItemRow(item, qty, salePrice, purchasePrice) { const unit = getDefaultUnit(item); const index = nextIndex++; const tr = document.createElement('tr'); tr.classList.add('item-row'); tr.dataset.originalQty = '0'; const purchaseCell = `<input type="number" name="items[${index}][purchase_price]" value="${unit.purchase_price ?? purchasePrice ?? 0}" class="item-purchase-price row-input text-end" step="0.0001">`; tr.innerHTML = `<td class="item-description-cell">${renderItemDescriptionCell(item.desc, item.code, index, item.id, item.type, unit.name, unit.multiplier)}</td><td>${item.subcategory}</td><td>${renderRowUnitControl(item, unit.name)}</td><td><input type="number" name="items[${index}][quantity]" value="${qty}" class="item-qty row-input text-center"></td><td>${purchaseCell}</td><td><input type="number" name="items[${index}][sale_price]" value="${unit.sale_price ?? salePrice ?? 0}" class="item-sale-price row-input text-end" step="0.0001"></td><td>${renderRowDiscountInput(index, item.discount ?? 0)}</td><td class="row-total">0.000</td><td><button type="button" class="del-btn remove-item">X</button></td>`; itemsContainer.appendChild(tr); calculateTotals(); refreshOutOfStockNotice(); updateAvailabilityLabel(item); revealInvoiceRow(tr); resetSingleItemFields(); refocusCodeInput({ preserveViewport: true }); }
function appendLocalDraftRow(item) { const rowIndex = nextIndex++; const product = findItem(item.item_id, item.item_type); const qty = Number(item.quantity || 1); const discount = Number(item.discount || 0); const salePrice = Number(item.sale_price || 0); const purchasePrice = Number(item.purchase_price || 0); const unitName = item.unit_name || 'Piece'; const unitMultiplier = Number(item.unit_multiplier || 1); const description = product?.desc ?? item.description ?? 'Unknown Item'; const subcategory = product?.subcategory ?? item.subcategory ?? '-'; const code = product?.code ?? item.code ?? ''; const purchaseCell = `<input type="number" name="items[${rowIndex}][purchase_price]" value="${purchasePrice.toFixed(3)}" class="item-purchase-price row-input text-end" step="0.0001">`; const tr = document.createElement('tr'); tr.classList.add('item-row'); tr.dataset.originalQty = '0'; tr.innerHTML = `<td class="item-description-cell">${renderItemDescriptionCell(description, code, rowIndex, item.item_id, item.item_type, unitName, unitMultiplier)}</td><td>${subcategory}</td><td>${renderRowUnitControl(product, unitName)}</td><td><input type="number" name="items[${rowIndex}][quantity]" value="${qty}" class="item-qty row-input text-center"></td><td>${purchaseCell}</td><td><input type="number" name="items[${rowIndex}][sale_price]" value="${salePrice.toFixed(3)}" class="item-sale-price row-input text-end" step="0.0001"></td><td>${renderRowDiscountInput(rowIndex, discount)}</td><td class="row-total">0.000</td><td><button type="button" class="del-btn remove-item">X</button></td>`; itemsContainer.appendChild(tr); }
function applyLocalInvoiceDraft(draft) { if (!draft) return; if (draft.invoice_type && invoiceTypeSelect) invoiceTypeSelect.value = draft.invoice_type; const customerSelect = document.getElementById('customer_id'); if (draft.customer_id && customerSelect) customerSelect.value = draft.customer_id; if (draft.supplier_id && supplierSelect) supplierSelect.value = draft.supplier_id; applyInvoiceTypeContext(); document.getElementById('accepted_total').value = draft.accepted_total ?? ''; discountInput.value = draft.discount ?? ''; paidInput.value = draft.paid ?? ''; receivedUsdInput.value = draft.received_usd ?? ''; receivedLbpInput.value = draft.received_lbp ?? ''; itemsContainer.innerHTML = ''; nextIndex = 0; (draft.items ?? []).forEach(appendLocalDraftRow); restoreSingleItemDraft(draft.single_item); calculateTotals(); refreshOutOfStockNotice(); refocusCodeInput(); }
function calculateTotals() { let totalUSD = 0; let totalQuantity = 0; document.querySelectorAll('.item-row').forEach((row) => { totalQuantity += parseFloat(row.querySelector('.item-qty')?.value) || 0; const rowTotal = calculateRowNetTotal(row); row.querySelector('.row-total').textContent = rowTotal.toFixed(3); totalUSD += rowTotal; }); document.getElementById('total-item-quantity').textContent = Number.isInteger(totalQuantity) ? totalQuantity.toString() : totalQuantity.toFixed(2).replace(/0+$/, '').replace(/\.$/, ''); InvoiceAcceptedTotal.update(totalUSD, invoiceType); const discount = parseFloat(discountInput.value) || 0; if (discount > 0) totalUSD -= totalUSD * discount / 100; const receivedUsd = parseFloat(receivedUsdInput.value) || 0; const receivedLbp = parseFloat(receivedLbpInput.value) || 0; const receivedTotalUsd = receivedUsd + (receivedLbp / exchangeRate); const appliedPaidUsd = receivedTotalUsd; const changeUSD = 0; const remainingUSD = totalUSD - appliedPaidUsd; paidInput.value = appliedPaidUsd.toFixed(3); paidAppliedInput.value = appliedPaidUsd.toFixed(3); totalInput.value = totalUSD.toFixed(3); totalLBPInput.value = formatLbpDisplay(totalUSD * exchangeRate); remainingInput.value = remainingUSD.toFixed(3); remainingLBPInput.value = formatLbpDisplay(remainingUSD * exchangeRate); changeUsdInput.value = changeUSD.toFixed(3); changeLbpInput.value = formatLbpDisplay(changeUSD * exchangeRate); refreshOutOfStockNotice(); }
searchItemBtn.addEventListener('click', searchProduct);
singleItemCode.addEventListener('keydown', (event) => { if (event.key === '.') { setTimeout(handleCreateItemShortcut, 0); } if (event.key === 'Enter') { event.preventDefault(); if (barcodeAutoAddTimer) { clearTimeout(barcodeAutoAddTimer); barcodeAutoAddTimer = null; } searchProduct(); } });
// Cashier shortcut: pressing the backtick key (beside 1) prepares the barcode field for the next scan.
document.addEventListener('keydown', (event) => {
    if (event.code !== 'Backquote' || event.ctrlKey || event.altKey || event.shiftKey || event.metaKey || document.querySelector('.modal.show')) return;
    event.preventDefault();
    singleItemCode.focus({ preventScroll: true });
    singleItemCode.select();
});
singleItemCode.addEventListener('change', function () { if (handleCreateItemShortcut()) return; if (!isAutoAddBarcodeEnabled() && userRole === 'admin' && this.value.trim() && !singleItemId.value) searchProduct(); });
singleItemCode.addEventListener('blur', function () { if (handleCreateItemShortcut()) return; if (!isAutoAddBarcodeEnabled() && userRole === 'admin' && this.value.trim() && !singleItemId.value) searchProduct(); });
createItemType?.addEventListener('change', function () { createItemNameLabel.textContent = this.value === 'book' ? 'Book Title' : 'Item Name'; fillCreateSubcategoryOptions(this.value); });
createItemSubmit?.addEventListener('click', submitCreateItem);
createItemModalElement?.addEventListener('shown.bs.modal', () => { singleItemCode.removeAttribute('data-barcode-scan-target'); createItemCode.setAttribute('data-barcode-scan-target', ''); setTimeout(() => createItemCode?.focus(), 120); });
createItemModalElement?.addEventListener('hidden.bs.modal', () => { createItemCode.removeAttribute('data-barcode-scan-target'); singleItemCode.setAttribute('data-barcode-scan-target', ''); createItemType.disabled = false; createItemSubmit.textContent = 'Create Item And Add To Invoice'; if (!isSubmittingCreateItem) pendingAntoineBook = null; });
singleItemCode.addEventListener('input', () => {
    if (barcodeAutoAddTimer) { clearTimeout(barcodeAutoAddTimer); barcodeAutoAddTimer = null; }
    const version = ++productSearchVersion;
    singleItemId.value = '';
    delete singleItemId.dataset.itemType;
    if (handleCreateItemShortcut() || !isAutoAddBarcodeEnabled()) return;
    const scannedCode = singleItemCode.value.trim();
    if (!scannedCode) return;
    barcodeAutoAddTimer = window.setTimeout(async () => {
        barcodeAutoAddTimer = null;
        try {
            const matches = await fetchProductMatches(scannedCode);
            if (version !== productSearchVersion || !isAutoAddBarcodeEnabled() || singleItemCode.value.trim() !== scannedCode) return;
            const exact = matches.filter((item) => item.is_exact_barcode_match === true
                || String(item.code || '').trim().toLowerCase() === scannedCode.toLowerCase());
            if (exact.length === 1) await appendSearchItem(exact[0], scannedCode);
        } catch (error) {
            // A manual search reports errors; transient scanner lookups can be retried.
        }
    }, 180);
});
autoAddBarcode?.addEventListener('change', applyAutoAddBarcodeMode);
addItemBtn.addEventListener('click', () => { const item = findItem(singleItemId.value, singleItemId.dataset.itemType || null); if (!item) return; const qty = parseFloat(singleItemQty.value) || 1; appendItemRow(item, qty, parseFloat(singleItemSalePrice.value) || 0, parseFloat(singleItemPurchasePrice.value) || 0); });
document.addEventListener('click', (event) => { const button = event.target.closest('.remove-item'); if (!button) return; button.closest('.item-row')?.remove(); calculateTotals(); refreshOutOfStockNotice(); });
document.addEventListener('change', (event) => {
    if (!event.target.classList.contains('row-unit-select')) return;
    const row = event.target.closest('.item-row');
    const option = event.target.options[event.target.selectedIndex];
    const unitName = row?.querySelector('input[name$="[unit_name]"]');
    const unitMultiplier = row?.querySelector('input[name$="[unit_multiplier]"]');
    const salePrice = row?.querySelector('.item-sale-price');
    const purchasePrice = row?.querySelector('.item-purchase-price');
    if (unitName) unitName.value = option?.value || 'Piece';
    if (unitMultiplier) unitMultiplier.value = Math.max(Number(option?.dataset.multiplier || 1), 1);
    if (salePrice && option?.dataset.salePrice !== '') salePrice.value = Number(option.dataset.salePrice || 0).toFixed(3);
    if (purchasePrice && option?.dataset.purchasePrice !== '') purchasePrice.value = Number(option.dataset.purchasePrice || 0).toFixed(3);
    calculateTotals();
    refreshOutOfStockNotice();
});
document.addEventListener('input', (event) => { if (event.target.classList.contains('item-qty') || event.target.classList.contains('item-sale-price') || event.target.classList.contains('item-purchase-price') || event.target.classList.contains('item-discount') || event.target === discountInput || event.target === receivedUsdInput || event.target === receivedLbpInput) calculateTotals(); });
function applyInvoiceTypeContext() {
    invoiceType = invoiceTypeSelect?.value || invoiceType;
    isSaleContext = invoiceType === 'sale' || invoiceType === 'sale_return';
    isPurchaseReturnContext = invoiceType === 'purchase_return';
    invoiceForm?.classList.toggle('sale-context', isSaleContext);
    const customerField = document.getElementById('customer_field');
    const supplierField = document.getElementById('supplier_field');
    const customerSelect = document.getElementById('customer_id');
    if (customerField) customerField.hidden = !isSaleContext;
    if (supplierField) supplierField.hidden = isSaleContext;
    if (customerSelect) customerSelect.disabled = !isSaleContext;
    if (supplierSelect) supplierSelect.disabled = isSaleContext;
    singleItemPurchasePrice.readOnly = isSaleContext;
    singleItemPurchasePrice.classList.toggle('field-static', isSaleContext);
    if (isSaleContext) singleItemPurchasePrice.value = '';
    document.querySelectorAll('.item-row').forEach((row) => {
        const purchasePrice = row.querySelector('.item-purchase-price');
        const placeholder = row.querySelector('.purchase-price-placeholder');
        if (purchasePrice) purchasePrice.hidden = isSaleContext;
        if (placeholder) placeholder.hidden = !isSaleContext;
    });
    calculateTotals();
    refreshOutOfStockNotice();
}
invoiceTypeSelect?.addEventListener('change', applyInvoiceTypeContext);
applyInvoiceTypeContext();
calculateTotals();
refreshOutOfStockNotice();
const localDraft = loadInvoiceDraft();
if (hasInvoiceDraftContent(localDraft) && !hasInvoiceErrors) { invoiceDraftPrompt.hidden = false; restoreInvoiceDraftBtn?.addEventListener('click', function (event) { event.preventDefault(); event.stopPropagation(); applyLocalInvoiceDraft(localDraft); hideInvoiceDraftPrompt(); setInvoiceStatus('Invoice draft restored successfully.', 'success', { autoHide: true, duration: 3200 }); }, { once: true }); discardInvoiceDraftBtn?.addEventListener('click', function (event) { event.preventDefault(); event.stopPropagation(); clearInvoiceDraft(); hideInvoiceDraftPrompt(); setInvoiceStatus('Saved invoice draft was discarded.', 'default', { autoHide: true, duration: 2600 }); refocusCodeInput(); }, { once: true }); }
if (hasInvoiceErrors) { setInvoiceStatus('Your previous invoice entries were restored after the form error.', 'success', { autoHide: true, duration: 3600 }); }
invoiceForm?.addEventListener('input', function () { queueInvoiceDraftSave(); });
invoiceForm?.addEventListener('change', function () { queueInvoiceDraftSave(); });
if (!navigator.onLine) { setInvoiceStatus('Connection lost. Your invoice draft will stay saved on this device until you reconnect.', 'offline'); }
window.addEventListener('offline', function () { setInvoiceStatus('Connection lost. Your invoice draft will stay saved on this device until you reconnect.', 'offline'); });
window.addEventListener('online', function () { setInvoiceStatus('Connection restored. You can keep working and save when ready.', 'success', { autoHide: true, duration: 3200 }); });
if (flashSuccessMessage) { clearInvoiceDraft(); setInvoiceStatus(flashSuccessMessage, 'success', { autoHide: true, duration: 3200 }); }
window.addEventListener('beforeunload', function () { if (!isInvoiceSubmitting) persistInvoiceDraftNow(); });
document.getElementById('invoiceForm').addEventListener('submit', function () { const allowInput = document.getElementById('allow_out_of_stock'); allowInput.value = getSaleShortages().length ? '1' : '0'; isInvoiceSubmitting = true; if (invoiceDraftSaveTimer) { clearTimeout(invoiceDraftSaveTimer); invoiceDraftSaveTimer = null; } });
</script>
@endsection
