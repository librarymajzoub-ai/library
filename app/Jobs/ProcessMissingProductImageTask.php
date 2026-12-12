<?php

namespace App\Jobs;

use App\Models\Book;
use App\Models\MissingProductImageTask;
use App\Models\Stationery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessMissingProductImageTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $taskId)
    {
    }

    public function handle(): void
    {
        $claimed = DB::table('missing_product_image_tasks')
            ->where('id', $this->taskId)
            ->where('status', 'pending')
            ->update(['status' => 'running', 'updated_at' => now()]);
        if (! $claimed) {
            return;
        }

        $task = MissingProductImageTask::query()->find($this->taskId);
        if (! $task) return;

        $imagePath = $task->source_path;
        $imageAttached = false;

        try {
            if (! $imagePath) {
                $imagePath = $this->downloadAntoineImage((string) $task->image_url);
            }

            $table = $task->product_type === 'book' ? 'books' : 'stationeries';
            $product = $task->product_type === 'book'
                ? Book::query()->findOrFail($task->product_id)
                : Stationery::query()->findOrFail($task->product_id);

            if (filled($product->image_path)) {
                if ($imagePath && $product->image_path !== $imagePath) {
                    Storage::disk('public')->delete($imagePath);
                }
                $task->update([
                    'status' => 'completed',
                    'source_path' => null,
                    'image_url' => null,
                ]);
                return;
            }

            DB::transaction(function () use ($table, $task, $imagePath) {
                $updated = DB::table($table)->where('id', $task->product_id)
                    ->where(fn ($query) => $query->whereNull('image_path')->orWhere('image_path', ''))
                    ->update(['image_path' => $imagePath]);
                if (! $updated) {
                    throw new RuntimeException('The product already has an image.');
                }
            });

            $imageAttached = true;
            $task->update([
                'status' => 'completed',
                'source_path' => null,
                'image_url' => null,
            ]);
        } catch (Throwable $exception) {
            if ($imagePath && ! $imageAttached) {
                Storage::disk('public')->delete($imagePath);
            }
            $task->update([
                'status' => 'failed',
                'source_path' => null,
                'error_message' => mb_substr($exception->getMessage(), 0, 2000),
            ]);
        }
    }

    private function downloadAntoineImage(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $trustedHost = $host === 'antoineonline.com'
            || str_ends_with($host, '.antoineonline.com')
            || $host === 'antoineonline-images-production.s3.eu-west-1.amazonaws.com';
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $trustedHost) {
            throw new RuntimeException('The selected cover is not hosted by Antoine.');
        }

        $response = Http::timeout(25)->connectTimeout(8)->get($url);
        $mime = strtolower((string) $response->header('Content-Type'));
        if (! $response->successful()) {
            throw new RuntimeException('Antoine cover download failed with HTTP '.$response->status().'.');
        }

        $body = $response->body();
        $size = strlen($body);
        if ($size > 5 * 1024 * 1024) {
            throw new RuntimeException('Antoine cover exceeds the 5 MB limit ('.number_format($size / 1024 / 1024, 2).' MB).');
        }

        // Antoine's image host can return valid image bytes with a generic content type.
        // Inspect the file signature so those covers are not rejected based on the header.
        $extension = match (true) {
            str_starts_with($body, "\xFF\xD8\xFF") => 'jpg',
            str_starts_with($body, "\x89PNG\r\n\x1A\n") => 'png',
            strlen($body) >= 12 && substr($body, 0, 4) === 'RIFF' && substr($body, 8, 4) === 'WEBP' => 'webp',
            default => null,
        };
        if (! $extension) {
            throw new RuntimeException('Antoine returned an unsupported image format (Content-Type: '.($mime ?: 'unknown').'). Select a JPG, PNG, or WebP cover, or upload an image.');
        }

        $path = 'products/books/'.uniqid('antoine_', true).'.'.$extension;
        if (! Storage::disk('public')->put($path, $body)) {
            throw new RuntimeException('The downloaded Antoine cover could not be stored.');
        }
        return $path;
    }
}
