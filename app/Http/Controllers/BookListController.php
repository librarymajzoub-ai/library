<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookClass;
use App\Models\BookList;
use App\Models\BookListItem;
use App\Models\BookSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookListController extends Controller
{
    public function index(Request $request)
    {
        $editingList = $request->filled('book_list')
            ? BookList::query()->with('items')->findOrFail($request->integer('book_list'))
            : null;

        return view('book-lists.index', [
            'schools' => BookSchool::query()->orderBy('name')->get(),
            'classes' => BookClass::query()->orderBy('name')->get(),
            'lists' => BookList::query()
                ->with(['school', 'bookClass'])
                ->withCount('items')
                ->orderBy('book_school_id')
                ->orderBy('book_class_id')
                ->get(),
            'books' => Book::query()
                ->select(['id', 'title', 'code', 'quantity', 'sale_price', 'purchase_price'])
                ->orderBy('title')
                ->orderBy('id')
                ->get(),
            'editingList' => $editingList,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $list = BookList::query()->create([
            'book_school_id' => $data['book_school_id'],
            'book_class_id' => $data['book_class_id'],
            'name' => $data['name'] ?? null,
        ]);

        $this->syncItems($list, $data['book_ids'] ?? []);

        return redirect()->route('book-lists.index')
            ->with('success', 'Book list created.');
    }

    public function update(Request $request, BookList $bookList)
    {
        $data = $this->validated($request, $bookList);

        $bookList->update([
            'book_school_id' => $data['book_school_id'],
            'book_class_id' => $data['book_class_id'],
            'name' => $data['name'] ?? null,
        ]);

        $this->syncItems($bookList, $data['book_ids'] ?? []);

        return redirect()->route('book-lists.index', ['book_list' => $bookList->id])
            ->with('success', 'Book list updated.');
    }

    public function destroy(BookList $bookList)
    {
        $bookList->delete();

        return redirect()->route('book-lists.index')->with('success', 'Book list removed.');
    }

    public function print(BookList $bookList)
    {
        $bookList->load([
            'school',
            'bookClass',
            'items.book.subcategory',
        ]);

        return view('book-lists.print', [
            'bookList' => $bookList,
            'printedAt' => now(),
        ]);
    }

    public function items(BookList $bookList)
    {
        $bookList->load([
            'school',
            'bookClass',
            'items.book.subcategory',
            'items.book.units',
        ]);

        return response()->json([
            'id' => $bookList->id,
            'name' => $bookList->name ?: $bookList->school->name.' / '.$bookList->bookClass->name,
            'school' => $bookList->school->name,
            'class' => $bookList->bookClass->name,
            'items' => $bookList->items->map(function (BookListItem $listItem) use ($bookList) {
                $book = $listItem->book;
                $schools = array_values(array_unique(array_filter(array_merge(
                    (array) ($book->school_names ?? []),
                    [$bookList->school->name],
                ))));
                $grades = array_values(array_unique(array_filter(array_merge(
                    (array) ($book->grade_names ?? []),
                    [$bookList->bookClass->name],
                ))));

                return [
                    'id' => $book->id,
                    'type' => 'book',
                    'code' => $book->code,
                    'desc' => $book->title,
                    'subcategory' => $book->subcategory?->name ?: '-',
                    'sale_price' => (float) ($book->sale_price ?? 0),
                    'purchase_price' => (float) ($book->purchase_price ?? 0),
                    'remaining_stock' => (int) ($book->quantity ?? 0),
                    'schools' => $schools,
                    'grades' => $grades,
                    'quantity' => max((int) $listItem->quantity, 1),
                    'units' => $book->units->map(fn ($unit) => [
                        'name' => $unit->name,
                        'multiplier' => (int) $unit->multiplier,
                        'sale_price' => (float) ($unit->sale_price ?? $book->sale_price ?? 0),
                        'purchase_price' => (float) ($unit->purchase_price ?? $book->purchase_price ?? 0),
                        'can_sell' => (bool) $unit->can_sell,
                        'can_purchase' => (bool) $unit->can_purchase,
                        'is_default_sale' => (bool) $unit->is_default_sale,
                        'is_default_purchase' => (bool) $unit->is_default_purchase,
                    ])->values(),
                ];
            })->values(),
        ]);
    }

    private function validated(Request $request, ?BookList $bookList = null): array
    {
        return $request->validate([
            'book_school_id' => ['required', 'integer', 'exists:book_schools,id'],
            'book_class_id' => [
                'required',
                'integer',
                'exists:book_classes,id',
                Rule::unique('book_lists', 'book_class_id')
                    ->where(fn ($query) => $query->where('book_school_id', $request->integer('book_school_id')))
                    ->ignore($bookList?->id),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'book_ids' => ['nullable', 'array'],
            'book_ids.*' => ['integer', 'distinct', 'exists:books,id'],
        ]);
    }

    private function syncItems(BookList $list, array $bookIds): void
    {
        $validIds = Book::query()->whereIn('id', $bookIds)->pluck('id')->all();
        $order = array_flip(array_map('intval', $validIds));

        $list->items()->delete();

        foreach (array_values(array_unique(array_map('intval', $bookIds))) as $position => $bookId) {
            if (! array_key_exists($bookId, $order)) {
                continue;
            }

            $list->items()->create([
                'book_id' => $bookId,
                'quantity' => 1,
                'sort_order' => $position,
            ]);
        }
    }
}
