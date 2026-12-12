<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Services\AntoineBookService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SyncAntoineBookCovers extends Command
{
    protected $signature = 'books:sync-antoine-covers
        {--apply : Download and attach exact-match covers; without this option only preview matches}
        {--limit=0 : Maximum number of missing-cover books to inspect (0 means all)}
        {--delay=250 : Milliseconds to wait between Antoine requests}
        {--from-id=0 : Only inspect books with an ID at or above this value}
        {--to-id=0 : Only inspect books with an ID at or below this value (0 means no upper bound)}';

    protected $description = 'Find exact barcode matches on Antoine and attach their book covers';

    public function handle(AntoineBookService $antoine): int
    {
        $limit = max(0, (int) $this->option('limit'));
        $delay = max(0, (int) $this->option('delay'));
        $fromId = max(0, (int) $this->option('from-id'));
        $toId = max(0, (int) $this->option('to-id'));
        $apply = (bool) $this->option('apply');

        $books = Book::query()
            ->where(fn ($query) => $query->whereNull('image_path')->orWhere('image_path', ''))
            ->whereNotNull('code')
            ->where('code', '!=', '')
            ->when($fromId > 0, fn ($query) => $query->where('id', '>=', $fromId))
            ->when($toId > 0, fn ($query) => $query->where('id', '<=', $toId))
            ->orderBy('id');

        if ($limit > 0) {
            $books->limit($limit);
        }

        $books = $books->get(['id', 'title', 'code', 'image_path']);
        $this->info(($apply ? 'Applying' : 'Previewing').' Antoine cover matches for '.$books->count().' book(s).');

        $matched = 0;
        $saved = 0;
        $unmatched = 0;
        $failed = 0;

        foreach ($books as $book) {
            $barcode = $this->normalizeBarcode($book->code);
            if ($barcode === null) {
                $unmatched++;
                $this->line("SKIP #{$book->id} {$book->title}: invalid barcode");
                continue;
            }

            try {
                $results = $antoine->search($barcode, 1, 12);
                $match = collect($results)->first(fn (array $item) =>
                    $this->normalizeBarcode($item['barcode'] ?? null) === $barcode
                    && filled($item['image'] ?? null)
                );

                if (! $match) {
                    $unmatched++;
                    $this->line("MISS #{$book->id} {$barcode} {$book->title}");
                    continue;
                }

                $matched++;
                $this->line("FOUND #{$book->id} {$barcode} {$match['title']}");

                if ($apply) {
                    $path = $this->downloadImage($match['image'], $book->id);
                    Book::query()->whereKey($book->id)
                        ->where(fn ($query) => $query->whereNull('image_path')->orWhere('image_path', ''))
                        ->update(['image_path' => $path]);
                    $saved++;
                }
            } catch (\Throwable $exception) {
                $failed++;
                $this->warn("FAIL #{$book->id} {$barcode}: ".mb_substr($exception->getMessage(), 0, 180));
            }

            if ($delay > 0) {
                usleep($delay * 1000);
            }
        }

        $this->newLine();
        $this->table(['Scanned', 'Exact matches', 'Saved', 'Unmatched', 'Failed'], [[
            $books->count(), $matched, $saved, $unmatched, $failed,
        ]]);

        if (! $apply && $matched > 0) {
            $this->comment('Preview only. Re-run with --apply to download and attach these exact matches.');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function normalizeBarcode(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = preg_replace('/\D+/', '', trim($value));

        return is_string($value) && preg_match('/^\d{8,14}$/', $value) ? $value : null;
    }

    private function downloadImage(string $url, int $bookId): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $trusted = $host === 'antoineonline.com'
            || str_ends_with($host, '.antoineonline.com')
            || $host === 'antoineonline-images-production.s3.eu-west-1.amazonaws.com';
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $trusted) {
            throw new RuntimeException('Untrusted Antoine image host.');
        }

        $response = Http::timeout(25)->connectTimeout(8)->get($url);
        if (! $response->successful()) {
            throw new RuntimeException('HTTP '.$response->status().' while downloading cover.');
        }

        $body = $response->body();
        if (strlen($body) > 5 * 1024 * 1024) {
            throw new RuntimeException('Cover exceeds 5 MB.');
        }

        $extension = match (true) {
            str_starts_with($body, "\xFF\xD8\xFF") => 'jpg',
            str_starts_with($body, "\x89PNG\r\n\x1A\n") => 'png',
            strlen($body) >= 12 && substr($body, 0, 4) === 'RIFF' && substr($body, 8, 4) === 'WEBP' => 'webp',
            default => null,
        };
        if (! $extension) {
            throw new RuntimeException('Unsupported image format returned by Antoine.');
        }

        $path = 'products/books/antoine_'.$bookId.'_'.bin2hex(random_bytes(6)).'.'.$extension;
        if (! Storage::disk('public')->put($path, $body)) {
            throw new RuntimeException('Could not store downloaded cover.');
        }

        return $path;
    }
}
