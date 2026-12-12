@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/books-index.css') }}">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell books-index-page">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="books-index-shell position-relative" style="z-index: 2;">
        <div class="reports-header books-index-header no-print">
            <div>
                <h1 class="reports-title">Stationery Registry</h1>
                <p class="reports-copy">Manage classifications, brands, stock levels, and non-book catalog records.</p>
            </div>
            <div class="books-header-actions">
                <a href="{{ route('dashboard') }}" class="books-action"><i class="bi bi-arrow-left"></i>Dashboard</a>
                <a href="{{ route('stationery-subcategories.index') }}" class="books-action"><i class="bi bi-grid"></i>Legacy Categories</a>
                @if(config('features.unified_product_catalog'))
                    <a href="{{ route('products.taxonomy.index') }}" class="books-action"><i class="bi bi-diagram-3"></i>Classification</a>
                @endif
                <a href="{{ route('stationeries.create', request()->query()) }}" class="books-primary-action"><i class="bi bi-plus-lg"></i>Add New Item</a>
            </div>
        </div>

        <div class="books-result-summary no-print">
            <div>Showing <strong>{{ number_format($stationeries->count()) }}</strong> of <strong>{{ number_format($stationeries->total()) }}</strong> items</div>
            <div>Page <strong>{{ number_format($stationeries->currentPage()) }}</strong> of <strong>{{ number_format($stationeries->lastPage()) }}</strong></div>
        </div>

        <div class="books-filter-panel no-print">
            <form action="{{ route('stationeries.index') }}" method="GET" class="books-filter-grid stationery-filter-grid">
                <div class="books-filter-search">
                    <label class="field-label mb-2">Search (code or item)</label>
                    <div class="books-search-row">
                        <input type="text" id="searchCode" name="search" class="inv-input" placeholder="Enter registry code or item name..." value="{{ request('search') }}" autocomplete="off" data-barcode-input data-barcode-scan-target data-barcode-submit-on-scan="true">
                        <button type="button" id="scanBtn" class="books-primary-action books-scan-action"><i class="bi bi-upc-scan"></i>Scan</button>
                    </div>
                </div>
                @if(config('features.unified_product_catalog'))
                    <div class="books-filter-short">
                        <label class="field-label mb-2">Classification</label>
                        <select name="classification" class="inv-input">
                            <option value="">All classifications</option>
                            @foreach($stationeryClassifications as $classification)
                                <option value="{{ $classification->id }}" @selected((int) request('classification') === $classification->id)>{{ $classification->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="books-filter-short">
                    <label class="field-label mb-2">Legacy Category</label>
                    <select name="subcategory" class="inv-input">
                        <option value="">All legacy categories</option>
                        <option value="__uncategorized__" @selected(request('subcategory') === '__uncategorized__')>Needs Cleanup (Empty / Miscellaneous)</option>
                        @foreach($subcategories as $sub)
                            <option value="{{ $sub->id }}" @selected((string) request('subcategory') === (string) $sub->id)>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Stock Level</label>
                    <select name="stock_level" class="inv-input">
                        <option value="">All Stock</option>
                        <option value="out" @selected(request('stock_level') === 'out')>Out of Stock</option>
                        <option value="low" @selected(request('stock_level') === 'low')>Low Stock</option>
                        <option value="available" @selected(request('stock_level') === 'available')>In Stock</option>
                        <option value="healthy" @selected(request('stock_level') === 'healthy')>Healthy Stock</option>
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Product Image</label>
                    <select name="image_status" class="inv-input">
                        <option value="">All images</option>
                        <option value="missing" @selected(request('image_status') === 'missing')>Without image</option>
                        <option value="present" @selected(request('image_status') === 'present')>With image</option>
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Description Check</label>
                    <select name="duplicates_only" class="inv-input">
                        <option value="">All Items</option>
                        <option value="1" @selected(request()->boolean('duplicates_only'))>Duplicates Only</option>
                    </select>
                </div>
                <div class="books-filter-sort">
                    <label class="field-label mb-2">Sort</label>
                    <select name="sort" class="inv-input">
                        <option value="name_asc" @selected(request('sort', 'name_asc') === 'name_asc')>A to Z</option>
                        <option value="name_desc" @selected(request('sort') === 'name_desc')>Z to A</option>
                        <option value="code_recent" @selected(request('sort') === 'code_recent')>Recently Coded</option>
                    </select>
                </div>
                <div class="books-filter-apply">
                    <button type="submit" class="books-primary-action books-filter-submit"><i class="bi bi-funnel"></i>Apply filters</button>
                </div>
                <div class="books-filter-reset">
                    <a href="{{ route('stationeries.index') }}" class="books-action books-reset-action"><i class="bi bi-arrow-counterclockwise"></i>Reset</a>
                </div>
            </form>
        </div>

        @if(session('success'))
            <div class="books-notice"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="books-notice is-error">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @if(($duplicateGroupCount ?? 0) > 0)
            <div class="books-notice is-warning">Duplicate descriptions detected: {{ $duplicateGroupCount }} repeated name {{ $duplicateGroupCount === 1 ? 'group' : 'groups' }} found.</div>
        @endif

        <div class="books-table-panel">
            <div class="books-table-scroll">
                <table class="books-registry-table stationery-registry-table">
                    <thead>
                        <tr>
                            <th>Item &amp; Classification</th>
                            <th>Registry Code</th>
                            <th>Purchased</th>
                            <th>Current Stock</th>
                            <th>Sale Price</th>
                            <th>Purchase Price</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stationeries as $st)
                            @php
                                $legacyKey = $unifiedStationeryMetadata->get($st->id);
                                $semanticClassifications = $legacyKey?->product?->classifications ?? collect();
                                $unifiedBrand = $legacyKey?->product?->brands?->first()?->name;
                                $currentStock = (int) ($st->current_stock ?? 0);
                            @endphp
                            <tr>
                                <td>
                                    @if($st->image_path)<img class="book-cover-thumbnail" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($st->image_path) }}" alt="{{ $st->name }} image" loading="eager" style="width:32px;height:42px;object-fit:contain;float:left;margin:0 8px 3px 0;border-radius:4px;background:#fff">@else<span class="book-cover-placeholder" title="No image uploaded"><i class="bi bi-image"></i></span>@endif
                                    <div class="book-row-title">{{ $st->name }}</div>
                                    @php($normalizedName = mb_strtolower(trim((string) $st->name)))
                                    @if(($duplicateLookup->get($normalizedName, 0)) > 1)
                                        <div class="book-duplicate-note"><i class="bi bi-exclamation-triangle"></i> {{ $duplicateLookup->get($normalizedName) }} items share this description</div>
                                    @endif
                                    @if(config('features.unified_product_catalog'))
                                        <div class="book-row-classifications">
                                            @forelse($semanticClassifications as $classification)
                                                <span class="book-row-classification"><i class="bi bi-grid"></i>{{ $classification->name }}</span>
                                            @empty
                                                <span class="book-row-classification"><i class="bi bi-grid"></i>Unclassified</span>
                                            @endforelse
                                        </div>
                                    @endif
                                    @if($unifiedBrand)<div class="book-row-meta"><strong>Brand:</strong> {{ $unifiedBrand }}</div>@endif
                                    @if($st->subcategory)<div class="book-row-meta"><strong>Legacy category:</strong> {{ $st->subcategory->name }}</div>@endif
                                    @if($st->code_assigned_at)<div class="book-row-meta">Code added {{ $st->code_assigned_at->format('M d, Y H:i') }}</div>@endif
                                </td>
                                <td>
                                    @if(filled(trim((string) $st->code)))
                                        <code class="book-code">{{ $st->code }}</code>
                                    @else
                                        <span class="book-row-meta">Not assigned</span>
                                    @endif
                                </td>
                                <td data-purchased-qty="{{ (int) ($st->purchased_quantity ?? 0) }}"><span class="book-stock-count">{{ number_format((int) ($st->purchased_quantity ?? 0)) }}</span></td>
                                <td data-current-stock="{{ $currentStock }}">
                                    <span class="book-stock-count">{{ number_format($currentStock) }}</span>
                                    @if($currentStock <= 0)
                                        <span class="book-stock-state is-out">Out of stock</span>
                                    @elseif($currentStock < 10)
                                        <span class="book-stock-state is-low">Low stock</span>
                                    @else
                                        <span class="book-stock-state is-healthy">In stock</span>
                                    @endif
                                </td>
                                <td><span class="book-price">${{ number_format($st->sale_price ?? 0, 3) }}</span></td>
                                <td><span class="book-price">${{ number_format($st->purchase_price ?? 0, 3) }}</span></td>
                                <td class="text-center">
                                    <div class="book-row-actions">
                                        <a href="{{ route('stationeries.edit', array_merge(['stationery' => $st->id], request()->query())) }}" class="book-row-action" title="Edit" aria-label="Edit"><i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span></a>
                                        <form action="{{ route('stationeries.destroy', array_merge(['stationery' => $st->id], request()->query())) }}" method="POST" class="d-inline" data-confirm="Permanently delete this item?" data-confirm-title="Delete Item" data-confirm-button="Delete">
                                            @csrf @method('DELETE')
                                            <button class="book-row-action is-delete" type="submit" title="Delete" aria-label="Delete"><i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="books-empty"><i class="bi bi-box-seam d-block mb-2"></i>No stationery items found matching your current selection.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($stationeries->hasPages())
            <div class="books-pagination no-print">{{ $stationeries->links() }}</div>
        @endif
    </div>
</div>

<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content books-scanner-panel">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Registry Scanner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body"><div id="reader" class="rounded overflow-hidden"></div></div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
window.addEventListener('load', function () {
    const scanBtn = document.getElementById('scanBtn');
    const codeInput = document.getElementById('searchCode');
    const modalEl = document.getElementById('scannerModal');
    const scannerModal = new bootstrap.Modal(modalEl);
    let html5QrCode = null;

    scanBtn.addEventListener('click', async function () {
        if (!window.isSecureContext) {
            if (window.libraryUI?.explainCameraAccess) await window.libraryUI.explainCameraAccess();
            else alert('Camera access requires HTTPS or a trusted certificate.');
            return;
        }

        scannerModal.show();
        setTimeout(async () => {
            html5QrCode = new Html5Qrcode('reader');
            try {
                const devices = await Html5Qrcode.getCameras();
                if (devices && devices.length > 0) {
                    const backCamera = devices.find(device => device.label.toLowerCase().includes('back')) || devices[0];
                    await html5QrCode.start(backCamera.id, { fps: 15, qrbox: 250 }, decodedText => {
                        codeInput.value = decodedText;
                        codeInput.form.submit();
                        html5QrCode.stop().then(() => scannerModal.hide());
                    });
                }
            } catch (error) {
                if (window.libraryUI?.explainCameraAccess) await window.libraryUI.explainCameraAccess(error);
                else alert('Camera Access Error');
            }
        }, 300);
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        if (html5QrCode) {
            html5QrCode.stop().catch(() => {});
            document.getElementById('reader').innerHTML = '';
        }
    });
});
</script>
@endsection
