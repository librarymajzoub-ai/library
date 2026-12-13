@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 1250px;">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="text-uppercase text-success small fw-bold">Book setup</div>
            <h1 class="h2 mb-2">School Book Lists</h1>
            <p class="text-muted mb-0">Prepare the books required for each school and class, then add the complete list to an invoice in one click.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('book-education.index') }}" class="btn btn-outline-secondary">Schools &amp; Classes</a>
            <a href="{{ route('books.index') }}" class="btn btn-outline-secondary">Books</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($schools->isEmpty() || $classes->isEmpty())
        <div class="alert alert-info">
            Add at least one school and one class on <a href="{{ route('book-education.index') }}">Schools &amp; Classes</a> before creating a book list.
        </div>
    @endif

    @php
        $selectedBookIds = $editingList?->items?->pluck('book_id') ?? collect();
    @endphp

    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h4 mb-1">{{ $editingList ? 'Edit book list' : 'Create a book list' }}</h2>
                    <p class="text-muted mb-0">Choose a school, a class, and the books that belong in that class package.</p>
                </div>
                @if($editingList)
                    <a href="{{ route('book-lists.index') }}" class="btn btn-sm btn-outline-secondary">Cancel edit</a>
                @endif
            </div>

            <form method="POST" action="{{ $editingList ? route('book-lists.update', $editingList) : route('book-lists.store') }}">
                @csrf
                @if($editingList) @method('PUT') @endif
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label" for="book_school_id">School</label>
                        <select id="book_school_id" name="book_school_id" class="form-select" required>
                            <option value="">Select school</option>
                            @foreach($schools as $school)
                                <option value="{{ $school->id }}" @selected((string) old('book_school_id', $editingList?->book_school_id) === (string) $school->id)>{{ $school->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="book_class_id">Class</label>
                        <select id="book_class_id" name="book_class_id" class="form-select" required>
                            <option value="">Select class</option>
                            @foreach($classes as $bookClass)
                                <option value="{{ $bookClass->id }}" @selected((string) old('book_class_id', $editingList?->book_class_id) === (string) $bookClass->id)>{{ $bookClass->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="name">List name <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="name" name="name" class="form-control" value="{{ old('name', $editingList?->name) }}" placeholder="Example: Grade 3 package">
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h3 class="h5 mb-1">Books in this list</h3>
                        <span class="text-muted small"><span id="selectedBookCount">{{ $selectedBookIds->count() }}</span> selected · search below to add books</span>
                    </div>
                    <input type="search" id="bookListSearch" class="form-control" style="max-width: 320px;" placeholder="Search to add a book..." aria-label="Search books">
                </div>

                <div class="border rounded" style="max-height: 430px; overflow-y: auto;">
                    @forelse($books as $book)
                        @php($bookIsSelected = $selectedBookIds->contains($book->id))
                        <label class="book-list-option d-flex align-items-center gap-3 px-3 py-2 border-bottom" data-book-search="{{ strtolower($book->title.' '.$book->code) }}" data-book-selected="{{ $bookIsSelected ? '1' : '0' }}" style="cursor:pointer;" @hidden(!$bookIsSelected)>
                            <input type="checkbox" name="book_ids[]" value="{{ $book->id }}" class="form-check-input book-list-checkbox" @checked($bookIsSelected)>
                            <span class="flex-grow-1">
                                <strong>{{ $book->title }}</strong>
                                <small class="d-block text-muted">{{ $book->code ?: 'No code' }} · Stock: {{ $book->quantity }}</small>
                            </span>
                            <span class="text-muted small">Sale {{ number_format((float) $book->sale_price, 3) }}</span>
                        </label>
                    @empty
                        <div class="p-4 text-muted">No books are available yet. Add books first, then return here.</div>
                    @endforelse
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-success" @disabled($schools->isEmpty() || $classes->isEmpty())>{{ $editingList ? 'Save changes' : 'Save book list' }}</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                <div>
                    <h2 class="h4 mb-1">Saved lists</h2>
                    <p class="text-muted small mb-0">Search for a school or class, then print its book list paper.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <input type="search" id="savedBookListSearch" class="form-control" style="min-width:240px;" placeholder="Search school or class..." aria-label="Search saved book lists">
                    <select id="savedBookListSchool" class="form-select" style="min-width:180px;" aria-label="Filter by school">
                        <option value="">All schools</option>
                        @foreach($schools as $school)
                            <option value="{{ strtolower($school->name) }}">{{ $school->name }}</option>
                        @endforeach
                    </select>
                    <select id="savedBookListClass" class="form-select" style="min-width:160px;" aria-label="Filter by class">
                        <option value="">All classes</option>
                        @foreach($classes as $bookClass)
                            <option value="{{ strtolower($bookClass->name) }}">{{ $bookClass->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div id="savedBookLists">
            @forelse($lists as $list)
                <div class="saved-book-list d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom py-3" data-search="{{ strtolower(($list->name ?: '').' '.$list->school->name.' '.$list->bookClass->name) }}" data-school="{{ strtolower($list->school->name) }}" data-class="{{ strtolower($list->bookClass->name) }}">
                    <div>
                        <strong>{{ $list->name ?: $list->school->name.' / '.$list->bookClass->name }}</strong>
                        <span class="text-muted ms-2">{{ $list->school->name }} · {{ $list->bookClass->name }} · {{ $list->items_count }} {{ Str::plural('book', $list->items_count) }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('book-lists.print', $list) }}" target="_blank" class="btn btn-sm btn-success">Print list</a>
                        <a href="{{ route('book-lists.index', ['book_list' => $list->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('book-lists.destroy', $list) }}" onsubmit="return confirm('Remove this saved book list?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">No saved school book lists yet.</p>
            @endforelse
            </div>
            <p id="noBookListMatches" class="text-muted mb-0 mt-3" hidden>No saved lists match this school/class search.</p>
        </div>
    </div>
</div>

<script>
(() => {
    const search = document.getElementById('bookListSearch');
    const count = document.getElementById('selectedBookCount');
    const options = Array.from(document.querySelectorAll('.book-list-option'));
    const updateCount = () => {
        if (count) count.textContent = document.querySelectorAll('.book-list-checkbox:checked').length;
    };
    const filterOptions = () => {
        const query = search.value.trim().toLowerCase();
        options.forEach((option) => {
            const selected = option.querySelector('.book-list-checkbox')?.checked;
            option.hidden = query === ''
                ? !selected
                : !option.dataset.bookSearch.includes(query);
        });
    };
    search?.addEventListener('input', filterOptions);
    document.querySelectorAll('.book-list-checkbox').forEach((checkbox) => checkbox.addEventListener('change', () => {
        updateCount();
        filterOptions();
    }));
    updateCount();
    filterOptions();

    const listSearch = document.getElementById('savedBookListSearch');
    const schoolFilter = document.getElementById('savedBookListSchool');
    const classFilter = document.getElementById('savedBookListClass');
    const savedLists = Array.from(document.querySelectorAll('.saved-book-list'));
    const noMatches = document.getElementById('noBookListMatches');
    const filterSavedLists = () => {
        const query = listSearch?.value.trim().toLowerCase() || '';
        const school = schoolFilter?.value || '';
        const bookClass = classFilter?.value || '';
        let visible = 0;
        savedLists.forEach((list) => {
            const matches = (!query || list.dataset.search.includes(query))
                && (!school || list.dataset.school === school)
                && (!bookClass || list.dataset.class === bookClass);
            list.hidden = !matches;
            if (matches) visible++;
        });
        if (noMatches) noMatches.hidden = visible > 0 || savedLists.length === 0;
    };
    listSearch?.addEventListener('input', filterSavedLists);
    schoolFilter?.addEventListener('change', filterSavedLists);
    classFilter?.addEventListener('change', filterSavedLists);
    filterSavedLists();
})();
</script>
@endsection
