@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/book-editor.css') }}">

<div class="detail-shell book-editor-page">
    {{-- LIGHTING AMBIANCE --}}
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="book-editor-shell position-relative" style="z-index: 2;">

        {{-- HEADER --}}
        <div class="detail-topbar book-editor-header">
            <div><h1 class="detail-title">Edit Book</h1><p class="detail-copy">Update its identity, classification, bibliographic metadata, pricing, and available units.</p></div>
            <a href="{{ route('books.index', request()->query()) }}" class="book-back-action"><i class="bi bi-arrow-left"></i> Back to Books</a>
        </div>

        {{-- FORM PANEL --}}
        <section class="book-form-surface">
            <form action="{{ route('books.update', array_merge(['book' => $book->id], request()->query())) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="antoine_image_url" value="">

                <div class="book-form-body">
                @if(($unifiedMetadata['enabled'] ?? false) === true)
                    <div class="book-compatibility-note"><i class="bi bi-info-circle"></i><span><strong>Compatibility notice:</strong> Unified metadata is updated here, while the existing book record remains the source of truth for stock, invoices, costing, and reports.</span></div>
                @endif

                @if($errors->any())
                    <div class="book-validation-alert" role="alert"><i class="bi bi-exclamation-circle"></i><div>
                        <strong>The book was not updated.</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul></div>
                    </div>
                @endif

                <div class="identity-grid book-form-grid">
                    <div class="book-section-marker book-identity-marker"><div class="book-section-heading"><i class="bi bi-book"></i>Book identity</div></div>
                    {{-- CODE WITH INTEGRATED SCANNER --}}
                    <div class="form-group-custom book-code-field">
                        <label class="metric-label">ISBN / Internal Code <span class="text-muted">(optional)</span></label>
                        <div class="d-flex gap-2">
                            <div class="flex-grow-1">
                                <input type="text" id="code" name="code" class="pro-input w-100"
                                       value="{{ old('code', $book->code) }}" placeholder="Scan, type, or leave blank" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input data-barcode-scan-target data-barcode-capture-only>
                                <small id="codeMessage" class="text-danger mt-1 d-block" style="font-size: 0.75rem; font-weight: 600;"></small>
                            </div>
                            <button type="button" id="scanBtn" class="book-scan-button">
                                <i class="bi bi-upc-scan"></i><span class="ms-1 d-none d-md-inline">Scan</span>
                            </button>
                        </div>
                    </div>

                    {{-- TITLE --}}
                    <div class="form-group-custom book-title-field">
                        <label class="metric-label">Book Title</label>
                        <input type="text" id="title" name="title" class="pro-input"
                               value="{{ old('title', $book->title) }}" required placeholder="e.g. The Great Gatsby">
                    </div>
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Book Cover Image <span class="text-muted">(optional, JPG/PNG/WebP up to 5 MB)</span></label>
                        @if($book->image_path)<div class="mb-2"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($book->image_path) }}" alt="Current book cover" style="width:76px;height:100px;object-fit:contain;border-radius:8px"><label class="ms-2"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div>@endif
                        <input type="file" name="image" class="pro-input" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <div class="form-group-custom span-full book-description-field">
                        <label class="metric-label">Description</label>
                        <textarea id="description" name="description" class="pro-input" rows="3" placeholder="Edition, grade, notes, or Arabic subtitle">{{ old('description', $book->description) }}</textarea>
                    </div>

                    <div class="book-section-marker book-school-marker"><div class="book-section-heading"><i class="bi bi-bank"></i>School information</div></div>
                    <div class="form-group-custom book-schools-field">
                        <label class="metric-label">Schools</label>
                        @php($selectedSchools = old('school_names', $book->school_names ?? []))
                        @include('books.partials.multi-picker', ['id' => 'school_names', 'name' => 'school_names[]', 'label' => 'Schools', 'options' => $schools, 'selected' => $selectedSchools, 'placeholder' => 'Select one or more schools'])
                        <small class="text-muted">Choose any number of schools. Manage choices in Schools &amp; Classes.</small>
                    </div>

                    <div class="form-group-custom book-classes-field">
                        <label class="metric-label">Classes</label>
                        @php($selectedClasses = old('grade_names', $book->grade_names ?? []))
                        @include('books.partials.multi-picker', ['id' => 'grade_names', 'name' => 'grade_names[]', 'label' => 'Classes', 'options' => $classes, 'selected' => $selectedClasses, 'placeholder' => 'Select one or more classes'])
                        <small class="text-muted">Choose any number of classes. Manage choices in Schools &amp; Classes.</small>
                    </div>

                    <div class="form-group-custom span-full book-lookup-field">
                        @include('books.partials.antoine-lookup')
                    </div>

                    <div class="book-section-marker book-classification-marker"><div class="book-section-heading"><i class="bi bi-layers"></i>Classification &amp; publishing</div><p class="book-section-copy">Choose a semantic book type such as Novels or School Books. Publisher and bibliographic details remain attributes.</p></div>
                    @include('products.partials.unified-metadata-fields')

                    {{-- LEGACY PUBLISHER --}}
                    <div class="form-group-custom book-legacy-field">
                        <label class="metric-label">Legacy Publisher / Imprint</label>
                        <select name="book_subcategory_id" id="subcategory" class="pro-input pro-select">
                            <option value="">-- No legacy publisher --</option>
                            @foreach($subcategories as $sub)
                                <option value="{{ $sub->id }}"
                                    {{ (int) old('book_subcategory_id', $book->book_subcategory_id) === $sub->id ? 'selected' : '' }}>
                                    {{ $sub->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="book-section-marker book-inventory-marker"><div class="book-section-heading"><i class="bi bi-tag"></i>Inventory &amp; pricing</div></div>
                    {{-- SALE PRICE --}}
                    <div class="form-group-custom book-price-field">
                        <label class="metric-label">Sale Price ($)</label>
                        <input type="number" step="0.0001" id="sale_price" name="sale_price" class="pro-input"
                               value="{{ old('sale_price', $book->sale_price) }}" placeholder="0.000">
                    </div>

                    {{-- QUANTITY (READONLY) --}}
                    <div class="form-group-custom book-quantity-field">
                        <label class="metric-label">Stock Count</label>
                        <input type="number" name="quantity" class="pro-input book-stock-readonly"
                               value="{{ old('quantity', $book->quantity) }}" readonly>
                    </div>
                </div>

                @if(auth()->user()->canUseProductUnits())
                    <div class="row g-3 mt-2">
                        <div class="col-12 book-section-marker"><div class="book-section-heading"><i class="bi bi-box-seam"></i>Extra units</div><p class="book-section-copy">Optional units remain tied to the same piece-based stock record.</p></div>
                        @include('partials.product-units-form', ['product' => $book, 'unitFormId' => 'bookUnitsForm'])
                    </div>
                @endif

                <div class="book-action-bar">
                    <a href="{{ route('books.index', request()->query()) }}" class="book-secondary-action">Cancel</a>
                    <button type="submit" class="book-primary-action"><i class="bi bi-floppy"></i>Update Book</button>
                </div>
                </div>
            </form>
        </section>
    </div>
</div>

{{-- SCANNER MODAL --}}
<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content book-scanner-panel" style="padding: 20px;">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Barcode Scanner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reader" style="width:100%; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.1);"></div>
                <p class="text-center mt-3 text-muted" style="font-size: 0.8rem;">Align barcode within the scanning region</p>
            </div>
        </div>
    </div>
</div>

@if(false)
<style>
/* THEME CORE: Deep Slate & Sky Blue */
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(14, 165, 233, 0.1), transparent 35%),
                linear-gradient(160deg, #050a0f 0%, #0c121d 100%);
    position: relative; overflow: hidden; color: #f8fafc;
}
.detail-orb { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.detail-orb-one { width: 450px; height: 450px; background: #0ea5e9; top: -100px; left: -150px; }
.detail-orb-two { width: 350px; height: 350px; background: #1e293b; bottom: -50px; right: -50px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; }
.detail-kicker { color: #38bdf8; font: 500 0.7rem 'DM Mono', monospace; letter-spacing: 0.25em; margin-bottom: 8px; }
.detail-copy { color: #94a3b8; max-width: 500px; line-height: 1.6; font-size: 0.9rem; }

.glass-panel {
    background: rgba(15, 23, 42, 0.75);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; padding: 35px; backdrop-filter: blur(20px);
}

.identity-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
.span-full { grid-column: span 2; }

.form-group-custom { display: flex; flex-direction: column; }
.metric-label { color: #64748b; font: 600 0.65rem 'DM Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 10px; }

.pro-input {
    background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px; padding: 14px 18px; color: #f8fafc; font-size: 0.95rem; transition: all 0.3s ease;
}
.pro-input:focus {
    outline: none; border-color: #38bdf8; background: rgba(15, 23, 42, 1);
    box-shadow: 0 0 15px rgba(14, 165, 233, 0.2);
}
.pro-select { cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 1rem center; background-size: 1.2em; }

.action-link { display: inline-flex; align-items: center; padding: 0 24px; min-height: 52px; border-radius: 12px; text-decoration: none; font: 600 0.85rem 'DM Mono', monospace; transition: all 0.3s ease; }
.action-link-muted { color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); background: rgba(30, 41, 59, 0.5); }
.action-link-muted:hover { background: rgba(14, 165, 233, 0.2); color: #fff; }
.action-link-primary { color: #0f172a; background: #38bdf8; cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(14, 165, 233, 0.4); }

.panel-badge { padding: 4px 10px; border-radius: 6px; font: 700 0.6rem 'DM Mono', monospace; background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); }

@media (max-width: 600px) { .identity-grid { grid-template-columns: 1fr; } .span-full { grid-column: span 1; } }
</style>
@endif

{{-- JS ENGINE --}}
<script>
const codeInput = document.getElementById('code');
const titleInput = document.getElementById('title');
const saleInput = document.getElementById('sale_price');
const subSelect = document.getElementById('subcategory');
const codeMessage = document.getElementById('codeMessage');
const lookupCard = document.querySelector('.antoine-card');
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

    titleInput.readOnly = false;
    saleInput.readOnly = false;
    subSelect.disabled = false;
    codeMessage.textContent = '';
    codeInput.style.borderColor = "rgba(255, 255, 255, 0.1)";

    if (!code) return;

    typingTimer = setTimeout(() => {
        fetch(`/books/check-code/${code}`)
            .then(res => res.json())
            .then(bookData => {
                if (!bookData) return;
                if (bookData.id !== {{ $book->id }}) {
                    codeMessage.textContent = 'CONFLICT: Identifier already assigned to another title.';
                    codeInput.style.borderColor = "#ef4444";
                    titleInput.readOnly = true;
                    saleInput.readOnly = true;
                    subSelect.disabled = true;
                }
            });
    }, delay);
});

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

    if (typeof result.price === 'number') {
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

    lookupStatus.textContent = 'Selected Antoine result copied into the form. Review changes before updating the local record.';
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
                    let backCamera = devices.find(device => device.label.toLowerCase().includes('back'));
                    const cameraId = backCamera ? backCamera.id : devices[0].id;

                    await html5QrCode.start(
                        cameraId,
                        { fps: 15, qrbox: {width: 250, height: 150} },
                        function (decodedText) {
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
