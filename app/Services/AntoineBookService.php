<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Http\Client\RequestException;

class AntoineBookService
{
    public function suggest(string $query): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $response = $this->http()
            ->get($this->url('/search/ajax/suggest/'), [
                'q' => $query,
            ])
            ->throw();

        $payload = $response->json();

        if (! is_array($payload)) {
            return [];
        }

        return collect($payload)
            ->filter(fn ($item) => is_array($item) && filled($item['title'] ?? null))
            ->map(fn (array $item) => [
                'title' => trim((string) $item['title']),
                'num_results' => isset($item['num_results']) ? (int) $item['num_results'] : null,
            ])
            ->values()
            ->all();
    }

    public function search(string $query, int $page = 1, int $limit = 20): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        try {
            $response = $this->http()
                ->get($this->url('/searchautocomplete/ajax/suggest/'), [
                    'q' => $query,
                ])
                ->throw();
        } catch (RequestException) {
            return $this->searchCatalog($query, $page, $limit);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return [];
        }

        $products = collect($payload['indexes'] ?? [])
            ->firstWhere('identifier', 'magento_catalog_product');

        if (! is_array($products)) {
            return [];
        }

        return collect($products['items'] ?? [])
            ->filter(fn ($item) => is_array($item) && filled($item['name'] ?? null))
            ->slice(max($page - 1, 0) * $limit, $limit)
            ->map(fn (array $item) => [
                'title' => html_entity_decode(trim((string) ($item['name'] ?? '')), ENT_QUOTES | ENT_HTML5),
                'url' => $item['url'] ?? null,
                'price' => $this->normalizePrice($item['price'] ?? null),
                'image' => $this->absoluteUrl($item['imageUrl'] ?? null),
                'availability' => isset($item['stockStatus']) && (int) $item['stockStatus'] === 2 ? 'available' : 'unknown',
                'barcode' => $this->normalizeBarcode($item['sku'] ?? null),
            ])
            ->values()
            ->all();
    }

    /**
     * Antoine's AJAX endpoints may return 403 to server-side requests, while
     * its public search page remains available. Parse that page as a fallback.
     */
    protected function searchCatalog(string $query, int $page, int $limit): array
    {
        $response = $this->http()
            ->get($this->url('/catalogsearch/result/'), [
                'q' => $query,
                'p' => max($page, 1),
                'product_list_limit' => min(max($limit, 1), 50),
            ])
            ->throw();

        return array_slice($this->parseListingHtml($response->body()), 0, $limit);
    }

    public function browseSchoolBooks(int $page = 1, int $limit = 20): array
    {
        $response = $this->http()
            ->get($this->url('/back-to-school.html'), [
                'page' => max($page, 1),
                'product_list_limit' => min(max($limit, 1), 50),
            ])
            ->throw();

        return $this->parseListingHtml($response->body());
    }

    public function buildSearchUrl(string $query): string
    {
        return rtrim(config('services.antoine.base_url', 'https://www.antoineonline.com/intr/en'), '/')
            .'/catalogsearch/result/?q='.rawurlencode(trim($query));
    }

    protected function http()
    {
        return Http::baseUrl(rtrim(config('services.antoine.base_url', 'https://www.antoineonline.com/intr/en'), '/'))
            ->withHeaders([
                'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
                'Referer' => rtrim(config('services.antoine.base_url', 'https://www.antoineonline.com/intr/en'), '/').'/',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            ])
            ->timeout(35)
            ->connectTimeout(10);
    }

    protected function url(string $path): string
    {
        return '/'.ltrim($path, '/');
    }

    protected function parseListingHtml(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        libxml_use_internal_errors(true);

        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($document);

        $items = [];
        $seen = [];

        foreach ($xpath->query("//li[contains(concat(' ', normalize-space(@class), ' '), ' product-item ')]") as $node) {
            $title = $this->firstNodeText($xpath, $node, [
                ".//a[contains(concat(' ', normalize-space(@class), ' '), ' product-item-link ')]",
                ".//*[contains(concat(' ', normalize-space(@class), ' '), ' product-item-name ')]//a",
            ]);

            $url = $this->firstNodeAttribute($xpath, $node, [
                ".//a[contains(concat(' ', normalize-space(@class), ' '), ' product-item-link ')]",
                ".//*[contains(concat(' ', normalize-space(@class), ' '), ' product-item-name ')]//a",
            ], 'href');

            if (! filled($title) || ! filled($url)) {
                continue;
            }

            $key = md5($title.'|'.$url);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            $items[] = [
                'title' => $title,
                'url' => $url,
                'price' => $this->extractPrice($node, $xpath),
                'image' => $this->absoluteUrl($this->extractImage($node, $xpath)),
                'availability' => $this->extractAvailability($node, $xpath),
                'barcode' => $this->extractBarcode($node, $xpath, $url),
            ];
        }

        return $items;
    }

    protected function firstNodeText(\DOMXPath $xpath, \DOMNode $context, array $queries): ?string
    {
        foreach ($queries as $query) {
            $node = $xpath->query($query, $context)?->item(0);

            if ($node instanceof \DOMNode) {
                $value = trim(preg_replace('/\s+/', ' ', $node->textContent));

                if ($value !== '') {
                    return html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
                }
            }
        }

        return null;
    }

    protected function firstNodeAttribute(\DOMXPath $xpath, \DOMNode $context, array $queries, string $attribute): ?string
    {
        foreach ($queries as $query) {
            $node = $xpath->query($query, $context)?->item(0);

            if ($node instanceof \DOMElement && $node->hasAttribute($attribute)) {
                $value = trim($node->getAttribute($attribute));

                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    protected function extractPrice(\DOMNode $context, \DOMXPath $xpath): ?float
    {
        $priceQueries = [
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' special-price ')]//*[contains(@class, 'price')]",
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' price-final_price ')]//*[contains(@class, 'price')]",
            ".//*[contains(@class, 'price-wrapper')]",
            ".//*[contains(@class, 'price')]",
        ];

        foreach ($priceQueries as $query) {
            foreach ($xpath->query($query, $context) ?? [] as $node) {
                $price = $this->normalizePrice($node->textContent);

                if ($price !== null) {
                    return $price;
                }
            }
        }

        return null;
    }

    protected function normalizePrice(?string $value): ?float
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (! preg_match('/(\d+(?:\.\d+)?)/', Str::replace(',', '', $value), $matches)) {
            return null;
        }

        $price = (float) $matches[1];

        // Book prices are stored as DECIMAL(10, 3). More importantly, a very
        // large value here is almost certainly an ISBN/SKU picked up from a
        // loose Antoine HTML selector, not a real selling price.
        return $price <= 9_999_999.999 ? $price : null;
    }

    protected function normalizeBarcode(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return preg_match('/^\d{8,14}$/', $value) ? $value : null;
    }

    protected function extractAvailability(\DOMNode $context, \DOMXPath $xpath): string
    {
        $text = $this->firstNodeText($xpath, $context, [
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' stock ')]",
            ".//button",
            ".//a[contains(@class, 'action')]",
        ]);

        if ($text && Str::contains(Str::lower($text), 'contact us')) {
            return 'contact-us';
        }

        return 'available';
    }

    protected function extractImage(\DOMNode $context, \DOMXPath $xpath): ?string
    {
        $node = $xpath->query(".//img", $context)?->item(0);

        if (! $node instanceof \DOMElement) {
            return null;
        }

        foreach (['src', 'data-src', 'data-original', 'data-lazy', 'data-srcset'] as $attribute) {
            if (! $node->hasAttribute($attribute)) {
                continue;
            }

            $value = trim($node->getAttribute($attribute));

            if ($value === '') {
                continue;
            }

            if ($attribute === 'data-srcset') {
                $value = trim(explode(' ', explode(',', $value)[0])[0]);
            }

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /** Convert Antoine's relative/media image paths into downloadable URLs. */
    protected function absoluteUrl(?string $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5));
        if (str_starts_with($value, '//')) {
            return 'https:'.$value;
        }
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $baseUrl = rtrim(config('services.antoine.base_url', 'https://www.antoineonline.com/intr/en'), '/');
        $parts = parse_url($baseUrl);
        $origin = (($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? 'www.antoineonline.com'));

        return $origin . '/' . ltrim($value, '/');
    }

    protected function extractBarcode(\DOMNode $context, \DOMXPath $xpath, string $url): ?string
    {
        $sku = $this->firstNodeAttribute($xpath, $context, [
            ".//*[@data-product-sku]",
        ], 'data-product-sku');

        if ($sku && preg_match('/^\d{8,14}$/', $sku)) {
            return $sku;
        }

        if (preg_match('/\/(\d{8,14})\/?$/', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
