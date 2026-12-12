@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width:1500px">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <p class="text-uppercase small text-info mb-1">Temporary catalog tool</p>
            <h1 class="h3 mb-2">Legacy Publisher / Imprint Cleanup</h1>
            <p class="text-secondary mb-0">Choose a legacy publisher to review its books. Search Antoine, approve the titles and covers, then save everything together.</p>
        </div>
        <a class="btn btn-outline-light" href="{{ route('dashboard') }}">Back to dashboard</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form method="GET" class="card card-body mb-4" style="background:var(--theme-surface);border-color:var(--theme-surface-border)">
        <label for="publisher_id" class="form-label">Legacy Publisher / Imprint</label>
        <div class="d-flex gap-2 flex-wrap">
            <select id="publisher_id" name="publisher_id" class="form-select" style="max-width:520px" required>
                <option value="">Select a publisher / imprint</option>
                <option value="__uncategorized__" @selected(request('publisher_id') === '__uncategorized__')>Needs Cleanup (Empty / Miscellaneous)</option>
                @foreach($publishers as $publisher)
                    <option value="{{ $publisher->id }}" @selected((string)request('publisher_id') === (string)$publisher->id)>{{ $publisher->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Show books</button>
        </div>
    </form>

    @if(request()->filled('publisher_id'))
        <div class="d-flex justify-content-between mb-3"><strong>{{ number_format($books->count()) }} books</strong><span class="text-secondary">Review every book, then use one save button below.</span></div>
        <form method="POST" action="{{ route('legacy-publisher-cleanup.save-all') }}" class="cleanup-bulk-form">
            @csrf
            <input type="hidden" name="publisher_id" value="{{ request('publisher_id') }}">
            <input type="hidden" name="bulk_payload" id="cleanup-bulk-payload">
            <button type="button" class="btn btn-outline-warning mb-3" id="upload-all-covers">Searching Antoine for covers…</button>
        <div class="d-grid gap-3">
            @forelse($books as $book)
                @php($oldImageUrl = old("books.{$book->id}.image_url"))
                <article class="card p-3" style="background:var(--theme-surface);border-color:var(--theme-surface-border)" data-cleanup-card data-book-id="{{ $book->id }}" data-title="{{ $book->title }}">
                    <div class="d-flex gap-3 align-items-start flex-wrap">
                        <div class="cleanup-current-image">
                            @if($oldImageUrl)<img src="{{ $oldImageUrl }}" alt="Selected cover from previous submission">
                            @elseif($book->image_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($book->image_path) }}" alt="Current cover">@else<span>No cover</span>@endif
                        </div>
                        <div class="flex-grow-1" style="min-width:260px">
                            <div class="small text-secondary mb-2">#{{ $book->id }} · Barcode / ISBN: <strong>{{ $book->code ?: 'Not assigned' }}</strong> · Current title: <strong class="cleanup-current-title">{{ $book->title }}</strong></div>
                            <div class="input-group mb-2">
                                <input type="search" class="form-control cleanup-query" value="{{ $book->code }}" placeholder="Enter barcode / ISBN" aria-label="Antoine barcode or ISBN search">
                                <button type="button" class="btn btn-outline-info cleanup-search">Search Antoine</button>
                            </div>
                            <div class="small text-secondary cleanup-status" aria-live="polite">Antoine searches use the barcode / ISBN above. You can type the title manually if that barcode has no match.</div>
                            <div class="cleanup-results mt-2"></div>
                            <div class="cleanup-save mt-3">
                                <input type="hidden" value="{{ $oldImageUrl }}" class="cleanup-image-url">
                                <label class="form-label small mb-1">Approved book title</label>
                                <input class="form-control cleanup-title" value="{{ old("books.{$book->id}.title", $book->title) }}" maxlength="255" required>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="alert alert-info">No books are assigned to this legacy publisher.</div>
            @endforelse
        </div>
        @if($books->count())
            <button type="submit" class="btn btn-success btn-lg mt-4 w-100">Save all approved titles and covers</button>
        @endif
        </form>
    @endif
</div>

<style>
.cleanup-current-image,.cleanup-result-image{width:86px;height:112px;border-radius:8px;background:rgba(148,163,184,.12);display:flex;align-items:center;justify-content:center;color:var(--theme-text-soft);font-size:.75rem;overflow:hidden;flex:none}
.cleanup-current-image img,.cleanup-result-image img{width:100%;height:100%;object-fit:contain}
.cleanup-current-title{color:#ef4444 !important;font-weight:800}
.cleanup-result{display:grid;grid-template-columns:60px 1fr auto;gap:12px;align-items:center;padding:10px;border:1px solid var(--theme-surface-border);border-radius:10px;margin-top:8px}
.cleanup-result-image{width:60px;height:78px}
.cleanup-result-actions{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
</style>

<script>
const cleanupLookupUrl = @json(route('books.antoine.search'));
const cleanupDraftKey = `legacy-publisher-cleanup:${new URLSearchParams(window.location.search).get('publisher_id') || 'none'}`;
let cleanupDraft = {};
try { cleanupDraft = JSON.parse(localStorage.getItem(cleanupDraftKey) || '{}') || {}; } catch (error) { cleanupDraft = {}; }
const cleanupCards = [...document.querySelectorAll('[data-cleanup-card]')];
const uploadAllCoversButton = document.getElementById('upload-all-covers');
let cleanupPendingSearches = cleanupCards.filter(card => card.querySelector('.cleanup-query')?.value.trim()).length;
if (!cleanupPendingSearches && uploadAllCoversButton) {
    uploadAllCoversButton.textContent = 'Upload all found covers';
    uploadAllCoversButton.disabled = false;
} else if (uploadAllCoversButton) {
    uploadAllCoversButton.disabled = true;
}
const markCleanupSearchComplete = () => {
    cleanupPendingSearches = Math.max(0, cleanupPendingSearches - 1);
    if (cleanupPendingSearches === 0 && uploadAllCoversButton) {
        uploadAllCoversButton.textContent = 'Upload all found covers';
        uploadAllCoversButton.disabled = false;
    }
};
cleanupCards.forEach((card, cardIndex) => {
    const bookId = card.dataset.bookId;
    const search = card.querySelector('.cleanup-search');
    const query = card.querySelector('.cleanup-query');
    const results = card.querySelector('.cleanup-results');
    const status = card.querySelector('.cleanup-status');
    const title = card.querySelector('.cleanup-title');
    const imageUrl = card.querySelector('.cleanup-image-url');
    const currentImage = card.querySelector('.cleanup-current-image');
    const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const savedDraft = cleanupDraft[bookId];
    if (savedDraft?.title) card.querySelector('.cleanup-title').value = savedDraft.title;
    if (savedDraft?.image_url && !imageUrl.value) {
        imageUrl.value = savedDraft.image_url;
        currentImage.innerHTML = `<img src="${escape(savedDraft.image_url)}" alt="Saved draft cover">`;
    }
    const rememberDraft = () => {
        cleanupDraft[bookId] = { title: title.value, image_url: imageUrl.value || null };
        localStorage.setItem(cleanupDraftKey, JSON.stringify(cleanupDraft));
    };
    title.addEventListener('input', rememberDraft);
    search.addEventListener('click', async () => {
        const term = query.value.trim();
        if (!term) { status.textContent = 'Enter a barcode / ISBN to search Antoine. The title field below is available for manual entry.'; return; }
        status.textContent = 'Searching Antoine…';
        results.replaceChildren();
        search.disabled = true;
        try {
            const response = await fetch(`${cleanupLookupUrl}?q=${encodeURIComponent(term)}&limit=8`, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Antoine search failed.');
            const items = payload.results || [];
            if (!items.length) { status.textContent = 'No result found. Type the name you want in the approved title field below.'; return; }
            card.dataset.antoineImage = items.find(item => item.image)?.image || '';
            status.textContent = `${items.length} result(s). Choose a matching Antoine listing to prepare the change.`;
            items.forEach(item => {
                const row = document.createElement('div');
                row.className = 'cleanup-result';
                row.innerHTML = `<div class="cleanup-result-image">${item.image ? `<img src="${escape(item.image)}" alt="">` : 'No cover'}</div><div><strong>${escape(item.title)}</strong><div class="small text-secondary">${escape(item.barcode || 'No ISBN')} · ${escape(item.price == null ? 'Price unavailable' : item.price)}</div></div><button type="button" class="btn btn-sm btn-outline-success">Use this result</button>`;
                const resultButton = row.querySelector('button');
                resultButton.classList.add('cleanup-use-result');
                const actions = document.createElement('div');
                actions.className = 'cleanup-result-actions';
                const imageButton = document.createElement('button');
                imageButton.type = 'button';
                imageButton.className = 'btn btn-sm btn-outline-info cleanup-use-image';
                imageButton.textContent = 'Use image only';
                imageButton.disabled = !item.image;
                actions.append(imageButton, resultButton);
                row.append(actions);
                imageButton.addEventListener('click', () => {
                    imageUrl.value = item.image || '';
                    rememberDraft();
                    if (item.image && currentImage) currentImage.innerHTML = `<img src="${escape(item.image)}" alt="Selected Antoine cover">`;
                    status.textContent = 'Cover selected only. The current title was left unchanged; save all approved changes to upload it.';
                });
                resultButton.addEventListener('click', () => {
                    title.value = item.title || '';
                    imageUrl.value = item.image || '';
                    rememberDraft();
                    if (item.image && currentImage) {
                        currentImage.innerHTML = `<img src="${escape(item.image)}" alt="Selected Antoine cover">`;
                    }
                    status.textContent = item.image
                        ? 'Result selected. Its cover will be downloaded and saved when you approve this change.'
                        : 'Result selected without a cover. Review the title, then save to apply it.';
                });
                results.append(row);
            });
        } catch (error) { status.textContent = error.message || 'Antoine search is unavailable.'; }
        finally { search.disabled = false; markCleanupSearchComplete(); }
    });
    query.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); search.click(); } });
    // Barcode searches start automatically when the filtered page opens.
    // A small stagger keeps a large publisher list from firing every request at once.
    if (query.value.trim()) {
        window.setTimeout(() => search.click(), cardIndex * 180);
    } else {
        status.textContent = 'No barcode is saved for this book. Enter one above to search Antoine.';
    }
});
const cleanupBulkForm = document.querySelector('.cleanup-bulk-form');
cleanupBulkForm?.addEventListener('submit', event => {
    const payload = {};
    document.querySelectorAll('[data-cleanup-card]').forEach(card => {
        const id = card.dataset.bookId;
        payload[id] = {
            title: card.querySelector('.cleanup-title')?.value?.trim() || '',
            image_url: card.querySelector('.cleanup-image-url')?.value?.trim() || null,
        };
    });
    document.getElementById('cleanup-bulk-payload').value = JSON.stringify(payload);
    if (cleanupBulkForm.dataset.skipConfirm === '1') {
        cleanupBulkForm.dataset.skipConfirm = '';
    } else if (!confirm('Apply all approved titles and selected Antoine covers on this page?')) {
        event.preventDefault();
    }
});
document.getElementById('upload-all-covers')?.addEventListener('click', () => {
    let found = 0;
    document.querySelectorAll('[data-cleanup-card]').forEach(card => {
        const imageInput = card.querySelector('.cleanup-image-url');
        const image = imageInput.value || card.dataset.antoineImage || '';
        if (!image) return;
        const preview = card.querySelector('.cleanup-current-image');
        imageInput.value = image;
        const previewImage = document.createElement('img');
        previewImage.src = image;
        previewImage.alt = 'Selected Antoine cover';
        preview.replaceChildren(previewImage);
        const id = card.dataset.bookId;
        cleanupDraft[id] = { title: card.querySelector('.cleanup-title').value, image_url: image };
        found++;
    });
    if (!found) {
        alert('No Antoine covers have been found yet. Wait for the automatic searches to finish.');
        return;
    }
    localStorage.setItem(cleanupDraftKey, JSON.stringify(cleanupDraft));
    cleanupBulkForm.dataset.skipConfirm = '1';
    cleanupBulkForm.requestSubmit();
});
</script>
@endsection
