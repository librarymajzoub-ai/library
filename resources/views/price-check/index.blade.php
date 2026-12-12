@extends('layouts.app')

@section('content')
<main class="price-check-page">
    <div class="price-check-shell">
        <header class="price-check-header">
            <div>
                <h1>Price Check</h1>
                <p>Scan an item code to see its designation and sale price.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="back-link"><i class="bi bi-arrow-left"></i> Dashboard</a>
        </header>

        <form id="priceCheckForm" class="scan-bar" autocomplete="off">
            <label for="codeInput">Item code</label>
            <div class="scan-controls">
                <div class="code-field">
                    <i class="bi bi-upc-scan" aria-hidden="true"></i>
                    <input id="codeInput" type="text" data-barcode-input data-barcode-scan-input data-barcode-scan-target placeholder="Scan or type a code" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" autofocus>
                </div>
                <button type="submit" class="lookup-btn"><i class="bi bi-search"></i><span>Check</span></button>
                <button type="button" id="cameraButton" class="camera-btn" title="Scan with camera" aria-label="Scan with camera"><i class="bi bi-camera"></i></button>
                <input type="file" id="barcodePhotoInput" accept="image/*" capture="environment" hidden>
            </div>
        </form>

        <section id="resultPanel" class="result-panel" aria-live="polite">
            <div id="emptyState" class="empty-result">
                <i class="bi bi-upc"></i>
                <strong>Ready to scan</strong>
            </div>
            <div id="loadingState" class="loading-result" hidden>
                <span class="spinner-border" aria-hidden="true"></span>
                <strong>Checking item...</strong>
            </div>
            <div id="itemResult" class="item-result" hidden>
                <div class="item-copy">
                    <span class="item-type">Item Designation</span>
                    <h2 id="itemName"></h2>
                    <span id="itemCode" class="item-code"></span>
                </div>
                <div class="price-block">
                    <span>Sale price</span>
                    <strong><span id="itemPrice">0.000</span> <small>USD</small></strong>
                    <div class="price-lbp"><span id="itemPriceLbp">0</span> <small>LBP</small></div>
                </div>
            </div>
            <div id="errorState" class="error-result" hidden>
                <i class="bi bi-exclamation-circle"></i>
                <strong id="errorMessage">Item not found</strong>
            </div>
        </section>
    </div>
</main>

<div class="modal fade" id="priceScannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content scanner-modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Scan item code</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="cameraStatus" class="camera-status">Opening camera...</div>
                <div id="priceScannerReader"></div>
            </div>
        </div>
    </div>
</div>

<style>
.price-check-page{min-height:calc(100vh - 70px);background:#f3f4f6;color:#111827;padding:clamp(24px,5vw,64px) 18px;font-family:Inter,system-ui,sans-serif}
.price-check-shell{width:min(980px,100%);margin:0 auto}
.price-check-header{display:flex;align-items:flex-start;justify-content:space-between;gap:24px;margin-bottom:34px}
.price-check-header h1{font-size:clamp(2rem,4vw,3.25rem);line-height:1.05;font-weight:800;margin:0 0 10px;letter-spacing:0;color:#111827}
.price-check-header p{margin:0;color:#4b5563;font-size:1rem}
.back-link{display:inline-flex;align-items:center;gap:8px;color:#374151;text-decoration:none;font-weight:700;white-space:nowrap;padding:10px 0}
.scan-bar{background:#fff;border:1px solid #d1d5db;border-radius:8px;padding:22px;margin-bottom:18px;box-shadow:0 8px 25px rgba(15,23,42,.06)}
.scan-bar>label{display:block;color:#374151;font-size:.78rem;font-weight:800;margin-bottom:9px;text-transform:uppercase}
.scan-controls{display:grid;grid-template-columns:minmax(0,1fr) auto 48px;gap:10px}
.code-field{position:relative;display:flex;align-items:center}.code-field>i{position:absolute;left:16px;font-size:1.3rem;color:#0369a1}
.code-field input{width:100%;height:54px;border:2px solid #9ca3af;border-radius:7px;padding:0 16px 0 50px;color:#111827;background:#fff;font-size:1.12rem;font-weight:650;outline:none}
.code-field input:focus{border-color:#0369a1;box-shadow:0 0 0 3px rgba(3,105,161,.14)}
.lookup-btn,.camera-btn{height:54px;border:0;border-radius:7px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.lookup-btn{background:#0369a1;color:#fff;padding:0 24px}.lookup-btn:hover{background:#075985}.camera-btn{width:48px;background:#111827;color:#fff;font-size:1.2rem}
.result-panel{min-height:310px;background:#fff;border:1px solid #d1d5db;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:clamp(24px,5vw,52px)}
.empty-result,.loading-result,.error-result{text-align:center;color:#6b7280}.empty-result i,.error-result i{display:block;font-size:3rem;margin-bottom:12px}.empty-result strong,.loading-result strong,.error-result strong{display:block;font-size:1.08rem;color:#374151}
.loading-result .spinner-border{width:2rem;height:2rem;margin-bottom:14px;color:#0369a1}.error-result i,.error-result strong{color:#b91c1c}
.item-result{width:100%;display:grid;grid-template-columns:minmax(0,1fr) minmax(250px,34%);align-items:stretch;gap:42px}
.item-copy{align-self:center}.item-type{display:block;color:#0369a1;font-size:.76rem;font-weight:800;text-transform:uppercase;margin-bottom:10px}.item-copy h2{font-size:clamp(1.7rem,4vw,2.7rem);line-height:1.12;margin:0 0 20px;color:#111827;letter-spacing:0}.item-code{font-family:ui-monospace,monospace;color:#374151;background:#f3f4f6;padding:7px 10px;border-radius:5px}
.price-block{background:#ecfdf5;border:1px solid #86efac;border-radius:8px;display:flex;flex-direction:column;justify-content:center;padding:30px;text-align:center}.price-block>span{color:#166534;font-size:.8rem;font-weight:800;text-transform:uppercase}.price-block strong{color:#065f46;font-size:clamp(2.4rem,6vw,4.5rem);line-height:1.05;margin-top:12px;white-space:nowrap}.price-block small{font-size:.9rem}
.price-lbp{margin-top:14px;padding-top:14px;border-top:1px solid #86efac;color:#166534;font-size:clamp(1.45rem,3vw,2.2rem);font-weight:800;line-height:1.1;white-space:nowrap}.price-lbp small{font-size:.78rem}
.scanner-modal-content{border-radius:8px;background:#fff;color:#111827}.scanner-modal-content .modal-title{font-size:1.05rem;font-weight:800}.camera-status{color:#4b5563;margin-bottom:12px;font-size:.88rem}#priceScannerReader{overflow:hidden;border-radius:6px;background:#111827}
@media(max-width:700px){.price-check-header{display:block}.back-link{margin-top:12px}.scan-controls{grid-template-columns:minmax(0,1fr) 48px}.lookup-btn{grid-column:1/-1;grid-row:2}.camera-btn{grid-column:2;grid-row:1}.item-result{grid-template-columns:1fr;gap:24px}.result-panel{min-height:380px}.price-block{min-height:170px}}
</style>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('priceCheckForm');
    const input = document.getElementById('codeInput');
    const states = ['emptyState', 'loadingState', 'itemResult', 'errorState'];
    const modalElement = document.getElementById('priceScannerModal');
    const modal = new bootstrap.Modal(modalElement);
    const photoInput = document.getElementById('barcodePhotoInput');
    let scanner = null;

    function showState(id) { states.forEach(state => document.getElementById(state).hidden = state !== id); }
    function refocus() { input.value = ''; input.focus({ preventScroll: true }); }

    async function lookup(code) {
        code = String(code || '').trim();
        if (!code) { refocus(); return; }
        showState('loadingState');
        try {
            const response = await fetch(@json(route('price-check.lookup')) + '?code=' + encodeURIComponent(code), { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok || !data.found) throw new Error(data.message || 'No item was found for this code.');
            document.getElementById('itemName').textContent = data.name;
            document.getElementById('itemCode').textContent = data.code;
            document.getElementById('itemPrice').textContent = Number(data.sale_price || 0).toFixed(3);
            document.getElementById('itemPriceLbp').textContent = Number(data.sale_price_lbp || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
            showState('itemResult');
            refocus();
        } catch (error) {
            document.getElementById('errorMessage').textContent = error.message;
            showState('errorState');
            refocus();
        }
    }

    form.addEventListener('submit', event => { event.preventDefault(); lookup(input.value); });
    input.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); lookup(input.value); } });

    async function stopScanner() {
        if (!scanner) return;
        try { if (scanner.isScanning) await scanner.stop(); } catch (error) {}
        scanner.clear(); scanner = null;
    }
    modalElement.addEventListener('hidden.bs.modal', stopScanner);
    document.getElementById('cameraButton').addEventListener('click', function () {
        if (!window.isSecureContext) {
            photoInput.value = '';
            photoInput.click();
            return;
        }

        modal.show();
        setTimeout(async function () {
            if (typeof Html5Qrcode === 'undefined') { document.getElementById('cameraStatus').textContent = 'Camera scanner could not load.'; return; }
            scanner = new Html5Qrcode('priceScannerReader');
            try {
                await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 280, height: 130 } }, async code => {
                    await stopScanner(); modal.hide(); lookup(code);
                });
                document.getElementById('cameraStatus').textContent = 'Center the barcode inside the frame.';
            } catch (error) { document.getElementById('cameraStatus').textContent = 'Camera is unavailable. Use the physical scanner or type the code.'; }
        }, 350);
    });

    photoInput.addEventListener('change', async function () {
        const file = this.files?.[0];
        if (!file) { refocus(); return; }
        modal.show();
        document.getElementById('cameraStatus').textContent = 'Reading barcode from photo...';

        setTimeout(async function () {
            if (typeof Html5Qrcode === 'undefined') {
                document.getElementById('cameraStatus').textContent = 'Barcode reader could not load. Type the code instead.';
                return;
            }

            scanner = new Html5Qrcode('priceScannerReader');
            try {
                const code = await scanner.scanFile(file, true);
                await stopScanner();
                modal.hide();
                lookup(code);
            } catch (error) {
                document.getElementById('cameraStatus').textContent = 'Barcode was not clear. Move closer, keep the code straight, and take another photo.';
            }
        }, 300);
    });
});
</script>
@endsection
