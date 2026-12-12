@extends('layouts.app')

@section('content')
@php
    $oldFormContext = old('form_context');
    $rawOldItems = collect(old('items', []))
        ->filter(fn ($item) => in_array($item['type'] ?? null, ['book', 'stationery'], true) && filled($item['id'] ?? null))
        ->values();

    $oldBookIds = $rawOldItems->where('type', 'book')->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values();
    $oldStationeryIds = $rawOldItems->where('type', 'stationery')->pluck('id')->map(fn ($id) => (int) $id)->filter()->unique()->values();

    $oldBooks = \App\Models\Book::whereIn('id', $oldBookIds)->get(['id', 'title', 'code', 'sale_price', 'purchase_price'])->keyBy('id');
    $oldStationeries = \App\Models\Stationery::whereIn('id', $oldStationeryIds)->get(['id', 'name', 'code', 'sale_price', 'purchase_price'])->keyBy('id');

    $hydratedOldItems = $rawOldItems->map(function ($item) use ($oldBooks, $oldStationeries) {
        $type = $item['type'];
        $id = (int) $item['id'];
        $product = $type === 'book' ? $oldBooks->get($id) : $oldStationeries->get($id);

        return [
            'id' => $id,
            'type' => $type,
            'name' => $type === 'book' ? ($product?->title ?? 'Unknown Book') : ($product?->name ?? 'Unknown Item'),
            'code' => $product?->code ?? '',
            'quantity' => $item['quantity'] ?? 1,
            'sale_price' => $item['sale_price'] ?? ($product?->sale_price ?? ''),
            'purchase_price' => $item['purchase_price'] ?? ($product?->purchase_price ?? ''),
        ];
    })->values();

    $manualOldItems = $oldFormContext === 'manual_count' ? $hydratedOldItems : collect();
    $deliveryOldItems = $oldFormContext === 'supplier_delivery' ? $hydratedOldItems : collect();
@endphp
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1100px;">

        <div class="reports-header no-print">
            <div>
                <div class="reports-kicker">STOCK AUDIT</div>
                <h1 class="reports-title">Inventory Count</h1>
                <p class="reports-copy">Perform physical stock verification, send user requests to admin for approval, and route approved inventory sessions into purchase invoices.</p>
            </div>
            <div>
                <a href="{{ route('dashboard') }}" class="reports-back">Back to Dashboard</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert custom-alert d-flex align-items-center mb-4">
                <span class="me-2">OK</span> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div id="inventoryStatusBanner" class="inventory-status-banner" hidden></div>
        <div id="inventoryDraftPrompt" class="inventory-draft-prompt" hidden>
            <div class="inventory-draft-prompt-copy">
                Unsaved inventory data was found on this device. Restore your last saved draft?
            </div>
            <div class="inventory-draft-prompt-actions">
                <button type="button" id="restoreInventoryDraftBtn" class="action-btn btn-primary-glass px-3 py-2">Restore Draft</button>
                <button type="button" id="discardInventoryDraftBtn" class="action-btn btn-outline-glass px-3 py-2">Discard Draft</button>
            </div>
        </div>

        <div class="report-section-card inventory-panel inventory-panel-import mb-4">
            <div class="panel-header d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                    <div class="field-label mb-2">Excel Import</div>
                    <h3 class="panel-title">Upload coded stock rows</h3>
                    <p class="reports-copy mb-0">
                        Upload an `.xlsx` or `.csv` file with `code` and `quantity` columns.
                        @if(Auth::user()->role === 'admin')
                            Admin uploads open directly into a purchase invoice draft.
                        @else
                            User uploads wait for admin approval before a purchase invoice can be created.
                        @endif
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('inventory.import', request()->query()) }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="field-label">Import Date</label>
                    <input type="date" name="date" class="inv-input" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-7">
                    <label class="field-label">Excel / CSV File</label>
                    <input type="file" name="import_file" class="inv-input" accept=".xlsx,.csv,.txt" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="action-btn btn-primary-glass w-100">Upload</button>
                </div>
            </form>
        </div>

        <div class="row g-4">
            @if($canReceiveSupplierDeliveries)
            <div class="col-lg-12">
                <div class="report-section-card inventory-panel inventory-panel-delivery">
                    <div class="panel-header d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                        <div>
                            <div class="field-label mb-2">Supplier Delivery</div>
                            <h3 class="panel-title">Verify delivered items before purchase invoice</h3>
                            <p class="reports-copy mb-0">
                                Use this section when a supplier delivers products with their own invoice. Check every delivered item and quantity first, then transform the verified delivery into a purchase invoice draft.
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('inventory.store-supplier-delivery', request()->query()) }}" id="supplierDeliveryForm">
                        @csrf
                        <input type="hidden" name="form_context" value="supplier_delivery">

                        <div class="row g-3 mb-4 align-items-end">
                            <div class="col-md-3">
                                <label class="field-label">Delivery Date</label>
                                <input type="date" id="deliveryDateInput" name="date" class="inv-input" value="{{ old('form_context') === 'supplier_delivery' ? old('date', date('Y-m-d')) : date('Y-m-d') }}">
                            </div>
                            <div class="col-md-5">
                                <label class="field-label">Supplier</label>
                                <select name="supplier_id" class="inv-input" required>
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                                        <option value="{{ $supplier->id }}" @selected(old('form_context') === 'supplier_delivery' && (string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="field-label">Supplier Invoice / Reference</label>
                                <input type="text" name="delivery_reference" class="inv-input" placeholder="Invoice number or delivery note" value="{{ old('form_context') === 'supplier_delivery' ? old('delivery_reference') : '' }}">
                            </div>
                            <div class="col-12 position-relative">
                                <label class="field-label">Search Delivered Product (Name or Code)</label>
                                <div class="d-flex gap-2">
                                    <input type="text" id="deliveryProductSearch" class="inv-input" placeholder="Type any word from the delivered product name or scan/search by code..." autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input>
                                    <button type="button" id="deliveryScanBarcodeBtn" class="icon-btn" title="Scan Barcode">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="3" width="7" height="7"/>
                                            <rect x="14" y="3" width="7" height="7"/>
                                            <rect x="3" y="14" width="7" height="7"/>
                                            <path d="M14 14h3v3m0 4h4v-4m-4 0h-3"/>
                                        </svg>
                                    </button>
                                </div>
                                <div class="search-meta">Verify the supplier delivery line by line. After approval, this session opens as a purchase invoice draft with the same checked quantities.</div>
                                <ul id="deliveryProductDropdown" class="glass-dropdown"></ul>
                            </div>
                        </div>

                        <div class="table-responsive mb-4">
                            <table class="report-table" id="deliveryItemsTable">
                                <thead>
                                    <tr>
                                        <th>Delivered Product</th>
                                        <th width="220" class="text-center">Verified Delivery Qty</th>
                                        <th width="170" class="text-center">Sale Price</th>
                                        <th width="170" class="text-center">Purchase Price</th>
                                        <th width="80" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        <button class="action-btn btn-primary-glass w-100 py-3">
                            Save Supplier Delivery Check
                        </button>
                    </form>
                </div>
            </div>
            @endif

            <div class="col-lg-12">
                <div class="report-section-card inventory-panel inventory-panel-manual">
                    <div class="mb-4">
                        <div class="field-label mb-2">Inventory Audit</div>
                        <h3 class="panel-title">Manual stock audit count</h3>
                        <p class="reports-copy mb-0">Use this section for physical stock audits and count verification that is separate from supplier deliveries.</p>
                    </div>

                    <form method="POST" action="{{ route('inventory.store', request()->query()) }}" id="manualInventoryForm">
                        @csrf
                        <input type="hidden" name="form_context" value="manual_count">

                        <div class="row g-3 mb-4 align-items-end">
                            <div class="col-md-3">
                                <label class="field-label">Audit Date</label>
                                <input type="text" id="manualAuditDateDisplay" class="inv-input opacity-75" value="{{ old('form_context') === 'manual_count' ? old('date', date('Y-m-d')) : date('Y-m-d') }}" readonly>
                                <input type="hidden" id="manualAuditDateInput" name="date" value="{{ old('form_context') === 'manual_count' ? old('date', date('Y-m-d')) : date('Y-m-d') }}">
                            </div>
                            <div class="col-md-9 position-relative">
                                <label class="field-label">Search Product (Name or Code)</label>
                                <div class="d-flex gap-2">
                                    <input type="text" id="productSearch" class="inv-input" placeholder="Type any word from the product name or scan/search by code..." autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input>
                                    <button type="button" id="scanBarcodeBtn" class="icon-btn" title="Scan Barcode">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="3" width="7" height="7"/>
                                            <rect x="14" y="3" width="7" height="7"/>
                                            <rect x="3" y="14" width="7" height="7"/>
                                            <path d="M14 14h3v3m0 4h4v-4m-4 0h-3"/>
                                        </svg>
                                    </button>
                                </div>
                                <div id="searchMeta" class="search-meta">Search by any word in the item name or by barcode/code. If several items match, pick the correct one from the list.</div>
                                <ul id="productDropdown" class="glass-dropdown"></ul>
                            </div>
                        </div>

                        <div class="table-responsive mb-4">
                            <table class="report-table" id="itemsTable">
                                <thead>
                                    <tr>
                                        <th>Product Details</th>
                                        <th width="200" class="text-center">Physical Count</th>
                                        <th width="170" class="text-center">Sale Price</th>
                                        <th width="170" class="text-center">Purchase Price</th>
                                        <th width="80" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        <button class="action-btn btn-blue-glass w-100 py-3">
                            Save Manual Inventory Session
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-12">
                <div class="report-section-card inventory-panel inventory-panel-history mt-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                        <div>
                            <span class="field-label mb-2 d-inline-block">Historical Audit Sessions</span>
                            <h3 class="panel-title mb-0">Review submitted counts and approval activity</h3>
                        </div>
                        @if($sessions->isNotEmpty())
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="selectAllSessionsBtn" class="action-btn btn-outline-glass px-3 py-2">Select All</button>
                                <form method="POST" action="{{ route('inventory.destroy-selected', request()->query()) }}" id="deleteSelectedSessionsForm" data-confirm="Delete the selected inventory sessions?" data-confirm-title="Delete Selected Sessions" data-confirm-button="Delete">
                                    @csrf
                                    <div id="selectedSessionsContainer"></div>
                                    <button type="submit" class="action-btn btn-danger-glass px-3 py-2">Delete Selected</button>
                                </form>
                                <form method="POST" action="{{ route('inventory.destroy-all', request()->query()) }}" data-confirm="Delete all historical inventory sessions in one action?" data-confirm-title="Delete All Sessions" data-confirm-button="Delete All">
                                    @csrf
                                    <button type="submit" class="action-btn btn-danger-glass px-3 py-2">Delete All</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <form method="GET" class="row g-3 align-items-end mb-4">
                        @if(Auth::user()->role === 'admin')
                            <div class="col-md-4">
                                <label class="field-label">User</label>
                                <select name="user_id" class="inv-input">
                                    <option value="">All Users</option>
                                    @foreach($sessionUsers as $sessionUser)
                                        <option value="{{ $sessionUser->id }}" @selected((int) $selectedUserId === (int) $sessionUser->id)>
                                            {{ $sessionUser->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <label class="field-label">Approval Status</label>
                            <select name="approval_status" class="inv-input">
                                <option value="">All Statuses</option>
                                <option value="pending_approval" @selected($selectedStatus === 'pending_approval')>Pending Approval</option>
                                <option value="approved" @selected($selectedStatus === 'approved')>Approved</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="action-btn btn-outline-glass flex-grow-1">Filter Sessions</button>
                            <a href="{{ route('inventory.index') }}" class="action-btn btn-dark-glass">Reset</a>
                        </div>
                    </form>

                    @if($sessions->isEmpty())
                        <p class="text-small">No previous sessions found.</p>
                    @else
                        <div class="glass-accordion" id="sessionDaysAccordion">
                            @foreach($sessionGroups as $dayGroup)
                                <div class="accordion-item inventory-day-card bg-transparent border-0 mb-3">
                                    <h2 class="accordion-header">
                                        <button
                                            class="accordion-button collapsed d-flex justify-content-between inventory-day-toggle"
                                            type="button"
                                            data-day-toggle="#dayGroup{{ \Illuminate\Support\Str::slug($dayGroup->key) }}"
                                            aria-expanded="false"
                                            aria-controls="dayGroup{{ \Illuminate\Support\Str::slug($dayGroup->key) }}"
                                        >
                                            <div class="inventory-session-summary w-100 pe-3">
                                                <div class="inventory-session-main">
                                                    <span class="d-flex align-items-center gap-2 text-white inventory-session-date">
                                                        <span>{{ $dayGroup->label }}</span>
                                                    </span>
                                                    <div class="inventory-session-meta">
                                                        <span class="session-pill">{{ $dayGroup->count }} Sessions</span>
                                                        <span class="session-pill">
                                                            {{ $dayGroup->sessions->sum(fn ($session) => $session->items->count()) }} Items Counted
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="dayGroup{{ \Illuminate\Support\Str::slug($dayGroup->key) }}" class="inventory-day-panel" hidden>
                                        <div class="accordion-body px-0 pt-3">
                                            <div class="glass-accordion inventory-day-sessions" id="sessionsAccordion{{ \Illuminate\Support\Str::slug($dayGroup->key) }}">
                                                @foreach($dayGroup->sessions as $session)
                                                    <div class="accordion-item inventory-session-card bg-transparent border-0 mb-3">
                                                        <h2 class="accordion-header">
                                                            <button
                                                                class="accordion-button collapsed d-flex justify-content-between inventory-session-toggle"
                                                                type="button"
                                                                data-session-toggle="#collapse{{ $session->id }}"
                                                                aria-expanded="false"
                                                                aria-controls="collapse{{ $session->id }}"
                                                            >
                                                                <div class="inventory-session-summary w-100 pe-3">
                                                                    <div class="inventory-session-main">
                                                                        <span class="d-flex align-items-center gap-2 text-white inventory-session-date">
                                                                        <input type="checkbox" class="session-selector form-check-input m-0" value="{{ $session->id }}" onclick="event.stopPropagation();">
                                                                        <span>{{ optional($session->recorded_at ?? $session->created_at)->format('Y-m-d H:i') ?? $session->date }}</span>
                                                                        </span>
                                                                        <div class="inventory-session-meta">
                                                                            <span class="session-pill">{{ $session->items->count() }} Items</span>
                                                                            <span class="session-pill">{{ $session->user->name ?? ($session->items->first()?->user?->name ?? 'System') }}</span>
                                                                            <span class="session-pill">{{ strtoupper(str_replace('_', ' ', $session->source ?? 'manual_count')) }}</span>
                                                                            <span class="session-pill session-pill-status">{{ strtoupper(str_replace('_', ' ', $session->status ?? 'approved')) }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </button>
                                                        </h2>
                                                        <div id="collapse{{ $session->id }}" class="inventory-session-panel" hidden>
                                                            <div class="accordion-body px-0 pt-3">
                                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3 px-2">
                                                                    <div class="small text-white inventory-session-details">
                                                                        @if($session->supplier)
                                                                            Supplier: {{ $session->supplier->name }} /
                                                                        @endif
                                                                        @if($session->delivery_reference)
                                                                            Ref: {{ $session->delivery_reference }} /
                                                                        @endif
                                                                        @if($session->import_file_name)
                                                                            File: {{ $session->import_file_name }} /
                                                                        @endif
                                                                        @if($session->approver)
                                                                            Approved By: {{ $session->approver->name }} /
                                                                        @endif
                                                                        Created: {{ $session->created_at->format('Y-m-d H:i') }}
                                                                    </div>
                                                                    <div class="d-flex gap-2 flex-wrap inventory-session-actions">
                                                                        <a href="{{ route('inventory.show', array_merge(['session' => $session], request()->query())) }}" class="action-btn btn-blue-glass px-3 py-2 crud-icon-action" title="View" aria-label="View">
                                                                            <i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">View</span>
                                                                        </a>
                                                                        @if(Auth::user()->role === 'admin' && ($session->status ?? '') === 'pending_approval')
                                                                            <form method="POST" action="{{ route('inventory.approve', array_merge(['session' => $session], request()->query())) }}">
                                                                                @csrf
                                                                                <button type="submit" class="action-btn btn-primary-glass px-3 py-2">Approve Request</button>
                                                                            </form>
                                                                        @elseif(Auth::user()->role === 'admin' && ($session->status ?? '') === 'approved' && in_array($session->source ?? '', ['excel_import', 'manual_count', 'supplier_delivery'], true))
                                                                            <a href="{{ route('invoices.create', ['inventory_session_id' => $session->id]) }}" class="action-btn btn-primary-glass px-3 py-2">
                                                                                Reopen Purchase Draft
                                                                            </a>
                                                                        @endif
                                                                        <form method="POST" action="{{ route('inventory.destroy', array_merge(['session' => $session], request()->query())) }}" data-confirm="Delete this inventory session?" data-confirm-title="Delete Session" data-confirm-button="Delete">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" class="action-btn btn-danger-glass px-3 py-2 crud-icon-action" title="Delete" aria-label="Delete">
                                                                                <i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                </div>
                                                                <table class="report-table table-sm">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>Item</th>
                                                                            <th class="text-center">Category</th>
                                                                            <th class="text-center">Quantity</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @foreach($session->items as $item)
                                                                            <tr>
                                                                                <td class="text-white small">{{ $item->display_name }}</td>
                                                                                <td class="text-center"><span class="badge-pill">{{ ucfirst($item->item_type) }}</span></td>
                                                                                <td class="text-center text-blue fw-bold">{{ $item->quantity }}</td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content inv-modal">
            <div class="modal-header inv-modal-header">
                <h6 class="modal-title">Scan Barcode</h6>
                <button type="button" class="inv-modal-close" data-bs-dismiss="modal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body p-3">
                <div id="scannerStatus" class="scanner-status mb-3">Camera is ready to start.</div>
                <div id="scannerReader" class="scanner-reader"></div>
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
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="search-meta mb-3">Create the missing item now. The code is optional here, so you can leave it empty and generate it later from Label Studio. Admin will still get a reminder for items missing codes.</div>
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
                        <label class="field-label">Code <span class="text">(optional)</span></label>
                        <input type="text" id="createItemCode" class="inv-input" placeholder="Leave empty to generate later in Label Studio" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-capture-only>
                    </div>
                    <div class="col-12">
                        <label class="field-label" id="createItemNameLabel">Item Name</label>
                        <input type="text" id="createItemName" class="inv-input" placeholder="Enter the new item name">
                    </div>
                    <div class="col-12">
                        <label class="field-label">Subcategory</label>
                        <select id="createItemSubcategory" class="inv-input"></select>
                    </div>
                    <div class="col-12">
                        <button type="button" id="createItemSubmit" class="action-btn btn-primary-glass w-100">Create Item And Add To Count</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endcan

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    min-height: 100dvh;
    background: linear-gradient(150deg, #081018 0%, #0f172a 100%);
    position: relative; overflow: visible; color: #f8fafc; font-family: 'DM Mono', monospace;
}
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.1; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #10b981; right: -100px; top: -100px; }
.reports-spot-two { width: 500px; height: 500px; background: #3b82f6; left: -100px; bottom: -100px; }

.report-section-card {
    background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; padding: 32px; overflow: visible;
    box-shadow: 0 24px 70px rgba(2, 6, 23, 0.22);
}
.field-label { display: block; font-size: 0.65rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.15em; }
.panel-header { padding-bottom: 18px; border-bottom: 1px solid rgba(255,255,255,0.08); }
.panel-title {
    font-family: 'Syne', sans-serif;
    font-size: 1.45rem;
    line-height: 1.15;
    margin: 0 0 8px;
    color: #f8fafc;
}
.inventory-panel {
    position: relative;
    overflow: hidden;
}
.inventory-panel::before {
    content: "";
    position: absolute;
    inset: 0 auto auto 0;
    width: 100%;
    height: 1px;
    background: linear-gradient(90deg, rgba(255,255,255,0.22), transparent 70%);
    pointer-events: none;
}
.inventory-panel-import {
    background:
        radial-gradient(circle at top right, rgba(59, 130, 246, 0.14), transparent 30%),
        rgba(30, 41, 59, 0.4);
}
.inventory-panel-delivery {
    background:
        radial-gradient(circle at top right, rgba(16, 185, 129, 0.16), transparent 28%),
        rgba(30, 41, 59, 0.4);
}
.inventory-panel-manual {
    background:
        radial-gradient(circle at top right, rgba(14, 165, 233, 0.14), transparent 28%),
        rgba(30, 41, 59, 0.4);
}
.inventory-panel-history {
    background:
        radial-gradient(circle at top right, rgba(99, 102, 241, 0.14), transparent 28%),
        rgba(30, 41, 59, 0.4);
}

.inv-input {
    width: 100%; background: #0f172a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px; color: #f8fafc; padding: 12px; font-size: 0.9rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #3b82f6; background: #1e293b; }

.report-table { width: 100%; border-collapse: collapse; }
.report-table th { padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 0.65rem; color: #64748b; text-transform: uppercase; }
.report-table td { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); }

.glass-dropdown {
    position: absolute; width: 100%; background: #1e293b; border: 1px solid #334155;
    border-radius: 12px; list-style: none; padding: 0; margin-top: 5px;
    max-height: 250px; overflow-y: auto; z-index: 1000; display: none;
}
.glass-dropdown li { padding: 12px 16px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; font-size: 0.85rem; }
.glass-dropdown li:hover, .glass-dropdown li.active { background: #334155; color: #3b82f6; }
.search-meta { margin-top: 10px; color: #94a3b8; font-size: 0.78rem; line-height: 1.5; }

.glass-accordion .accordion-button {
    background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);
    color: #fff; border-radius: 18px !important; padding: 18px; box-shadow: none;
}
.glass-accordion .accordion-button:not(.collapsed) { background: rgba(59, 130, 246, 0.1); border-color: #3b82f6; }
.glass-accordion .accordion-button::after { filter: invert(1); }
.glass-accordion .accordion-item { overflow: visible; }
.glass-accordion .accordion-collapse { overflow: visible; }
.glass-accordion .accordion-body { overflow: visible; }
.glass-accordion { overflow: visible; }
.glass-accordion .accordion-header { overflow: visible; }
.glass-accordion .accordion-button { position: relative; z-index: 1; }
.inventory-session-panel {
    padding-top: 14px;
}
.inventory-day-panel {
    padding-top: 14px;
}
.inventory-day-toggle.collapsed::after {
    transform: rotate(0deg);
}
.inventory-day-toggle::after {
    transition: transform 0.2s ease;
}
.inventory-day-toggle:not(.collapsed)::after {
    transform: rotate(180deg);
}
.inventory-session-toggle.collapsed::after {
    transform: rotate(0deg);
}
.inventory-session-toggle::after {
    transition: transform 0.2s ease;
}
.inventory-session-toggle:not(.collapsed)::after {
    transform: rotate(180deg);
}
.inventory-session-card {
    border-radius: 20px;
    padding: 6px;
    background: rgba(15, 23, 42, 0.42);
    border: 1px solid rgba(255,255,255,0.06);
}
.inventory-session-summary {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.inventory-session-main {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.inventory-session-date {
    font-family: 'Syne', sans-serif;
    font-size: 1.02rem;
    letter-spacing: 0.02em;
}
.inventory-session-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.session-pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 10px;
    border-radius: 999px;
    background: rgba(148, 163, 184, 0.12);
    border: 1px solid rgba(148, 163, 184, 0.16);
    color: #dbeafe;
    font-size: 0.7rem;
    line-height: 1;
}
.session-pill-status {
    background: rgba(59, 130, 246, 0.14);
    border-color: rgba(59, 130, 246, 0.22);
    color: #93c5fd;
}
.inventory-session-details {
    line-height: 1.7;
    color: #cbd5e1;
}
.inventory-session-actions .action-btn {
    min-height: 42px;
}

.action-btn { border: none; border-radius: 12px; padding: 12px 20px; font-weight: 600; transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
.action-btn { touch-action: manipulation; }
.btn-primary-glass { background: #10b981; color: #081018; }
.btn-blue-glass { background: #3b82f6; color: #fff; }
.btn-outline-glass { background: rgba(15, 23, 42, 0.55); color: #e2e8f0; border: 1px solid rgba(148, 163, 184, 0.25); }
.btn-danger-glass { background: rgba(127, 29, 29, 0.85); color: #fee2e2; border: 1px solid rgba(248, 113, 113, 0.25); }
.icon-btn {
    width: 48px; min-width: 48px; height: 48px; border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.1); background: #0f172a; color: #f8fafc;
    display: inline-flex; align-items: center; justify-content: center; transition: 0.2s;
}
.icon-btn:hover { background: #1e293b; border-color: rgba(59, 130, 246, 0.45); color: #3b82f6; }

.badge-pill { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 999px; font-size: 0.7rem; color: #94a3b8; }
.text-blue { color: #3b82f6; }
.custom-alert { background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; border-radius: 12px; }
.inventory-status-banner,
.inventory-draft-prompt {
    margin-bottom: 18px;
    border-radius: 16px;
    border: 1px solid rgba(255,255,255,0.08);
    padding: 14px 16px;
    backdrop-filter: blur(12px);
}
.inventory-status-banner {
    background: rgba(15, 23, 42, 0.72);
    color: #dbeafe;
}
.inventory-status-banner.is-offline {
    background: rgba(127, 29, 29, 0.38);
    border-color: rgba(248, 113, 113, 0.28);
    color: #fecaca;
}
.inventory-status-banner.is-success {
    background: rgba(6, 95, 70, 0.35);
    border-color: rgba(16, 185, 129, 0.24);
    color: #d1fae5;
}
.inventory-draft-prompt {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    background: rgba(30, 41, 59, 0.72);
    color: #e2e8f0;
}
.inventory-draft-prompt-copy {
    line-height: 1.6;
}
.inventory-draft-prompt-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.inventory-duplicate-hint {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 8px;
    padding: 6px 10px;
    border-radius: 999px;
    background: rgba(245, 158, 11, 0.14);
    border: 1px solid rgba(245, 158, 11, 0.28);
    color: #fde68a;
    font-size: 0.68rem;
    line-height: 1;
}

.reports-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
.reports-kicker { color: #10b981; font-size: 0.7rem; letter-spacing: 0.2em; margin-bottom: 8px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.2rem; margin: 0; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; max-width: 620px; }
.reports-back { text-decoration: none; color: #94a3b8; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem; }
.scanner-status { color: #94a3b8; font-size: 0.82rem; }
.scanner-reader { overflow: hidden; border-radius: 16px; background: #020617; }
.scanner-reader video {
    display: block;
    width: 100%;
    border-radius: 16px;
    transform: translateZ(0);
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
}
.inv-modal { background: #111827; border: 1px solid rgba(255,255,255,0.08); border-radius: 18px; color: #f8fafc; }
.inv-modal-header { border-bottom: 1px solid rgba(255,255,255,0.06); padding: 16px 18px; }
.inv-modal-close {
    border: 0; background: transparent; color: #94a3b8; width: 34px; height: 34px;
    display: inline-flex; align-items: center; justify-content: center; border-radius: 10px;
}
.inv-modal-close:hover { background: rgba(255,255,255,0.06); color: #fff; }

@media (max-width: 991px) {
    .reports-shell .container {
        max-width: 100% !important;
        padding-left: 18px;
        padding-right: 18px;
    }

    .report-section-card {
        padding: 24px;
    }

    .reports-header {
        gap: 16px;
    }

    .inventory-session-actions {
        width: 100%;
    }
}

@media (hover: none) and (pointer: coarse), (max-width: 767px) {
    .reports-shell {
        background: #0b1220;
    }

    .reports-spot {
        display: none;
    }

    .report-section-card,
    .inventory-status-banner,
    .inventory-draft-prompt {
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
        background: rgba(15, 23, 42, 0.92);
    }

    .action-btn,
    .icon-btn,
    .inventory-session-toggle::after {
        transition: none;
    }

    .report-section-card,
    .inventory-panel,
    .scanner-reader,
    .scanner-reader video,
    .glass-dropdown,
    .modal-content {
        transform: translateZ(0);
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }
}

@media (max-width: 767px) {
    .reports-header {
        flex-direction: column;
        align-items: stretch;
    }

    .reports-title {
        font-size: 1.8rem;
    }

    .reports-copy {
        font-size: 0.84rem;
    }

    .panel-title {
        font-size: 1.18rem;
    }

    .report-section-card {
        padding: 18px;
        border-radius: 20px;
    }

    .panel-header {
        padding-bottom: 14px;
    }

    .action-btn,
    .icon-btn,
    .reports-back {
        width: 100%;
    }

    .inventory-draft-prompt {
        flex-direction: column;
        align-items: stretch;
    }

    .inventory-draft-prompt-actions {
        width: 100%;
        display: grid;
        grid-template-columns: 1fr;
    }

    .inventory-session-toggle {
        padding: 16px 14px !important;
    }

    .inventory-session-date {
        font-size: 0.95rem;
    }

    .session-pill {
        font-size: 0.66rem;
    }

    .inventory-session-actions {
        display: grid !important;
        grid-template-columns: 1fr;
    }

    .inventory-session-actions form,
    .inventory-session-actions a {
        width: 100%;
    }

    #itemsTable,
    #deliveryItemsTable {
        min-width: 0;
    }

    #itemsTable thead,
    #deliveryItemsTable thead {
        display: none;
    }

    #itemsTable tbody,
    #deliveryItemsTable tbody {
        display: grid;
        gap: 14px;
    }

    #itemsTable tbody tr,
    #deliveryItemsTable tbody tr {
        display: grid;
        gap: 10px;
        padding: 14px;
        border-radius: 18px;
        border: 1px solid rgba(255,255,255,0.08);
        background: rgba(15, 23, 42, 0.5);
    }

    #itemsTable tbody td,
    #deliveryItemsTable tbody td {
        display: block;
        padding: 0;
        border-bottom: 0;
    }

    #itemsTable tbody td:nth-child(2)::before,
    #itemsTable tbody td:nth-child(3)::before,
    #itemsTable tbody td:nth-child(4)::before,
    #deliveryItemsTable tbody td:nth-child(2)::before,
    #deliveryItemsTable tbody td:nth-child(3)::before,
    #deliveryItemsTable tbody td:nth-child(4)::before {
        display: block;
        margin-bottom: 8px;
        color: #94a3b8;
        font-size: 0.68rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    #itemsTable tbody td:nth-child(2)::before {
        content: "Physical Count";
    }

    #itemsTable tbody td:nth-child(3)::before,
    #deliveryItemsTable tbody td:nth-child(3)::before {
        content: "Sale Price";
    }

    #itemsTable tbody td:nth-child(4)::before,
    #deliveryItemsTable tbody td:nth-child(4)::before {
        content: "Purchase Price";
    }

    #deliveryItemsTable tbody td:nth-child(2)::before {
        content: "Verified Delivery Qty";
    }

    #itemsTable tbody td:nth-child(5),
    #deliveryItemsTable tbody td:nth-child(5) {
        text-align: right;
    }

    #itemsTable tbody td .inv-input,
    #deliveryItemsTable tbody td .inv-input {
        width: 100%;
    }

    .search-meta {
        font-size: 0.74rem;
    }
}
</style>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
window.addEventListener('load', function () {
    const scannerModalElement = document.getElementById('scannerModal');
    const scannerStatus = document.getElementById('scannerStatus');
    const scannerModal = new bootstrap.Modal(scannerModalElement, { focus: false });
    const manualInventoryForm = document.getElementById('manualInventoryForm');
    const supplierDeliveryForm = document.getElementById('supplierDeliveryForm');
    const manualAuditDateInput = document.getElementById('manualAuditDateInput');
    const manualAuditDateDisplay = document.getElementById('manualAuditDateDisplay');
    const deliveryDateInput = document.getElementById('deliveryDateInput');
    const canCreateInventoryItems = @json($canCreateInventoryItems);
    const bookSubcategories = @json($bookSubcategories);
    const stationerySubcategories = @json($stationerySubcategories);
    const inventoryDraftKeys = {
        manual: 'inventory-manual-draft-v1',
        delivery: 'inventory-delivery-draft-v1',
    };
    const oldFormContext = @json(old('form_context'));
    const oldManualDraft = oldFormContext === 'manual_count'
        ? {
            date: @json(old('date', date('Y-m-d'))),
            items: @json($manualOldItems),
        }
        : null;
    const oldDeliveryDraft = oldFormContext === 'supplier_delivery'
        ? {
            date: @json(old('date', date('Y-m-d'))),
            supplier_id: @json(old('supplier_id')),
            delivery_reference: @json(old('delivery_reference')),
            items: @json($deliveryOldItems),
        }
        : null;
    const hasSuccessFlash = @json(session()->has('success'));
    const createItemModalElement = document.getElementById('createItemModal');
    const createItemModal = createItemModalElement ? new bootstrap.Modal(createItemModalElement, { focus: false }) : null;
    const createItemType = document.getElementById('createItemType');
    const createItemCode = document.getElementById('createItemCode');
    const createItemName = document.getElementById('createItemName');
    const createItemSubcategory = document.getElementById('createItemSubcategory');
    const createItemNameLabel = document.getElementById('createItemNameLabel');
    const createItemSubmit = document.getElementById('createItemSubmit');
    const createItemError = document.getElementById('createItemError');
    const inventoryStatusBanner = document.getElementById('inventoryStatusBanner');
    const inventoryDraftPrompt = document.getElementById('inventoryDraftPrompt');
    const restoreInventoryDraftBtn = document.getElementById('restoreInventoryDraftBtn');
    const discardInventoryDraftBtn = document.getElementById('discardInventoryDraftBtn');
    let createItemDraftDirty = false;
    let isSubmittingCreateItem = false;
    let createItemIsComposing = false;
    let activeQrCode = null;
    let queuedCreateRequest = null;
    let isHandlingScan = false;
    let scannerStartTimer = null;
    let activeScanManager = null;
    let pendingScanCode = '';
    let pendingScanHits = 0;
    let pendingScanFirstSeenAt = 0;
    let createItemTargetManager = null;
    let statusBannerTimer = null;
    let isInventorySubmitting = false;
    const managers = [];
    const isIOSLike = /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    document.querySelectorAll('.inventory-session-toggle').forEach((toggleButton) => {
        toggleButton.addEventListener('click', function () {
            const targetSelector = this.getAttribute('data-session-toggle');
            if (!targetSelector) {
                return;
            }

            const targetPanel = document.querySelector(targetSelector);
            if (!targetPanel) {
                return;
            }

            const willOpen = targetPanel.hasAttribute('hidden');

            document.querySelectorAll('.inventory-session-panel').forEach((panel) => {
                panel.hidden = true;
            });

            document.querySelectorAll('.inventory-session-toggle').forEach((button) => {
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

    document.querySelectorAll('.inventory-day-toggle').forEach((toggleButton) => {
        toggleButton.addEventListener('click', function () {
            const targetSelector = this.getAttribute('data-day-toggle');
            if (!targetSelector) {
                return;
            }

            const targetPanel = document.querySelector(targetSelector);
            if (!targetPanel) {
                return;
            }

            const willOpen = targetPanel.hasAttribute('hidden');

            document.querySelectorAll('.inventory-day-panel').forEach((panel) => {
                panel.hidden = true;
            });

            document.querySelectorAll('.inventory-day-toggle').forEach((button) => {
                button.classList.add('collapsed');
                button.setAttribute('aria-expanded', 'false');
            });

            if (willOpen) {
                targetPanel.hidden = false;
                this.classList.remove('collapsed');
                this.setAttribute('aria-expanded', 'true');
            }
        });
    });

    const highlightedSessionId = @json(request('session'));
    if (highlightedSessionId) {
        const targetToggle = document.querySelector(`[data-session-toggle="#collapse${highlightedSessionId}"]`);

        if (targetToggle) {
            window.setTimeout(() => {
                const parentDayPanel = targetToggle.closest('.inventory-day-panel');
                if (parentDayPanel) {
                    const parentDayToggle = document.querySelector(`[data-day-toggle="#${parentDayPanel.id}"]`);
                    parentDayToggle?.click();
                }

                targetToggle.click();
            }, 120);
        }
    }

    function configureMobileTextInput(input, options = {}) {
        if (!input) {
            return;
        }

        input.autocomplete = options.autocomplete ?? 'off';
        input.autocapitalize = options.autocapitalize ?? 'off';
        input.autocorrect = options.autocorrect ?? 'off';
        input.spellcheck = options.spellcheck ?? false;

        if (options.inputMode) {
            input.setAttribute('inputmode', options.inputMode);
        }

        if (options.enterKeyHint) {
            input.setAttribute('enterkeyhint', options.enterKeyHint);
        }
    }

    function normalizeDraftItems(rawItems) {
        if (!Array.isArray(rawItems)) {
            return [];
        }

        return rawItems
            .map((item) => ({
                id: item?.id ?? '',
                type: item?.type ?? '',
                name: item?.name ?? '',
                code: item?.code ?? '',
                quantity: item?.quantity ?? 1,
                sale_price: item?.sale_price ?? '',
                purchase_price: item?.purchase_price ?? '',
            }))
            .filter((item) => item.id !== '' && (item.type === 'book' || item.type === 'stationery'));
    }

    function loadDraft(key) {
        try {
            const raw = window.localStorage.getItem(key);
            if (!raw) {
                return null;
            }

            return JSON.parse(raw);
        } catch (error) {
            return null;
        }
    }

    function saveDraft(key, payload) {
        try {
            window.localStorage.setItem(key, JSON.stringify(payload));
            setInventoryStatus('Draft saved on this device.', 'success', { autoHide: true });
        } catch (error) {
            // Ignore storage quota and serialization errors.
        }
    }

    function clearDraft(key) {
        try {
            window.localStorage.removeItem(key);
        } catch (error) {
            // Ignore storage cleanup errors.
        }
    }

    function setInventoryStatus(message, tone = 'default', options = {}) {
        if (!inventoryStatusBanner) {
            return;
        }

        if (statusBannerTimer) {
            clearTimeout(statusBannerTimer);
            statusBannerTimer = null;
        }

        inventoryStatusBanner.textContent = message;
        inventoryStatusBanner.hidden = false;
        inventoryStatusBanner.classList.remove('is-offline', 'is-success');

        if (tone === 'offline') {
            inventoryStatusBanner.classList.add('is-offline');
        } else if (tone === 'success') {
            inventoryStatusBanner.classList.add('is-success');
        }

        if (options.autoHide) {
            statusBannerTimer = window.setTimeout(() => {
                if (navigator.onLine) {
                    inventoryStatusBanner.hidden = true;
                }
            }, options.duration ?? 2600);
        }
    }

    function hideInventoryDraftPrompt() {
        if (inventoryDraftPrompt) {
            inventoryDraftPrompt.hidden = true;
        }
    }

    function hasDraftContent(draft) {
        if (!draft) {
            return false;
        }

        const items = Array.isArray(draft.items) ? draft.items : [];
        return items.length > 0
            || Boolean(draft.date)
            || Boolean(draft.supplier_id)
            || Boolean(draft.delivery_reference);
    }

    configureMobileTextInput(createItemCode, { inputMode: 'text', enterKeyHint: 'next' });
    configureMobileTextInput(createItemName, { autocomplete: 'on', autocapitalize: 'words', autocorrect: 'on', spellcheck: true, inputMode: 'text', enterKeyHint: 'done' });

    function resetPendingScan() {
        pendingScanCode = '';
        pendingScanHits = 0;
        pendingScanFirstSeenAt = 0;
    }

    function getScannerConfig() {
        const viewportWidth = window.innerWidth || 390;
        const scanWidth = isIOSLike
            ? Math.max(260, Math.min(360, Math.round(viewportWidth * 0.86)))
            : Math.max(220, Math.min(320, Math.round(viewportWidth * 0.72)));
        const supportedFormats = typeof Html5QrcodeSupportedFormats !== 'undefined'
            ? [
                Html5QrcodeSupportedFormats.CODE_128,
                Html5QrcodeSupportedFormats.CODE_39,
                Html5QrcodeSupportedFormats.EAN_13,
                Html5QrcodeSupportedFormats.EAN_8,
                Html5QrcodeSupportedFormats.UPC_A,
                Html5QrcodeSupportedFormats.UPC_E,
                Html5QrcodeSupportedFormats.QR_CODE,
            ]
            : null;

        const config = {
            fps: isIOSLike ? 18 : 12,
            qrbox: {
                width: scanWidth,
                height: isIOSLike
                    ? Math.max(120, Math.round(scanWidth * 0.34))
                    : Math.max(110, Math.round(scanWidth * 0.45)),
            },
            aspectRatio: isIOSLike ? 1.333334 : 1.5,
            disableFlip: true,
        };

        if (supportedFormats) {
            config.formatsToSupport = supportedFormats;
        }

        return config;
    }

    function getStableScanConfig() {
        return {
            requiredHits: isIOSLike ? 3 : 2,
            minDurationMs: isIOSLike ? 900 : 550,
        };
    }

    function getSubcategoriesByType(type) {
        return type === 'book' ? bookSubcategories : stationerySubcategories;
    }

    function fillCreateSubcategoryOptions(type) {
        if (!createItemSubcategory) {
            return;
        }

        const options = getSubcategoriesByType(type);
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

    function normalizeSearchTerm(value) {
        return String(value ?? '')
            .trim()
            .toLowerCase()
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/ى/g, 'ي')
            .replace(/ئ/g, 'ي')
            .replace(/ؤ/g, 'و')
            .replace(/ة/g, 'ه')
            .replace(/[\u064B-\u065F\u0670\u06D6-\u06ED]/g, '');
    }

    function findExactCodeMatch(products, query) {
        const normalizedQuery = normalizeSearchTerm(query);
        return products.find((product) => normalizeSearchTerm(product.code || '') === normalizedQuery);
    }

    function findExactNameMatch(products, query) {
        const normalizedQuery = normalizeSearchTerm(query);
        return products.find((product) => normalizeSearchTerm(product.name || '') === normalizedQuery);
    }

    function looksLikeCodeQuery(query) {
        const trimmedQuery = query.trim();
        return /[0-9]/.test(trimmedQuery)
            || /[._/-]/.test(trimmedQuery)
            || (/^[A-Z]+$/.test(trimmedQuery) && trimmedQuery.length >= 4)
            || (/^[A-Za-z0-9]+$/.test(trimmedQuery) && trimmedQuery.length >= 6);
    }

    function shouldPromptCreateForQuery(query, products) {
        if (!canCreateInventoryItems || !query.trim()) {
            return false;
        }

        if (findExactCodeMatch(products, query) || findExactNameMatch(products, query)) {
            return false;
        }

        return products.length === 0 || looksLikeCodeQuery(query);
    }

    function openCreateItemModal(code, manager = null) {
        if (!canCreateInventoryItems || !createItemModal) {
            return;
        }

        const isAlreadyOpen = createItemModalElement?.classList.contains('show');
        const hasDraft = createItemDraftDirty
            || Boolean(createItemName?.value?.trim())
            || Boolean(createItemCode?.value?.trim())
            || Boolean(createItemSubcategory?.value);

        createItemTargetManager = manager;
        resetCreateItemError();

        if (isAlreadyOpen && hasDraft) {
            if (!createItemCode.value && code) {
                createItemCode.value = code;
            }
            return;
        }

        createItemDraftDirty = false;
        createItemType.value = 'stationery';
        createItemCode.value = code;
        createItemName.value = '';
        createItemNameLabel.textContent = 'Item Name';
        createItemName.placeholder = 'Enter the new item name';
        fillCreateSubcategoryOptions('stationery');
        createItemModal.show();
    }

    function closeCreateItemModal() {
        if (!createItemModal) {
            return;
        }

        createItemModal.hide();
    }

    function handoffToCreateItemModal(code, manager) {
        if (!canCreateInventoryItems || !createItemModal) {
            return;
        }

        const normalizedCode = code.trim();

        if (!normalizedCode) {
            return;
        }

        if (scannerModalElement.classList.contains('show')) {
            queuedCreateRequest = { code: normalizedCode, manager };
            scannerModal.hide();
            return;
        }

        queuedCreateRequest = null;
        openCreateItemModal(normalizedCode, manager);
    }

    async function cleanupScanner() {
        if (scannerStartTimer) {
            clearTimeout(scannerStartTimer);
            scannerStartTimer = null;
        }

        resetPendingScan();

        const qrCodeInstance = activeQrCode;
        activeQrCode = null;

        if (qrCodeInstance) {
            try {
                await qrCodeInstance.stop();
            } catch (error) {
                // Ignore stop errors when the camera was already closed.
            }

            try {
                await qrCodeInstance.clear?.();
            } catch (error) {
                // Ignore clear errors after releasing the scanner instance.
            }
        }

        document.getElementById('scannerReader').innerHTML = '';
        scannerStatus.textContent = 'Camera is ready to start.';
    }

    async function fetchProducts(query) {
        if (!query) return [];
        try {
            const res = await fetch(`/inventory/search-products?query=${encodeURIComponent(query)}`);
            const data = await res.json();
            return Array.isArray(data) ? data : [];
        } catch (e) { return []; }
    }

    function getItemKey(item) {
        return `${item.type}:${item.id}`;
    }

    function getDuplicateItemsBetweenSections() {
        if (!auditManager || !deliveryManager) {
            return [];
        }

        const manualItems = auditManager.getItems();
        const deliveryItems = deliveryManager.getItems();
        const deliveryLookup = new Map(deliveryItems.map((item) => [getItemKey(item), item]));

        return manualItems
            .filter((item) => deliveryLookup.has(getItemKey(item)))
            .map((item) => ({
                key: getItemKey(item),
                name: item.name || deliveryLookup.get(getItemKey(item))?.name || 'Unknown item',
                type: item.type,
            }));
    }

    function formatDuplicateItemsMessage(duplicates, attemptedSectionLabel = '') {
        const names = duplicates.slice(0, 4).map((duplicate) => {
            const typeLabel = duplicate.type === 'book' ? 'Book' : 'Stationery';
            return `- ${duplicate.name} (${typeLabel})`;
        });

        const extraCount = duplicates.length - names.length;
        if (extraCount > 0) {
            names.push(`- ${extraCount} more duplicate item(s)`);
        }

        const intro = attemptedSectionLabel
            ? `This item is now present in both Inventory Audit and Supplier Delivery after adding it to ${attemptedSectionLabel}.`
            : 'Some items are present in both Inventory Audit and Supplier Delivery.';

        return [
            intro,
            'That usually means the item was inserted in the wrong section by mistake. Please keep each item in only one section before saving.',
            '',
            ...names,
        ].join('\n');
    }

    function createEntryManager(config) {
        const items = [];
        const tableBody = document.querySelector(`#${config.tableId} tbody`);
        const dropdown = document.getElementById(config.dropdownId);
        const searchInput = document.getElementById(config.searchInputId);
        const scanButton = document.getElementById(config.scanButtonId);
        const parentForm = searchInput.closest('form');
        let lastResults = [];
        let activeDropdownIndex = -1;
        let searchTimer = null;
        let isComposing = false;

        configureMobileTextInput(searchInput, { inputMode: 'search', enterKeyHint: 'search' });

        function showDropdown(products) {
            dropdown.innerHTML = '';
            activeDropdownIndex = -1;

            if (!products.length) {
                dropdown.style.display = 'none';
                return;
            }

            products.forEach((product, index) => {
                const li = document.createElement('li');
                li.dataset.index = String(index);
                li.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div>
                            ${product.image_url ? `<img src="${product.image_url}" alt="" style="width:34px;height:40px;object-fit:contain;float:left;margin-right:8px;border-radius:4px">` : ''}
                            <span class="text-white fw-bold">${product.name}</span>
                            <span class="text small ms-2">${product.code || 'No code'}</span>
                        </div>
                        <span class="badge-pill">${product.type}</span>
                    </div>
                `;
                window.libraryUI?.bindPress
                    ? window.libraryUI.bindPress(li, () => {
                        addItem(product);
                        resetSearchState();
                    })
                    : li.addEventListener('click', () => {
                    addItem(product);
                    resetSearchState();
                });
                dropdown.appendChild(li);
            });

            dropdown.style.display = 'block';
        }

        function updateDropdownHighlight() {
            Array.from(dropdown.querySelectorAll('li')).forEach((item, index) => {
                item.classList.toggle('active', index === activeDropdownIndex);
            });
        }

        function resetSearchState() {
            dropdown.style.display = 'none';
            dropdown.innerHTML = '';
            searchInput.value = '';
            lastResults = [];
            activeDropdownIndex = -1;
        }

        function focusQuantityForIndex(index) {
            const input = tableBody.querySelector(`input.inventory-qty-input[data-index="${index}"]`);
            input?.focus();
        }

        function focusSearchInput() {
            searchInput?.focus();
            searchInput?.select?.();
        }

        function returnItemToScanner(index) {
            const item = items[index];
            if (!item) {
                return;
            }

            searchInput.value = item.code || item.name || '';
            resetSearchState();
            searchInput.scrollIntoView({ behavior: 'smooth', block: 'center' });

            window.setTimeout(() => {
                focusSearchInput();
                scanButton?.focus?.();
            }, 120);
        }

        function focusRowField(index, fieldClass) {
            const input = tableBody.querySelector(`input.${fieldClass}[data-index="${index}"]`);
            input?.focus();
            input?.select?.();
        }

        function addItem(product) {
            const existingIndex = items.findIndex((entry) => entry.id === product.id && entry.type === product.type);

            if (existingIndex !== -1) {
                focusQuantityForIndex(existingIndex);
                return;
            }

            items.push({
                ...product,
                quantity: product.quantity ?? '',
                sale_price: product.sale_price ?? '',
                purchase_price: product.purchase_price ?? '',
            });

            renderItems();
            managers.forEach((existingManager) => {
                if (existingManager !== manager) {
                    existingManager.refresh();
                }
            });
            const duplicates = getDuplicateItemsBetweenSections().filter((entry) => entry.key === getItemKey(product));
            if (duplicates.length > 0) {
                window.libraryUI?.alert?.(formatDuplicateItemsMessage(duplicates, config.sectionLabel), {
                    title: 'Check The Correct Section',
                    okLabel: 'Review Item',
                    variant: 'warning',
                });
            }
            window.setTimeout(() => {
                focusQuantityForIndex(items.length - 1);
            }, 0);
        }

        function setItems(newItems) {
            items.splice(0, items.length, ...normalizeDraftItems(newItems));
            renderItems();
        }

        function getItems() {
            return items.map((item) => ({
                id: item.id,
                type: item.type,
                name: item.name ?? '',
                code: item.code ?? '',
                quantity: item.quantity ?? '',
                sale_price: item.sale_price ?? '',
                purchase_price: item.purchase_price ?? '',
            }));
        }

        function renderItems() {
            tableBody.innerHTML = '';

            items.forEach((item, index) => {
                const duplicateInOtherSection = getDuplicateItemsBetweenSections().some((entry) => entry.key === getItemKey(item));
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="text-white fw-bold">
                        ${item.name} <br>
                        <span class="badge-pill">${item.type}</span>
                        <span class="text small ms-2">${item.code || ''}</span>
                        ${duplicateInOtherSection ? `<div class="inventory-duplicate-hint">Also added in the other inventory section</div>` : ''}
                    </td>
                    <td>
                        <input type="number" name="items[${index}][quantity]" value="${item.quantity ?? ''}" class="inv-input text-center inventory-qty-input" min="0" required placeholder="Quantity" data-index="${index}">
                        <input type="hidden" name="items[${index}][id]" value="${item.id}">
                        <input type="hidden" name="items[${index}][type]" value="${item.type}">
                    </td>
                    <td>
                        <input type="number" step="0.001" name="items[${index}][sale_price]" value="${item.sale_price ?? ''}" class="inv-input text-center inventory-sale-price-input" min="0" placeholder="Optional" data-index="${index}">
                    </td>
                    <td>
                        <input type="number" step="0.001" name="items[${index}][purchase_price]" value="${item.purchase_price ?? ''}" class="inv-input text-center inventory-purchase-price-input" min="0" placeholder="Optional" data-index="${index}">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-link text-info text-decoration-none return-to-scan-btn" data-index="${index}" title="Back to scanner">^</button>
                        <button type="button" class="btn btn-link text-danger text-decoration-none remove-entry-btn" data-index="${index}">X</button>
                    </td>
                `;
                tableBody.appendChild(tr);
            });

            config.onItemsChanged?.(getItems());
        }

        async function performSearch(query, options = {}) {
            if (!query) {
                resetSearchState();
                return [];
            }

            const products = await fetchProducts(query);
            lastResults = products;
            showDropdown(products);

            if (options.promptCreate && shouldPromptCreateForQuery(query, products)) {
                handoffToCreateItemModal(query.trim(), manager);
            }

            return products;
        }

        async function handleSearchSubmit() {
            const query = searchInput.value.trim();

            if (!query) {
                resetSearchState();
                return;
            }

            if (query === '.') {
                openCreateItemModal('', manager);
                return;
            }

            if (searchTimer) {
                clearTimeout(searchTimer);
                searchTimer = null;
            }

            const products = await performSearch(query);

            if (activeDropdownIndex >= 0 && products[activeDropdownIndex]) {
                addItem(products[activeDropdownIndex]);
                resetSearchState();
                return;
            }

            const exactCodeMatch = findExactCodeMatch(products, query);
            const exactNameMatch = findExactNameMatch(products, query);
            const exactMatch = exactCodeMatch || exactNameMatch;

            if (exactMatch) {
                addItem(exactMatch);
                resetSearchState();
                return;
            }

            if (products.length === 1) {
                addItem(products[0]);
                resetSearchState();
                return;
            }

            if (shouldPromptCreateForQuery(query, products)) {
                handoffToCreateItemModal(query, manager);
            }
        }

        searchInput.addEventListener('input', function () {
            if (isComposing) {
                return;
            }

            const query = this.value.trim();

            if (query === '.') {
                clearTimeout(searchTimer);
                searchTimer = null;
                openCreateItemModal('', manager);
                return;
            }

            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                performSearch(query);
            }, 180);
        });

        searchInput.addEventListener('keydown', async (event) => {
            if (event.isComposing || isComposing) {
                return;
            }

            if (event.key === 'ArrowDown' && lastResults.length) {
                event.preventDefault();
                activeDropdownIndex = Math.min(activeDropdownIndex + 1, lastResults.length - 1);
                updateDropdownHighlight();
                return;
            }

            if (event.key === 'ArrowUp' && lastResults.length) {
                event.preventDefault();
                activeDropdownIndex = Math.max(activeDropdownIndex - 1, 0);
                updateDropdownHighlight();
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                await handleSearchSubmit();
            }
        });

        searchInput.addEventListener('compositionstart', function () {
            isComposing = true;
        });

        searchInput.addEventListener('compositionend', function () {
            isComposing = false;
            const query = searchInput.value.trim();

            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                performSearch(query);
            }, 180);
        });

        if (parentForm) {
            parentForm.addEventListener('submit', async function (event) {
                if (document.activeElement !== searchInput) {
                    return;
                }

                event.preventDefault();
                await handleSearchSubmit();
            });
        }

        const handleScanPress = async function () {
            if (typeof Html5Qrcode === 'undefined') {
                scannerStatus.textContent = 'Barcode scanner library failed to load.';
                return;
            }

            if (!window.isSecureContext) {
                scannerStatus.textContent = 'Camera access requires HTTPS or localhost. Open this page with https:// or use the same device locally.';
                if (window.libraryUI?.explainCameraAccess) {
                    await window.libraryUI.explainCameraAccess();
                }
                return;
            }

            activeScanManager = manager;
            isHandlingScan = false;
            queuedCreateRequest = null;
            await cleanupScanner();
            scannerModal.show();

            scannerStartTimer = window.setTimeout(async () => {
                scannerStartTimer = null;
                activeQrCode = new Html5Qrcode('scannerReader');

                try {
                    scannerStatus.textContent = isIOSLike
                        ? 'Opening the iPhone back camera. Keep the barcode wide inside the frame and hold steady for autofocus.'
                        : 'Requesting camera access...';
                    const devices = await Html5Qrcode.getCameras();
                    if (devices && devices.length > 0) {
                        const backCamera = devices.find((device) => device.label.toLowerCase().includes('back'));
                        const cameraId = backCamera ? backCamera.id : devices[0].id;
                        await activeQrCode.start(cameraId, getScannerConfig(), function (decodedText) {
                            handleScannedCode(decodedText);
                        });
                        scannerStatus.textContent = isIOSLike
                            ? 'Camera is live. On iPhone, try 12-20 cm distance and fill most of the width with the barcode.'
                            : 'Camera is live. Center the barcode and keep about 10-18 cm distance.';
                    } else {
                        scannerStatus.textContent = 'No camera was found on this device.';
                    }
                } catch (err) {
                    activeQrCode = null;
                    scannerStatus.textContent = 'Camera error: ' + err;
                    if (window.libraryUI?.explainCameraAccess) {
                        await window.libraryUI.explainCameraAccess(err);
                    }
                }
            }, 500);
        };

        if (window.libraryUI?.bindPress) {
            window.libraryUI.bindPress(scanButton, (event) => {
                event.preventDefault();
                handleScanPress();
            });
        } else {
            scanButton.addEventListener('click', handleScanPress);
        }

        tableBody.addEventListener('input', function (event) {
            if (!event.target.classList.contains('inventory-qty-input')
                && !event.target.classList.contains('inventory-sale-price-input')
                && !event.target.classList.contains('inventory-purchase-price-input')) {
                return;
            }

            const itemIndex = Number(event.target.dataset.index);
            if (Number.isNaN(itemIndex) || !items[itemIndex]) {
                return;
            }

            if (event.target.classList.contains('inventory-qty-input')) {
                items[itemIndex].quantity = event.target.value;
                config.onItemsChanged?.(getItems());
                return;
            }

            if (event.target.classList.contains('inventory-sale-price-input')) {
                items[itemIndex].sale_price = event.target.value;
                config.onItemsChanged?.(getItems());
                return;
            }

            items[itemIndex].purchase_price = event.target.value;
            config.onItemsChanged?.(getItems());
        });

        tableBody.addEventListener('keydown', function (event) {
            const target = event.target;
            if (!(target instanceof HTMLInputElement)) {
                return;
            }

            if (!target.classList.contains('inventory-qty-input')
                && !target.classList.contains('inventory-sale-price-input')
                && !target.classList.contains('inventory-purchase-price-input')) {
                return;
            }

            if (event.key !== 'Enter') {
                return;
            }

            event.preventDefault();

            const itemIndex = Number(target.dataset.index);
            if (Number.isNaN(itemIndex)) {
                return;
            }

            if (target.classList.contains('inventory-qty-input')) {
                focusRowField(itemIndex, 'inventory-sale-price-input');
                return;
            }

            if (target.classList.contains('inventory-sale-price-input')) {
                focusRowField(itemIndex, 'inventory-purchase-price-input');
                return;
            }

            focusSearchInput();
        });

        tableBody.addEventListener('click', function (event) {
            const returnButton = event.target.closest('.return-to-scan-btn');
            if (returnButton) {
                const itemIndex = Number(returnButton.dataset.index);
                if (!Number.isNaN(itemIndex)) {
                    returnItemToScanner(itemIndex);
                }
                return;
            }

            const removeButton = event.target.closest('.remove-entry-btn');
            if (!removeButton) {
                return;
            }

            const itemIndex = Number(removeButton.dataset.index);
            if (Number.isNaN(itemIndex)) {
                return;
            }

            items.splice(itemIndex, 1);
            renderItems();
            managers.forEach((existingManager) => {
                if (existingManager !== manager) {
                    existingManager.refresh();
                }
            });
        });

        const manager = {
            searchInput,
            dropdown,
            tableBody,
            addItem,
            setItems,
            getItems,
            resetSearchState,
            refresh() {
                renderItems();
            },
            focusLastQuantity() {
                focusQuantityForIndex(items.length - 1);
            },
            hideDropdownIfOutside(target) {
                if (!target.closest(`#${config.searchInputId}`) && !target.closest(`#${config.dropdownId}`)) {
                    dropdown.style.display = 'none';
                }
            },
        };

        managers.push(manager);
        return manager;
    }

    function syncManualDraft(itemsPayload) {
        if (!manualInventoryForm) {
            return;
        }

        saveDraft(inventoryDraftKeys.manual, {
            date: manualAuditDateInput?.value ?? '',
            items: normalizeDraftItems(itemsPayload),
        });
    }

    function syncDeliveryDraft(itemsPayload = null) {
        if (!supplierDeliveryForm) {
            return;
        }

        saveDraft(inventoryDraftKeys.delivery, {
            date: deliveryDateInput?.value ?? '',
            supplier_id: supplierDeliveryForm.querySelector('select[name="supplier_id"]')?.value ?? '',
            delivery_reference: supplierDeliveryForm.querySelector('input[name="delivery_reference"]')?.value ?? '',
            items: normalizeDraftItems(itemsPayload ?? []),
        });
    }

    const auditManager = createEntryManager({
        tableId: 'itemsTable',
        dropdownId: 'productDropdown',
        searchInputId: 'productSearch',
        scanButtonId: 'scanBarcodeBtn',
        sectionLabel: 'Inventory Audit',
        onItemsChanged: syncManualDraft,
    });

    const deliveryManager = createEntryManager({
        tableId: 'deliveryItemsTable',
        dropdownId: 'deliveryProductDropdown',
        searchInputId: 'deliveryProductSearch',
        scanButtonId: 'deliveryScanBarcodeBtn',
        sectionLabel: 'Supplier Delivery',
        onItemsChanged: syncDeliveryDraft,
    });

    function applyInventoryDrafts({ manualDraft = null, deliveryDraft = null } = {}) {
        if (manualDraft) {
            if (manualAuditDateInput && manualDraft.date) {
                manualAuditDateInput.value = manualDraft.date;
            }
            if (manualAuditDateDisplay && manualDraft.date) {
                manualAuditDateDisplay.value = manualDraft.date;
            }
            auditManager.setItems(manualDraft.items ?? []);
        }

        if (deliveryDraft && supplierDeliveryForm) {
            const supplierSelect = supplierDeliveryForm.querySelector('select[name="supplier_id"]');
            const deliveryReferenceInput = supplierDeliveryForm.querySelector('input[name="delivery_reference"]');

            if (deliveryDateInput && deliveryDraft.date) {
                deliveryDateInput.value = deliveryDraft.date;
            }

            if (supplierSelect) {
                supplierSelect.value = deliveryDraft.supplier_id ?? '';
            }

            if (deliveryReferenceInput) {
                deliveryReferenceInput.value = deliveryDraft.delivery_reference ?? '';
            }

            deliveryManager.setItems(deliveryDraft.items ?? []);
        }
    }

    function restoreInventoryDrafts() {
        if (hasSuccessFlash) {
            clearDraft(inventoryDraftKeys.manual);
            clearDraft(inventoryDraftKeys.delivery);
            return;
        }

        if (oldManualDraft || oldDeliveryDraft) {
            applyInventoryDrafts({
                manualDraft: oldManualDraft,
                deliveryDraft: oldDeliveryDraft,
            });
            setInventoryStatus('Your previous inventory entries were restored after the form error.', 'success', { autoHide: true, duration: 3600 });
            return;
        }

        const manualDraft = loadDraft(inventoryDraftKeys.manual);
        const deliveryDraft = loadDraft(inventoryDraftKeys.delivery);
        const hasStoredDraft = hasDraftContent(manualDraft) || hasDraftContent(deliveryDraft);

        if (!hasStoredDraft) {
            hideInventoryDraftPrompt();
            return;
        }

        inventoryDraftPrompt.hidden = false;

        restoreInventoryDraftBtn?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            applyInventoryDrafts({ manualDraft, deliveryDraft });
            hideInventoryDraftPrompt();
            setInventoryStatus('Inventory draft restored successfully.', 'success', { autoHide: true, duration: 3200 });
            window.setTimeout(() => {
                auditManager.searchInput?.focus();
            }, 120);
        }, { once: true });

        discardInventoryDraftBtn?.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            clearDraft(inventoryDraftKeys.manual);
            clearDraft(inventoryDraftKeys.delivery);
            hideInventoryDraftPrompt();
            setInventoryStatus('Saved inventory draft was discarded.', 'default', { autoHide: true, duration: 2600 });
            window.setTimeout(() => {
                auditManager.searchInput?.focus();
            }, 120);
        }, { once: true });
    }

    restoreInventoryDrafts();

    if (!navigator.onLine) {
        setInventoryStatus('Connection lost. Your inventory draft will stay saved on this device until you reconnect.', 'offline');
    }

    window.addEventListener('offline', function () {
        setInventoryStatus('Connection lost. Your inventory draft will stay saved on this device until you reconnect.', 'offline');
    });

    window.addEventListener('online', function () {
        setInventoryStatus('Connection restored. You can keep working and save when ready.', 'success', { autoHide: true, duration: 3200 });
    });

    manualInventoryForm?.querySelector('input[name="date"]')?.addEventListener('input', function () {
        syncManualDraft(auditManager.getItems());
    });

    [
        supplierDeliveryForm?.querySelector('input[name="date"]'),
        supplierDeliveryForm?.querySelector('select[name="supplier_id"]'),
        supplierDeliveryForm?.querySelector('input[name="delivery_reference"]'),
    ].forEach((field) => {
        field?.addEventListener('input', function () {
            syncDeliveryDraft(deliveryManager.getItems());
        });

        field?.addEventListener('change', function () {
            syncDeliveryDraft(deliveryManager.getItems());
        });
    });

    manualInventoryForm?.addEventListener('submit', async function (event) {
        const duplicates = getDuplicateItemsBetweenSections();
        if (duplicates.length > 0) {
            event.preventDefault();
            await window.libraryUI?.alert?.(formatDuplicateItemsMessage(duplicates), {
                title: 'Wrong Section Warning',
                okLabel: 'Fix Items',
                variant: 'warning',
            });
            return;
        }

        isInventorySubmitting = true;
        syncManualDraft(auditManager.getItems());
    });

    supplierDeliveryForm?.addEventListener('submit', async function (event) {
        const duplicates = getDuplicateItemsBetweenSections();
        if (duplicates.length > 0) {
            event.preventDefault();
            await window.libraryUI?.alert?.(formatDuplicateItemsMessage(duplicates), {
                title: 'Wrong Section Warning',
                okLabel: 'Fix Items',
                variant: 'warning',
            });
            return;
        }

        isInventorySubmitting = true;
        syncDeliveryDraft(deliveryManager.getItems());
    });

    window.addEventListener('beforeunload', function (event) {
        if (hasSuccessFlash || isInventorySubmitting) {
            return;
        }

        const hasManualDraft = hasDraftContent(loadDraft(inventoryDraftKeys.manual));
        const hasDeliveryDraft = hasDraftContent(loadDraft(inventoryDraftKeys.delivery));

        if (!hasManualDraft && !hasDeliveryDraft) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    async function processScannedCode(manager, decodedText) {
        const normalizedCode = decodedText.trim();

        if (!normalizedCode) {
            isHandlingScan = false;
            return;
        }

        manager.searchInput.value = normalizedCode;
        const products = await fetchProducts(normalizedCode);

        const exactMatch = findExactCodeMatch(products, normalizedCode);

        if (exactMatch && products.length === 1) {
            manager.addItem(exactMatch);
            manager.resetSearchState();
            isHandlingScan = false;
            return;
        }

        if (shouldPromptCreateForQuery(normalizedCode, products)) {
            openCreateItemModal(normalizedCode, manager);
            isHandlingScan = false;
            return;
        }

        manager.dropdown.innerHTML = '';
        products.forEach((product, index) => {
            const li = document.createElement('li');
            li.dataset.index = String(index);
            li.innerHTML = `
                <div class="d-flex justify-content-between align-items-center gap-3">
                    <div>
                        ${product.image_url ? `<img src="${product.image_url}" alt="" style="width:34px;height:40px;object-fit:contain;float:left;margin-right:8px;border-radius:4px">` : ''}
                        <span class="text-white fw-bold">${product.name}</span>
                        <span class="text small ms-2">${product.code || 'No code'}</span>
                    </div>
                    <span class="badge-pill">${product.type}</span>
                </div>
            `;
            window.libraryUI?.bindPress
                ? window.libraryUI.bindPress(li, () => {
                    manager.addItem(product);
                    manager.resetSearchState();
                })
                : li.addEventListener('click', () => {
                manager.addItem(product);
                manager.resetSearchState();
            });
            manager.dropdown.appendChild(li);
        });
        manager.dropdown.style.display = 'block';
        isHandlingScan = false;
    }

    function handleScannedCode(decodedText) {
        if (isHandlingScan || !activeScanManager) {
            return;
        }

        const normalizedCode = decodedText.trim();
        if (!normalizedCode) {
            return;
        }

        const now = Date.now();
        const stableScanConfig = getStableScanConfig();

        if (pendingScanCode !== normalizedCode) {
            pendingScanCode = normalizedCode;
            pendingScanHits = 1;
            pendingScanFirstSeenAt = now;
            scannerStatus.textContent = `Reading barcode: ${normalizedCode}. Hold it steady inside the frame for a moment.`;
            return;
        }

        pendingScanHits += 1;
        const elapsed = now - pendingScanFirstSeenAt;

        if (pendingScanHits < stableScanConfig.requiredHits || elapsed < stableScanConfig.minDurationMs) {
            const remainingSeconds = Math.max(0, Math.ceil((stableScanConfig.minDurationMs - elapsed) / 100) / 10);
            const secondLabel = remainingSeconds === 1 ? 'second' : 'seconds';
            scannerStatus.textContent = `Reading barcode: ${normalizedCode}. Keep it still for about ${remainingSeconds} more ${secondLabel}.`;
            return;
        }

        isHandlingScan = true;
        resetPendingScan();
        scannerStatus.textContent = `Scanned code: ${normalizedCode}`;
        scannerModal.hide();

        window.setTimeout(() => {
            processScannedCode(activeScanManager, normalizedCode);
        }, 260);
    }

    document.addEventListener('click', e => {
        managers.forEach((manager) => manager.hideDropdownIfOutside(e.target));
    });

    scannerModalElement.addEventListener('hidden.bs.modal', async function () {
        await cleanupScanner();

        if (queuedCreateRequest) {
            const request = queuedCreateRequest;
            queuedCreateRequest = null;
            setTimeout(() => {
                openCreateItemModal(request.code, request.manager);
            }, 180);
        }
    });

    if (createItemType) {
        createItemType.addEventListener('change', function () {
            const itemType = this.value;
            createItemNameLabel.textContent = itemType === 'book' ? 'Book Title' : 'Item Name';
            createItemName.placeholder = itemType === 'book' ? 'Enter the new book title' : 'Enter the new item name';
            fillCreateSubcategoryOptions(itemType);
        });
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
        };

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
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            if (!response.ok) {
                const message = data.message || Object.values(data.errors || {}).flat()[0] || 'Unable to create the item.';
                showCreateItemError(message);
                return;
            }

            if (createItemTargetManager) {
                createItemTargetManager.addItem(data);
            }
            closeCreateItemModal();
            createItemTargetManager?.resetSearchState();

            setTimeout(() => {
                createItemTargetManager?.focusLastQuantity();
            }, 100);
        } catch (error) {
            showCreateItemError('Unable to create the item right now.');
        } finally {
            isSubmittingCreateItem = false;
            createItemSubmit.disabled = false;
            createItemSubmit.textContent = 'Create Item And Add To Count';
        }
    }

    if (createItemSubmit) {
        createItemSubmit.addEventListener('click', function (event) {
            event.preventDefault();
            submitCreateItem();
        });

        createItemSubmit.addEventListener('touchend', function (event) {
            event.preventDefault();
            submitCreateItem();
        }, { passive: false });
    }

    if (createItemModalElement) {
        createItemModalElement.addEventListener('shown.bs.modal', function () {
            if (window.libraryUI?.focusField) {
                window.libraryUI.focusField(createItemName);
                return;
            }

            setTimeout(() => createItemName?.focus(), 120);
        });

        createItemModalElement.addEventListener('hidden.bs.modal', function () {
            createItemTargetManager = null;
            createItemDraftDirty = false;
            resetCreateItemError();
        });
    }

    [createItemCode, createItemName, createItemSubcategory].forEach((field) => {
        field?.addEventListener('input', function () {
            createItemDraftDirty = true;
        });

        field?.addEventListener('change', function () {
            createItemDraftDirty = true;
        });

        field?.addEventListener('keydown', function (event) {
            if (event.isComposing || createItemIsComposing) {
                return;
            }

            if (event.key !== 'Enter') {
                return;
            }

            event.preventDefault();
            submitCreateItem();
        });
    });

    [createItemCode, createItemName].forEach((field) => {
        field?.addEventListener('compositionstart', function () {
            createItemIsComposing = true;
        });

        field?.addEventListener('compositionend', function () {
            createItemIsComposing = false;
        });
    });

    const sessionSelectors = Array.from(document.querySelectorAll('.session-selector'));
    const selectedSessionsContainer = document.getElementById('selectedSessionsContainer');
    const selectAllSessionsBtn = document.getElementById('selectAllSessionsBtn');
    const deleteSelectedSessionsForm = document.getElementById('deleteSelectedSessionsForm');

    function syncSelectedSessions() {
        if (!selectedSessionsContainer || !deleteSelectedSessionsForm) {
            return;
        }

        const selectedIds = sessionSelectors.filter(input => input.checked).map(input => input.value);
        selectedSessionsContainer.innerHTML = '';

        selectedIds.forEach((id) => {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'session_ids[]';
            hiddenInput.value = id;
            selectedSessionsContainer.appendChild(hiddenInput);
        });

        const deleteButton = deleteSelectedSessionsForm.querySelector('button[type="submit"]');
        if (deleteButton) {
            deleteButton.disabled = selectedIds.length === 0;
        }
    }

    sessionSelectors.forEach((input) => {
        input.addEventListener('change', syncSelectedSessions);
    });

    if (selectAllSessionsBtn) {
        selectAllSessionsBtn.addEventListener('click', function () {
            const shouldSelectAll = sessionSelectors.some(input => !input.checked);
            sessionSelectors.forEach((input) => {
                input.checked = shouldSelectAll;
            });
            syncSelectedSessions();
        });
    }

    syncSelectedSessions();
});
</script>
@endsection
