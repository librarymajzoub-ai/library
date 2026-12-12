<?php

namespace Tests\Unit;

use App\Services\AntoineBookService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AntoineBookServiceTest extends TestCase
{
    public function test_it_returns_suggestions_from_antoine_ajax_endpoint(): void
    {
        Http::fake([
            'https://www.antoineonline.com/intr/en/search/ajax/suggest/*' => Http::response([
                ['title' => 'Math', 'num_results' => '7737'],
                ['title' => 'Mathematics', 'num_results' => '1677'],
            ]),
        ]);

        $service = new AntoineBookService();

        $suggestions = $service->suggest('math');

        $this->assertSame([
            ['title' => 'Math', 'num_results' => 7737],
            ['title' => 'Mathematics', 'num_results' => 1677],
        ], $suggestions);
    }

    public function test_it_parses_titles_prices_and_urls_from_search_results(): void
    {
        Http::fake([
            'https://www.antoineonline.com/intr/en/searchautocomplete/ajax/suggest/*' => Http::response([
                'indexes' => [[
                    'identifier' => 'magento_catalog_product',
                    'items' => [
                        [
                            'sku' => '9782095033248',
                            'name' => 'English Ilead Ichoose Modules 1 &amp; 2',
                            'url' => 'https://www.antoineonline.com/intr/en/book-one.html',
                            'imageUrl' => 'https://www.antoineonline.com/image-one.jpg',
                            'price' => '$ 6.00',
                            'stockStatus' => 2,
                        ],
                        [
                            'sku' => '9782091932576',
                            'name' => 'Mathématiques Cm1 (2025)',
                            'url' => 'https://www.antoineonline.com/intr/en/book-two.html',
                            'imageUrl' => 'https://www.antoineonline.com/image-two.jpg',
                            'price' => '$ 10.25',
                            'stockStatus' => 2,
                        ],
                    ],
                ]],
            ]),
        ]);

        $service = new AntoineBookService();

        $results = $service->search('math');

        $this->assertCount(2, $results);
        $this->assertSame('English Ilead Ichoose Modules 1 & 2', $results[0]['title']);
        $this->assertSame(6.0, $results[0]['price']);
        $this->assertSame('https://www.antoineonline.com/intr/en/book-one.html', $results[0]['url']);
        $this->assertSame('https://www.antoineonline.com/image-one.jpg', $results[0]['image']);
        $this->assertSame('9782095033248', $results[0]['barcode']);
        $this->assertSame('Mathématiques Cm1 (2025)', $results[1]['title']);
        $this->assertSame(10.25, $results[1]['price']);
        $this->assertSame('9782091932576', $results[1]['barcode']);
    }
}
