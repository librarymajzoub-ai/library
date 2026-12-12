@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/book-editor.css') }}">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/html5-qrcode"></script>

<div class="reports-shell book-editor-page">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="book-editor-shell position-relative" style="z-index: 2;">
        <div class="reports-header book-editor-header">
            <div>
                <h1 class="reports-title">Add New Stationery Item</h1>
                <p class="reports-copy">Register an item, classify it, and set its opening stock.</p>
            </div>
            <div>
                <a href="{{ route('stationeries.index', request()->query()) }}" class="book-back-action"><i class="bi bi-arrow-left"></i> Back to Stationery</a>
            </div>
        </div>

        <div class="book-form-surface">
            <form action="{{ route('stationeries.store', request()->query()) }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="book-form-body">
                    @if(($unifiedMetadata['enabled'] ?? false) === true)
                        <div class="book-compatibility-note">
                            <i class="bi bi-info-circle"></i>
                            <span><strong>Compatibility notice:</strong> Unified classifications and brands are added here, while the existing stationery record remains the source of truth for stock, invoices, costing, and reports.</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="book-validation-alert" role="alert">
                            <i class="bi bi-exclamation-circle"></i>
                            <div>
                                <strong>The stationery item was not created.</strong>
                                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        </div>
                    @endif

                    <div class="row g-3 book-form-grid stationery-form-grid">
                        <div class="col-12 book-section-marker stationery-identity-marker">
                            <div class="book-section-heading"><i class="bi bi-box-seam"></i>Item identity</div>
                        </div>

                        <div class="col-md-6 stationery-code-field">
                            <label for="code" class="field-label mb-2">Registry Code / SKU <span class="text-muted">(optional)</span></label>
                            <div class="d-flex gap-2">
                                <input type="text" id="code" name="code" class="inv-input" placeholder="Scan, type, or leave blank..." value="{{ old('code') }}" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-scan-target data-barcode-capture-only>
                                <button type="button" id="scanBtn" class="book-scan-button" aria-label="Scan barcode"><i class="bi bi-upc-scan"></i></button>
                            </div>
                            <div id="codeMessage" class="small mt-2 text-warning fw-bold">Leave empty if you want to generate labels later from Label Studio.</div>
                        </div>

                        <div class="col-md-6 stationery-legacy-field">
                            <label for="subcategory" class="field-label mb-2">Legacy Category</label>
                            <select id="subcategory" name="stationery_subcategory_id" class="inv-input" required>
                                <option value="">Select a legacy category</option>
                                @foreach($subcategories as $sub)
                                    <option value="{{ $sub->id }}" @selected((string) old('stationery_subcategory_id') === (string) $sub->id)>{{ $sub->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Preserved for existing inventory, invoices, and reports.</small>
                        </div>

                        <div class="col-12 stationery-name-field">
                            <label for="name" class="field-label mb-2">Item Name</label>
                            <input type="text" id="name" name="name" class="inv-input" placeholder="e.g. A4 Paper or Blue Ink Pen" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-12">
                            <label for="image" class="field-label mb-2">Product Image <span class="text-muted">(optional, JPG/PNG/WebP up to 5 MB)</span></label>
                            <input type="file" id="image" name="image" class="inv-input" accept="image/jpeg,image/png,image/webp">
                        </div>

                        @if(($unifiedMetadata['enabled'] ?? false) === true)
                            <div class="col-12 book-section-marker stationery-classification-marker">
                                <div class="book-section-heading"><i class="bi bi-diagram-3"></i>Classification &amp; brand</div>
                                <p class="book-section-copy">Select one or more stationery categories and optionally assign a brand. Legacy category compatibility remains unchanged.</p>
                            </div>

                            @include('products.partials.unified-metadata-fields')
                        @endif

                        <div class="col-12 book-section-marker stationery-inventory-marker">
                            <div class="book-section-heading"><i class="bi bi-tag"></i>Inventory &amp; pricing</div>
                        </div>

                        <div class="col-md-6 stationery-price-field">
                            <label for="sale_price" class="field-label mb-2">Unit Sale Price</label>
                            <div class="position-relative">
                                <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted">$</span>
                                <input type="number" step="0.0001" id="sale_price" name="sale_price" class="inv-input ps-4" placeholder="0.000" value="{{ old('sale_price') }}">
                            </div>
                        </div>

                        <div class="col-md-6 stationery-quantity-field">
                            <label for="quantity" class="field-label mb-2">Initial Stock Quantity</label>
                            <input type="number" id="quantity" name="quantity" class="inv-input" placeholder="0" value="{{ old('quantity', 0) }}" required>
                        </div>

                        @if(auth()->user()->canUseProductUnits())
                            <div class="col-12 book-section-marker stationery-units-marker">
                                <div class="book-section-heading"><i class="bi bi-boxes"></i>Extra units</div>
                                <p class="book-section-copy">Optional units remain tied to the same piece-based stock record.</p>
                            </div>
                            @include('partials.product-units-form', ['unitFormId' => 'stationeryUnitsForm'])
                        @endif

                        <div class="col-12 stationery-submit-field">
                            <div class="book-action-bar">
                                <a href="{{ route('stationeries.index', request()->query()) }}" class="book-secondary-action">Cancel</a>
                                <button type="submit" class="book-primary-action"><i class="bi bi-floppy"></i>Create Item</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content scanner-glass book-scanner-panel">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Registry Scanner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body"><div id="reader" class="rounded overflow-hidden"></div></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const codeInput = document.getElementById('code');
    const nameInput = document.getElementById('name');
    const saleInput = document.getElementById('sale_price');
    const quantityInput = document.getElementById('quantity');
    const subSelect = document.getElementById('subcategory');
    const codeMessage = document.getElementById('codeMessage');
    const defaultCodeMessage = codeMessage.textContent;
    let typingTimer;

    codeInput.addEventListener('input', function () {
        clearTimeout(typingTimer);
        const code = this.value.trim();
        if (!code) {
            resetForm();
            codeMessage.textContent = defaultCodeMessage;
            return;
        }

        typingTimer = setTimeout(() => {
            fetch(`/stationeries/check-code/${encodeURIComponent(code)}`)
                .then(response => response.json())
                .then(item => {
                    if (!item.exists) {
                        resetForm();
                        codeMessage.textContent = '';
                        return;
                    }

                    nameInput.value = item.name;
                    saleInput.value = item.sale_price ?? '';
                    quantityInput.value = item.quantity;
                    if (subSelect && item.stationery_subcategory_id) subSelect.value = item.stationery_subcategory_id;
                    setReadonly(true);
                    codeMessage.textContent = 'This code already belongs to an existing stationery item.';
                })
                .catch(() => {
                    setReadonly(false);
                    codeMessage.textContent = 'Code lookup is temporarily unavailable; you can continue entering the item.';
                });
        }, 400);
    });

    function resetForm() {
        setReadonly(false);
        nameInput.value = '';
        saleInput.value = '';
        quantityInput.value = 0;
        if (subSelect) subSelect.value = '';
    }

    function setReadonly(state) {
        nameInput.readOnly = state;
        saleInput.readOnly = state;
        quantityInput.readOnly = state;
        subSelect.disabled = state;
    }

    const scanBtn = document.getElementById('scanBtn');
    const modalEl = document.getElementById('scannerModal');
    const scannerModal = new bootstrap.Modal(modalEl);
    let html5QrCode;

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
                        codeInput.dispatchEvent(new Event('input'));
                        html5QrCode.stop().then(() => scannerModal.hide());
                    });
                }
            } catch (error) {
                if (window.libraryUI?.explainCameraAccess) await window.libraryUI.explainCameraAccess(error);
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
