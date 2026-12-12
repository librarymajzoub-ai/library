<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use App\Models\BookSubcategory;
use App\Models\PurchaseBatch;
use App\Models\Supplier;
use App\Models\SupplierDiscountAdjustment;
use App\Models\SupplierDiscountAdjustmentLine;
use App\Models\StationerySubcategory;
use App\Services\InventoryCostingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierDiscountAdjustmentController extends Controller
{
    private const TRANSACTION_ATTEMPTS = 5;

    public function index(Request $request)
    {
        $selectedSupplierId = $request->integer('supplier_id') ?: null;
        $reverseAdjustmentId = $request->integer('reverse_adjustment_id') ?: null;
        $selectedBookSubcategoryId = $request->integer('book_subcategory_id') ?: null;
        $selectedStationerySubcategoryId = $request->integer('stationery_subcategory_id') ?: null;
        $suppliers = Supplier::query()->orderBy('name')->get();
        $bookSubcategories = BookSubcategory::query()->orderBy('name')->get(['id', 'name']);
        $stationerySubcategories = StationerySubcategory::query()->orderBy('name')->get(['id', 'name']);
        $bookSubcategoryNames = $bookSubcategories->pluck('name', 'id');
        $stationerySubcategoryNames = $stationerySubcategories->pluck('name', 'id');
        $tablesReady = Schema::hasTable('supplier_discount_adjustments')
            && Schema::hasTable('supplier_discount_adjustment_lines')
            && Schema::hasTable('supplier_discount_adjustment_impacts');
        $reversalColumnsReady = $tablesReady
            && Schema::hasColumn('supplier_discount_adjustments', 'adjustment_type')
            && Schema::hasColumn('supplier_discount_adjustments', 'reversed_adjustment_id');

        $adjustments = $tablesReady
            ? SupplierDiscountAdjustment::query()
                ->with(['supplier', 'user', 'lines.actualItem', 'lines.purchaseInvoice', 'reversedAdjustment', 'reversalAdjustments'])
                ->when($selectedSupplierId, fn ($query) => $query->where('supplier_id', $selectedSupplierId))
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(20)
                ->get()
            : collect();

        $reverseAdjustment = null;

        if ($reversalColumnsReady && $reverseAdjustmentId) {
            $reverseAdjustment = SupplierDiscountAdjustment::query()
                ->with(['lines.actualItem', 'reversalAdjustments'])
                ->find($reverseAdjustmentId);

            if ($reverseAdjustment) {
                $selectedSupplierId ??= (int) $reverseAdjustment->supplier_id;
            }
        }

        $purchaseItems = collect();

        if ($tablesReady && $selectedSupplierId) {
            $invoiceItems = InvoiceItem::query()
                ->with(['invoice', 'actualItem'])
                ->whereHas('invoice', function ($query) use ($selectedSupplierId) {
                    $query->where('invoice_type', 'purchase')
                        ->where('supplier_id', $selectedSupplierId);
                })
                ->get()
                ->filter(function (InvoiceItem $item) use ($selectedBookSubcategoryId, $selectedStationerySubcategoryId) {
                    if ($item->item_type === 'book' && $selectedBookSubcategoryId) {
                        return (int) ($item->actualItem?->book_subcategory_id ?? 0) === $selectedBookSubcategoryId;
                    }

                    if ($item->item_type === 'stationery' && $selectedStationerySubcategoryId) {
                        return (int) ($item->actualItem?->stationery_subcategory_id ?? 0) === $selectedStationerySubcategoryId;
                    }

                    if ($item->item_type === 'book' && $selectedStationerySubcategoryId) {
                        return false;
                    }

                    if ($item->item_type === 'stationery' && $selectedBookSubcategoryId) {
                        return false;
                    }

                    return true;
                })
                ->sortByDesc(fn (InvoiceItem $item) => optional($item->invoice?->date)->getTimestamp() ?? $item->id)
                ->values();

            $discountsByInvoiceItem = SupplierDiscountAdjustmentLine::query()
                ->whereIn('invoice_item_id', $invoiceItems->pluck('id'))
                ->selectRaw('invoice_item_id, COALESCE(SUM(unit_discount_amount), 0) as total_unit_discount')
                ->groupBy('invoice_item_id')
                ->get()
                ->keyBy('invoice_item_id');

            $batchesByInvoiceItem = PurchaseBatch::query()
                ->whereIn('invoice_item_id', $invoiceItems->pluck('id'))
                ->get()
                ->keyBy('invoice_item_id');

            $purchaseItems = $invoiceItems->map(function (InvoiceItem $item) use ($discountsByInvoiceItem, $batchesByInvoiceItem, $reversalColumnsReady, $bookSubcategoryNames, $stationerySubcategoryNames) {
                $batch = $batchesByInvoiceItem->get($item->id);
                $unitDiscountSoFar = (float) ($discountsByInvoiceItem->get($item->id)->total_unit_discount ?? 0);
                $originalUnitCost = $batch
                    ? (float) $batch->unit_cost + $unitDiscountSoFar
                    : (float) $item->purchase_price;
                $currentUnitCost = $batch
                    ? (float) $batch->unit_cost
                    : max($originalUnitCost - $unitDiscountSoFar, 0);
                $quantity = (int) $item->quantity;
                $remainingQuantity = max((int) ($batch->remaining_quantity ?? 0), 0);
                $soldQuantity = max($quantity - $remainingQuantity, 0);
                $productName = $item->item_type === 'book'
                    ? ($item->actualItem->title ?? 'Unknown Book')
                    : ($item->actualItem->name ?? 'Unknown Stationery');
                $subcategoryName = $item->item_type === 'book'
                    ? ($bookSubcategoryNames->get($item->actualItem?->book_subcategory_id) ?? 'Uncategorized')
                    : ($stationerySubcategoryNames->get($item->actualItem?->stationery_subcategory_id) ?? 'Uncategorized');
                $hasReversalHistory = SupplierDiscountAdjustmentLine::query()
                    ->where('invoice_item_id', $item->id)
                    ->when($reversalColumnsReady, function ($query) {
                        $query->whereHas('adjustment', function ($adjustmentQuery) {
                            $adjustmentQuery->where('adjustment_type', SupplierDiscountAdjustment::TYPE_REVERSAL);
                        });
                    })
                    ->exists();

                return (object) [
                    'invoice_item_id' => $item->id,
                    'purchase_invoice_id' => $item->invoice_id,
                    'invoice_number' => $item->invoice_id,
                    'invoice_date' => $item->invoice?->date,
                    'item_type' => $item->item_type,
                    'item_id' => $item->item_id,
                    'product_name' => $productName,
                    'product_code' => $item->actualItem->code ?? '-',
                    'subcategory_name' => $subcategoryName,
                    'quantity' => $quantity,
                    'sold_quantity' => $soldQuantity,
                    'remaining_quantity' => $remainingQuantity,
                    'original_unit_cost' => $originalUnitCost,
                    'current_unit_cost' => $currentUnitCost,
                    'total_discount_so_far' => $unitDiscountSoFar * $quantity,
                    'has_previous_adjustment' => $unitDiscountSoFar > 0,
                    'has_reversal_history' => $hasReversalHistory,
                ];
            })->groupBy('purchase_invoice_id');
        }

        return view('supplier-discount-adjustments.index', [
            'suppliers' => $suppliers,
            'bookSubcategories' => $bookSubcategories,
            'stationerySubcategories' => $stationerySubcategories,
            'selectedSupplierId' => $selectedSupplierId,
            'selectedBookSubcategoryId' => $selectedBookSubcategoryId,
            'selectedStationerySubcategoryId' => $selectedStationerySubcategoryId,
            'purchaseItems' => $purchaseItems,
            'adjustments' => $adjustments,
            'tablesReady' => $tablesReady,
            'reversalColumnsReady' => $reversalColumnsReady,
            'reverseAdjustment' => $reverseAdjustment,
        ]);
    }

    public function store(Request $request)
    {
        if (! Schema::hasTable('supplier_discount_adjustments') || ! Schema::hasTable('supplier_discount_adjustment_lines')) {
            return redirect()
                ->route('supplier-discount-adjustments.index')
                ->with('error', 'Supplier adjustments are not ready yet because the database migration has not been applied.');
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'date' => 'required|date',
            'reverse_adjustment_id' => 'nullable|integer',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'lines' => 'nullable|array',
        ]);

        $reversalColumnsReady = Schema::hasColumn('supplier_discount_adjustments', 'adjustment_type')
            && Schema::hasColumn('supplier_discount_adjustments', 'reversed_adjustment_id');
        $reverseAdjustment = null;

        if (! empty($validated['reverse_adjustment_id'])) {
            if (! $reversalColumnsReady) {
                throw ValidationException::withMessages([
                    'reverse_adjustment_id' => 'Reverse adjustments need the latest database migration before they can be used.',
                ]);
            }

            $reverseAdjustment = SupplierDiscountAdjustment::query()
                ->with(['lines', 'reversalAdjustments'])
                ->find($validated['reverse_adjustment_id']);

            if (! $reverseAdjustment) {
                throw ValidationException::withMessages([
                    'reverse_adjustment_id' => 'The adjustment you are trying to reverse could not be found.',
                ]);
            }

            if ((int) $reverseAdjustment->supplier_id !== (int) $validated['supplier_id']) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'The selected reversal does not belong to this supplier.',
                ]);
            }

            if ($reverseAdjustment->adjustment_type === SupplierDiscountAdjustment::TYPE_REVERSAL) {
                throw ValidationException::withMessages([
                    'reverse_adjustment_id' => 'A reversal document cannot be reversed again.',
                ]);
            }

            if ($reverseAdjustment->reversalAdjustments->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'reverse_adjustment_id' => 'This adjustment already has a reversal document.',
                ]);
            }
        }

        if ($reverseAdjustment) {
            $preparedLines = $this->prepareReversalLines($reverseAdjustment);

            if (empty($validated['reference'])) {
                $validated['reference'] = $this->buildReversalReference($reverseAdjustment);
            }

            if (empty($validated['notes'])) {
                $validated['notes'] = 'Reversal of supplier adjustment #' . $reverseAdjustment->id . '.';
            }

            $adjustment = null;

            DB::transaction(function () use (&$adjustment, $validated, $preparedLines, $reverseAdjustment) {
                $adjustment = SupplierDiscountAdjustment::query()->create([
                    'supplier_id' => (int) $validated['supplier_id'],
                    'user_id' => Auth::id(),
                    'adjustment_type' => SupplierDiscountAdjustment::TYPE_REVERSAL,
                    'reversed_adjustment_id' => $reverseAdjustment->id,
                    'reference' => ($validated['reference'] ?? null) ?: null,
                    'notes' => ($validated['notes'] ?? null) ?: null,
                    'total_amount' => collect($preparedLines)->sum('line_total_discount'),
                    'date' => $validated['date'],
                ]);

                foreach ($preparedLines as $line) {
                    $adjustment->lines()->create($line);
                }

            }, self::TRANSACTION_ATTEMPTS);

            // Supplier adjustments change FIFO costs and realized COGS. Apply
            // the rebuild before returning so reports and account pages reflect
            // the adjustment immediately; the normal invoice flow remains
            // queued because it is much more frequent.
            app(InventoryCostingService::class)->rebuild();

            return redirect()
                ->route('supplier-discount-adjustments.index', ['supplier_id' => $validated['supplier_id']])
                ->with('success', 'Supplier discount reversal created successfully. You can now add the new corrected discount as a separate document.');
        }

        if (empty($validated['lines']) || ! is_array($validated['lines'])) {
            throw ValidationException::withMessages([
                'lines' => 'Select at least one purchased item to create a supplier discount adjustment.',
            ]);
        }

        $selectedInputs = collect($validated['lines'])
            ->filter(fn ($line) => filter_var($line['selected'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->mapWithKeys(fn ($line, $invoiceItemId) => [(int) $invoiceItemId => $line]);

        if ($selectedInputs->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => 'Select at least one purchased item to create a supplier discount adjustment.',
            ]);
        }

        $invoiceItems = InvoiceItem::query()
            ->with(['invoice'])
            ->whereIn('id', $selectedInputs->keys())
            ->get()
            ->keyBy('id');

        if ($invoiceItems->count() !== $selectedInputs->count()) {
            throw ValidationException::withMessages([
                'lines' => 'One or more selected purchase lines could not be found.',
            ]);
        }

        $currentDiscounts = SupplierDiscountAdjustmentLine::query()
            ->whereIn('invoice_item_id', $selectedInputs->keys())
            ->selectRaw('invoice_item_id, COALESCE(SUM(unit_discount_amount), 0) as total_unit_discount')
            ->groupBy('invoice_item_id')
            ->get()
            ->keyBy('invoice_item_id');

        $batchesByInvoiceItem = PurchaseBatch::query()
            ->whereIn('invoice_item_id', $selectedInputs->keys())
            ->get()
            ->keyBy('invoice_item_id');

        $preparedLines = [];

        foreach ($selectedInputs as $invoiceItemId => $lineInput) {
            /** @var InvoiceItem $invoiceItem */
            $invoiceItem = $invoiceItems->get($invoiceItemId);
            $purchaseInvoice = $invoiceItem?->invoice;

            if (! $purchaseInvoice || $purchaseInvoice->invoice_type !== 'purchase' || (int) $purchaseInvoice->supplier_id !== (int) $validated['supplier_id']) {
                throw ValidationException::withMessages([
                    "lines.{$invoiceItemId}" => 'Selected lines must belong to purchase invoices for the chosen supplier.',
                ]);
            }

            $currentUnitDiscount = (float) ($currentDiscounts->get($invoiceItemId)->total_unit_discount ?? 0);
            $batch = $batchesByInvoiceItem->get($invoiceItemId);
            $currentUnitCost = $batch
                ? (float) $batch->unit_cost
                : max((float) $invoiceItem->purchase_price - $currentUnitDiscount, 0);
            $newUnitCost = round((float) ($lineInput['new_unit_cost'] ?? 0), 4);

            if ($newUnitCost < 0 || $newUnitCost > $currentUnitCost) {
                throw ValidationException::withMessages([
                    "lines.{$invoiceItemId}.new_unit_cost" => 'Enter a revised unit cost that is lower than or equal to the current effective cost.',
                ]);
            }

            $unitDiscountAmount = round($currentUnitCost - $newUnitCost, 4);

            if ($unitDiscountAmount <= 0) {
                throw ValidationException::withMessages([
                    "lines.{$invoiceItemId}.new_unit_cost" => 'The revised unit cost must reduce the current effective cost to create an adjustment.',
                ]);
            }

            $quantity = (int) $invoiceItem->quantity;
            $preparedLines[] = [
                'purchase_invoice_id' => $purchaseInvoice->id,
                'invoice_item_id' => $invoiceItem->id,
                'item_type' => $invoiceItem->item_type,
                'item_id' => $invoiceItem->item_id,
                'quantity' => $quantity,
                'original_unit_cost' => $currentUnitCost,
                'unit_discount_amount' => $unitDiscountAmount,
                'adjusted_unit_cost' => $newUnitCost,
                'line_total_discount' => round($quantity * $unitDiscountAmount, 4),
            ];
        }

        $adjustment = null;

        DB::transaction(function () use (&$adjustment, $validated, $preparedLines) {
            $adjustment = SupplierDiscountAdjustment::query()->create([
                'supplier_id' => (int) $validated['supplier_id'],
                'user_id' => Auth::id(),
                'adjustment_type' => SupplierDiscountAdjustment::TYPE_DISCOUNT,
                'reversed_adjustment_id' => null,
                'reference' => ($validated['reference'] ?? null) ?: null,
                'notes' => ($validated['notes'] ?? null) ?: null,
                'total_amount' => collect($preparedLines)->sum('line_total_discount'),
                'date' => $validated['date'],
            ]);

            foreach ($preparedLines as $line) {
                $adjustment->lines()->create($line);
            }

        }, self::TRANSACTION_ATTEMPTS);

        app(InventoryCostingService::class)->rebuild();

        return redirect()
            ->route('supplier-discount-adjustments.index', ['supplier_id' => $validated['supplier_id']])
            ->with('success', 'Supplier discount adjustment created successfully.');
    }

    private function prepareReversalLines(SupplierDiscountAdjustment $adjustment): array
    {
        return $adjustment->lines
            ->map(function (SupplierDiscountAdjustmentLine $line) {
                $reversedUnitDiscount = round((float) $line->unit_discount_amount * -1, 4);
                $restoredUnitCost = round((float) $line->adjusted_unit_cost - $reversedUnitDiscount, 4);

                return [
                    'purchase_invoice_id' => $line->purchase_invoice_id,
                    'invoice_item_id' => $line->invoice_item_id,
                    'item_type' => $line->item_type,
                    'item_id' => $line->item_id,
                    'quantity' => (int) $line->quantity,
                    'original_unit_cost' => (float) $line->adjusted_unit_cost,
                    'unit_discount_amount' => $reversedUnitDiscount,
                    'adjusted_unit_cost' => max($restoredUnitCost, 0),
                    'line_total_discount' => round((float) $line->line_total_discount * -1, 4),
                ];
            })
            ->values()
            ->all();
    }

    private function buildReversalReference(SupplierDiscountAdjustment $adjustment): string
    {
        $baseReference = trim((string) ($adjustment->reference ?: 'Adjustment #' . $adjustment->id));

        return Str::limit('REV-' . $baseReference, 255, '');
    }

}
