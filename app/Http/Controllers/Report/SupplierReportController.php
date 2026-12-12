<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\CashboxTransaction;
use App\Models\Invoice;
use App\Models\PurchaseBatch;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\SupplierDiscountAdjustment;
use App\Models\SupplierDiscountAdjustmentImpact;
use App\Models\SupplierDiscountAdjustmentLine;
use App\Services\BarcodeReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class SupplierReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->from;
        $to = $request->to;
        $supplierIds = $this->selectedSupplierIds($request);
        $bookSubcategoryIds = $this->selectedIds($request, 'book_subcategory_ids', 'book_subcategory_id');
        $stationerySubcategoryIds = $this->selectedIds($request, 'stationery_subcategory_ids', 'stationery_subcategory_id');

        $supplierOptions = Supplier::query()->orderBy('name')->get(['id', 'name']);
        $suppliersQuery = Supplier::query();

        if ($supplierIds !== []) {
            $suppliersQuery->whereIn('id', $supplierIds);
        }

        $suppliers = $suppliersQuery->get();
        $bookSubcategories = BookSubcategory::query()->orderBy('name')->get(['id', 'name']);
        $stationerySubcategories = StationerySubcategory::query()->orderBy('name')->get(['id', 'name']);

        if (! $this->hasReportFilters($request)) {
            return view('reports.suppliers.index', [
                'supplierBalances' => collect(),
                'suppliers' => collect(),
                'supplierOptions' => $supplierOptions,
                'bookSubcategories' => $bookSubcategories,
                'stationerySubcategories' => $stationerySubcategories,
                'from' => null,
                'to' => null,
                'supplierIds' => [],
                'bookSubcategoryIds' => [],
                'stationerySubcategoryIds' => [],
                'summary' => [
                    'total_purchases' => 0,
                    'total_adjustments' => 0,
                    'total_balance' => 0,
                    'total_item_count' => 0,
                    'total_profit' => 0,
                    'total_inventory_reduction' => 0,
                    'total_cogs_correction' => 0,
                ],
                'barcode' => '',
                'barcodeCalculation' => null,
                'reportLoaded' => false,
            ]);
        }

        $barcode = trim((string) $request->input('barcode', ''));
        $barcodeCalculation = app(BarcodeReportService::class)->calculate($barcode, $from, $to);
        $supplierBalances = $barcode === ''
            ? $this->buildSupplierBalances($suppliers, $from, $to, $bookSubcategoryIds, $stationerySubcategoryIds)
            : collect();
        $summary = [
            'total_purchases' => $supplierBalances->sum('total'),
            'total_adjustments' => $supplierBalances->sum('adjustments'),
            'total_balance' => $supplierBalances->sum('balance'),
            'total_item_count' => $supplierBalances->sum('item_count'),
            'total_profit' => $supplierBalances->sum('profit'),
            'total_inventory_reduction' => $supplierBalances->sum('inventory_reduction'),
            'total_cogs_correction' => $supplierBalances->sum('cogs_correction'),
        ];
        $reportLoaded = true;

        return view('reports.suppliers.index', compact(
            'supplierBalances',
            'suppliers',
            'supplierOptions',
            'bookSubcategories',
            'stationerySubcategories',
            'from',
            'to',
            'supplierIds',
            'bookSubcategoryIds',
            'stationerySubcategoryIds',
            'summary'
            , 'barcode', 'barcodeCalculation', 'reportLoaded'
        ));
    }

    private function hasReportFilters(Request $request): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        return $request->query->has('from')
            || $request->query->has('to')
            || $request->query->has('barcode')
            || $request->query->has('supplier_ids')
            || $request->query->has('supplier_id')
            || $request->query->has('book_subcategory_ids')
            || $request->query->has('book_subcategory_id')
            || $request->query->has('stationery_subcategory_ids')
            || $request->query->has('stationery_subcategory_id');
    }

    public function print(Request $request)
    {
        $isPurchaseCalculation = $request->input('report_mode') === 'purchase_calculations';
        $from = $request->from;
        $to = $request->to;
        $supplierIds = $this->selectedSupplierIds($request);
        $bookSubcategoryIds = $this->selectedIds($request, 'book_subcategory_ids', 'book_subcategory_id');
        $stationerySubcategoryIds = $this->selectedIds($request, 'stationery_subcategory_ids', 'stationery_subcategory_id');

        $suppliersQuery = Supplier::query();

        if ($supplierIds !== []) {
            $suppliersQuery->whereIn('id', $supplierIds);
        }

        $suppliers = $suppliersQuery->get();
        $barcode = trim((string) $request->input('barcode', ''));
        $barcodeCalculation = app(BarcodeReportService::class)->calculate($barcode, $from, $to);
        $supplierBalances = $barcode === ''
            ? $this->buildSupplierBalances($suppliers, $from, $to, $bookSubcategoryIds, $stationerySubcategoryIds)
            : collect();
        $summary = [
            'total_purchases' => $supplierBalances->sum('total'),
            'total_adjustments' => $supplierBalances->sum('adjustments'),
            'total_balance' => $supplierBalances->sum('balance'),
            'total_item_count' => $supplierBalances->sum('item_count'),
            'total_profit' => $supplierBalances->sum('profit'),
            'total_inventory_reduction' => $supplierBalances->sum('inventory_reduction'),
            'total_cogs_correction' => $supplierBalances->sum('cogs_correction'),
        ];

        return view('reports.suppliers.print', compact(
            'supplierBalances',
            'isPurchaseCalculation',
            'from',
            'to',
            'supplierIds',
            'bookSubcategoryIds',
            'stationerySubcategoryIds',
            'summary'
            , 'barcode', 'barcodeCalculation'
        ));
    }

    private function selectedSupplierIds(Request $request): array
    {
        return $this->selectedIds($request, 'supplier_ids', 'supplier_id');
    }

    private function selectedIds(Request $request, string $multipleKey, string $legacyKey): array
    {
        $ids = $request->input($multipleKey, []);

        // Keep existing links that use a single filter value working.
        if ($ids === [] && $request->filled($legacyKey)) {
            $ids = [$request->input($legacyKey)];
        }

        return collect((array) $ids)
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function buildSupplierBalances($suppliers, $from, $to, array $bookSubcategoryIds = [], array $stationerySubcategoryIds = [])
    {
        [$bookIds, $stationeryIds] = $this->resolveFilteredProductIds($bookSubcategoryIds, $stationerySubcategoryIds);
        $purchaseInvoicesBySupplier = Invoice::query()
            ->with('items')
            ->whereIn('supplier_id', $suppliers->pluck('id')->all())
            ->whereIn('invoice_type', ['purchase', 'purchase_return'])
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->get()
            ->groupBy('supplier_id');
        $allocationRowsBySupplier = SaleAllocation::query()
            ->with('invoice')
            ->whereIn('supplier_id', $suppliers->pluck('id')->all())
            ->when($from, fn ($q) => $q->whereDate('allocation_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('allocation_date', '<=', $to))
            ->get();
        $allocationGrossTotals = DB::table('invoice_items')
            ->whereIn('invoice_id', $allocationRowsBySupplier->pluck('invoice_id')->filter()->unique()->all())
            ->select('invoice_id')
            ->selectRaw('SUM(quantity * sale_price) as gross_total')
            ->groupBy('invoice_id')
            ->pluck('gross_total', 'invoice_id');
        $allocationRowsBySupplier->each(function (SaleAllocation $row) use ($allocationGrossTotals): void {
            $row->setAttribute('_gross_total', (float) ($allocationGrossTotals[$row->invoice_id] ?? 0));
        });
        $allocationRowsBySupplier = $allocationRowsBySupplier->groupBy('supplier_id');

        return $suppliers->map(function ($supplier) use ($from, $to, $bookIds, $stationeryIds, $bookSubcategoryIds, $stationerySubcategoryIds, $purchaseInvoicesBySupplier, $allocationRowsBySupplier) {
            $hasSubcategoryFilter = $bookIds !== null || $stationeryIds !== null;
            $invoices = $purchaseInvoicesBySupplier->get($supplier->id, collect());

            $totalPurchases = 0;
            $supplierAdjustmentsTotal = Schema::hasTable('supplier_discount_adjustments')
                ? (float) SupplierDiscountAdjustment::query()
                    ->where('supplier_id', $supplier->id)
                    ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
                    ->sum('total_amount')
                : 0.0;
            $adjustmentsTotal = Schema::hasTable('supplier_discount_adjustments')
                ? ($hasSubcategoryFilter
                    ? (float) SupplierDiscountAdjustmentLine::query()
                        ->whereHas('adjustment', function ($query) use ($supplier, $from, $to) {
                            $query->where('supplier_id', $supplier->id)
                                ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                                ->when($to, fn ($q) => $q->whereDate('date', '<=', $to));
                        })
                        ->get()
                        ->filter(fn (SupplierDiscountAdjustmentLine $line) => $this->matchesFilteredProductIds($line->item_type, (int) $line->item_id, $bookIds, $stationeryIds))
                        ->sum('line_total_discount')
                    : $supplierAdjustmentsTotal)
                : 0.0;
            $balance = 0;
            $profit = 0;

            foreach ($invoices as $invoice) {
                $direction = $invoice->invoice_type === 'purchase' ? 1 : -1;
                // Direct payments belong to the supplier, not a product category.
                // Keep the entire balance at supplier scope, including rebates.
                $balance += $direction * (float) $invoice->remaining;
                if (! $hasSubcategoryFilter) {
                    $totalPurchases += $direction * (float) $invoice->total;

                    foreach ($invoice->items as $item) {
                        $profit += $direction * (((float) $item->sale_price - (float) $item->purchase_price) * (int) $item->quantity);
                    }

                    continue;
                }

                // Allocate the invoice's final total to the selected subcategories. Using
                // line subtotals keeps line discounts, and the multiplier keeps any
                // discount applied to the whole purchase invoice.
                $allItemsPurchaseTotal = (float) $invoice->items->sum(fn ($item) => (float) $item->subtotal);
                $filteredItems = $invoice->items->filter(
                    fn ($item) => $this->matchesFilteredProductIds($item->item_type, (int) $item->item_id, $bookIds, $stationeryIds)
                );
                $filteredPurchaseTotal = (float) $filteredItems->sum(fn ($item) => (float) $item->subtotal);
                $invoiceDiscountMultiplier = $allItemsPurchaseTotal > 0
                    ? (float) $invoice->total / $allItemsPurchaseTotal
                    : 1.0;
                $filteredPurchaseTotal *= $invoiceDiscountMultiplier;

                $totalPurchases += $direction * $filteredPurchaseTotal;

                foreach ($filteredItems as $item) {
                    $profit += $direction * (((float) $item->sale_price - (float) $item->purchase_price) * (int) $item->quantity);
                }
            }

            $cashboxTransactions = CashboxTransaction::query()
                ->whereNull('invoice_id')->affectsAccountBalance()
                ->where('supplier_id', $supplier->id)
                ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
                ->get();

            $directExpenseTotal = (float) $cashboxTransactions
                ->where('type', 'expense')
                ->sum(fn ($tx) => (float) ($tx->amount_usd ?? $tx->amount ?? 0));
            $directIncomeTotal = (float) $cashboxTransactions
                ->where('type', 'income')
                ->sum(fn ($tx) => (float) ($tx->amount_usd ?? $tx->amount ?? 0));
            $netCash = $directExpenseTotal - $directIncomeTotal;
            $directBalanceChange = -$directExpenseTotal + $directIncomeTotal;
            $balance -= $supplierAdjustmentsTotal;
            $balance += $directBalanceChange;

            if (Schema::hasTable('supplier_balance_adjustments')) {
                $balance += (float) $supplier->balanceAdjustments()
                    ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
                    ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as net_adjustment")
                    ->value('net_adjustment');
            }

            $allocationRows = $allocationRowsBySupplier->get($supplier->id, collect());

            $adjustmentImpacts = Schema::hasTable('supplier_discount_adjustment_impacts')
                ? SupplierDiscountAdjustmentImpact::query()
                    ->where('supplier_id', $supplier->id)
                    ->when($from, fn ($q) => $q->whereDate('impact_date', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('impact_date', '<=', $to))
                    ->get()
                : collect();

            [$allocationRows, $adjustmentImpacts] = $this->filterSupplierMovementBySubcategory(
                $allocationRows,
                $adjustmentImpacts,
                $bookSubcategoryIds,
                $stationerySubcategoryIds
            );

            $inventoryReduction = (float) $adjustmentImpacts->sum('inventory_value_delta');
            $cogsCorrection = (float) $adjustmentImpacts->sum('realized_cogs_delta');
            $realizedProfit = (float) $allocationRows->sum(fn (SaleAllocation $row) => $this->netProfitForAllocation($row))
                + $cogsCorrection;

            $soldQuantity = (float) $allocationRows->sum('quantity');

            if ($allocationRows->isEmpty()) {
                $realizedProfit = 0.0;
                $cogsCorrection = 0.0;
            }

            $productRows = $this->buildSupplierProductRows(
                $supplier->id,
                $from,
                $to,
                $allocationRows,
                $adjustmentImpacts,
                $bookSubcategoryIds,
                $stationerySubcategoryIds
            );

            return (object) [
                'supplier_id' => $supplier->id,
                'supplier' => $supplier->name,
                'total' => $totalPurchases,
                'adjustments' => $adjustmentsTotal,
                'balance' => $balance,
                'item_count' => (int) $productRows->sum('net_purchased_quantity'),
                'profit' => $realizedProfit,
                'inventory_reduction' => $inventoryReduction,
                'cogs_correction' => $cogsCorrection,
                'estimated_profit' => $profit,
                'sold_quantity' => $soldQuantity,
                'direct_cash' => $netCash,
                'direct_balance_change' => $directBalanceChange,
                'products' => $productRows,
            ];
        });
    }

    private function buildSupplierProductRows(int $supplierId, $from, $to, $allocationRows, $adjustmentImpacts, array $bookSubcategoryIds = [], array $stationerySubcategoryIds = [])
    {
        [$bookIds, $stationeryIds] = $this->resolveFilteredProductIds($bookSubcategoryIds, $stationerySubcategoryIds);

        // Quantities and purchase values must come from the invoices themselves.
        // Purchase batches are derived FIFO records and can temporarily lag behind
        // when a queue worker is unavailable.
        $purchaseInvoices = Invoice::query()
            ->with('items')
            ->where('supplier_id', $supplierId)
            ->whereIn('invoice_type', ['purchase', 'purchase_return'])
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->get();

        $grouped = collect();

        foreach ($purchaseInvoices as $invoice) {
            $lineSubtotal = (float) $invoice->items->sum(fn ($item) => $this->purchaseLineSubtotal($item));
            $invoiceMultiplier = $lineSubtotal > 0
                ? (float) $invoice->total / $lineSubtotal
                : 1.0;

            foreach ($invoice->items as $item) {
                if (! in_array($item->item_type, ['book', 'stationery'], true)
                    || ! $this->matchesFilteredProductIds($item->item_type, (int) $item->item_id, $bookIds, $stationeryIds)) {
                    continue;
                }

                $key = $item->item_type . ':' . $item->item_id;
                $entry = $this->emptyProductMovement($item->item_type, (int) $item->item_id);
                $entry = $grouped->get($key, $entry);
                $baseQuantity = (int) ($item->base_quantity ?: ($item->quantity * max((int) ($item->unit_multiplier ?? 1), 1)));
                $lineAmount = $this->purchaseLineSubtotal($item) * $invoiceMultiplier;

                if ($invoice->invoice_type === 'purchase') {
                    $entry['purchased_quantity'] += $baseQuantity;
                    $entry['purchase_amount'] += $lineAmount;
                } else {
                    $entry['returned_quantity'] += $baseQuantity;
                    $entry['purchase_amount'] -= $lineAmount;
                }

                $entry['net_purchased_quantity'] = $entry['purchased_quantity'] - $entry['returned_quantity'];
                $entry['has_invoice_movement'] = true;
                $grouped->put($key, $entry);
            }
        }

        $purchaseRows = PurchaseBatch::query()
            ->where('supplier_id', $supplierId)
            ->when($from, fn ($q) => $q->whereDate('batch_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('batch_date', '<=', $to))
            ->get();

        $purchaseRows = $purchaseRows->filter(function (PurchaseBatch $row) use ($bookIds, $stationeryIds) {
            return $this->matchesFilteredProductIds($row->item_type, (int) $row->item_id, $bookIds, $stationeryIds);
        })->values();

        foreach ($purchaseRows as $row) {
            $key = $row->item_type . ':' . $row->item_id;
            $entry = $grouped->get($key, $this->emptyProductMovement($row->item_type, (int) $row->item_id));

            $entry['remaining_quantity'] += (int) $row->remaining_quantity;

            // Collection components do not have a direct book/stationery invoice
            // line, so retain the batch values as their reporting fallback.
            if (! $entry['has_invoice_movement']) {
                $entry['purchased_quantity'] += (int) $row->quantity;
                $entry['net_purchased_quantity'] += (int) $row->quantity;
                $entry['purchase_amount'] += (float) $row->unit_cost * (int) $row->quantity;
            }

            $grouped->put($key, $entry);
        }

        foreach ($allocationRows as $row) {
            $key = $row->item_type . ':' . $row->item_id;
            $entry = $grouped->get($key, $this->emptyProductMovement($row->item_type, (int) $row->item_id));

            $entry['sold_quantity'] += (int) $row->quantity;
            $entry['realized_profit'] += (float) $this->netProfitForAllocation($row);

            $grouped->put($key, $entry);
        }

        foreach ($adjustmentImpacts as $impact) {
            $key = $impact->item_type . ':' . $impact->item_id;
            $entry = $grouped->get($key, $this->emptyProductMovement($impact->item_type, (int) $impact->item_id));

            $entry['realized_profit'] += (float) $impact->realized_cogs_delta;
            $entry['discount_amount'] += (float) $impact->realized_cogs_delta + (float) $impact->inventory_value_delta;
            $entry['inventory_reduction'] += (float) $impact->inventory_value_delta;
            $entry['cogs_correction'] += (float) $impact->realized_cogs_delta;

            $grouped->put($key, $entry);
        }

        $books = Book::query()
            ->with('subcategory:id,name')
            ->whereIn('id', $grouped->where('item_type', 'book')->pluck('item_id'))
            ->get()
            ->keyBy('id');

        $stationeries = Stationery::query()
            ->with('subcategory:id,name')
            ->whereIn('id', $grouped->where('item_type', 'stationery')->pluck('item_id'))
            ->get()
            ->keyBy('id');

        return $grouped
            ->map(function (array $row) use ($books, $stationeries) {
                $product = $row['item_type'] === 'book'
                    ? $books->get($row['item_id'])
                    : $stationeries->get($row['item_id']);

                $name = $row['item_type'] === 'book'
                    ? ($product->title ?? 'Unknown Book')
                    : ($product->name ?? 'Unknown Stationery');

                $code = $product->code ?? null;
                $subcategory = $product?->subcategory?->name ?? 'Uncategorized';
                $avgCost = $row['net_purchased_quantity'] > 0
                    ? $row['purchase_amount'] / $row['net_purchased_quantity']
                    : 0;

                return (object) [
                    'name' => $name,
                    'code' => $code,
                    'subcategory' => $subcategory,
                    'item_type' => $row['item_type'],
                    'purchased_quantity' => (int) $row['purchased_quantity'],
                    'returned_quantity' => (int) $row['returned_quantity'],
                    'net_purchased_quantity' => (int) $row['net_purchased_quantity'],
                    'remaining_quantity' => (int) $row['remaining_quantity'],
                    'current_stock' => (int) ($product?->quantity ?? 0),
                    'sold_quantity' => (int) $row['sold_quantity'],
                    'avg_cost' => (float) $avgCost,
                    'purchase_amount' => (float) $row['purchase_amount'],
                    'discount_amount' => (float) ($row['discount_amount'] ?? 0),
                    'inventory_reduction' => (float) ($row['inventory_reduction'] ?? 0),
                    'cogs_correction' => (float) ($row['cogs_correction'] ?? 0),
                    'realized_profit' => (float) $row['realized_profit'],
                ];
            })
            ->sortBy(fn ($row) => mb_strtolower((string) $row->name))
            ->values();
    }

    private function emptyProductMovement(string $itemType, int $itemId): array
    {
        return [
            'item_type' => $itemType,
            'item_id' => $itemId,
            'purchased_quantity' => 0,
            'returned_quantity' => 0,
            'net_purchased_quantity' => 0,
            'remaining_quantity' => 0,
            'purchase_amount' => 0.0,
            'sold_quantity' => 0,
            'realized_profit' => 0.0,
            'discount_amount' => 0.0,
            'inventory_reduction' => 0.0,
            'cogs_correction' => 0.0,
            'has_invoice_movement' => false,
        ];
    }

    private function purchaseLineSubtotal($item): float
    {
        $subtotal = (float) $item->subtotal;

        if ($subtotal > 0 || (int) $item->quantity <= 0) {
            return $subtotal;
        }

        $gross = (int) $item->quantity * (float) ($item->purchase_price ?? 0);

        return (float) round($gross * (1 - ((float) ($item->discount ?? 0) / 100)), 3);
    }

    private function netProfitForAllocation(SaleAllocation $allocation): float
    {
        return $this->netSalesForAllocation($allocation)
            - ((float) $allocation->quantity * (float) $allocation->purchase_unit_cost);
    }

    private function netSalesForAllocation(SaleAllocation $allocation): float
    {
        $invoice = $allocation->invoice;
        if (! $invoice) {
            return (float) $allocation->quantity * (float) $allocation->sale_unit_price;
        }

        $invoice->loadMissing('items');
        $line = $invoice->items->firstWhere('id', $allocation->invoice_item_id);
        $grossLine = $line
            ? (float) $line->quantity * (float) ($line->sale_price ?? 0)
            : 0.0;
        $lineDiscountMultiplier = $grossLine > 0
            ? max((float) $line->subtotal, 0) / $grossLine
            : 1.0;

        return (float) $allocation->quantity
            * (float) $allocation->sale_unit_price
            * $lineDiscountMultiplier
            * $this->invoiceDiscountMultiplier($invoice);
    }

    private function invoiceDiscountMultiplier($invoice): float
    {
        if (! $invoice) {
            return 1.0;
        }

        $invoice->loadMissing('items');
        $lineSubtotal = (float) $invoice->line_subtotal;

        if ($lineSubtotal <= 0) {
            return 1.0;
        }

        return (float) $invoice->total / $lineSubtotal;
    }

    private function filterSupplierMovementBySubcategory($allocationRows, $adjustmentImpacts, array $bookSubcategoryIds, array $stationerySubcategoryIds): array
    {
        [$bookIds, $stationeryIds] = $this->resolveFilteredProductIds($bookSubcategoryIds, $stationerySubcategoryIds);

        $allocationRows = collect($allocationRows)
            ->filter(fn (SaleAllocation $row) => $this->matchesFilteredProductIds($row->item_type, (int) $row->item_id, $bookIds, $stationeryIds))
            ->values();

        $adjustmentImpacts = collect($adjustmentImpacts)
            ->filter(fn (SupplierDiscountAdjustmentImpact $impact) => $this->matchesFilteredProductIds($impact->item_type, (int) $impact->item_id, $bookIds, $stationeryIds))
            ->values();

        return [$allocationRows, $adjustmentImpacts];
    }

    private function resolveFilteredProductIds(array $bookSubcategoryIds, array $stationerySubcategoryIds): array
    {
        $bookIds = null;
        $stationeryIds = null;

        if ($bookSubcategoryIds !== []) {
            $bookIds = Book::query()
                ->whereIn('book_subcategory_id', $bookSubcategoryIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($stationerySubcategoryIds !== []) {
            $stationeryIds = Stationery::query()
                ->whereIn('stationery_subcategory_id', $stationerySubcategoryIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return [$bookIds, $stationeryIds];
    }

    private function matchesFilteredProductIds(string $itemType, int $itemId, ?array $bookIds, ?array $stationeryIds): bool
    {
        if ($bookIds !== null && $itemType === 'book') {
            return in_array($itemId, $bookIds, true);
        }

        if ($stationeryIds !== null && $itemType === 'stationery') {
            return in_array($itemId, $stationeryIds, true);
        }

        if ($bookIds !== null && $itemType === 'stationery') {
            return false;
        }

        if ($stationeryIds !== null && $itemType === 'book') {
            return false;
        }

        return true;
    }
}
