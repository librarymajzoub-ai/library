@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/books-index.css') }}">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell books-index-page">
    {{-- LIGHTING EFFECTS --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="books-index-shell position-relative" style="z-index: 2;">

        {{-- HEADER --}}
        <div class="reports-header books-index-header no-print">
            <div>
                <h1 class="reports-title">Book Registry</h1>
                <p class="reports-copy">Manage titles, classifications, stock levels, and catalog records.</p>
            </div>
            <div class="books-header-actions">
                <a href="{{ route('dashboard') }}" class="books-action"><i class="bi bi-arrow-left"></i>Dashboard</a>
                <a href="{{ route('bookSubcategories.index') }}" class="books-action"><i class="bi bi-bank"></i>Legacy Publishers</a>
                <a href="{{ route('book-collections.index') }}" class="books-action"><i class="bi bi-collection"></i>Collections</a>
                <a href="{{ route('book-education.index') }}" class="books-action"><i class="bi bi-mortarboard"></i>Schools &amp; Classes</a>
                @if(config('features.unified_product_catalog'))
                    <a href="{{ route('products.taxonomy.index') }}" class="books-action"><i class="bi bi-diagram-3"></i>Classification</a>
                @endif
                <a href="{{ route('books.create', request()->query()) }}" class="books-primary-action"><i class="bi bi-plus-lg"></i>Add New Book</a>
            </div>
        </div>

        <div class="books-result-summary no-print">
            <div>Showing <strong>{{ number_format($books->count()) }}</strong> of <strong>{{ number_format($books->total()) }}</strong> books</div>
            <div>Page <strong>{{ number_format($books->currentPage()) }}</strong> of <strong>{{ number_format($books->lastPage()) }}</strong></div>
        </div>

        {{-- FILTER & SCANNER BAR --}}
        <div class="books-filter-panel no-print">
            <form action="{{ route('books.index') }}" method="GET" class="books-filter-grid">
                <div class="books-filter-search">
                    <label class="field-label mb-2">Search (code or title)</label>
                    <div class="books-search-row">
                        <input type="text" id="code" name="search" class="inv-input" placeholder="Enter registry code or book title..." value="{{ request('search') }}" autocomplete="off" data-barcode-input data-barcode-scan-target data-barcode-submit-on-scan="true">
                        <button type="button" id="scanBtn" class="books-primary-action books-scan-action"><i class="bi bi-upc-scan"></i>Scan</button>
                    </div>
                </div>
                @if(config('features.unified_product_catalog'))
                    <div class="books-filter-short">
                        <label class="field-label mb-2">Classification</label>
                        <select name="classification" class="inv-input">
                            <option value="">All classifications</option>
                            @foreach($bookClassifications as $classification)
                                <option value="{{ $classification->id }}" @selected((int) request('classification') === $classification->id)>{{ $classification->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="books-filter-short">
                    <label class="field-label mb-2">Legacy Publisher / Imprint</label>
                    <select name="subcategory" class="inv-input">
                        <option value="">All legacy publishers</option>
                        <option value="__uncategorized__" {{ request('subcategory') === '__uncategorized__' ? 'selected' : '' }}>
                            Needs Cleanup (Empty / Miscellaneous)
                        </option>
                        @foreach($subcategories as $sub)
                            <option value="{{ $sub->id }}" {{ request('subcategory') == $sub->id ? 'selected' : '' }}>
                                {{ $sub->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">School</label>
                    <select name="school" class="inv-input">
                        <option value="">All Schools</option>
                        @foreach($schools as $school)
                            <option value="{{ $school }}" @selected(request('school') === $school)>{{ $school }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Class</label>
                    <select name="grade" class="inv-input">
                        <option value="">All Classes</option>
                        @foreach($grades as $grade)
                            <option value="{{ $grade }}" @selected(request('grade') === $grade)>{{ $grade }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Stock Level</label>
                    <select name="stock_level" class="inv-input">
                        <option value="">All Stock</option>
                        <option value="out" {{ request('stock_level') == 'out' ? 'selected' : '' }}>Out of Stock</option>
                        <option value="low" {{ request('stock_level') == 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="available" {{ request('stock_level') == 'available' ? 'selected' : '' }}>In Stock</option>
                        <option value="healthy" {{ request('stock_level') == 'healthy' ? 'selected' : '' }}>Healthy Stock</option>
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Cover Image</label>
                    <select name="image_status" class="inv-input">
                        <option value="">All covers</option>
                        <option value="missing" @selected(request('image_status') === 'missing')>Without cover</option>
                        <option value="present" @selected(request('image_status') === 'present')>With cover</option>
                    </select>
                </div>
                <div class="books-filter-short">
                    <label class="field-label mb-2">Title Check</label>
                    <select name="duplicates_only" class="inv-input">
                        <option value="">All Titles</option>
                        <option value="1" {{ request('duplicates_only') ? 'selected' : '' }}>Duplicates Only</option>
                    </select>
                </div>
                <div class="books-filter-sort">
                    <label class="field-label mb-2">Sort</label>
                    <select name="sort" class="inv-input">
                        <option value="title_asc" {{ request('sort', 'title_asc') == 'title_asc' ? 'selected' : '' }}>A to Z</option>
                        <option value="title_desc" {{ request('sort') == 'title_desc' ? 'selected' : '' }}>Z to A</option>
                        <option value="code_recent" {{ request('sort') == 'code_recent' ? 'selected' : '' }}>Recently Coded</option>
                    </select>
                </div>
                <div class="books-filter-apply">
                    <button type="submit" class="books-primary-action books-filter-submit"><i class="bi bi-funnel"></i>Apply filters</button>
                </div>
                <div class="books-filter-reset">
                    <a href="{{ route('books.index') }}" class="books-action books-reset-action"><i class="bi bi-arrow-counterclockwise"></i>Reset</a>
                </div>
            </form>
        </div>

        {{-- ALERTS --}}
        @if(session('success'))
            <div class="books-notice">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="books-notice is-error">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(($duplicateGroupCount ?? 0) > 0)
            <div class="books-notice is-warning">
                Duplicate titles detected: {{ $duplicateGroupCount }} repeated title {{ $duplicateGroupCount === 1 ? 'group' : 'groups' }} found.
            </div>
        @endif

        {{-- REGISTRY TABLE --}}
        <div class="books-table-panel">
            <div class="books-table-scroll">
                <table class="books-registry-table">
                    <thead>
                        <tr>
                            <th>Book Title & Classification</th>
                            <th>Registry Code</th>
                            <th>Stock</th>
                            <th>Sale Price</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($books as $book)
                        @php
                            $legacyKey = $unifiedBookMetadata->get($book->id);
                            $semanticClassifications = $legacyKey?->product?->classifications ?? collect();
                            $unifiedPublisher = $legacyKey?->product?->publishers?->first()?->name;
                        @endphp
                        <tr>
                            <td>
                                @if($book->image_path)<img class="book-cover-thumbnail" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($book->image_path) }}" alt="{{ $book->title }} cover" loading="eager" style="display:block;width:32px !important;height:42px !important;max-width:32px !important;max-height:42px !important;object-fit:contain;float:left;margin:0 8px 3px 0;border-radius:4px;background:#fff">@else<span class="book-cover-placeholder" title="No image uploaded"><i class="bi bi-image"></i></span>@endif
                                <div class="book-row-title">{{ $book->title }}</div>
                                @php($normalizedTitle = mb_strtolower(trim((string) $book->title)))
                                @if(($duplicateLookup->get($normalizedTitle, 0)) > 1)
                                    <div class="book-duplicate-note"><i class="bi bi-exclamation-triangle"></i> {{ $duplicateLookup->get($normalizedTitle) }} books share this title</div>
                                @endif
                                @if(config('features.unified_product_catalog'))
                                    <div class="book-row-classifications">
                                        @forelse($semanticClassifications as $classification)
                                            <span class="book-row-classification"><i class="bi bi-book"></i>{{ $classification->name }}</span>
                                        @empty
                                            <span class="book-row-classification"><i class="bi bi-book"></i>Unclassified</span>
                                        @endforelse
                                    </div>
                                @endif
                                @if($unifiedPublisher || $book->subcategory)
                                    <div class="book-row-meta"><strong>Publisher:</strong> {{ $unifiedPublisher ?? $book->subcategory?->name }}</div>
                                @endif
                                @if(!empty($book->school_names) || !empty($book->grade_names))
                                    <div class="book-row-meta">
                                        @if(!empty($book->school_names)) <strong>Schools:</strong> {{ implode(', ', $book->school_names) }} @endif
                                        @if(!empty($book->school_names) && !empty($book->grade_names)) &middot; @endif
                                        @if(!empty($book->grade_names)) <strong>Classes:</strong> {{ implode(', ', $book->grade_names) }} @endif
                                    </div>
                                @endif
                                @if($book->code_assigned_at)<div class="book-row-meta">Code added {{ $book->code_assigned_at->format('M d, Y H:i') }}</div>@endif
                            </td>
                            <td>
                                @if(filled(trim((string) $book->code)))
                                    <code class="book-code">{{ $book->code }}</code>
                                @else
                                    <form action="{{ route('books.generate-barcode', array_merge(['book' => $book], request()->query())) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="books-action book-generate-code" title="Generate a unique barcode for this book">
                                            <i class="bi bi-upc"></i>Generate barcode
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td>
                                <span class="book-stock-count">{{ number_format($book->quantity) }}</span>
                                @if($book->quantity <= 0)
                                    <span class="book-stock-state is-out">Out of stock</span>
                                @elseif($book->quantity < 10)
                                    <span class="book-stock-state is-low">Low stock</span>
                                @else
                                    <span class="book-stock-state is-healthy">In stock</span>
                                @endif
                            </td>
                            <td><span class="book-price">${{ number_format($book->sale_price, 3) }}</span></td>
                            <td class="text-center">
                                <div class="book-row-actions">
                                    <a href="{{ route('books.edit', array_merge(['book' => $book], request()->query())) }}" class="book-row-action" title="Edit" aria-label="Edit">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                    </a>
                                    <form action="{{ route('books.destroy', array_merge(['book' => $book], request()->query())) }}" method="POST" class="d-inline" data-confirm="Archive this record?" data-confirm-title="Delete Book" data-confirm-button="Remove">
                                        @csrf @method('DELETE')
                                        <button class="book-row-action is-delete" type="submit" title="Delete" aria-label="Delete">
                                            <i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="books-empty"><i class="bi bi-journal-x d-block mb-2"></i>No book records found matching your current selection.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($books->hasPages())
            <div class="books-pagination no-print">
                {{ $books->links() }}
            </div>
        @endif

        <div class="books-import-grid no-print">
            <section class="books-import-panel">
                <h2><i class="bi bi-file-earmark-pdf me-2"></i>Arabic PDF importer</h2>
                <p>Store a supplier PDF locally, open it in the desktop importer, and return here to review the extracted books.</p>
                <form action="{{ route('books.import-sessions.store') }}" method="POST" enctype="multipart/form-data" class="books-import-form">
                    @csrf
                    <input type="file" name="pdf_file" class="inv-input" accept=".pdf,application/pdf" required>
                    <button type="submit" class="books-primary-action"><i class="bi bi-upload"></i>Upload PDF</button>
                </form>
            </section>

            <section class="books-import-panel">
                <h2><i class="bi bi-file-earmark-spreadsheet me-2"></i>Excel / CSV import</h2>
                <p>Import or update books using a spreadsheet with an <code>isbn</code> or <code>barcode</code> and a <code>title</code> or <code>description</code>.</p>
                <form action="{{ route('books.import-sessions.spreadsheet') }}" method="POST" enctype="multipart/form-data" class="books-import-form">
                    @csrf
                    <input type="file" name="import_file" class="inv-input" accept=".xlsx,.xls,.csv,.txt" required>
                    <button type="submit" class="books-primary-action"><i class="bi bi-upload"></i>Upload for review</button>
                </form>
            </section>
        </div>
    </div>
</div>

{{-- SCANNER MODAL --}}
<div class="modal fade" id="scannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content books-scanner-panel">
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

/* Table Branding */
.report-section-card {
    background: rgba(15, 26, 20, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px; backdrop-filter: blur(12px);
}
.report-summary-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.summary-chip {
    background: linear-gradient(135deg, rgba(6, 13, 19, 0.94), rgba(10, 26, 18, 0.88));
    border: 1px solid rgba(16, 185, 129, 0.24);
    border-radius: 999px;
    color: #f8fafc;
    box-shadow: 0 12px 28px rgba(2, 8, 23, 0.24);
    padding: 9px 16px;
    font-size: 0.76rem;
    font-weight: 600;
}
.report-table { width: 100%; border-collapse: collapse; min-width: 900px; }
.report-table th {
    padding: 20px 15px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.65rem; text-transform: uppercase; color: #64748b; text-align: left;
}
.report-table td { padding: 18px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.9rem; vertical-align: middle; }
.report-table tbody tr:hover { background: rgba(16, 185, 129, 0.03); }

/* UI Components */
.table-avatar {
    width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center;
    justify-content: center; font-weight: 800; font-size: 1rem; color: #fff;
}
.emerald-grad { background: linear-gradient(135deg, #10b981, #059669); }
.badge-type-emerald { display: inline-block; background: rgba(16, 185, 129, 0.1); color: #34d399; padding: 2px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: bold; }
.text-emerald-light { color: #6ee7b7; opacity: 0.8; }
.duplicate-alert {
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.45);
    color: #fcd34d;
    border-radius: 14px;
    padding: 15px;
}
.duplicate-note {
    color: #fbbf24;
    font-size: 0.68rem;
    margin: 4px 0;
}
.item-barcode {
    color: #93c5fd;
    font-size: 0.68rem;
    margin: 4px 0;
}

/* Header & Inputs */
.reports-header { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-import-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.35rem; color: #f8fafc; }
.reports-kicker { color: #10b981; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.header-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 12px; }
.header-action-row { display: flex; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
.import-form-shell {
    display: grid;
    gap: 12px;
    min-width: min(100%, 360px);
}
.import-panel {
    background: #fff !important;
    border: 1px solid #d1d5db !important;
    box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08) !important;
}
.import-panel .reports-import-title {
    color: #111827 !important;
    -webkit-text-fill-color: #111827 !important;
    line-height: 1.3;
}
.import-panel .reports-copy {
    color: #374151 !important;
    -webkit-text-fill-color: #374151 !important;
    line-height: 1.65;
}
.import-panel .reports-kicker {
    color: #047857 !important;
    -webkit-text-fill-color: #047857 !important;
    font-weight: 700;
}
.import-panel code {
    color: #7c2d12 !important;
    -webkit-text-fill-color: #7c2d12 !important;
    background: #ffedd5;
    border-radius: 4px;
    padding: 1px 4px;
    font-weight: 700;
}
.import-panel .inv-input {
    background: #fff !important;
    color: #111827 !important;
    -webkit-text-fill-color: #111827 !important;
    border-color: #9ca3af !important;
}
.import-panel .btn-emerald-glass,
.import-panel .btn-primary-glass {
    background: #111827 !important;
    color: #fff !important;
    -webkit-text-fill-color: #fff !important;
    border-color: #111827 !important;
}
.inv-input {
    width: 100%; background: #060d13; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px; color: #f8fafc; padding: 10px 15px; font-size: 0.85rem;
}
.field-label { font-size: 0.65rem; color: #64748b; text-transform: uppercase; font-weight: bold; }

/* Buttons */
.action-btn { border: none; border-radius: 12px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; text-decoration: none; }
.btn-emerald-glass { background: #10b981; color: #060d13; }
.btn-primary-glass { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; }
.btn-table { font-size: 0.7rem; font-weight: bold; text-decoration: none; text-transform: uppercase; opacity: 0.7; }
.btn-table:hover { opacity: 1; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); }
.btn-link-glass { color: #6ee7b7; font-weight: bold; }
.custom-alert-emerald { background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; border-radius: 12px; padding: 15px; }
.scanner-glass { background: #060d13; border: 1px solid #10b981; border-radius: 24px; color: #fff; }
.pagination-shell nav {
    display: flex;
    justify-content: center;
}
.pagination-shell nav > div:first-child {
    display: none;
}
.pagination-shell nav > div:last-child {
    width: 100%;
}
.pagination-shell nav > div:last-child > div {
    display: flex;
    justify-content: center;
}
.pagination-shell nav > div:last-child > div > span,
.pagination-shell nav > div:last-child > div > a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 48px;
    height: 48px;
    margin: 0 6px;
    padding: 0 16px;
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: linear-gradient(135deg, rgba(6, 13, 19, 0.96), rgba(15, 26, 20, 0.9));
    color: #f8fafc;
    font-size: 0.88rem;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 16px 32px rgba(2, 8, 23, 0.28);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}
.pagination-shell nav > div:last-child > div > a:hover {
    transform: translateY(-2px);
    border-color: rgba(16, 185, 129, 0.48);
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.24), rgba(14, 165, 233, 0.2));
    box-shadow: 0 20px 36px rgba(16, 185, 129, 0.22);
    color: #ffffff;
}
.pagination-shell nav > div:last-child > div > span[aria-current="page"] span,
.pagination-shell nav > div:last-child > div > span[aria-current="page"] {
    background: linear-gradient(135deg, #10b981, #059669);
    border-color: rgba(110, 231, 183, 0.95);
    color: #03130d;
    box-shadow: 0 18px 34px rgba(5, 150, 105, 0.34);
}
.pagination-shell nav > div:last-child > div > span:first-child,
.pagination-shell nav > div:last-child > div > span:last-child {
    background: linear-gradient(135deg, rgba(6, 13, 19, 0.72), rgba(15, 26, 20, 0.64));
    border-color: rgba(255, 255, 255, 0.06);
    color: #ffffff;
    opacity: 0.55;
    box-shadow: none;
}
.pagination-shell svg {
    width: 18px;
    height: 18px;
    stroke-width: 2.5;
}

@media (max-width: 767px) {
    .reports-header {
        flex-direction: column;
    }

    .header-actions {
        width: 100%;
        align-items: stretch;
    }

    .header-action-row {
        justify-content: stretch;
    }

    .header-action-row .action-btn,
    .header-actions .reports-back {
        text-align: center;
    }

    .pagination-shell nav > div:last-child > div {
        flex-wrap: wrap;
        gap: 10px;
    }

    .pagination-shell nav > div:last-child > div > span,
    .pagination-shell nav > div:last-child > div > a {
        margin: 0;
        min-width: 44px;
        height: 44px;
        padding: 0 14px;
        border-radius: 14px;
    }
}
</style>
@endif

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
window.addEventListener('load', function () {
    const scanBtn = document.getElementById('scanBtn');
    const codeInput = document.getElementById('code');
    const modalEl = document.getElementById('scannerModal');
    const scannerModal = new bootstrap.Modal(modalEl);
    let html5QrCode = null;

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
                    const backCamera = devices.find(d => d.label.toLowerCase().includes('back')) || devices[devices.length - 1];
                    await html5QrCode.start(backCamera.id, { fps: 15, qrbox: 250 }, decodedText => {
                        codeInput.value = decodedText;
                        codeInput.form.submit();
                        html5QrCode.stop().then(() => { scannerModal.hide(); });
                    });
                }
            } catch (err) {
                if (window.libraryUI?.explainCameraAccess) {
                    await window.libraryUI.explainCameraAccess(err);
                } else {
                    alert("Camera Error");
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
