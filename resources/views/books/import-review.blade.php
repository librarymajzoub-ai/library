@extends('layouts.app')

@section('content')
@php($isPdfSession = ($sessionData['source_type'] ?? 'pdf') === 'pdf')
@php($sourceLabel = $isPdfSession ? 'BOOK PDF IMPORT' : 'BOOK SPREADSHEET IMPORT')
@php($pageTitle = $isPdfSession ? 'Desktop Arabic Import Review' : 'Spreadsheet Import Review')
@php($pageCopy = $isPdfSession
    ? 'Upload lives in Laravel, extraction happens in the visible desktop app, and the final save happens only after this review.'
    : 'Upload the spreadsheet, organize the book rows here, then confirm to send them into the project.')
<div class="import-shell">
    <div class="import-glow import-glow-one"></div>
    <div class="import-glow import-glow-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1320px;">
        <div class="import-header mb-4">
            <div>
                <div class="import-kicker">{{ $sourceLabel }}</div>
                <h1 class="import-title">{{ $pageTitle }}</h1>
                <p class="import-copy mb-0">{{ $pageCopy }}</p>
            </div>
            <div class="import-header-actions">
                <a href="{{ route('books.index') }}" class="import-link-btn">Back to Books</a>
                @if($isPdfSession)
                    <button type="button" id="desktopImporterLaunchBtn" data-launch-url="{{ $desktopLaunchUrl }}" class="import-primary-btn">Open Desktop Importer</button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="import-alert import-alert-success mb-4">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="import-alert import-alert-error mb-4">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="import-status-grid mb-4">
            <div class="import-panel">
                <div class="import-panel-label">Source File</div>
                <div class="import-panel-value">{{ $sessionData['file_name'] ?? ($isPdfSession ? 'Unknown PDF' : 'Unknown spreadsheet') }}</div>
            </div>
            <div class="import-panel">
                <div class="import-panel-label">Session Status</div>
                <div class="import-panel-value">
                    <span class="import-status-badge status-{{ str_replace('_', '-', $sessionData['status'] ?? 'uploaded') }}">
                        {{ strtoupper(str_replace('-', ' ', str_replace('_', '-', $sessionData['status'] ?? 'uploaded'))) }}
                    </span>
                </div>
            </div>
            <div class="import-panel">
                <div class="import-panel-label">Extracted Rows</div>
                <div class="import-panel-value">{{ count($sessionData['rows'] ?? []) }}</div>
            </div>
        </div>

        @if($isPdfSession)
            <div class="import-panel mb-4">
                <div class="import-panel-label">Launch Help</div>
                <p class="mb-2">Use the browser button above. It opens the desktop app through the Windows `library-book-import://` protocol in your own user session.</p>
                <p class="mb-2">If it still does not open, use the desktop shortcut and then click `Connect Laravel Session` inside the app.</p>
                <div class="import-manual-box">
                    <div class="import-manual-label">Current Laravel session file</div>
                    <code class="import-manual-path">{{ $stateFilePath }}</code>
                    <button type="button" id="copyStatePathBtn" data-state-path="{{ $stateFilePath }}" class="import-link-btn import-copy-btn">Copy Session Path</button>
                </div>
            </div>
        @endif

        @if(!empty($sessionData['warnings']))
            <div class="import-panel mb-4">
                <div class="import-panel-label">Warnings from Desktop Importer</div>
                <ul class="mb-0 import-warning-list">
                    @foreach($sessionData['warnings'] as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(!empty($sessionData['error']))
            <div class="import-alert import-alert-error mb-4">
                {{ $sessionData['error'] }}
            </div>
        @endif

        @php($rows = old('rows', $sessionData['rows'] ?? []))
        @php($oldRowsPayload = old('rows_payload'))
        @php($selectedBatchSubcategory = old('book_subcategory_id'))
        @if(empty($rows) && filled($oldRowsPayload))
            @php($decodedRowsPayload = json_decode($oldRowsPayload, true))
            @php($rows = is_array($decodedRowsPayload) ? $decodedRowsPayload : ($sessionData['rows'] ?? []))
        @endif

        @if(count($rows) > 0)
            <form action="{{ route('books.import.confirm', $token) }}" method="POST" class="import-panel p-0 overflow-hidden" id="bookImportReviewForm">
                @csrf
                <input type="hidden" name="rows_payload" id="rowsPayloadInput" value="{{ old('rows_payload') }}">
                <div class="import-batch-bar">
                    <div>
                        <div class="import-panel-label mb-2">Subcategory For All Imported Books</div>
                        <p class="import-batch-copy mb-0">Choose the subcategory one time and it will be applied to every product in this uploaded file.</p>
                    </div>
                    <div class="import-batch-select-wrap">
                        <select name="book_subcategory_id" class="import-input" required>
                            <option value="">Select subcategory</option>
                            @foreach($subcategories as $subcategory)
                                <option value="{{ $subcategory->id }}" @selected((string) $selectedBatchSubcategory === (string) $subcategory->id)>
                                    {{ $subcategory->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="import-table">
                        <thead>
                            <tr>
                                <th>Barcode</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Price</th>
                                <th>Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $index => $row)
                                <tr>
                                    <td>
                                        <input type="text" class="import-input" value="{{ $row['barcode'] ?? '' }}" data-field="barcode" placeholder="Optional — generate later" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-barcode-input>
                                    </td>
                                    <td>
                                        <input type="text" class="import-input" value="{{ $row['title'] ?? '' }}" data-field="title" required>
                                    </td>
                                    <td>
                                        <textarea class="import-input import-textarea" rows="3" data-field="description">{{ $row['description'] ?? '' }}</textarea>
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" min="0" class="import-input" value="{{ $row['price'] ?? '' }}" data-field="price">
                                    </td>
                                    <td>
                                        <input type="number" min="0" class="import-input" value="{{ array_key_exists('quantity', $row) && $row['quantity'] !== null ? $row['quantity'] : '' }}" placeholder="Leave blank to keep current stock" data-field="quantity">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="import-submit-row">
                    <p class="mb-0 import-submit-copy">{{ $isPdfSession ? 'Review any Arabic corrections here, then confirm to update existing barcodes and create new books.' : 'Review these spreadsheet rows, then confirm. Rows without barcodes will be created and can receive a generated barcode from the Books page.' }}</p>
                    <button type="submit" class="import-primary-btn">Confirm and Import Books</button>
                </div>
            </form>
        @else
            <div class="import-panel import-empty-state">
                <div class="import-empty-title">No extracted rows yet.</div>
                <p class="mb-0">{{ $isPdfSession ? 'Open the desktop importer, finish extraction, save from the desktop window, then refresh this page.' : 'The spreadsheet did not produce any review rows yet.' }}</p>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('bookImportReviewForm');
    const payloadInput = document.getElementById('rowsPayloadInput');

    if (!form || !payloadInput) {
        return;
    }

    form.addEventListener('submit', function () {
        const rows = Array.from(form.querySelectorAll('tbody tr')).map(function (row) {
            const record = {};

            row.querySelectorAll('[data-field]').forEach(function (field) {
                record[field.dataset.field] = field.value;
            });

            return record;
        });

        payloadInput.value = JSON.stringify(rows);
    });
});
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;700&display=swap');

.import-shell {
    min-height: 100vh;
    background:
        radial-gradient(circle at top right, rgba(14, 165, 233, 0.14), transparent 32%),
        linear-gradient(160deg, #041017 0%, #0b1720 55%, #111827 100%);
    color: #ecfeff;
    position: relative;
    overflow: hidden;
    font-family: 'IBM Plex Sans Arabic', sans-serif;
}

.import-glow {
    position: fixed;
    border-radius: 999px;
    filter: blur(120px);
    opacity: 0.18;
    pointer-events: none;
}

.import-glow-one { width: 420px; height: 420px; background: #14b8a6; top: -120px; right: -90px; }
.import-glow-two { width: 380px; height: 380px; background: #0ea5e9; bottom: -130px; left: -100px; }

.import-header {
    display: flex;
    justify-content: space-between;
    gap: 24px;
    align-items: flex-start;
}

.import-header-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.import-kicker {
    color: #2dd4bf;
    font-size: 0.76rem;
    letter-spacing: 0.28em;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.import-title {
    font-family: 'Syne', sans-serif;
    font-size: 2.6rem;
    font-weight: 800;
    margin: 0 0 10px;
}

.import-copy {
    color: #93c5fd;
    max-width: 760px;
}

.import-status-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.import-panel {
    background: rgba(15, 23, 42, 0.72);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 22px;
    backdrop-filter: blur(18px);
    box-shadow: 0 20px 44px rgba(2, 8, 23, 0.26);
}

.import-panel-label {
    font-size: 0.76rem;
    letter-spacing: 0.18em;
    color: #67e8f9;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.import-panel-value {
    font-size: 1.05rem;
    font-weight: 700;
    color: #f8fafc;
}

.import-status-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 0.78rem;
    letter-spacing: 0.08em;
    border: 1px solid rgba(255, 255, 255, 0.14);
}

.status-uploaded, .status-desktop-opened { background: rgba(59, 130, 246, 0.16); color: #bfdbfe; }
.status-ready { background: rgba(16, 185, 129, 0.16); color: #bbf7d0; }
.status-imported { background: rgba(45, 212, 191, 0.16); color: #ccfbf1; }
.status-failed { background: rgba(248, 113, 113, 0.16); color: #fecaca; }

.import-link-btn,
.import-primary-btn {
    border: 0;
    border-radius: 16px;
    padding: 12px 20px;
    text-decoration: none;
    font-weight: 700;
    cursor: pointer;
}

.import-link-btn {
    background: rgba(255, 255, 255, 0.06);
    color: #f8fafc;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.import-primary-btn {
    background: linear-gradient(135deg, #14b8a6, #0ea5e9);
    color: #041017;
    box-shadow: 0 18px 36px rgba(20, 184, 166, 0.24);
}

.import-alert {
    border-radius: 18px;
    padding: 16px 18px;
}

.import-alert-success {
    background: rgba(16, 185, 129, 0.14);
    border: 1px solid rgba(16, 185, 129, 0.4);
    color: #bbf7d0;
}

.import-alert-error {
    background: rgba(239, 68, 68, 0.14);
    border: 1px solid rgba(248, 113, 113, 0.4);
    color: #fecaca;
}

.import-warning-list {
    color: #fef08a;
}

.import-table {
    width: 100%;
    min-width: 1100px;
    border-collapse: collapse;
}

.import-batch-bar {
    display: flex;
    justify-content: space-between;
    gap: 18px;
    align-items: end;
    padding: 22px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.import-batch-copy {
    color: #bfdbfe;
    max-width: 720px;
}

.import-batch-select-wrap {
    width: min(100%, 340px);
}

.import-table th,
.import-table td {
    padding: 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    vertical-align: top;
}

.import-table th {
    font-size: 0.72rem;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #93c5fd;
}

.import-input {
    width: 100%;
    background: rgba(15, 23, 42, 0.9);
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 14px;
    color: #f8fafc;
    padding: 12px 14px;
}

.import-textarea {
    resize: vertical;
}

.import-submit-row {
    display: flex;
    justify-content: space-between;
    gap: 18px;
    align-items: center;
    padding: 20px 22px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.import-submit-copy {
    color: #bfdbfe;
    max-width: 760px;
}

.import-empty-state {
    text-align: center;
    padding: 40px 24px;
}

.import-empty-title {
    font-family: 'Syne', sans-serif;
    font-size: 1.4rem;
    margin-bottom: 12px;
}

.import-manual-box {
    margin-top: 14px;
    padding: 14px;
    border-radius: 18px;
    background: rgba(2, 8, 23, 0.42);
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.import-manual-label {
    font-size: 0.76rem;
    letter-spacing: 0.12em;
    color: #93c5fd;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.import-manual-path {
    display: block;
    color: #f8fafc;
    word-break: break-all;
    margin-bottom: 12px;
}

.import-copy-btn {
    padding: 10px 16px;
}

@media (max-width: 900px) {
    .import-header,
    .import-submit-row,
    .import-batch-bar {
        flex-direction: column;
        align-items: stretch;
    }

    .import-status-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
    (function () {
        const launchBtn = document.getElementById('desktopImporterLaunchBtn');
        const copyBtn = document.getElementById('copyStatePathBtn');

        launchBtn?.addEventListener('click', function () {
            const launchUrl = this.dataset.launchUrl;
            if (!launchUrl) {
                return;
            }

            const frame = document.createElement('iframe');
            frame.style.display = 'none';
            frame.src = launchUrl;
            document.body.appendChild(frame);

            setTimeout(() => {
                window.location.href = launchUrl;
            }, 150);
        });

        copyBtn?.addEventListener('click', async function () {
            const statePath = this.dataset.statePath || '';
            try {
                await navigator.clipboard.writeText(statePath);
                this.textContent = 'Copied';
                setTimeout(() => {
                    this.textContent = 'Copy Session Path';
                }, 2000);
            } catch (error) {
                alert(statePath);
            }
        });
    })();
</script>

@if(($sessionData['status'] ?? '') !== 'ready' && ($sessionData['status'] ?? '') !== 'imported')
    <script>
        setTimeout(() => {
            window.location.reload();
        }, 8000);
    </script>
@endif
@endsection
