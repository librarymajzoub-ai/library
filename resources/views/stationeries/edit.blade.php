@extends('layouts.app')

@section('content')

<div class="detail-shell">
    {{-- LIGHTING AMBIANCE --}}
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 800px;">

        {{-- HEADER --}}
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">INVENTORY MASTER / EDIT MODE</div>
            <h1 class="detail-title">Edit Stock Item</h1>
            <p class="detail-copy mx-auto">Update unique identifiers, valuation, and classification for this stationery asset. The code can stay empty until you generate labels later.</p>

            <div class="mt-3">
                <a href="{{ route('stationeries.index', request()->query()) }}" class="action-link action-link-muted">
                    ← Return to Inventory
                </a>
            </div>
        </div>

        {{-- FORM PANEL --}}
        <section class="glass-panel">
            <div class="panel-heading mb-4 border-bottom pb-3" style="border-color: rgba(255,255,255,0.05) !important;">
                <span>Asset Specifications</span>
                <span class="panel-badge">STOCK: {{ $stationery->quantity }} UNITS</span>
            </div>

            <form action="{{ route('stationeries.update', array_merge(['stationery' => $stationery->id], request()->query())) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="identity-grid">
                    {{-- CODE WITH SCANNER --}}
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Product Identifier (Barcode/Code) <span class="text-muted">(optional)</span></label>
                        <div class="d-flex gap-2">
                            <div class="flex-grow-1">
                                <input type="text" id="code" name="code" class="pro-input w-100"
                                       value="{{ old('code', $stationery->code) }}" placeholder="Scan, type, or leave blank" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-scan-target data-barcode-capture-only>
                                <small id="codeMessage" class="text-danger mt-1 d-block" style="font-size: 0.7rem;"></small>
                            </div>
                            <button type="button" id="scanBtn" class="action-link action-link-muted border-0 px-3" style="min-height: 52px;">
                                📷 <span class="ms-1 d-none d-md-inline">Scan</span>
                            </button>
                        </div>
                    </div>
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Product Image <span class="text-muted">(optional, JPG/PNG/WebP up to 5 MB)</span></label>
                        @if($stationery->image_path)<div class="mb-2"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($stationery->image_path) }}" alt="Current product image" style="width:90px;height:90px;object-fit:contain;border-radius:8px"><label class="ms-2"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div>@endif
                        <input type="file" name="image" class="pro-input" accept="image/jpeg,image/png,image/webp">
                    </div>

                    {{-- NAME --}}
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Item Designation</label>
                        <input type="text" id="name" name="name" class="pro-input"
                               value="{{ old('name', $stationery->name) }}" required placeholder="e.g. Premium Fountain Pen">
                    </div>

                    {{-- SUBCATEGORY --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Classification</label>
                        <select name="stationery_subcategory_id" id="subcategory" class="pro-input pro-select" required>
                            <option value="">-- Select --</option>
                            @foreach($subcategories as $sub)
                                <option value="{{ $sub->id }}"
                                    {{ (int) old('stationery_subcategory_id', $stationery->stationery_subcategory_id) === $sub->id ? 'selected' : '' }}>
                                    {{ $sub->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- SALE PRICE --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Unit Valuation (Sale Price)</label>
                        <input type="number" step="0.0001" id="sale_price" name="sale_price" class="pro-input"
                               value="{{ old('sale_price', $stationery->sale_price) }}" placeholder="0.000">
                    </div>

                    {{-- QUANTITY (READONLY) --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Current Availability</label>
                        <input type="number" name="quantity" class="pro-input" style="opacity: 0.6; cursor: not-allowed;"
                               value="{{ old('quantity', $stationery->quantity) }}" readonly>
                    </div>
                </div>

                <div class="row g-4 mt-2">
                    @include('products.partials.unified-metadata-fields')
                </div>

                @if(auth()->user()->canUseProductUnits())
                    <div class="row g-4 mt-2">
                        @include('partials.product-units-form', ['product' => $stationery, 'unitFormId' => 'stationeryUnitsForm'])
                    </div>
                @endif

                <div class="pt-4 mt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        💾 Update Inventory Record
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

{{-- MODERN SCANNER MODAL --}}
<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-panel" style="padding: 20px; border: 1px solid rgba(139, 92, 246, 0.3);">
            <div class="modal-header border-0">
                <h5 class="detail-kicker mb-0">BARCODE INTERFACE</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reader" style="width:100%; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1);"></div>
                <p class="text-center mt-3 text-muted" style="font-size: 0.8rem;">Position barcode within the frame</p>
            </div>
        </div>
    </div>
</div>

<style>
/* THEME CORE: Violet/Indigo Variant */
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(139, 92, 246, 0.15), transparent 26%),
                radial-gradient(circle at bottom right, rgba(79, 70, 229, 0.15), transparent 24%),
                linear-gradient(160deg, #09111a 0%, #0f172a 50%, #111827 100%);
    position: relative; overflow: hidden; color: #f8fafc;
}
.detail-orb { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.detail-orb-one { width: 400px; height: 400px; background: #8b5cf6; top: -150px; left: -100px; }
.detail-orb-two { width: 350px; height: 350px; background: #6366f1; bottom: -100px; right: -50px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; }
.detail-kicker { color: #a78bfa; font: 500 0.7rem 'DM Mono', monospace; letter-spacing: 0.2em; margin-bottom: 8px; }
.detail-copy { color: #94a3b8; max-width: 500px; line-height: 1.6; font-size: 0.9rem; }

.glass-panel {
    background: rgba(9, 14, 24, 0.88);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; padding: 35px; backdrop-filter: blur(20px);
}

.identity-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
.span-full { grid-column: span 2; }

.form-group-custom { display: flex; flex-direction: column; }
.metric-label { color: #94a3b8; font: 500 0.65rem 'DM Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 10px; }

.pro-input {
    background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px; padding: 14px 18px; color: #f8fafc; font-size: 0.95rem; transition: all 0.3s ease;
}
.pro-input:focus {
    outline: none; border-color: #8b5cf6; background: rgba(15, 23, 42, 0.9);
    box-shadow: 0 0 15px rgba(139, 92, 246, 0.2);
}
.pro-select { cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 1rem center; background-size: 1.2em; }

.action-link { display: inline-flex; align-items: center; padding: 0 24px; min-height: 52px; border-radius: 12px; text-decoration: none; font: 600 0.85rem 'DM Mono', monospace; letter-spacing: 0.05em; transition: all 0.3s ease; }
.action-link-muted { color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,23,42,0.5); }
.action-link-muted:hover { background: rgba(139, 92, 246, 0.2); color: #fff; }
.action-link-primary { color: #ffffff; background: linear-gradient(135deg, #8b5cf6, #6366f1); cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4); }

@media (max-width: 600px) { .identity-grid { grid-template-columns: 1fr; } .span-full { grid-column: span 1; } }
</style>

{{-- JS remains functional but integrated into the new UI --}}
<script>
const codeInput = document.getElementById('code');
const nameInput = document.getElementById('name');
const saleInput = document.getElementById('sale_price');
const subSelect = document.getElementById('subcategory');
const codeMessage = document.getElementById('codeMessage');

let typingTimer;
const delay = 400;

codeInput.addEventListener('input', function() {
    clearTimeout(typingTimer);
    const code = this.value.trim();

    nameInput.readOnly = false;
    saleInput.readOnly = false;
    subSelect.disabled = false;
    codeMessage.textContent = '';
    codeInput.style.borderColor = "rgba(255, 255, 255, 0.1)";

    if (!code) return;

    typingTimer = setTimeout(() => {
        fetch(`/stationeries/check-code/${code}`)
        .then(res => res.json())
        .then(item => {
            if (!item.exists) return;

            if (item.id !== {{ $stationery->id }}) {
                codeMessage.textContent = 'Identifier collision: Code assigned to another item.';
                codeInput.style.borderColor = "#ef4444";
                nameInput.readOnly = true;
                saleInput.readOnly = true;
                subSelect.disabled = true;
            }
        });
    }, delay);
});
</script>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
window.addEventListener('load', function () {
    const scanBtn = document.getElementById('scanBtn');
    const modalEl = document.getElementById('scannerModal');
    const scannerModal = new bootstrap.Modal(modalEl);
    let html5QrCode;

    scanBtn.addEventListener('click', async function () {
        if (!window.isSecureContext) {
            if (window.libraryUI?.explainCameraAccess) {
                await window.libraryUI.explainCameraAccess();
            } else {
                alert('Camera access requires HTTPS or a trusted certificate.');
            }
            return;
        }

        scannerModal.show();
        setTimeout(async () => {
            html5QrCode = new Html5Qrcode("reader");
            try {
                const devices = await Html5Qrcode.getCameras();
                if (devices && devices.length > 0) {
                    let backCamera = devices.find(d => d.label.toLowerCase().includes('back'));
                    const cameraId = backCamera ? backCamera.id : devices[0].id;
                    await html5QrCode.start(
                        cameraId,
                        { fps: 15, qrbox: {width: 250, height: 150} },
                        function(decodedText) {
                            codeInput.value = decodedText;
                            codeInput.dispatchEvent(new Event('input'));
                            html5QrCode.stop().then(() => scannerModal.hide());
                        }
                    );
                }
            } catch (err) {
                console.error(err);
                if (window.libraryUI?.explainCameraAccess) {
                    await window.libraryUI.explainCameraAccess(err);
                }
            }
        }, 500);
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        if (html5QrCode) {
            html5QrCode.stop().catch(()=>{});
            document.getElementById("reader").innerHTML = "";
        }
    });
});
</script>

@endsection
