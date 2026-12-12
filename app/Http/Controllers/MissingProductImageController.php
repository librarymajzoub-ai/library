<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\MissingProductImageTask;
use App\Models\Stationery;
use App\Jobs\ProcessMissingProductImageTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MissingProductImageController extends Controller
{
    public function index(Request $request)
    {
        $canManageBooks = Gate::allows('manage-books');
        $canManageStationery = Gate::allows('manage-stationery');
        abort_unless($canManageBooks || $canManageStationery, 403);

        $validated = $request->validate([
            'type' => ['nullable', 'in:all,book,stationery'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $type = $validated['type'] ?? 'all';
        $search = trim($validated['search'] ?? '');

        $books = DB::table('books')
            ->where(fn ($query) => $query->whereNull('image_path')->orWhere('image_path', ''))
            ->selectRaw("id, title as name, code, 'book' as product_type");
        $stationeries = DB::table('stationeries')
            ->where(fn ($query) => $query->whereNull('image_path')->orWhere('image_path', ''))
            ->selectRaw("id, name, code, 'stationery' as product_type");

        if (! $canManageBooks || $type === 'stationery') {
            $books->whereRaw('1 = 0');
        }
        if (! $canManageStationery || $type === 'book') {
            $stationeries->whereRaw('1 = 0');
        }

        if ($type === 'book') {
            $products = $books;
        } elseif ($type === 'stationery') {
            $products = $stationeries;
        } else {
            $products = $books->unionAll($stationeries);
        }

        $products = DB::query()->fromSub($products, 'missing_products');
        if ($search !== '') {
            $products->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        $products = $products->orderBy('name')->orderBy('product_type')
            ->paginate(30)
            ->withQueryString();

        return view('products.missing-images', compact('products', 'type', 'search'));
    }

    public function storeAll(Request $request)
    {
        $validated = $request->validate([
            'products' => ['required', 'array', 'min:1'],
            'filter_type' => ['nullable', 'in:all,book,stationery'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $prepared = [];
        $alreadyPresent = [];
        foreach ($request->input('products', []) as $type => $items) {
            abort_unless(in_array($type, ['book', 'stationery'], true) && is_array($items), 422);
            Gate::authorize($type === 'book' ? 'manage-books' : 'manage-stationery');

            foreach ($items as $id => $item) {
                abort_unless(ctype_digit((string) $id) && is_array($item), 422);
                $file = $request->file("products.{$type}.{$id}.image");
                $imageUrl = $item['antoine_image_url'] ?? null;
                if (! $file && ! filled($imageUrl)) {
                    continue;
                }
                Validator::make(
                    ['image' => $file, 'antoine_image_url' => $imageUrl],
                    [
                        'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                        'antoine_image_url' => ['nullable', 'url', 'max:2048'],
                    ]
                )->validate();

                if ($file && filled($imageUrl)) {
                    throw ValidationException::withMessages(['products' => 'Choose either an uploaded image or an Antoine cover for each product.']);
                }
                if ($type === 'stationery' && filled($imageUrl)) {
                    throw ValidationException::withMessages(['products' => 'Antoine cover search is available for books only.']);
                }

                $model = $type === 'book' ? Book::query()->findOrFail((int) $id) : Stationery::query()->findOrFail((int) $id);
                if (filled($model->image_path)) {
                    $alreadyPresent[] = ['type' => $type, 'id' => (int) $id];
                    continue;
                }
                $prepared[] = compact('type', 'id', 'file', 'imageUrl');
            }
        }

        if (! $prepared) {
            if ($request->expectsJson()) {
                return response()->json(['saved' => 0, 'resolved_products' => $alreadyPresent]);
            }
            throw ValidationException::withMessages(['products' => 'Choose at least one image before saving.']);
        }

        $queuedTasks = [];
        foreach ($prepared as $product) {
            $pendingTask = MissingProductImageTask::query()
                ->where('product_type', $product['type'])
                ->where('product_id', $product['id'])
                ->whereIn('status', ['pending', 'running'])
                ->first();

            if ($pendingTask) {
                if ($pendingTask->status === 'pending' || $pendingTask->updated_at->lt(now()->subSeconds(45))) {
                    $pendingTask->update(['status' => 'pending', 'error_message' => null]);
                    (new ProcessMissingProductImageTask($pendingTask->id))->handle();
                }
                $queuedTasks[] = ['id' => $pendingTask->id, 'type' => $product['type'], 'product_id' => (int) $product['id']];
                continue;
            }

            $sourcePath = $product['file']
                ? $product['file']->store('products/pending-images', 'public')
                : null;
            if ($product['file'] && ! $sourcePath) {
                throw ValidationException::withMessages(['products' => 'The uploaded image could not be stored. Please try again.']);
            }
            $task = MissingProductImageTask::query()->create([
                'user_id' => $request->user()->id,
                'product_type' => $product['type'],
                'product_id' => $product['id'],
                'image_url' => $product['imageUrl'],
                'source_path' => $sourcePath,
                'status' => 'pending',
            ]);

            (new ProcessMissingProductImageTask($task->id))->handle();
            $queuedTasks[] = ['id' => $task->id, 'type' => $product['type'], 'product_id' => (int) $product['id']];
        }

        if ($request->expectsJson()) {
            return response()->json([
                'queued' => count($queuedTasks),
                'resolved_products' => $alreadyPresent,
                'tasks' => $queuedTasks,
            ]);
        }

        return redirect()->route('missing-product-images.index', [
            'type' => $validated['filter_type'] ?? 'all',
            'search' => $validated['search'] ?? null,
        ])->with('success', count($queuedTasks).' product image(s) queued for saving.');
    }

    public function taskStatus(MissingProductImageTask $task)
    {
        Gate::authorize($task->product_type === 'book' ? 'manage-books' : 'manage-stationery');

        return response()->json([
            'status' => $task->status,
            'type' => $task->product_type,
            'product_id' => $task->product_id,
            'error' => $task->error_message,
        ]);
    }
}
