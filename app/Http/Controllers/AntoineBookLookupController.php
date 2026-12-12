<?php

namespace App\Http\Controllers;

use App\Services\AntoineBookService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class AntoineBookLookupController extends Controller
{
    public function __construct(protected AntoineBookService $antoineBookService)
    {
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'scope' => ['nullable', Rule::in(['search', 'school'])],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));
        $page = (int) ($validated['page'] ?? 1);
        $limit = (int) ($validated['limit'] ?? 12);
        $scope = $validated['scope'] ?? ($query !== '' ? 'search' : 'school');
        $results = [];
        $lookupMode = 'live';

        try {
            $suggestions = $query !== ''
                ? $this->antoineBookService->suggest($query)
                : [];
        } catch (RequestException $exception) {
            Log::warning('Antoine suggest lookup failed.', [
                'query' => $query,
                'scope' => $scope,
                'message' => $exception->getMessage(),
            ]);

            // Antoine currently blocks its autocomplete endpoint from some
            // server IPs. Continue with the catalog-page lookup below.
            $suggestions = [];
        }

        try {
            $results = $scope === 'school'
                ? $this->antoineBookService->browseSchoolBooks($page, $limit)
                : $this->antoineBookService->search($query, $page, $limit);
        } catch (RequestException $exception) {
            Log::warning('Antoine full lookup fell back to suggestions.', [
                'query' => $query,
                'scope' => $scope,
                'message' => $exception->getMessage(),
            ]);

            $lookupMode = 'fallback';
            $results = $this->fallbackResultsFromSuggestions($query, $suggestions, $limit);
        }

        return response()->json([
            'query' => $query,
            'scope' => $scope,
            'page' => $page,
            'limit' => $limit,
            'lookup_mode' => $lookupMode,
            'suggestions' => $suggestions,
            'results' => $results,
        ]);
    }

    protected function fallbackResultsFromSuggestions(string $query, array $suggestions, int $limit): array
    {
        $items = collect($suggestions)
            ->take($limit)
            ->map(fn (array $suggestion) => [
                'title' => $suggestion['title'],
                'url' => $this->antoineBookService->buildSearchUrl($suggestion['title']),
                'price' => null,
                'image' => null,
                'availability' => 'search-only',
                'barcode' => null,
            ]);

        if ($items->isEmpty() && $query !== '') {
            $items->push([
                'title' => $query,
                'url' => $this->antoineBookService->buildSearchUrl($query),
                'price' => null,
                'image' => null,
                'availability' => 'search-only',
                'barcode' => null,
            ]);
        }

        return $items->values()->all();
    }
}
