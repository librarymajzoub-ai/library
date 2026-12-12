<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\{
    Invoice,
    InvoiceItem,
    Supplier,
    Customer,
    Book,
    Stationery
};

class ReportController extends Controller
{
    /**
     * Dashboard
     */
    public function index()
    {
        $totalSales = Invoice::where('invoice_type', 'sale')->sum('total');
        $totalPurchases = Invoice::where('invoice_type', 'purchase')->sum('total');
        $customersCount = Customer::count();
        $suppliersCount = Supplier::count();

        return view('reports.index', compact(
            'totalSales',
            'totalPurchases',
            'customersCount',
            'suppliersCount'
        ));
    }

    /**
     * Sales report
     */
    public function sales()
    {
        $sales = Invoice::with('customer')
            ->where('invoice_type', 'sale')
            ->orderBy('created_at','desc')
            ->get();

        return view('reports.sales', compact('sales'));
    }

    /**
     * Purchases report
     */
    public function purchases()
    {
        $purchases = Invoice::with('supplier')
            ->where('invoice_type', 'purchase')
            ->orderBy('created_at','desc')
            ->get();

        $totalPurchases = $purchases->sum('total');

        return view('reports.purchases', compact('purchases','totalPurchases'));
    }

    /**
     * Stock report
     */
    public function stocks()
    {
        $books = Book::all();
        $stationeries = Stationery::all();

        return view('reports.stocks', compact('books','stationeries'));
    }

    /**
     * Supplier financial report
     */
    public function suppliers()
    {
        $suppliers = Supplier::with('invoices')->get();
        return view('reports.suppliers', compact('suppliers'));
    }

    /**
     * Customer financial report
     */
    public function customers()
    {
        $customers = Customer::with('invoices')->get();
        return view('reports.customers', compact('customers'));
    }

    /**
     * Price history: lowest purchase price per supplier for a product
     */
public function priceHistory($id, $type)
{
    $items = \App\Models\InvoiceItem::with(['invoice.supplier'])
        ->where('item_id', $id)
        ->where('item_type', $type)
        ->whereHas('invoice', function ($q) {
            $q->where('invoice_type', 'purchase');
        })
        ->orderBy('created_at', 'desc') // مهم جدا
        ->get();

    $history = [];

    foreach ($items as $item) {
        if ($item->invoice && $item->invoice->supplier) {
            $supplierName = $item->invoice->supplier->name;

            // ✅ Take ONLY the first (latest) price per supplier
            if (!isset($history[$supplierName])) {
                $history[$supplierName] = $item->purchase_price;
            }
        }
    }

    return response()->json($history);
}

    /**
     * Price comparison page
     */
    public function priceComparison(Request $request)
    {
        return view('reports.price-comparison');
    }

    /**
     * Save purchase prices entered by user
     */
    public function savePrices(Request $request)
    {
        foreach($request->items as $item){
            InvoiceItem::create([
                'item_id' => $item['item_id'],
                'item_type' => $item['item_type'],
                'purchase_price' => $item['purchase_price'],
                'invoice_id' => null // optional: link to temporary purchase invoice
            ]);
        }

        return response()->json(['message'=>'Prices saved successfully']);
    }

    /**
     * Fetch the latest purchase price for a specific supplier and item
     */
    public function getItemPrice($type, $itemId, $supplierId)
    {
        $item = InvoiceItem::whereHas('invoice', function($q) use($supplierId){
            $q->where('invoice_type','purchase')->where('supplier_id',$supplierId);
        })->where('item_id',$itemId)
          ->where('item_type', $type)
          ->orderBy('created_at','desc')
          ->first();

        return response()->json(['price' => $item->purchase_price ?? null]);
    }
    public function printPriceComparison(Request $request)
{
    // Decode JSON strings to arrays
    $productIds = json_decode($request->input('products', '[]'), true);
    $types = json_decode($request->input('types', '[]'), true);

    $products = [];
    $suppliers = [];

    if(!empty($productIds) && is_array($productIds)) {
        foreach($productIds as $i => $id){
            $type = $types[$i] ?? 'Book';
            $model = $type === 'Book' ? \App\Models\Book::find($id) : \App\Models\Stationery::find($id);
            if($model){
                $prices = $this->priceHistory($model->id, $type)->original;
                $products[] = [
                    'name' => $model->title ?? $model->name,
                    'item_type' => $type,
                    'prices' => $prices
                ];
                $suppliers = array_unique(array_merge($suppliers, array_keys($prices)));
            }
        }
    }

    return view('reports.print', compact('products','suppliers'));
}
}
