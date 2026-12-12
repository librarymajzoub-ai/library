<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSubcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LegacyPublisherCleanupController extends Controller
{
    public function index(Request $request)
    {
        $publishers = BookSubcategory::query()->orderBy('name')->get(['id', 'name']);
        $books = Book::query()
            ->when($request->filled('publisher_id'), function ($query) use ($request) {
                if ($request->input('publisher_id') === '__uncategorized__') {
                    $query->where(function ($builder) {
                        $builder->whereNull('book_subcategory_id')
                            ->orWhereHas('subcategory', fn ($subcategory) => $subcategory
                                ->whereRaw("TRIM(COALESCE(name, '')) = ''")
                                ->orWhereRaw("LOWER(TRIM(name)) in ('misc', 'miscellaneous')"));
                    });
                } else {
                    $query->where('book_subcategory_id', $request->integer('publisher_id'));
                }
            })
            ->with('subcategory:id,name')
            ->orderBy('title')
            ->get();

        return view('books.legacy-publisher-cleanup', compact('publishers', 'books'));
    }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $imagePath = $book->image_path;
        if (filled($validated['image_url'] ?? null)) {
            $imagePath = $this->downloadAntoineImage($validated['image_url'], $book);
        }

        $book->update([
            'title' => trim($validated['title']),
            'image_path' => $imagePath,
        ]);

        return redirect()->route('legacy-publisher-cleanup.index', $request->only('publisher_id', 'page'))
            ->with('success', 'Book changes saved.');
    }

    public function saveAll(Request $request)
    {
        if ($request->filled('bulk_payload')) {
            $decoded = json_decode((string) $request->input('bulk_payload'), true);

            if (! is_array($decoded)) {
                throw ValidationException::withMessages([
                    'bulk_payload' => 'The submitted book changes could not be read. Please try again.',
                ]);
            }

            $request->merge(['books' => $decoded]);
        }

        $validated = $request->validate([
            'publisher_id' => ['nullable', 'string', 'max:40'],
            'page' => ['nullable', 'integer', 'min:1'],
            'books' => ['required', 'array', 'min:1'],
            'books.*.title' => ['nullable', 'string', 'max:255'],
            'books.*.image_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $changed = 0;
        foreach ($validated['books'] as $bookId => $input) {
            $book = Book::query()->findOrFail((int) $bookId);
            $imagePath = $book->image_path;

            if (filled($input['image_url'] ?? null)) {
                $imagePath = $this->downloadAntoineImage($input['image_url'], $book);
            }

            $book->update([
                'title' => filled($input['title'] ?? null) ? trim($input['title']) : $book->title,
                'image_path' => $imagePath,
            ]);
            $changed++;
        }

        return redirect()->route('legacy-publisher-cleanup.index', $request->only('publisher_id', 'page'))
            ->with('success', $changed.' book(s) saved with the approved title and cover changes.');
    }

    private function downloadAntoineImage(string $url, Book $book): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! $this->isTrustedAntoineImageHost($host)) {
            throw ValidationException::withMessages(['image_url' => 'Choose an image returned by Antoine.']);
        }

        $response = Http::timeout(20)->connectTimeout(8)->get($url);
        if (! $response->successful()) {
            throw ValidationException::withMessages(['image_url' => 'The Antoine image could not be downloaded.']);
        }

        $mime = strtolower((string) $response->header('Content-Type'));
        $extension = match (true) {
            str_contains($mime, 'image/jpeg') => 'jpg',
            str_contains($mime, 'image/png') => 'png',
            str_contains($mime, 'image/webp') => 'webp',
            default => null,
        };
        if (! $extension || strlen($response->body()) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['image_url' => 'Antoine returned an unsupported or oversized image.']);
        }

        $path = 'products/books/'.uniqid('antoine_', true).'.'.$extension;
        Storage::disk('public')->put($path, $response->body());
        if ($book->image_path) {
            Storage::disk('public')->delete($book->image_path);
        }

        return $path;
    }

    private function isTrustedAntoineImageHost(string $host): bool
    {
        return $host === 'antoineonline.com'
            || str_ends_with($host, '.antoineonline.com')
            || $host === 'antoineonline-images-production.s3.eu-west-1.amazonaws.com';
    }
}
