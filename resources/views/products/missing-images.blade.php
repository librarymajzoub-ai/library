@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width:1500px">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
        <div>
            <p class="text-uppercase small text-info mb-1">Product image queue</p>
            <h1 class="h3 mb-2">Products missing images</h1>
            <p class="text-secondary mb-0">Search for book covers, upload images, and save the ones you find. Items still missing an image stay in the queue for another search.</p>
        </div>
        <a class="btn btn-outline-light" href="{{ route('dashboard') }}">Back to dashboard</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <form method="GET" class="card card-body mb-4" style="background:var(--theme-surface);border-color:var(--theme-surface-border)">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="type" class="form-label">Product type</label>
                <select id="type" name="type" class="form-select">
                    <option value="all" @selected($type === 'all')>Books and stationery</option>
                    @can('manage-books')<option value="book" @selected($type === 'book')>Books</option>@endcan
                    @can('manage-stationery')<option value="stationery" @selected($type === 'stationery')>Stationery</option>@endcan
                </select>
            </div>
            <div class="col-md-6">
                <label for="search" class="form-label">Search by product name or code</label>
                <input id="search" name="search" value="{{ $search }}" class="form-control" placeholder="Enter a name or barcode">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1">Show products</button>
                <a class="btn btn-outline-light" href="{{ route('missing-product-images.index') }}">Clear</a>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        @if($products->total())
            <strong>Showing {{ number_format($products->firstItem()) }}–{{ number_format($products->lastItem()) }} of {{ number_format($products->total()) }} products needing images</strong>
        @else
            <strong>0 products need images</strong>
        @endif
        <span class="text-secondary small">30 per page. Save found images before changing pages.</span>
    </div>

    <form method="POST" action="{{ route('missing-product-images.save-all') }}" enctype="multipart/form-data" id="missing-images-bulk-form">
        @csrf
        <input type="hidden" name="filter_type" value="{{ $type }}">
        <input type="hidden" name="search" value="{{ $search }}">
        <div class="alert alert-info d-none" id="bulk-save-status" role="status" aria-live="polite"></div>
        <div class="d-flex justify-content-end gap-2 mb-3">
            @if($type !== 'stationery' && auth()->user()->can('manage-books') && $products->contains(fn ($product) => $product->product_type === 'book'))
                <button type="button" class="btn btn-outline-info" id="search-all-antoine"><i class="bi bi-search me-1"></i>Search remaining books</button>
            @endif
            <button type="submit" class="btn btn-success btn-lg" id="add-all-images" disabled><i class="bi bi-cloud-arrow-up me-1"></i>Add all found images</button>
        </div>
        <section id="found-images-section" class="mb-4 d-none" aria-live="polite">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Images found <span class="badge text-bg-success" id="found-images-count">0</span></h2>
                <span class="small text-secondary">Ready to save</span>
            </div>
            <div class="d-grid gap-3" id="found-images-list"></div>
        </section>
        <section id="remaining-images-section">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 mb-0">Still needs an image <span class="badge text-bg-secondary" id="remaining-images-count">{{ $products->count() }}</span></h2>
                <span class="small text-secondary">These items will remain in the queue until an image is saved.</span>
            </div>
            <div class="d-grid gap-3" id="remaining-images-list">
        @forelse($products as $product)
            <article class="card p-3" style="background:var(--theme-surface);border-color:var(--theme-surface-border)" data-image-product data-product-type="{{ $product->product_type }}" data-product-id="{{ $product->id }}">
                <div class="row g-3 align-items-center">
                    <div class="col-auto">
                        <div class="missing-image-placeholder"><i class="bi bi-image"></i><span>No image</span></div>
                    </div>
                    <div class="col">
                        <span class="badge text-bg-secondary mb-2">{{ $product->product_type === 'book' ? 'Book' : 'Stationery' }}</span>
                        <h2 class="h6 mb-1">{{ $product->name }}</h2>
                        <div class="small text-secondary">#{{ $product->id }} · Code: {{ $product->code ?: 'Not assigned' }}</div>
                    </div>
                    <div class="col-12 col-lg-5">
                        <fieldset data-product-image-fields class="border-0 p-0 m-0 d-flex gap-2 flex-wrap align-items-center">
                            <input type="hidden" name="products[{{ $product->product_type }}][{{ $product->id }}][antoine_image_url]" value="">
                            <input type="file" name="products[{{ $product->product_type }}][{{ $product->id }}][image]" accept="image/jpeg,image/png,image/webp" class="form-control" style="min-width:220px;flex:1" data-manual-image>
                            <span class="small text-success" data-selected-image-label></span>
                        </fieldset>
                        <div class="form-text">Choose a file or an Antoine cover, then save all selected images together. JPG, PNG, or WebP · Up to 5 MB</div>
                        @if($product->product_type === 'book')
                            <div class="antoine-image-search mt-3" data-antoine-search data-query="{{ $product->code ?: $product->name }}" data-fallback-query="{{ $product->code ? $product->name : '' }}">
                                <div class="small text-secondary mb-2" data-antoine-status aria-live="polite"></div>
                                <div class="d-grid gap-2 mt-2" data-antoine-results></div>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="alert alert-success">No products are missing images for this filter.</div>
        @endforelse
            </div>
        </section>
    </form>

    @if($products->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $products->links('pagination::bootstrap-5') }}
        </div>
    @endif

</div>

<style>
.missing-image-placeholder{width:82px;height:96px;border:1px dashed var(--theme-surface-border);border-radius:8px;background:rgba(148,163,184,.08);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;color:var(--theme-text-soft);font-size:.75rem}
.missing-image-placeholder i{font-size:1.5rem}
.antoine-cover-result{display:grid;grid-template-columns:48px 1fr auto;gap:10px;align-items:center;padding:8px;border:1px solid var(--theme-surface-border);border-radius:8px}
.antoine-cover-result img{width:48px;height:62px;object-fit:contain;background:rgba(148,163,184,.08);border-radius:4px}
</style>
<script>
(() => {
    const lookupUrl = @json(route('books.antoine.search'));
    const taskStatusUrl = @json(url('/products/missing-images/tasks'));
    const bulkForm = document.getElementById('missing-images-bulk-form');
    const searchAllButton = document.getElementById('search-all-antoine');
    const addAllButton = document.getElementById('add-all-images');
    const foundList = document.getElementById('found-images-list');
    const foundSection = document.getElementById('found-images-section');
    const foundCount = document.getElementById('found-images-count');
    const remainingList = document.getElementById('remaining-images-list');
    const remainingCount = document.getElementById('remaining-images-count');
    const bookCards = [...document.querySelectorAll('[data-image-product][data-product-type="book"]')];

    const updateSections = () => {
        const found = foundList.querySelectorAll('[data-image-product]').length;
        const remaining = remainingList.querySelectorAll('[data-image-product]').length;
        foundSection.classList.toggle('d-none', found === 0);
        remainingCount.textContent = remaining;
        foundCount.textContent = found;
        document.getElementById('remaining-images-section').classList.toggle('d-none', remaining === 0);
    };
    const moveToFound = card => {
        foundList.append(card);
        updateSections();
    };

    const selectedCards = () => [...document.querySelectorAll('[data-image-product]')].filter(card =>
        card.querySelector('[data-manual-image]').files.length
        || card.querySelector('[name$="[antoine_image_url]"]').value
    );
    const selectAntoineCandidate = (card, index) => {
        const panel = card.querySelector('[data-antoine-search]');
        const item = panel?._antoineItems?.[index];
        if (!item) return false;
        panel._antoineSelectedIndex = index;
        card.querySelector('[name$="[antoine_image_url]"]').value = item.image;
        card.querySelector('[data-selected-image-label]').textContent = `Antoine cover ${index + 1} of ${panel._antoineItems.length} selected`;
        panel.querySelector('[data-antoine-status]').textContent = `${panel._antoineItems.length} cover(s) found. Trying cover ${index + 1}.`;

        const preview = document.createElement('div');
        preview.className = 'antoine-cover-result';
        const image = document.createElement('img');
        image.src = item.image;
        image.alt = '';
        const title = document.createElement('span');
        title.className = 'small';
        title.textContent = item.title || 'Antoine book cover';
        preview.append(image, title);
        panel.querySelector('[data-antoine-results]').replaceChildren(preview);
        moveToFound(card);
        updateAddButton();
        return true;
    };
    const updateAddButton = () => {
        const count = selectedCards().length;
        addAllButton.disabled = count === 0 || Boolean(searchAllButton?.disabled);
        addAllButton.innerHTML = `<i class="bi bi-cloud-arrow-up me-1"></i>Add all found images${count ? ` (${count})` : ''}`;
    };

    document.querySelectorAll('[data-image-product]').forEach(card => {
        const fields = card.querySelector('[data-product-image-fields]');
        const fileInput = card.querySelector('[data-manual-image]');
        const label = card.querySelector('[data-selected-image-label]');
        fileInput.addEventListener('change', () => {
            const selected = Boolean(fileInput.files.length);
            if (selected) fields.querySelector('[name$="[antoine_image_url]"]').value = '';
            label.textContent = selected ? 'File selected' : '';
            if (selected || fields.querySelector('[name$="[antoine_image_url]"]').value) moveToFound(card);
            else { remainingList.append(card); updateSections(); }
            updateAddButton();
        });
    });

    bulkForm.addEventListener('submit', async event => {
        event.preventDefault();
        const selectedProducts = selectedCards();
        if (!selectedProducts.length) {
            window.alert('Choose or upload at least one image before saving.');
            return;
        }

        const status = document.getElementById('bulk-save-status');
        const csrf = bulkForm.querySelector('[name="_token"]').value;
        let resolvedCount = 0;
        let needsNewSearch = false;
        addAllButton.disabled = true;
        if (searchAllButton) searchAllButton.disabled = true;
        document.querySelectorAll('[data-manual-image]').forEach(input => input.disabled = true);
        status.classList.remove('d-none', 'alert-danger');
        status.classList.add('alert-info');

        try {
            // One product per request keeps each Antoine download well below PHP's request timeout.
            for (const card of selectedProducts) {
                const type = card.dataset.productType;
                const id = card.dataset.productId;
                const file = card.querySelector('[data-manual-image]').files[0];
                let retryWithNextAntoineCover = true;
                while (retryWithNextAntoineCover) {
                    retryWithNextAntoineCover = false;
                    const imageUrl = card.querySelector('[name$="[antoine_image_url]"]').value;
                    const formData = new FormData();
                    formData.append('_token', csrf);
                    formData.append('filter_type', bulkForm.querySelector('[name="filter_type"]').value);
                    formData.append('search', bulkForm.querySelector('[name="search"]').value);
                    formData.append(`products[${type}][${id}][antoine_image_url]`, imageUrl);
                    if (file) formData.append(`products[${type}][${id}][image]`, file, file.name);

                    status.textContent = `Adding images: ${resolvedCount} of ${selectedProducts.length} complete…`;
                    const response = await fetch(bulkForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest'},
                    });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'An image could not be saved.');

                    const alreadyPresent = payload.resolved_products || [];
                    alreadyPresent.forEach(item => {
                        document.querySelectorAll('[data-image-product]').forEach(productCard => {
                            if (productCard.dataset.productType === item.type && productCard.dataset.productId === String(item.id)) {
                                productCard.remove();
                            }
                        });
                    });
                    resolvedCount += alreadyPresent.length;
                    if (alreadyPresent.length) updateSections();

                    let taskError = '';
                    for (const task of (payload.tasks || [])) {
                        let taskState = 'pending';
                        let attempts = 0;
                        while (['pending', 'running'].includes(taskState) && attempts < 60) {
                            await new Promise(resolve => window.setTimeout(resolve, 1000));
                            const taskResponse = await fetch(`${taskStatusUrl}/${task.id}`, {
                                headers: {'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest'},
                            });
                            const taskPayload = await taskResponse.json();
                            if (!taskResponse.ok) throw new Error(taskPayload.message || 'Could not check image save progress.');
                            taskState = taskPayload.status;
                            attempts++;
                            status.textContent = `Adding images: ${resolvedCount} of ${selectedProducts.length} complete…`;
                            if (taskState === 'failed') taskError = taskPayload.error || 'An image could not be saved.';
                        }
                        if (taskError) break;
                        if (taskState !== 'completed') throw new Error('Image processing is still pending. Click Add all found images again to continue.');
                        document.querySelectorAll('[data-image-product]').forEach(productCard => {
                            if (productCard.dataset.productType === task.type && productCard.dataset.productId === String(task.product_id)) {
                                productCard.remove();
                            }
                        });
                        updateSections();
                        resolvedCount++;
                    }

                    if (taskError) {
                        const panel = card.querySelector('[data-antoine-search]');
                        const nextIndex = (panel?._antoineSelectedIndex ?? -1) + 1;
                        if (imageUrl && /HTTP 404/.test(taskError) && selectAntoineCandidate(card, nextIndex)) {
                            retryWithNextAntoineCover = true;
                            continue;
                        }
                        if (imageUrl && /HTTP 404/.test(taskError) && panel?._antoineItems?.length) {
                            needsNewSearch = true;
                            card.querySelector('[name$="[antoine_image_url]"]').value = '';
                            card.querySelector('[data-selected-image-label]').textContent = '';
                            panel.querySelector('[data-antoine-results]').replaceChildren();
                            panel.querySelector('[data-antoine-status]').textContent = 'All returned cover links were unavailable. This item stays in the queue for another search.';
                            remainingList.append(card);
                            updateSections();
                            updateAddButton();
                        }
                        throw new Error(taskError);
                    }
                }
                updateAddButton();
            }

            status.classList.replace('alert-info', 'alert-success');
            status.textContent = `Added images for ${resolvedCount} product(s). Refreshing the queue…`;
            window.location.reload();
        } catch (error) {
            status.classList.replace('alert-info', 'alert-danger');
            status.textContent = needsNewSearch
                ? `${error.message || 'Saving stopped.'} ${resolvedCount} image(s) are saved. The unavailable item is back in the queue for another search.`
                : `${error.message || 'Saving stopped.'} ${resolvedCount} image(s) are saved. Click Add all found images again to continue; completed products will be skipped.`;
            document.querySelectorAll('[data-manual-image]').forEach(input => input.disabled = false);
            if (searchAllButton) searchAllButton.disabled = false;
            updateAddButton();
        }
    });

    const searchAntoineForCard = async card => {
        const panel = card.querySelector('[data-antoine-search]');
        const status = panel.querySelector('[data-antoine-status]');
        const results = panel.querySelector('[data-antoine-results]');
        const fields = card.querySelector('[data-product-image-fields]');
        const query = panel.dataset.query?.trim();
        if (card.querySelector('[data-manual-image]').files.length || fields.querySelector('[name$="[antoine_image_url]"]').value) {
            status.textContent = 'An image is already selected; keeping it.';
            return;
        }
        status.textContent = `Searching Antoine for “${query}”…`;
        results.replaceChildren();
        try {
            let items = [];
            const queries = [query, panel.dataset.fallbackQuery].filter((value, index, values) => value && values.indexOf(value) === index);
            for (const term of queries) {
                const response = await fetch(`${lookupUrl}?q=${encodeURIComponent(term)}&limit=8`, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Antoine search failed.');
                items = (payload.results || []).filter(item => item.image);
                if (items.length) break;
            }
            if (!items.length) { status.textContent = 'No covers found. This item stays in the queue for another search.'; return; }
            if (card.querySelector('[data-manual-image]').files.length) {
                status.textContent = 'A manual image was selected; keeping it.';
                return;
            }
            fields.querySelector('[name$="[image]"]').value = '';
            panel._antoineItems = items;
            selectAntoineCandidate(card, 0);
        } catch (error) {
            status.textContent = error.message || 'Antoine search failed. Please try again.';
        }
    };

    searchAllButton?.addEventListener('click', async () => {
        const remainingBooks = bookCards.filter(card => remainingList.contains(card)
            && !card.querySelector('[data-manual-image]').files.length
            && !card.querySelector('[name$="[antoine_image_url]"]').value);
        if (!remainingBooks.length) {
            const status = document.getElementById('bulk-save-status');
            status.classList.remove('d-none', 'alert-danger');
            status.classList.add('alert-info');
            status.textContent = 'No remaining books need a search. Save the found images, or return later to search the remaining queue.';
            return;
        }
        searchAllButton.disabled = true;
        searchAllButton.textContent = 'Searching remaining books…';
        updateAddButton();
        let nextIndex = 0;
        const worker = async () => {
            while (nextIndex < remainingBooks.length) {
                const card = remainingBooks[nextIndex++];
                await searchAntoineForCard(card);
            }
        };
        await Promise.all(Array.from({length: Math.min(3, remainingBooks.length)}, worker));
        searchAllButton.disabled = false;
        searchAllButton.innerHTML = '<i class="bi bi-search me-1"></i>Search remaining books';
        updateAddButton();
    });

})();
</script>
@endsection
