@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/book-editor.css') }}">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/html5-qrcode"></script>

<div class="reports-shell book-editor-page">
    {{-- LIGHTING EFFECTS --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="book-editor-shell position-relative" style="z-index: 2;">

        {{-- HEADER --}}
        <div class="reports-header book-editor-header">
            <div>
                <h1 class="reports-title">Add New Book</h1>
                <p class="reports-copy">Register a title, classify it, and set its opening stock.</p>
            </div>
            <div>
                <a href="{{ route('books.index', request()->query()) }}" class="book-back-action"><i class="bi bi-arrow-left"></i> Back to Books</a>
            </div>
        </div>

        {{-- FORM SECTION --}}
        <div>
            <div>
                <div class="book-form-surface">
                    <form action="{{ route('books.store', request()->query()) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="antoine_image_url" value="">

                        <div class="book-form-body">
                        @if(($unifiedMetadata['enabled'] ?? false) === true)
                            <div class="book-compatibility-note"><i class="bi bi-info-circle"></i><span><strong>Compatibility notice:</strong> Unified metadata is added here, while the existing book record remains the source of truth for stock, invoices, costing, and reports.</span></div>
                        @endif
                        @if($errors->any())
                            <div class="book-validation-alert" role="alert"><i class="bi bi-exclamation-circle"></i><div><strong>The book was not created.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
                        @endif

                        <div class="row g-3 book-form-grid">
                            <div class="col-12 book-section-marker book-identity-marker"><div class="book-section-heading"><i class="bi bi-book"></i>Book identity</div></div>
                            <div class="col-md-6 book-code-field">
                                <label for="code" class="field-label mb-2">Registry Code / ISBN <span class="text-muted">(optional)</span></label>
                                <div class="d-flex gap-2">
                                    <input type="text" id="code" name="code" class="inv-input" placeholder="Scan, type, or leave blank..." value="{{ old('code') }}" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-scan-target data-barcode-capture-only>
                                    <button type="button" id="scanBtn" class="book-scan-button" aria-label="Scan barcode"><i class="bi bi-upc-scan"></i></button>
                                </div>
                                <div id="codeMessage" class="small mt-2 text-warning fw-bold" style="font-size: 0.65rem;">Leave empty if you want to generate labels later from the dashboard.</div>
                            </div>

                            <div class="col-md-6 book-legacy-field">
                                <label for="subcategory" class="field-label mb-2">Legacy Publisher / Imprint</label>
                                <select id="subcategory" name="book_subcategory_id" class="inv-input">
                                    <option value="">-- No legacy publisher --</option>
                                    @foreach($subcategories as $sub)
                                        <option value="{{ $sub->id }}" {{ old('book_subcategory_id') == $sub->id ? 'selected' : '' }}>
                                            {{ $sub->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6 book-title-field">
                                <label for="title" class="field-label mb-2">Book Title</label>
                                <input type="text" id="title" name="title" class="inv-input" placeholder="Full name of the book" value="{{ old('title') }}" required>
                            </div>
                            <div class="col-12">
                                <label for="image" class="field-label mb-2">Book Cover Image <span class="text-muted">(optional, JPG/PNG/WebP up to 5 MB)</span></label>
                                <input type="file" id="image" name="image" class="inv-input" accept="image/jpeg,image/png,image/webp">
                            </div>

                            <div class="col-12 book-description-field">
                                <label for="description" class="field-label mb-2">Description <span class="text-muted">(optional)</span></label>
                                <textarea id="description" name="description" class="inv-input" rows="3" placeholder="Edition, grade, notes, or Arabic subtitle">{{ old('description') }}</textarea>
                            </div>

                            <div class="col-12 book-section-marker book-school-marker"><div class="book-section-heading"><i class="bi bi-bank"></i>School information</div></div>
                            <div class="col-md-6 book-schools-field">
                                <label for="school_names" class="field-label mb-2">Schools <span class="text-muted">(optional)</span></label>
                                @include('books.partials.multi-picker', ['id' => 'school_names', 'name' => 'school_names[]', 'label' => 'Schools', 'options' => $schools, 'selected' => old('school_names', []), 'placeholder' => 'Select one or more schools'])
                                <small class="text-muted">Choose any number of schools. Add choices in Schools &amp; Classes.</small>
                            </div>

                            <div class="col-md-6 book-classes-field">
                                <label for="grade_names" class="field-label mb-2">Classes <span class="text-muted">(optional)</span></label>
                                @include('books.partials.multi-picker', ['id' => 'grade_names', 'name' => 'grade_names[]', 'label' => 'Classes', 'options' => $classes, 'selected' => old('grade_names', []), 'placeholder' => 'Select one or more classes'])
                                <small class="text-muted">Choose any number of classes. Add choices in Schools &amp; Classes.</small>
                            </div>

                            <div class="col-12 book-lookup-field">
                                @include('books.partials.antoine-lookup')
                            </div>

                            <div class="col-12 book-section-marker book-classification-marker"><div class="book-section-heading"><i class="bi bi-layers"></i>Classification &amp; publishing</div><p class="book-section-copy">Choose a semantic book type such as Novels or School Books. Publisher and bibliographic details remain attributes.</p></div>
                            <div class="col-12 book-section-marker book-inventory-marker"><div class="book-section-heading"><i class="bi bi-tag"></i>Inventory &amp; pricing</div></div>
                            <div class="col-md-6 book-price-field">
                                <label for="sale_price" class="field-label mb-2">Unit Sale Price</label>
                                <div class="position-relative">
                                    <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted">$</span>
                                    <input type="number" step="0.0001" id="sale_price" name="sale_price" class="inv-input ps-4" placeholder="0.000" value="{{ old('sale_price') }}">
                                </div>
                            </div>

                            <div class="col-md-6 book-quantity-field">
                                <label for="quantity" class="field-label mb-2">Initial Stock Quantity</label>
                                <input type="number" id="quantity" name="quantity" class="inv-input" placeholder="0" value="{{ old('quantity', 0) }}" required>
                            </div>

                            @include('products.partials.unified-metadata-fields')

                            @if(auth()->user()->canUseProductUnits())
                                <div class="col-12 book-section-marker book-units-marker"><div class="book-section-heading"><i class="bi bi-box-seam"></i>Extra units</div><p class="book-section-copy">Optional units remain tied to the same piece-based stock record.</p></div>
                                @include('partials.product-units-form', ['unitFormId' => 'bookUnitsForm'])
                            @endif

                            <div class="col-12 book-submit-field">
                                <div class="book-action-bar">
                                    <a href="{{ route('books.index', request()->query()) }}" class="book-secondary-action">Cancel</a>
                                    <button type="submit" class="book-primary-action"><i class="bi bi-floppy"></i>Create Book</button>
                                </div>
                            </div>
                        </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- SCANNER MODAL --}}
<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content scanner-glass book-scanner-panel">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Registry Scanner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reader" class="rounded overflow-hidden"></div>
            </div>
        </div>
    </div>
</div>

@if(false)
<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #060d13 0%, #0a1a12 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Lights */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.12; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #10b981; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #0ea5e9; left: -100px; bottom: -100px; }

/* Header & Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-kicker { color: #10b981; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.95rem; }

/* Card & Form UI */
.report-section-card {
    background: rgba(15, 26, 20, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 28px; backdrop-filter: blur(20px); padding: 40px;
}
.inv-input {
    width: 100%; background: #060d13; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px; color: #f8fafc; padding: 12px 18px; font-size: 0.9rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1); }
.field-label { font-size: 0.7rem; color: #64748b; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; }

/* Buttons */
.action-btn { border: none; border-radius: 14px; font-weight: 700; font-size: 0.85rem; transition: 0.3s; text-decoration: none; }
.btn-emerald-glass { background: #10b981; color: #060d13; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2); }
.btn-emerald-glass:hover { transform: translateY(-2px); background: #34d399; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
.reports-back:hover { background: rgba(255,255,255,0.1); }

.scanner-glass { background: #060d13; border: 1px solid #10b981; border-radius: 24px; color: #fff; }
</style>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const lookupCard = document.querySelector('.antoine-card');
    const codeInput = document.getElementById('code');
    const titleInput = document.getElementById('title');
    const saleInput = document.getElementById('sale_price');
    const quantityInput = document.getElementById('quantity');
    const codeMessage = document.getElementById('codeMessage');
    const subSelect = document.getElementById('subcategory');
    const lookupQuery = document.getElementById('antoineLookupQuery');
    const lookupStatus = document.getElementById('antoineStatus');
    const lookupSuggestions = document.getElementById('antoineSuggestions');
    const lookupResults = document.getElementById('antoineResults');
    const searchBtn = document.getElementById('antoineSearchBtn');
    const schoolBtn = document.getElementById('antoineSchoolBtn');
    const lookupUrl = lookupCard?.dataset.lookupUrl;
    const lookupModal = document.getElementById('antoineModal');

    let typingTimer;
    const delay = 400;

    codeInput.addEventListener('input', function () {
        clearTimeout(typingTimer);
        const code = this.value.trim();
        if (!code) { resetForm(); return; }

        typingTimer = setTimeout(() => {
            fetch(`/books/check-code/${code}`)
                .then(res => res.json())
                .then(book => {
                    if (!book) { setReadonly(false); codeMessage.textContent = ''; return; }
                    titleInput.value = book.title;
                    saleInput.value = book.sale_price ?? '';
                    quantityInput.value = book.quantity;
                    if (subSelect && book.book_subcategory_id) subSelect.value = book.book_subcategory_id;
                    setReadonly(true);
                    codeMessage.textContent = 'NOTICE: CODE EXISTS. FIELD LOCKED.';
                });
        }, delay);
    });

    function resetForm() {
        setReadonly(false);
        titleInput.value = '';
        saleInput.value = '';
        quantityInput.value = 0;
        codeMessage.textContent = '';
        if (subSelect) subSelect.value = '';
    }

    function setReadonly(state) {
        titleInput.readOnly = state;
        saleInput.readOnly = state;
        quantityInput.readOnly = state;
        subSelect.disabled = state;
    }

    function guessLookupQuery() {
        return (codeInput.value || titleInput.value || '').trim();
    }

    function formatPrice(price) {
        return typeof price === 'number' ? `$${price.toFixed(3)}` : 'Price unavailable';
    }

    function fillFromAntoine(result) {
        titleInput.value = result.title ?? titleInput.value;
        const imageUrlInput = document.querySelector('input[name="antoine_image_url"]');
        if (imageUrlInput) imageUrlInput.value = result.image ?? '';
        if (!saleInput.value && typeof result.price === 'number') {
            saleInput.value = result.price.toFixed(3);
        } else if (typeof result.price === 'number') {
            saleInput.value = result.price.toFixed(3);
        }

        if (result.barcode) {
            codeInput.value = result.barcode;
        } else if (!codeInput.value) {
            const numericSeed = (lookupQuery.value || '').replace(/[^\dXx-]/g, '');
            if (numericSeed) {
                codeInput.value = numericSeed;
            }
        }

        lookupStatus.textContent = 'Selected Antoine result copied into the form. Review it, choose a category, then save locally.';
        closeLookupModal();
    }

    function renderSuggestions(items) {
        if (!items.length) {
            lookupSuggestions.hidden = true;
            lookupSuggestions.innerHTML = '';
            return;
        }

        lookupSuggestions.hidden = false;
        lookupSuggestions.innerHTML = items.slice(0, 6).map(item => `
            <button type="button" class="antoine-chip" data-title="${escapeHtml(item.title)}">
                ${escapeHtml(item.title)}${item.num_results ? ` (${item.num_results})` : ''}
            </button>
        `).join('');

        lookupSuggestions.querySelectorAll('.antoine-chip').forEach(button => {
            button.addEventListener('click', () => {
                lookupQuery.value = button.dataset.title || '';
                runAntoineLookup('search');
            });
        });
    }

    function renderResults(items) {
        if (!items.length) {
            lookupResults.hidden = false;
            lookupResults.innerHTML = '<div class="antoine-empty"><div class="antoine-empty-title">No Antoine matches found.</div><div class="antoine-result-meta">Try a shorter title, ISBN, or browse the school shelf.</div></div>';
            return;
        }

        lookupResults.hidden = false;
        lookupResults.innerHTML = `
            <table class="antoine-table">
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>Barcode / ISBN</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    ${items.map((item, index) => `
                        <tr>
                            <td>
                                <div class="antoine-result-cover">
                                    ${item.image ? `<img src="${escapeAttribute(item.image)}" alt="${escapeAttribute(item.title || 'Book cover')}" loading="lazy">` : '<div class="antoine-result-cover-placeholder">No image</div>'}
                                </div>
                            </td>
                            <td>
                                <div class="antoine-result-title">${escapeHtml(item.title || 'Untitled')}</div>
                            </td>
                            <td>
                                <div class="antoine-result-meta">${escapeHtml(item.barcode || 'No barcode')}</div>
                            </td>
                            <td>
                                <div class="antoine-result-meta">${escapeHtml(formatPrice(typeof item.price === 'number' ? item.price : null))}</div>
                            </td>
                            <td>
                                <div class="antoine-result-meta">${escapeHtml(item.availability === 'contact-us' ? 'Contact us' : item.availability === 'search-only' ? 'Search result only' : 'Available')}</div>
                            </td>
                            <td>
                                <div class="antoine-result-actions">
                                    <button type="button" class="antoine-button antoine-button-primary antoine-apply" data-index="${index}">Use This Book</button>
                                    ${item.url ? `<a href="${escapeAttribute(item.url)}" target="_blank" rel="noopener noreferrer" class="antoine-link">Open Antoine</a>` : ''}
                                </div>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        lookupResults.querySelectorAll('.antoine-apply').forEach(button => {
            button.addEventListener('click', () => {
                fillFromAntoine(items[Number(button.dataset.index)]);
            });
        });
    }

    async function runAntoineLookup(scope) {
        const query = (lookupQuery.value || guessLookupQuery()).trim();
        if (!lookupUrl) return;

        if (scope === 'search' && !query) {
            lookupStatus.textContent = 'Type an ISBN or title first, then search Antoine.';
            return;
        }

        lookupStatus.textContent = scope === 'school'
            ? 'Loading Antoine school shelf...'
            : 'Searching Antoine...';

        openLookupModal();
        lookupResults.hidden = true;

        const params = new URLSearchParams({
            scope,
            limit: '12',
        });

        if (query) {
            params.set('q', query);
        }

        try {
            const response = await fetch(`${lookupUrl}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Lookup failed');
            }

            renderSuggestions(payload.suggestions || []);
            renderResults(payload.results || []);
            lookupStatus.textContent = payload.lookup_mode === 'fallback'
                ? 'Antoine search was slow, so quick suggestions were loaded instead. You can still use a title or open Antoine search.'
                : `Loaded ${(payload.results || []).length} Antoine result(s).`;
        } catch (error) {
            lookupSuggestions.hidden = true;
            lookupResults.hidden = false;
            lookupResults.innerHTML = '<div class="antoine-empty"><div class="antoine-empty-title">Antoine lookup is unavailable right now.</div><div class="antoine-result-meta">Please try again in a moment.</div></div>';
            lookupStatus.textContent = error.message || 'Lookup failed.';
        }
    }

    function escapeHtml(value) {
        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function escapeAttribute(value) {
        return escapeHtml(value);
    }

    searchBtn?.addEventListener('click', () => {
        if (!lookupQuery.value.trim()) {
            lookupQuery.value = guessLookupQuery();
        }

        runAntoineLookup('search');
    });

    schoolBtn?.addEventListener('click', () => runAntoineLookup('school'));

    lookupQuery?.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            runAntoineLookup('search');
        }
    });

    function openLookupModal() {
        if (!lookupModal) return;
        lookupModal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeLookupModal() {
        if (!lookupModal) return;
        lookupModal.hidden = true;
        document.body.style.overflow = '';
    }

    lookupModal?.querySelectorAll('[data-antoine-close]').forEach(button => {
        button.addEventListener('click', closeLookupModal);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && lookupModal && !lookupModal.hidden) {
            closeLookupModal();
        }
    });

    /* Barcode Scanner logic */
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
                    const backCamera = devices.find(d => d.label.toLowerCase().includes('back')) || devices[0];
                    await html5QrCode.start(
                        backCamera.id,
                        { fps: 15, qrbox: 250 },
                        decodedText => {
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
        }, 300);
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
