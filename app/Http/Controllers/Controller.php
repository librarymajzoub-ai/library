<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

abstract class Controller
{
    protected function redirectToRouteWithQuery(string $route, array $parameters = [], array $query = []): RedirectResponse
    {
        $filteredQuery = collect($query)
            ->reject(fn ($value) => $value === null || $value === '')
            ->all();

        return redirect()->route($route, array_merge($parameters, $filteredQuery));
    }

    protected function redirectToIndexWithFilters(Request $request, string $route, array $parameters = []): RedirectResponse
    {
        return $this->redirectToRouteWithQuery($route, $parameters, $request->query());
    }

    protected function tokenizeProductSearch(string $query): array
    {
        return collect(preg_split('/\s+/u', $this->normalizeProductSearchValue($query), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $token) => trim($token))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function normalizeProductSearchValue(string $value): string
    {
        $normalized = mb_strtolower(trim($value));
        $normalized = $this->normalizeArabicSearchCharacters($normalized);
        $normalized = preg_replace('/[^\pL\pN]+/u', ' ', $normalized) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $normalized) ?? '');
    }

    protected function applyProductSearchConstraints($query, string $nameColumn, array $tokens): void
    {
        $normalizedNameColumn = $this->normalizedProductSearchSqlExpression($nameColumn);
        $normalizedCodeColumn = $this->normalizedProductSearchSqlExpression('code');

        $query->where(function ($builder) use ($tokens, $normalizedNameColumn, $normalizedCodeColumn) {
            foreach ($tokens as $token) {
                $builder->where(function ($inner) use ($normalizedNameColumn, $normalizedCodeColumn, $token) {
                    $inner->whereRaw($normalizedNameColumn . ' like ?', ['%' . $token . '%'])
                        ->orWhereRaw($normalizedCodeColumn . ' like ?', ['%' . $token . '%']);
                });
            }
        });
    }

    protected function rankProductSearchResults(Collection $results, string $query): Collection
    {
        $normalizedQuery = $this->normalizeProductSearchValue($query);
        $tokens = $this->tokenizeProductSearch($query);

        if ($normalizedQuery === '' || $tokens === []) {
            return collect();
        }

        return $results
            ->filter(function (array $item) use ($tokens) {
                $name = $this->normalizeProductSearchValue((string) ($item['name'] ?? ''));
                $code = $this->normalizeProductSearchValue((string) ($item['code'] ?? ''));
                $searchTerms = $this->normalizeProductSearchValue((string) ($item['search_terms'] ?? ''));
                $searchable = trim($name . ' ' . $code . ' ' . $searchTerms);

                foreach ($tokens as $token) {
                    if (! str_contains($searchable, $token)) {
                        return false;
                    }
                }

                return true;
            })
            ->sort(function (array $left, array $right) use ($normalizedQuery, $tokens) {
                return $this->compareProductSearchMatches($left, $right, $normalizedQuery, $tokens);
            })
            ->values();
    }

    protected function compareProductSearchMatches(array $left, array $right, string $normalizedQuery, array $tokens): int
    {
        $leftScore = $this->productSearchScore($left, $normalizedQuery, $tokens);
        $rightScore = $this->productSearchScore($right, $normalizedQuery, $tokens);

        foreach ($leftScore as $index => $value) {
            $comparison = $value <=> $rightScore[$index];
            if ($comparison !== 0) {
                return $comparison;
            }
        }

        return strcmp(
            $this->normalizeProductSearchValue((string) ($left['name'] ?? '')),
            $this->normalizeProductSearchValue((string) ($right['name'] ?? ''))
        );
    }

    protected function productSearchScore(array $item, string $normalizedQuery, array $tokens): array
    {
        $name = $this->normalizeProductSearchValue((string) ($item['name'] ?? ''));
        $code = $this->normalizeProductSearchValue((string) ($item['code'] ?? ''));
        $nameWords = $name === '' ? [] : preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
        $allTokensPrefixWords = collect($tokens)->every(
            fn (string $token) => collect($nameWords)->contains(fn (string $word) => str_starts_with($word, $token))
        );

        return [
            $code === $normalizedQuery ? 0 : 1,
            $name === $normalizedQuery ? 0 : 1,
            str_starts_with($name, $normalizedQuery) ? 0 : 1,
            str_starts_with($code, $normalizedQuery) ? 0 : 1,
            $allTokensPrefixWords ? 0 : 1,
            str_contains($name, $normalizedQuery) ? 0 : 1,
            str_contains($code, $normalizedQuery) ? 0 : 1,
            count($nameWords),
            mb_strlen($name),
        ];
    }

    protected function normalizeArabicSearchCharacters(string $value): string
    {
        $normalized = strtr($value, [
            'ی' => 'ي',
            'ک' => 'ك',
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ى' => 'ي',
            'ئ' => 'ي',
            'ؤ' => 'و',
            'ة' => 'ه',
        ]);

        return preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $normalized) ?? $normalized;
    }

    protected function normalizedProductSearchSqlExpression(string $column): string
    {
        $expression = 'LOWER(COALESCE(' . $column . ", ''))";

        foreach ([
            'ی' => 'ي',
            'ک' => 'ك',
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ى' => 'ي',
            'ئ' => 'ي',
            'ؤ' => 'و',
            'ة' => 'ه',
            'ً' => '',
            'ٌ' => '',
            'ٍ' => '',
            'َ' => '',
            'ُ' => '',
            'ِ' => '',
            'ّ' => '',
            'ْ' => '',
            'ٰ' => '',
        ] as $search => $replace) {
            $expression = "REPLACE({$expression}, '{$search}', '{$replace}')";
        }

        return $expression;
    }
}
