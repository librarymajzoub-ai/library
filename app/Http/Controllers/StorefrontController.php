<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\OnlineOrder;
use App\Models\Stationery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $type = in_array($request->input('type'), ['book', 'stationery'], true) ? $request->input('type') : 'all';

        return view('storefront.home', [
            'products' => $this->products($search, $type),
            'search' => $search,
            'type' => $type,
        ]);
    }

    public function show(string $type, int $id)
    {
        [$product, $productType] = $this->findProduct($type, $id);

        return view('storefront.product', [
            'product' => $this->productData($product, $productType),
        ]);
    }

    public function cart(Request $request)
    {
        return view('storefront.cart', ['lines' => $this->cartLines($request)]);
    }

    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:book,stationery'],
            'id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);
        [$product, $type] = $this->findProduct($data['type'], (int) $data['id']);
        $key = $type.':'.$product->id;
        $cart = $request->session()->get('storefront_cart', []);
        $newQuantity = (int) ($cart[$key]['quantity'] ?? 0) + (int) $data['quantity'];
        abort_if($newQuantity > max((int) $product->quantity, 0), 422, 'The requested quantity is not available.');
        $cart[$key] = ['type' => $type, 'id' => (int) $product->id, 'quantity' => $newQuantity];
        $request->session()->put('storefront_cart', $cart);

        return redirect()->route('storefront.cart')->with('success', ($product->title ?? $product->name).' added to your cart.');
    }

    public function updateCart(Request $request, string $type, int $id)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:999']]);
        [$product, $productType] = $this->findProduct($type, $id);
        abort_if((int) $data['quantity'] > max((int) $product->quantity, 0), 422, 'The requested quantity is not available.');
        $cart = $request->session()->get('storefront_cart', []);
        $cart[$productType.':'.$product->id] = ['type' => $productType, 'id' => (int) $product->id, 'quantity' => (int) $data['quantity']];
        $request->session()->put('storefront_cart', $cart);

        return redirect()->route('storefront.cart')->with('success', 'Cart updated.');
    }

    public function removeFromCart(Request $request, string $type, int $id)
    {
        $cart = $request->session()->get('storefront_cart', []);
        unset($cart[$type.':'.$id]);
        $request->session()->put('storefront_cart', $cart);

        return redirect()->route('storefront.cart')->with('success', 'Item removed from your cart.');
    }

    public function checkout(Request $request)
    {
        $lines = $this->cartLines($request);
        if ($lines->isEmpty()) {
            return redirect()->route('storefront.home')->with('error', 'Your cart is empty.');
        }

        return view('storefront.checkout', ['lines' => $lines]);
    }

    public function placeOrder(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $lines = $this->cartLines($request);
        if ($lines->isEmpty()) {
            return redirect()->route('storefront.home')->with('error', 'Your cart is empty.');
        }

        foreach ($lines as $line) {
            abort_if($line['quantity'] > $line['stock'], 422, $line['name'].' is no longer available in that quantity.');
        }

        $order = DB::transaction(function () use ($data, $lines) {
            $order = OnlineOrder::query()->create([
                'order_number' => $this->nextOrderNumber(),
                'customer_name' => $data['customer_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending',
                'total' => $lines->sum('line_total'),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'item_type' => $line['type'],
                    'item_id' => $line['id'],
                    'product_name' => $line['name'],
                    'product_code' => $line['code'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['price'],
                    'line_total' => $line['line_total'],
                ]);
            }

            return $order;
        });

        $request->session()->forget('storefront_cart');

        return redirect()->route('storefront.order-success', $order);
    }

    public function success(OnlineOrder $onlineOrder)
    {
        return view('storefront.success', ['order' => $onlineOrder->load('items')]);
    }

    private function products(string $search, string $type)
    {
        $products = collect();
        if ($type !== 'stationery') {
            $query = Book::query()->with('subcategory')->where('quantity', '>', 0);
            if ($search !== '') $query->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
            $query->orderBy('title')->when($search === '', fn ($q) => $q->limit(40));
            $products = $products->merge($query->get()->map(fn ($product) => $this->productData($product, 'book')));
        }
        if ($type !== 'book') {
            $query = Stationery::query()->with('subcategory')->where('quantity', '>', 0);
            if ($search !== '') $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'));
            $query->orderBy('name')->when($search === '', fn ($q) => $q->limit(40));
            $products = $products->merge($query->get()->map(fn ($product) => $this->productData($product, 'stationery')));
        }

        return $products->sortBy(fn ($product) => mb_strtolower($product['name']))->values();
    }

    private function findProduct(string $type, int $id): array
    {
        abort_unless(in_array($type, ['book', 'stationery'], true), 404);
        $model = $type === 'book' ? Book::with('subcategory')->findOrFail($id) : Stationery::with('subcategory')->findOrFail($id);
        abort_if((int) $model->quantity < 1, 404);

        return [$model, $type];
    }

    private function productData($product, string $type): array
    {
        $name = $type === 'book' ? $product->title : $product->name;

        return [
            'id' => (int) $product->id,
            'type' => $type,
            'name' => $name,
            'code' => $product->code,
            'description' => $product->description ?? null,
            'price' => (float) ($product->sale_price ?? 0),
            'stock' => max((int) $product->quantity, 0),
            'subcategory' => $product->subcategory?->name,
            'image_url' => $product->image_path ? Storage::disk('public')->url($product->image_path) : null,
        ];
    }

    private function cartLines(Request $request)
    {
        $cart = $request->session()->get('storefront_cart', []);
        return collect($cart)->map(function (array $entry, string $key) {
            try {
                [$product, $type] = $this->findProduct((string) $entry['type'], (int) $entry['id']);
            } catch (\Throwable) {
                return null;
            }
            $data = $this->productData($product, $type);
            $quantity = max((int) ($entry['quantity'] ?? 1), 1);
            return $data + [
                'key' => $key,
                'quantity' => $quantity,
                'line_total' => $quantity * $data['price'],
            ];
        })->filter()->values();
    }

    private function nextOrderNumber(): string
    {
        do {
            $number = 'WEB-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (OnlineOrder::query()->where('order_number', $number)->exists());

        return $number;
    }
}
