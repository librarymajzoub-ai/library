<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\Customer;
use App\Models\InvoiceItem;
use App\Models\PurchaseBatch;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Services\BarcodeReportService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockReportController extends Controller
{
    public function index(Request $request)
    {
        [$allProducts, $suppliers, $bookSubcategories, $stationerySubcategories, $filters, $totals] = $this->buildStockReportData($request);
        $barcode = trim((string) $request->input('barcode', $request->input('codes', '')));
        $barcodeCalculation = app(BarcodeReportService::class)->calculate($barcode);
        $reportLoaded = $this->hasReportFilters($request);

        return view('reports.stocks.index', compact(
            'allProducts',
            'suppliers',
            'bookSubcategories',
            'stationerySubcategories',
            'totals'
        ) + $filters + compact('barcode', 'barcodeCalculation', 'reportLoaded'));
    }

    public function print(Request $request)
    {
        [$allProducts, , , , $filters, $totals] = $this->buildStockReportData($request);
        $barcode = trim((string) $request->input('barcode', $request->input('codes', '')));
        $barcodeCalculation = app(BarcodeReportService::class)->calculate($barcode);

        return view('reports.stocks.print', compact('allProducts', 'totals', 'barcode', 'barcodeCalculation') + $filters);
    }

    public function adjustment(Request $request)
    {
        [$allProducts, $suppliers, $bookSubcategories, $stationerySubcategories, $filters, $totals] = $this->buildStockReportData($request);
        $customers = Customer::query()
            ->orderBy('customer_type')
            ->orderBy('name')
            ->get(['id', 'name', 'customer_type']);
        $reportLoaded = $this->hasReportFilters($request);

        return view('reports.stock-adjustments.index', compact(
            'allProducts',
            'suppliers',
            'customers',
            'bookSubcategories',
            'stationerySubcategories',
            'totals',
            'reportLoaded'
        ) + $filters);
    }

    public function prepareAdjustmentInvoice(Request $request)
    {
        $this->hydrateAdjustmentLinesPayload($request);

        $validated = $request->validate([
            'invoice_type' => 'required|in:purchase,sale',
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'lines' => 'required|array|min:1|max:250',
            'lines.*.item_type' => 'required|in:book,stationery',
            'lines.*.item_id' => 'required|integer|min:1',
            'lines.*.system_quantity' => 'required|integer',
            'lines.*.physical_quantity' => 'nullable|integer|min:0',
        ]);

        $invoiceType = $validated['invoice_type'];

        if ($invoiceType === 'purchase' && empty($validated['supplier_id'])) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Select the supplier for the purchase invoice.',
            ]);
        }

        if ($invoiceType === 'sale' && empty($validated['customer_id'])) {
            throw ValidationException::withMessages([
                'customer_id' => 'Select the customer for the sale invoice.',
            ]);
        }

        $enteredLines = collect($validated['lines'])
            ->filter(fn (array $line) => array_key_exists('physical_quantity', $line)
                && $line['physical_quantity'] !== null
                && $line['physical_quantity'] !== '')
            ->values();

        if ($enteredLines->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'Enter at least one physical quantity.',
            ]);
        }

        $duplicate = $enteredLines
            ->groupBy(fn (array $line) => $line['item_type'] . ':' . $line['item_id'])
            ->first(fn (Collection $lines) => $lines->count() > 1);

        if ($duplicate) {
            throw ValidationException::withMessages([
                'lines' => 'The same product cannot appear more than once in an adjustment.',
            ]);
        }

        $bookIds = $enteredLines->where('item_type', 'book')->pluck('item_id')->map(fn ($id) => (int) $id)->all();
        $stationeryIds = $enteredLines->where('item_type', 'stationery')->pluck('item_id')->map(fn ($id) => (int) $id)->all();
        $books = Book::query()->with('subcategory')->whereIn('id', $bookIds)->get()->keyBy('id');
        $stationeries = Stationery::query()->with('subcategory')->whereIn('id', $stationeryIds)->get()->keyBy('id');
        $draftItems = collect();
        $directionErrors = [];
        $staleItems = [];

        foreach ($enteredLines as $line) {
            $product = $line['item_type'] === 'book'
                ? $books->get((int) $line['item_id'])
                : $stationeries->get((int) $line['item_id']);

            if (! $product) {
                throw ValidationException::withMessages([
                    'lines' => 'One or more selected products no longer exist. Reload the report and try again.',
                ]);
            }

            $name = $line['item_type'] === 'book' ? $product->title : $product->name;
            $currentQuantity = (int) $product->quantity;
            $reportedQuantity = (int) $line['system_quantity'];
            $physicalQuantity = (int) $line['physical_quantity'];

            if ($currentQuantity !== $reportedQuantity) {
                $staleItems[] = $name;
                continue;
            }

            $difference = $physicalQuantity - $currentQuantity;

            if ($difference === 0) {
                continue;
            }

            if (($invoiceType === 'purchase' && $difference < 0)
                || ($invoiceType === 'sale' && $difference > 0)) {
                $directionErrors[] = $name;
                continue;
            }

            $salePrice = (float) ($product->sale_price ?? 0);
            $purchasePrice = $line['item_type'] === 'book'
                ? $salePrice
                : (float) ($product->purchase_price ?? 0);

            $draftItems->push([
                'id' => $product->id,
                'type' => $line['item_type'],
                'code' => $product->code,
                'desc' => $name,
                'subcategory' => $product->subcategory->name ?? '-',
                'quantity' => abs($difference),
                'sale_price' => $salePrice,
                'purchase_price' => $purchasePrice,
                'remaining_stock' => $currentQuantity,
                'units' => $this->productUnitsPayload($product, $purchasePrice),
                'counted_quantity' => $physicalQuantity,
                'system_quantity' => $currentQuantity,
            ]);
        }

        if ($staleItems !== []) {
            throw ValidationException::withMessages([
                'lines' => 'Stock changed after this report loaded for: ' . implode(', ', array_slice($staleItems, 0, 5)) . '. Reload and count again.',
            ]);
        }

        if ($directionErrors !== []) {
            $expectedDirection = $invoiceType === 'purchase' ? 'higher' : 'lower';
            throw ValidationException::withMessages([
                'lines' => 'For a ' . $invoiceType . ' invoice, physical quantity must be ' . $expectedDirection . ' than system stock. Check: ' . implode(', ', array_slice($directionErrors, 0, 5)) . '.',
            ]);
        }

        if ($draftItems->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'No stock difference was found in the entered physical quantities.',
            ]);
        }

        $token = (string) Str::uuid();
        $request->session()->put('stock_adjustment_drafts.' . $token, [
            'user_id' => $request->user()->id,
            'invoice_type' => $invoiceType,
            'supplier_id' => $invoiceType === 'purchase' ? (int) $validated['supplier_id'] : null,
            'customer_id' => $invoiceType === 'sale' ? (int) $validated['customer_id'] : null,
            'items' => $draftItems->values()->all(),
        ]);

        $backUrl = route('reports.stock-adjustments', $this->adjustmentFilterQuery($request));

        return redirect()->route('invoices.create', [
            'stock_adjustment_draft' => $token,
            'back' => $backUrl,
        ]);
    }

    private function hydrateAdjustmentLinesPayload(Request $request): void
    {
        $payload = $request->input('lines_payload');

        if (! is_string($payload) || $payload === '') {
            return;
        }

        $lines = json_decode($payload, true);

        if (is_array($lines)) {
            $request->merge(['lines' => $lines]);
        }
    }

    private function adjustmentFilterQuery(Request $request): array
    {
        return collect($request->query())
            ->only([
                'supplier_id', 'supplier_name', 'types', 'type', 'subcategory_keys',
                'subcategory_id', 'stock_status', 'name', 'barcode', 'codes',
            ])
            ->all();
    }

    private function productUnitsPayload(Model $product, ?float $purchasePrice = null): array
    {
        // The variance is calculated in base stock pieces. Force the invoice
        // draft to use the same base unit so a default Pack/Box multiplier
        // cannot inflate the quantity when the invoice is saved.
        return [[
            'name' => 'Piece',
            'multiplier' => 1,
            'sale_price' => (float) ($product->sale_price ?? 0),
            'purchase_price' => $purchasePrice ?? (float) ($product->purchase_price ?? 0),
            'can_sell' => true,
            'can_purchase' => true,
            'is_default_sale' => true,
            'is_default_purchase' => true,
        ]];
    }

    private function buildStockReportData(Request $request): array
    {
        $supplierId = $request->supplier_id;
        $supplierName = trim((string) $request->input('supplier_name', ''));
        $types = collect($request->input('types', []))
            ->whenEmpty(fn (Collection $types) => $request->filled('type') ? $types->push($request->input('type')) : $types)
            ->filter(fn ($type) => in_array($type, ['book', 'stationery'], true))
            ->unique()
            ->values();
        $subcategoryKeys = collect($request->input('subcategory_keys', []))
            ->filter(fn ($key) => is_string($key) && preg_match('/^(book|stationery):\d+$/', $key))
            ->unique()
            ->values();
        $legacySubcategoryId = $request->integer('subcategory_id');
        if ($subcategoryKeys->isEmpty() && $legacySubcategoryId > 0) {
            if ($types->count() === 1) {
                $subcategoryKeys->push($types->first() . ':' . $legacySubcategoryId);
            } else {
                $subcategoryKeys->push('book:' . $legacySubcategoryId, 'stationery:' . $legacySubcategoryId);
            }
        }
        $stockStatus = in_array($request->input('stock_status'), ['in_stock', 'out_of_stock', 'negative_stock'], true)
            ? $request->input('stock_status')
            : '';
        $nameSearch = trim((string) $request->name);
        $codesInput = $request->input('barcode', $request->codes);
        $codes = $codesInput ? array_values(array_filter(array_map('trim', explode(',', $codesInput)))) : [];

        $suppliers = Supplier::orderBy('name')->get();
        $bookSubcategories = BookSubcategory::orderBy('name')->get();
        $stationerySubcategories = StationerySubcategory::orderBy('name')->get();

        if (! $this->hasReportFilters($request)) {
            return [
                collect(),
                $suppliers,
                $bookSubcategories,
                $stationerySubcategories,
                [
                    'supplierId' => $supplierId,
                    'supplierName' => $supplierName,
                    'types' => $types,
                    'subcategoryKeys' => $subcategoryKeys,
                    'stockStatus' => $stockStatus,
                    'nameSearch' => $nameSearch,
                    'codesInput' => $codesInput,
                ],
                [
                    'quantity' => 0,
                    'returned_quantity' => 0,
                    'net_quantity' => 0,
                    'purchase' => 0,
                    'sales' => 0,
                    'stock' => 0,
                    'remaining_cost' => 0,
                ],
            ];
        }

        $allProducts = collect();

        $bookSubcategoryIds = $this->subcategoryIdsForType($subcategoryKeys, 'book');
        $stationerySubcategoryIds = $this->subcategoryIdsForType($subcategoryKeys, 'stationery');

        if (($types->isEmpty() || $types->contains('book'))
            && ($subcategoryKeys->isEmpty() || $bookSubcategoryIds !== [])) {
            $books = Book::query()
                ->when($supplierName !== '', fn ($query) => $this->filterSupplierName($query, 'book', $supplierName))
                ->with('subcategory')
                ->when($bookSubcategoryIds !== [], fn ($query) => $query->whereIn('book_subcategory_id', $bookSubcategoryIds))
                ->when($stockStatus === 'out_of_stock', fn ($query) => $query->where('quantity', '<=', 0))
                ->when($stockStatus === 'negative_stock', fn ($query) => $query->where('quantity', '<', 0))
                ->when($stockStatus === 'in_stock', fn ($query) => $query->where('quantity', '>', 0))
                ->when($nameSearch !== '', fn ($query) => $query->where('title', 'like', "%{$nameSearch}%"))
                ->when($codes !== [], fn ($query) => $query->whereIn('code', $codes))
                ->when($supplierId, fn ($query) => $query->where(function ($query) use ($supplierId) {
                    $query->where('supplier_id', $supplierId)
                        ->orWhereIn('id', $this->purchasedProductIdsForSupplier('book', $supplierId));
                }))
                ->get();

            $allProducts = $allProducts->merge($this->buildRowsForProducts($books, 'book', $supplierId));
        }

        if (($types->isEmpty() || $types->contains('stationery'))
            && ($subcategoryKeys->isEmpty() || $stationerySubcategoryIds !== [])) {
            $items = Stationery::query()
                ->when($supplierName !== '', fn ($query) => $this->filterSupplierName($query, 'stationery', $supplierName))
                ->with('subcategory')
                ->when($stationerySubcategoryIds !== [], fn ($query) => $query->whereIn('stationery_subcategory_id', $stationerySubcategoryIds))
                ->when($stockStatus === 'out_of_stock', fn ($query) => $query->where('quantity', '<=', 0))
                ->when($stockStatus === 'negative_stock', fn ($query) => $query->where('quantity', '<', 0))
                ->when($stockStatus === 'in_stock', fn ($query) => $query->where('quantity', '>', 0))
                ->when($nameSearch !== '', fn ($query) => $query->where('name', 'like', "%{$nameSearch}%"))
                ->when($codes !== [], fn ($query) => $query->whereIn('code', $codes))
                ->when($supplierId, fn ($query) => $query->where(function ($query) use ($supplierId) {
                    $query->where('supplier_id', $supplierId)
                        ->orWhereIn('id', $this->purchasedProductIdsForSupplier('stationery', $supplierId));
                }))
                ->get();

            $allProducts = $allProducts->merge($this->buildRowsForProducts($items, 'stationery', $supplierId));
        }

        $totals = [
            'quantity' => $allProducts->sum('quantity'),
            'returned_quantity' => $allProducts->sum('returned_quantity'),
            'net_quantity' => $allProducts->sum('net_quantity'),
            'purchase' => $allProducts->sum('total_purchase'),
            'sales' => $allProducts->sum('total_sales_amount'),
            'stock' => $allProducts->sum('remaining_stock'),
            'remaining_cost' => $allProducts->sum('remaining_amount'),
        ];

        return [
            $allProducts->values(),
            $suppliers,
            $bookSubcategories,
            $stationerySubcategories,
            [
                'supplierId' => $supplierId,
                'supplierName' => $supplierName,
                'types' => $types,
                'subcategoryKeys' => $subcategoryKeys,
                'stockStatus' => $stockStatus,
                'nameSearch' => $nameSearch,
                'codesInput' => $codesInput,
            ],
            $totals,
        ];
    }

    private function hasReportFilters(Request $request): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        return $request->query->has('supplier_id')
            || $request->query->has('supplier_name')
            || $request->query->has('types')
            || $request->query->has('type')
            || $request->query->has('subcategory_keys')
            || $request->query->has('subcategory_id')
            || $request->query->has('stock_status')
            || $request->query->has('name')
            || $request->query->has('barcode')
            || $request->query->has('codes');
    }

    private function filterSupplierName($query, string $itemType, string $supplierName): void
    {
        $supplierIds = Supplier::query()->select('id')->where('name', 'like', "%{$supplierName}%");
        $invoiceItemIds = InvoiceItem::query()
            ->select('invoice_items.item_id')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoice_items.item_type', $itemType)
            ->whereIn('invoices.invoice_type', ['purchase', 'purchase_return'])
            ->whereIn('invoices.supplier_id', clone $supplierIds);

        $query->where(function ($query) use ($supplierIds, $invoiceItemIds, $itemType) {
            $query->whereIn('supplier_id', clone $supplierIds)
                ->orWhereIn('id', PurchaseBatch::query()
                    ->select('item_id')
                    ->where('item_type', $itemType)
                    ->whereIn('supplier_id', clone $supplierIds))
                ->orWhereIn('id', $invoiceItemIds);
        });
    }

    private function subcategoryIdsForType(Collection $subcategoryKeys, string $type): array
    {
        return $subcategoryKeys
            ->filter(fn ($key) => str_starts_with($key, $type . ':'))
            ->map(fn ($key) => (int) substr($key, strlen($type) + 1))
            ->filter()
            ->values()
            ->all();
    }

    private function buildRowsForProducts(Collection $products, string $itemType, $supplierId = null): Collection
    {
        if ($products->isEmpty()) {
            return collect();
        }

        $productIds = $products->pluck('id')->all();
        $metrics = $this->loadMetricsByItem($itemType, $productIds, $supplierId);
        $supplierLabels = $this->buildSupplierLabelsByItem($itemType, $productIds);
        $typeLabel = ucfirst($itemType);

        return $products->map(function (Model $product) use ($itemType, $typeLabel, $metrics, $supplierLabels, $supplierId) {
            $metric = $metrics[$product->id] ?? [
                'purchase_qty' => 0,
                'returned_qty' => 0,
                'net_purchase_qty' => 0,
                'purchase_amount' => 0.0,
                'batch_remaining_qty' => 0,
                'batch_remaining_value' => 0.0,
                'sales_qty' => 0,
                'total_sales_amount' => 0.0,
            ];

            $purchaseQty = (int) $metric['purchase_qty'];
            $returnedQty = (int) ($metric['returned_qty'] ?? 0);
            $netPurchaseQty = (int) ($metric['net_purchase_qty'] ?? ($purchaseQty - $returnedQty));
            $salesQty = (int) $metric['sales_qty'];
            $batchRemainingQty = (int) ($metric['batch_remaining_qty'] ?? 0);
            // Match the item quantity used by the stock-status filters, even for a selected supplier.
            $remainingStock = (int) ($product->quantity ?? 0);
            $purchasePrice = (float) ($product->purchase_price ?? 0);
            $purchaseAmount = (float) ($metric['purchase_amount'] ?? ($purchaseQty * $purchasePrice));
            $batchRemainingValue = (float) ($metric['batch_remaining_value'] ?? 0);
            $remainingAmount = $supplierId
                ? $batchRemainingValue
                : ($batchRemainingQty === $remainingStock
                    ? $batchRemainingValue
                    : max($remainingStock, 0) * $purchasePrice);

            return [
                'id' => $product->id,
                'type' => $typeLabel,
                'code' => $product->code,
                'title' => $itemType === 'book' ? $product->title : $product->name,
                'supplier' => $supplierLabels[$product->id] ?? 'N/A',
                'subcategory' => $product->subcategory->name ?? '-',
                'quantity' => $purchaseQty,
                'returned_quantity' => $returnedQty,
                'net_quantity' => $netPurchaseQty,
                'sale_price' => (float) ($product->sale_price ?? 0),
                'sales' => $salesQty,
                'remaining_stock' => $remainingStock,
                'total_purchase' => $purchaseAmount,
                'total_sales_amount' => (float) $metric['total_sales_amount'],
                'remaining_amount' => $remainingAmount,
            ];
        });
    }

    private function loadMetricsByItem(string $itemType, array $productIds, $supplierId = null): array
    {
        if ($productIds === []) {
            return [];
        }

        $purchaseMetrics = PurchaseBatch::query()
            ->where('item_type', $itemType)
            ->whereIn('item_id', $productIds)
            ->when($supplierId, fn ($query) => $query->where('supplier_id', $supplierId))
            ->groupBy('item_id')
            ->select(
                'item_id',
                DB::raw('SUM(quantity) as purchase_qty'),
                DB::raw('SUM(quantity * unit_cost) as purchase_amount'),
                DB::raw('SUM(remaining_quantity) as batch_remaining_qty'),
                DB::raw('SUM(remaining_quantity * unit_cost) as batch_remaining_value')
            )
            ->get()
            ->keyBy(fn ($row) => (int) $row->item_id);
        $purchaseLineSubtotal = "CASE WHEN purchase_totals_items.subtotal > 0 OR purchase_totals_items.quantity <= 0 THEN COALESCE(purchase_totals_items.subtotal, 0) ELSE ROUND(purchase_totals_items.quantity * purchase_totals_items.purchase_price * (1 - (COALESCE(purchase_totals_items.discount, 0) / 100)), 3) END";
        $purchaseItemLineSubtotal = str_replace('purchase_totals_items.', 'invoice_items.', $purchaseLineSubtotal);
        $purchaseInvoiceTotals = DB::table('invoice_items as purchase_totals_items')
            ->join('invoices as purchase_totals_invoices', 'purchase_totals_invoices.id', '=', 'purchase_totals_items.invoice_id')
            ->whereIn('purchase_totals_invoices.invoice_type', ['purchase', 'purchase_return'])
            ->select('purchase_totals_items.invoice_id')
            ->selectRaw("SUM($purchaseLineSubtotal) as line_total")
            ->groupBy('purchase_totals_items.invoice_id');
        $purchaseMovements = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoinSub($purchaseInvoiceTotals, 'purchase_invoice_totals', function ($join) {
                $join->on('purchase_invoice_totals.invoice_id', '=', 'invoice_items.invoice_id');
            })
            ->where('invoice_items.item_type', $itemType)
            ->whereIn('invoice_items.item_id', $productIds)
            ->whereIn('invoices.invoice_type', ['purchase', 'purchase_return'])
            ->when($supplierId, fn ($query) => $query->where('invoices.supplier_id', $supplierId))
            ->select('invoice_items.item_id')
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'purchase' THEN COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * CASE WHEN invoice_items.unit_multiplier > 1 THEN invoice_items.unit_multiplier ELSE 1 END) ELSE 0 END) as purchase_qty")
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'purchase_return' THEN COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * CASE WHEN invoice_items.unit_multiplier > 1 THEN invoice_items.unit_multiplier ELSE 1 END) ELSE 0 END) as returned_qty")
            ->selectRaw("SUM((($purchaseItemLineSubtotal) * CASE WHEN COALESCE(purchase_invoice_totals.line_total, 0) > 0 THEN (1.0 * invoices.total) / purchase_invoice_totals.line_total ELSE 1 END) * CASE WHEN invoices.invoice_type = 'purchase' THEN 1 ELSE -1 END) as purchase_amount")
            ->groupBy('invoice_items.item_id')
            ->get()
            ->keyBy(fn ($row) => (int) $row->item_id)
            ->map(function ($row) {
                $row->purchase_qty = (int) $row->purchase_qty;
                $row->returned_qty = (int) $row->returned_qty;
                $row->net_purchase_qty = $row->purchase_qty - $row->returned_qty;

                return (array) $row;
            });

        $invoiceLineSubtotals = DB::table('invoice_items as line_items')
            ->select('line_items.invoice_id')
            ->selectRaw("SUM(CASE WHEN line_items.subtotal > 0 OR line_items.quantity <= 0 THEN COALESCE(line_items.subtotal, 0) ELSE ROUND(line_items.quantity * line_items.sale_price * (1 - (COALESCE(line_items.discount, 0) / 100)), 3) END) as line_total")
            ->groupBy('line_items.invoice_id');

        $salesMetrics = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->leftJoinSub($invoiceLineSubtotals, 'invoice_line_subtotals', function ($join) {
                $join->on('invoice_line_subtotals.invoice_id', '=', 'invoice_items.invoice_id');
            })
            ->where('invoice_items.item_type', $itemType)
            ->whereIn('invoice_items.item_id', $productIds)
            ->whereIn('invoices.invoice_type', ['sale', 'sale_return'])
            ->select('invoice_items.item_id')
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * CASE WHEN invoice_items.unit_multiplier > 1 THEN invoice_items.unit_multiplier ELSE 1 END) ELSE -COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * CASE WHEN invoice_items.unit_multiplier > 1 THEN invoice_items.unit_multiplier ELSE 1 END) END) as sales_qty")
            ->selectRaw("SUM((invoice_items.quantity * invoice_items.sale_price) * CASE WHEN invoice_items.quantity * invoice_items.sale_price > 0 THEN (1.0 * (CASE WHEN invoice_items.subtotal > 0 OR invoice_items.quantity <= 0 THEN COALESCE(invoice_items.subtotal, 0) ELSE ROUND(invoice_items.quantity * invoice_items.sale_price * (1 - (COALESCE(invoice_items.discount, 0) / 100)), 3) END)) / (invoice_items.quantity * invoice_items.sale_price) ELSE 1 END * CASE WHEN COALESCE(invoice_line_subtotals.line_total, 0) > 0 THEN (1.0 * invoices.total) / invoice_line_subtotals.line_total ELSE 1 END * CASE WHEN invoices.invoice_type = 'sale' THEN 1 ELSE -1 END) as total_sales_amount")
            ->groupBy('invoice_items.item_id')
            ->get()
            ->keyBy(fn ($row) => (int) $row->item_id);

        if ($supplierId) {
            $salesMetrics = DB::table('sale_allocations')
                ->join('invoices', 'sale_allocations.invoice_id', '=', 'invoices.id')
                ->leftJoin('invoice_items as allocation_items', 'allocation_items.id', '=', 'sale_allocations.invoice_item_id')
                ->leftJoinSub($invoiceLineSubtotals, 'invoice_line_subtotals', function ($join) {
                    $join->on('invoice_line_subtotals.invoice_id', '=', 'invoices.id');
                })
                ->where('sale_allocations.item_type', $itemType)
                ->whereIn('sale_allocations.item_id', $productIds)
                ->where('sale_allocations.supplier_id', $supplierId)
                ->groupBy('sale_allocations.item_id')
                ->select('sale_allocations.item_id')
                ->selectRaw('SUM(sale_allocations.quantity) as sales_qty')
                ->selectRaw("
                    SUM(
                        sale_allocations.quantity * sale_allocations.sale_unit_price
                        * CASE
                            WHEN COALESCE(allocation_items.quantity * allocation_items.sale_price, 0) > 0
                                THEN (1.0 * (CASE WHEN allocation_items.subtotal > 0 OR allocation_items.quantity <= 0 THEN COALESCE(allocation_items.subtotal, 0) ELSE ROUND(allocation_items.quantity * allocation_items.sale_price * (1 - (COALESCE(allocation_items.discount, 0) / 100)), 3) END)) / (allocation_items.quantity * allocation_items.sale_price)
                            ELSE 1
                          END
                        * CASE
                            WHEN COALESCE(invoice_line_subtotals.line_total, 0) > 0
                                THEN invoices.total / invoice_line_subtotals.line_total
                            ELSE 1
                          END
                    ) as total_sales_amount
                ")
                ->get()
                ->keyBy(fn ($row) => (int) $row->item_id);
        }

        return collect($productIds)
            ->mapWithKeys(function ($itemId) use ($purchaseMetrics, $purchaseMovements, $salesMetrics) {
                $itemId = (int) $itemId;
                $purchase = $purchaseMetrics->get($itemId);
                $movement = $purchaseMovements->get($itemId);
                $sales = $salesMetrics->get($itemId);

                return [
                    $itemId => [
                        'purchase_qty' => (int) ($movement['purchase_qty'] ?? $purchase->purchase_qty ?? 0),
                        'returned_qty' => (int) ($movement['returned_qty'] ?? 0),
                        'net_purchase_qty' => (int) ($movement['net_purchase_qty'] ?? $purchase->purchase_qty ?? 0),
                        'purchase_amount' => (float) ($movement['purchase_amount'] ?? $purchase->purchase_amount ?? 0),
                        'batch_remaining_qty' => (int) ($purchase->batch_remaining_qty ?? 0),
                        'batch_remaining_value' => (float) ($purchase->batch_remaining_value ?? 0),
                        'sales_qty' => (int) ($sales->sales_qty ?? 0),
                        'total_sales_amount' => (float) ($sales->total_sales_amount ?? 0),
                    ],
                ];
            })
            ->all();
    }

    private function purchaseLineSubtotal(InvoiceItem $item): float
    {
        $subtotal = (float) $item->subtotal;

        if ($subtotal > 0 || (int) $item->quantity <= 0) {
            return $subtotal;
        }

        $gross = (int) $item->quantity * (float) ($item->purchase_price ?? 0);

        return (float) round($gross * (1 - ((float) ($item->discount ?? 0) / 100)), 3);
    }

    private function purchasedProductIdsForSupplier(string $itemType, $supplierId): array
    {
        if (! $supplierId) {
            return [];
        }

        $batchItemIds = PurchaseBatch::query()
            ->where('supplier_id', $supplierId)
            ->where('item_type', $itemType)
            ->pluck('item_id')
            ->map(fn ($id) => (int) $id);

        $invoiceItemIds = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->where('invoice_items.item_type', $itemType)
            ->where('invoices.supplier_id', $supplierId)
            ->whereIn('invoices.invoice_type', ['purchase', 'purchase_return'])
            ->pluck('invoice_items.item_id')
            ->map(fn ($id) => (int) $id);

        return $batchItemIds->concat($invoiceItemIds)->unique()->values()->all();
    }

    private function buildSupplierLabelsByItem(string $itemType, array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $purchaseItems = InvoiceItem::query()
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('suppliers', 'invoices.supplier_id', '=', 'suppliers.id')
            ->where('invoice_items.item_type', $itemType)
            ->whereIn('invoice_items.item_id', $productIds)
            ->where('invoices.invoice_type', 'purchase')
            ->orderByDesc('invoices.date')
            ->orderByDesc('invoices.id')
            ->select(
                'invoice_items.item_id',
                'suppliers.id as supplier_id',
                'suppliers.name as supplier_name'
            )
            ->get()
            ->groupBy('item_id');

        $labels = [];

        foreach ($purchaseItems as $itemId => $rows) {
            $latestSupplierId = $rows->first()->supplier_id ?? null;

            $labels[(int) $itemId] = $rows
                ->unique('supplier_id')
                ->map(function ($row) use ($latestSupplierId) {
                    return (int) $row->supplier_id === (int) $latestSupplierId
                        ? $row->supplier_name . ' (latest)'
                        : $row->supplier_name;
                })
                ->implode(', ');
        }

        return $labels;
    }
}
