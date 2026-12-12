<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\Invoice;
use App\Models\PurchaseBatch;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\SupplierDiscountAdjustment;
use App\Models\SupplierDiscountAdjustmentImpact;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class InventoryCostingService
{
    private const TRANSACTION_ATTEMPTS = 5;
    private const REBUILD_LOCK_KEY = 'inventory_costing_rebuild_lock';
    private const REBUILD_PENDING_KEY = 'inventory_costing_rebuild_pending';

    public function rebuild(): void
    {
        if (! Cache::add(self::REBUILD_LOCK_KEY, now()->timestamp, now()->addMinutes(5))) {
            Cache::put(self::REBUILD_PENDING_KEY, true, now()->addMinutes(5));

            return;
        }

        try {
            do {
                Cache::forget(self::REBUILD_PENDING_KEY);
                $this->performRebuild();
            } while (Cache::pull(self::REBUILD_PENDING_KEY, false));
        } finally {
            Cache::forget(self::REBUILD_LOCK_KEY);
        }
    }

    private function performRebuild(): void
    {
        DB::transaction(function (): void {
            $this->performRebuildAtomically();
        }, self::TRANSACTION_ATTEMPTS);

        // Do not update product rows while the rebuild transaction still holds
        // foreign-key locks on invoice_items. Invoice edits lock product rows
        // before replacing their invoice items, which otherwise creates a
        // circular wait under concurrent use.
        $this->syncProductPurchasePricesFromWeightedAverageBatches();
    }

    private function performRebuildAtomically(): void
    {
        SaleAllocation::query()->delete();
        PurchaseBatch::query()->delete();
        SupplierDiscountAdjustmentImpact::query()->delete();

        $invoices = Invoice::with(['items'])
            ->whereIn('invoice_type', ['purchase', 'purchase_return', 'sale', 'sale_return'])
            ->get();

        $adjustments = SupplierDiscountAdjustment::with(['lines'])
            ->get();

        $events = $this->buildEventStream($invoices, $adjustments);

        $batchesByItem = [];
        $saleLotsByItem = [];
        $batchByInvoiceItemId = [];

        foreach ($events as $event) {
            if ($event['kind'] === 'supplier_discount_adjustment') {
                $this->applySupplierDiscountAdjustment($event['model'], $batchByInvoiceItemId);
                continue;
            }

            $invoice = $event['model'];

            foreach ($invoice->items as $item) {
                if ($item->item_type === 'book_collection') {
                    $collection = BookCollection::with('items.book')->find($item->item_id);
                    $components = collect($collection?->items ?? [])->filter(fn ($component) => $component->book);
                    $componentPurchaseWeight = (float) $components->sum(fn ($component) =>
                        $component->quantity * (float) ($component->book->purchase_price ?? 0)
                    );
                    $componentQuantity = (int) $components->sum('quantity');
                    $isPurchaseEvent = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true);

                    foreach ($components as $component) {
                        if (! $component->book) {
                            continue;
                        }
                        $componentItem = clone $item;
                        $componentItem->item_type = 'book';
                        $componentItem->item_id = $component->book_id;
                        $componentItem->quantity = $this->baseQuantity($item) * $component->quantity;
                        $componentItem->base_quantity = $componentItem->quantity;
                        $componentItem->unit_multiplier = 1;
                        if ($isPurchaseEvent) {
                            $componentBookWeight = (float) ($component->book->purchase_price ?? 0);
                            $componentItem->purchase_price = $componentPurchaseWeight > 0
                                ? (float) $item->purchase_price * ($componentBookWeight / $componentPurchaseWeight)
                                : (float) $item->purchase_price / max($componentQuantity, 1);
                        } else {
                            $componentItem->purchase_price = (float) ($component->book->purchase_price ?? 0);
                        }
                        $componentItem->sale_price = (float) ($component->book->sale_price ?? 0);
                        if ($isPurchaseEvent) {
                            $weight = $componentPurchaseWeight > 0
                                ? $component->quantity * (float) ($component->book->purchase_price ?? 0) / $componentPurchaseWeight
                                : $component->quantity / max($componentQuantity, 1);
                            $componentItem->subtotal = (float) $item->subtotal * $weight;
                        } else {
                            $componentItem->subtotal = $componentItem->quantity * $componentItem->sale_price;
                        }
                        $this->processInvoiceItemEvent($invoice, $componentItem, $batchesByItem, $batchByInvoiceItemId, $saleLotsByItem);
                    }
                    continue;
                }

                $this->processInvoiceItemEvent($invoice, $item, $batchesByItem, $batchByInvoiceItemId, $saleLotsByItem);
            }
        }
    }

    private function processInvoiceItemEvent(Invoice $invoice, $item, array &$batchesByItem, array &$batchByInvoiceItemId, array &$saleLotsByItem): void
    {
                $key = $this->itemKey($item->item_type, $item->item_id);
                $quantity = $this->baseQuantity($item);

                if ($quantity <= 0) {
                    return;
                }

                match ($invoice->invoice_type) {
                    'purchase' => $this->createPurchaseBatch($invoice, $item, $key, $batchesByItem, $batchByInvoiceItemId),
                    'purchase_return' => $this->applyPurchaseReturn($invoice, $item, $key, $batchesByItem),
                    'sale' => $this->allocateSale($invoice, $item, $key, $batchesByItem, $saleLotsByItem),
                    'sale_return' => $this->reverseSale($invoice, $item, $key, $saleLotsByItem),
                    default => null,
                };
    }

    private function buildEventStream(Collection $invoices, Collection $adjustments): Collection
    {
        $invoiceEventDates = $invoices->mapWithKeys(function (Invoice $invoice) {
            return [$invoice->id => $invoice->date ?? $invoice->created_at];
        });

        $invoiceEvents = $invoices->map(fn (Invoice $invoice) => [
            'kind' => 'invoice',
            'model' => $invoice,
            // Inventory chronology follows the invoice's business date. This
            // keeps backdated purchases, sales, returns, and supplier
            // adjustments in the same order used by the financial reports.
            'date' => $invoice->date ?? $invoice->created_at,
            'created_at' => $invoice->created_at,
            'id' => $invoice->id,
            'priority' => 10,
        ]);

        $adjustmentEvents = $adjustments->map(function (SupplierDiscountAdjustment $adjustment) use ($invoiceEventDates) {
            $date = $adjustment->date ?? $adjustment->created_at;

            // An adjustment always references an existing purchase line. If
            // that invoice was backdated or its items were edited later, the
            // raw adjustment date can sort before the purchase batch exists,
            // making the discount disappear during a rebuild. Anchor the
            // adjustment after every purchase invoice it references.
            $referencedInvoiceDate = $adjustment->lines
                ->map(fn ($line) => $invoiceEventDates->get($line->purchase_invoice_id))
                ->filter()
                ->sortByDesc(fn ($value) => $this->resolveTimestamp($value))
                ->first();

            if ($referencedInvoiceDate && $this->resolveTimestamp($referencedInvoiceDate) > $this->resolveTimestamp($date)) {
                $date = $referencedInvoiceDate;
            }

            return [
                'kind' => 'supplier_discount_adjustment',
                'model' => $adjustment,
                'date' => $date,
                'created_at' => $adjustment->created_at,
                'id' => $adjustment->id,
                'priority' => 20,
            ];
        });

        return $invoiceEvents
            ->concat($adjustmentEvents)
            ->sort(function (array $left, array $right) {
                $leftDate = $this->resolveEventDateTimestamp($left);
                $rightDate = $this->resolveEventDateTimestamp($right);

                if ($leftDate !== $rightDate) {
                    return $leftDate <=> $rightDate;
                }

                $leftCreatedAt = $this->resolveTimestamp($left['created_at']);
                $rightCreatedAt = $this->resolveTimestamp($right['created_at']);

                if ($leftCreatedAt !== $rightCreatedAt) {
                    return $leftCreatedAt <=> $rightCreatedAt;
                }

                if ($left['priority'] !== $right['priority']) {
                    return $left['priority'] <=> $right['priority'];
                }

                return $left['id'] <=> $right['id'];
            })
            ->values();
    }

    private function resolveEventDateTimestamp(array $event): int
    {
        $timestamp = $this->resolveTimestamp($event['date'] ?? null);

        if (($event['kind'] ?? null) !== 'supplier_discount_adjustment') {
            return $timestamp;
        }

        $date = $event['date'] ?? null;

        if ($date instanceof \DateTimeInterface && $date->format('H:i:s') === '00:00:00') {
            return (clone $date)->setTime(23, 59, 59)->getTimestamp();
        }

        if (is_string($date)) {
            $trimmed = trim($date);

            if (preg_match('/^\d{4}-\d{2}-\d{2}( 00:00:00)?$/', $trimmed) === 1) {
                $endOfDay = strtotime(substr($trimmed, 0, 10) . ' 23:59:59');

                if ($endOfDay !== false) {
                    return $endOfDay;
                }
            }
        }

        return $timestamp;
    }

    private function resolveTimestamp($value): int
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        if (is_string($value)) {
            $timestamp = strtotime($value);

            return $timestamp === false ? 0 : $timestamp;
        }

        return 0;
    }

    private function createPurchaseBatch(Invoice $invoice, $item, string $key, array &$batchesByItem, array &$batchByInvoiceItemId): void
    {
        $batch = PurchaseBatch::create([
            'invoice_id' => $invoice->id,
            'invoice_item_id' => $item->id,
            'supplier_id' => $invoice->supplier_id,
            'item_type' => $item->item_type,
            'item_id' => $item->item_id,
            'quantity' => $this->baseQuantity($item),
            'remaining_quantity' => $this->baseQuantity($item),
            'unit_cost' => $this->effectivePurchaseUnitCost($invoice, $item),
            'batch_date' => $invoice->date ?? $invoice->created_at,
        ]);

        $batchesByItem[$key] ??= [];
        $batchesByItem[$key][] = $batch;
        $batchByInvoiceItemId[$item->id] = $batch;
    }

    private function applySupplierDiscountAdjustment(SupplierDiscountAdjustment $adjustment, array &$batchByInvoiceItemId): void
    {
        foreach ($adjustment->lines as $line) {
            $batch = $batchByInvoiceItemId[$line->invoice_item_id] ?? null;
            $quantity = (int) $line->quantity;
            $remainingQuantity = max((int) ($batch?->remaining_quantity ?? 0), 0);
            $soldQuantity = max($quantity - $remainingQuantity, 0);
            $unitDelta = (float) $line->unit_discount_amount;

            SupplierDiscountAdjustmentImpact::create([
                'supplier_discount_adjustment_id' => $adjustment->id,
                'supplier_discount_adjustment_line_id' => $line->id,
                'supplier_id' => $adjustment->supplier_id,
                'purchase_invoice_id' => $line->purchase_invoice_id,
                'invoice_item_id' => $line->invoice_item_id,
                'purchase_batch_id' => $batch?->id,
                'item_type' => $line->item_type,
                'item_id' => $line->item_id,
                'affected_sold_quantity' => $soldQuantity,
                'affected_remaining_quantity' => $remainingQuantity,
                'unit_cost_delta' => $unitDelta,
                'realized_cogs_delta' => $soldQuantity * $unitDelta,
                'inventory_value_delta' => $remainingQuantity * $unitDelta,
                'impact_date' => $adjustment->date ?? $adjustment->created_at,
            ]);

            if (! $batch) {
                continue;
            }

            $batch->unit_cost = max((float) $batch->unit_cost - $unitDelta, 0);
            $batch->save();
        }
    }

    private function applyPurchaseReturn(Invoice $invoice, $item, string $key, array &$batchesByItem): void
    {
        $remaining = $this->baseQuantity($item);
        $batches = collect($batchesByItem[$key] ?? []);

        $preferred = $batches
            ->filter(fn (PurchaseBatch $batch) => $batch->supplier_id === $invoice->supplier_id && $batch->remaining_quantity > 0)
            ->sortByDesc(fn (PurchaseBatch $batch) => $batch->batch_date?->timestamp ?? $batch->id)
            ->values();

        $fallback = $batches
            ->filter(fn (PurchaseBatch $batch) => $batch->remaining_quantity > 0)
            ->sortByDesc(fn (PurchaseBatch $batch) => $batch->batch_date?->timestamp ?? $batch->id)
            ->values();

        $remaining = $this->consumeBatchQuantities($preferred, $remaining);

        if ($remaining > 0) {
            $this->consumeBatchQuantities($fallback, $remaining);
        }
    }

    private function allocateSale(Invoice $invoice, $item, string $key, array &$batchesByItem, array &$saleLotsByItem): void
    {
        $remaining = $this->baseQuantity($item);
        $salePrice = $this->baseUnitPrice((float) $item->sale_price, $item);
        $batches = collect($batchesByItem[$key] ?? [])
            ->filter(fn (PurchaseBatch $batch) => $batch->remaining_quantity > 0)
            ->sortBy(fn (PurchaseBatch $batch) => $batch->batch_date?->timestamp ?? $batch->id)
            ->values();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $allocated = min($remaining, (int) $batch->remaining_quantity);
            if ($allocated <= 0) {
                continue;
            }

            $batch->remaining_quantity -= $allocated;
            $batch->save();

            $this->recordSaleAllocation($invoice, $item, $allocated, $salePrice, (float) $batch->unit_cost, $batch, $saleLotsByItem[$key]);

            $remaining -= $allocated;
        }

        if ($remaining > 0) {
            $fallbackCost = $this->fallbackPurchaseCost($item->item_type, (int) $item->item_id);
            $this->recordSaleAllocation($invoice, $item, $remaining, $salePrice, $fallbackCost, null, $saleLotsByItem[$key]);
        }
    }

    private function reverseSale(Invoice $invoice, $item, string $key, array &$saleLotsByItem): void
    {
        // Sale allocations are always stored in base units. A return line can
        // be entered using a selling unit (for example, one box containing
        // twelve pieces), so using the displayed quantity here would restore
        // only one piece instead of the complete unit. Keep the return
        // allocation in the same base-unit and base-price scale as the sale.
        $remaining = $this->baseQuantity($item);
        $salePrice = $this->baseUnitPrice((float) $item->sale_price, $item);
        $lots = &$saleLotsByItem[$key];

        if (! is_array($lots)) {
            $lots = [];
        }

        for ($i = count($lots) - 1; $i >= 0 && $remaining > 0; $i--) {
            $lot = &$lots[$i];

            if (($lot['returnable_quantity'] ?? 0) <= 0) {
                continue;
            }

            $returned = min($remaining, (int) $lot['returnable_quantity']);
            if ($returned <= 0) {
                continue;
            }

            $purchaseCost = (float) ($lot['purchase_unit_cost'] ?? 0);
            $batch = $lot['batch'] ?? null;

            if ($batch instanceof PurchaseBatch) {
                $batch->remaining_quantity += $returned;
                $batch->save();
            }

            SaleAllocation::create([
                'invoice_id' => $invoice->id,
                'invoice_item_id' => $item->id,
                'purchase_batch_id' => $batch?->id,
                'supplier_id' => $lot['supplier_id'] ?? null,
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'quantity' => -$returned,
                'sale_unit_price' => $salePrice,
                'purchase_unit_cost' => $purchaseCost,
                'profit_amount' => ($salePrice - $purchaseCost) * -$returned,
                'allocation_date' => $invoice->date ?? $invoice->created_at,
            ]);

            $lot['returnable_quantity'] -= $returned;
            $remaining -= $returned;
        }

        if ($remaining > 0) {
            $fallbackCost = $this->fallbackPurchaseCost($item->item_type, (int) $item->item_id);

            SaleAllocation::create([
                'invoice_id' => $invoice->id,
                'invoice_item_id' => $item->id,
                'purchase_batch_id' => null,
                'supplier_id' => null,
                'item_type' => $item->item_type,
                'item_id' => $item->item_id,
                'quantity' => -$remaining,
                'sale_unit_price' => $salePrice,
                'purchase_unit_cost' => $fallbackCost,
                'profit_amount' => ($salePrice - $fallbackCost) * -$remaining,
                'allocation_date' => $invoice->date ?? $invoice->created_at,
            ]);
        }
    }

    private function recordSaleAllocation(Invoice $invoice, $item, int $quantity, float $salePrice, float $purchaseCost, ?PurchaseBatch $batch, ?array &$lots = []): void
    {
        SaleAllocation::create([
            'invoice_id' => $invoice->id,
            'invoice_item_id' => $item->id,
            'purchase_batch_id' => $batch?->id,
            'supplier_id' => $batch?->supplier_id,
            'item_type' => $item->item_type,
            'item_id' => $item->item_id,
            'quantity' => $quantity,
            'sale_unit_price' => $salePrice,
            'purchase_unit_cost' => $purchaseCost,
            'profit_amount' => ($salePrice - $purchaseCost) * $quantity,
            'allocation_date' => $invoice->date ?? $invoice->created_at,
        ]);

        $lots[] = [
            'batch' => $batch,
            'supplier_id' => $batch?->supplier_id,
            'purchase_unit_cost' => $purchaseCost,
            'returnable_quantity' => $quantity,
        ];
    }

    private function consumeBatchQuantities(Collection $batches, int $remaining): int
    {
        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $used = min($remaining, (int) $batch->remaining_quantity);
            if ($used <= 0) {
                continue;
            }

            $batch->remaining_quantity -= $used;
            $batch->save();
            $remaining -= $used;
        }

        return $remaining;
    }

    private function fallbackPurchaseCost(string $itemType, int $itemId): float
    {
        $model = $itemType === 'book' ? Book::find($itemId) : Stationery::find($itemId);

        return (float) ($model?->purchase_price ?? 0);
    }

    private function baseQuantity($item): int
    {
        $baseQuantity = (int) ($item->base_quantity ?? 0);

        if ($baseQuantity > 0) {
            return $baseQuantity;
        }

        return (int) $item->quantity * max((int) ($item->unit_multiplier ?? 1), 1);
    }

    private function baseUnitPrice(float $lineUnitPrice, $item): float
    {
        return $lineUnitPrice / max((int) ($item->unit_multiplier ?? 1), 1);
    }

    private function effectivePurchaseUnitCost(Invoice $invoice, $item): float
    {
        $baseQuantity = $this->baseQuantity($item);

        if ($baseQuantity <= 0) {
            return 0.0;
        }

        $lineSubtotal = (float) $item->subtotal;
        $invoiceLineSubtotal = (float) $invoice->items->sum(fn ($invoiceItem) => (float) $invoiceItem->subtotal);
        $invoiceDiscountMultiplier = $invoiceLineSubtotal > 0
            ? (float) $invoice->total / $invoiceLineSubtotal
            : 1.0;

        $netLineCost = max($lineSubtotal * $invoiceDiscountMultiplier, 0);

        return (float) round($netLineCost / $baseQuantity, 4);
    }

    private function itemKey(string $itemType, int $itemId): string
    {
        return $itemType . ':' . $itemId;
    }

    private function syncProductPurchasePricesFromWeightedAverageBatches(): void
    {
        $weightedAveragePriceByItem = PurchaseBatch::query()
            ->get()
            ->groupBy(fn (PurchaseBatch $batch) => $this->itemKey($batch->item_type, (int) $batch->item_id))
            ->map(function (Collection $batches) {
                $availableBatches = $batches->filter(fn (PurchaseBatch $batch) => (int) $batch->remaining_quantity > 0);
                $pricedBatches = $availableBatches->isNotEmpty() ? $availableBatches : $batches;
                $quantityColumn = $availableBatches->isNotEmpty() ? 'remaining_quantity' : 'quantity';
                $totalQuantity = (int) $pricedBatches->sum(fn (PurchaseBatch $batch) => (int) $batch->{$quantityColumn});

                return [
                    'item_type' => $batches->first()->item_type,
                    'item_id' => (int) $batches->first()->item_id,
                    'purchase_price' => $totalQuantity > 0
                        ? (float) round(
                            $pricedBatches->sum(fn (PurchaseBatch $batch) => (int) $batch->{$quantityColumn} * (float) $batch->unit_cost) / $totalQuantity,
                            4
                        )
                        : 0.0,
                ];
            });

        foreach ($weightedAveragePriceByItem as $item) {
            $model = $item['item_type'] === 'book'
                ? Book::find((int) $item['item_id'])
                : Stationery::find((int) $item['item_id']);

            if (! $model) {
                continue;
            }

            $model->purchase_price = (float) $item['purchase_price'];
            $model->save();
        }
    }
}
