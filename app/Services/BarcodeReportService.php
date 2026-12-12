<?php

namespace App\Services;

use App\Models\Book;
use App\Models\InvoiceItem;
use App\Models\PurchaseBatch;
use App\Models\SaleAllocation;
use App\Models\Stationery;
use App\Models\Supplier;
use Illuminate\Support\Collection;

class BarcodeReportService
{
    public function calculate(?string $barcode, ?string $from = null, ?string $to = null): ?array
    {
        $barcode = trim((string) $barcode);

        if ($barcode === '') {
            return null;
        }

        $book = Book::query()->with('subcategory')->where('code', $barcode)->first();
        $itemType = $book ? 'book' : 'stationery';
        $product = $book ?? Stationery::query()->with('subcategory')->where('code', $barcode)->first();

        if (! $product) {
            return ['barcode' => $barcode, 'not_found' => true];
        }

        $rows = collect();
        $ensure = function (?int $supplierId) use (&$rows): array {
            $key = $supplierId ?: 0;

            return $rows->get($key, [
                'supplier_id' => $supplierId,
                'supplier' => $supplierId ? null : 'Unassigned',
                'purchased_quantity' => 0,
                'returned_quantity' => 0,
                'net_purchased_quantity' => 0,
                'purchase_amount' => 0.0,
                'sold_quantity' => 0,
                'sales_amount' => 0.0,
                'cost_amount' => 0.0,
                'net_profit' => 0.0,
                'fifo_remaining_quantity' => 0,
                'fifo_remaining_value' => 0.0,
            ]);
        };

        $purchaseItems = InvoiceItem::query()
            ->with('invoice.items')
            ->where('item_type', $itemType)
            ->where('item_id', $product->id)
            ->whereHas('invoice', fn ($query) => $query
                ->whereIn('invoice_type', ['purchase', 'purchase_return'])
                ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('date', '<=', $to)))
            ->get();

        foreach ($purchaseItems as $item) {
            $invoice = $item->invoice;
            $supplierId = $invoice?->supplier_id ? (int) $invoice->supplier_id : null;
            $row = $ensure($supplierId);
            $quantity = $this->baseQuantity($item);
            $lineTotal = $this->purchaseLineTotal($item, $invoice?->items ?? collect(), (float) ($invoice?->total ?? 0));

            if ($invoice?->invoice_type === 'purchase') {
                $row['purchased_quantity'] += $quantity;
                $row['purchase_amount'] += $lineTotal;
            } else {
                $row['returned_quantity'] += $quantity;
                $row['purchase_amount'] -= $lineTotal;
            }

            $row['net_purchased_quantity'] = $row['purchased_quantity'] - $row['returned_quantity'];
            $rows->put($supplierId ?: 0, $row);
        }

        $allocations = SaleAllocation::query()
            ->with('invoice.items')
            ->where('item_type', $itemType)
            ->where('item_id', $product->id)
            ->when($from, fn ($q) => $q->whereDate('allocation_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('allocation_date', '<=', $to))
            ->get();

        foreach ($allocations as $allocation) {
            $supplierId = $allocation->supplier_id ? (int) $allocation->supplier_id : null;
            $row = $ensure($supplierId);
            $quantity = (int) $allocation->quantity;
            $invoice = $allocation->invoice;
            $line = $invoice?->items->firstWhere('id', $allocation->invoice_item_id);
            $grossLine = $line
                ? (float) $line->quantity * (float) ($line->sale_price ?? 0)
                : 0.0;
            $lineDiscountMultiplier = $grossLine > 0
                ? max((float) $line->subtotal, 0) / $grossLine
                : 1.0;
            $invoiceLineSubtotal = (float) ($invoice?->items->sum(fn ($item) => (float) $item->subtotal) ?? 0);
            $invoiceDiscountMultiplier = $invoiceLineSubtotal > 0
                ? (float) $invoice->total / $invoiceLineSubtotal
                : 1.0;

            $row['sold_quantity'] += $quantity;
            $row['sales_amount'] += $quantity
                * (float) $allocation->sale_unit_price
                * $lineDiscountMultiplier
                * $invoiceDiscountMultiplier;
            $row['cost_amount'] += $quantity * (float) $allocation->purchase_unit_cost;
            $row['net_profit'] = $row['sales_amount'] - $row['cost_amount'];
            $rows->put($supplierId ?: 0, $row);
        }

        PurchaseBatch::query()
            ->where('item_type', $itemType)
            ->where('item_id', $product->id)
            ->get()
            ->groupBy(fn (PurchaseBatch $batch) => $batch->supplier_id ?: 0)
            ->each(function (Collection $batches, $supplierId) use (&$rows, $ensure): void {
                $row = $ensure($supplierId ? (int) $supplierId : null);
                $row['fifo_remaining_quantity'] += (int) $batches->sum('remaining_quantity');
                $row['fifo_remaining_value'] += (float) $batches->sum(fn (PurchaseBatch $batch) => $batch->remaining_quantity * $batch->unit_cost);
                $rows->put($supplierId, $row);
            });

        $supplierNames = Supplier::query()
            ->whereIn('id', $rows->pluck('supplier_id')->filter()->unique())
            ->pluck('name', 'id');

        $suppliers = $rows->map(function (array $row) use ($supplierNames) {
            $row['supplier'] ??= $supplierNames->get($row['supplier_id'], 'Unknown supplier');

            return (object) $row;
        })->sortBy('supplier')->values();

        return [
            'not_found' => false,
            'barcode' => $barcode,
            'item_type' => $itemType,
            'item_id' => (int) $product->id,
            'name' => $itemType === 'book' ? $product->title : $product->name,
            'subcategory' => $product->subcategory?->name ?? 'Uncategorized',
            'sale_price' => (float) ($product->sale_price ?? 0),
            'current_stock' => (int) ($product->quantity ?? 0),
            'suppliers' => $suppliers,
            'totals' => [
                'purchased_quantity' => (int) $suppliers->sum('purchased_quantity'),
                'returned_quantity' => (int) $suppliers->sum('returned_quantity'),
                'net_purchased_quantity' => (int) $suppliers->sum('net_purchased_quantity'),
                'purchase_amount' => (float) $suppliers->sum('purchase_amount'),
                'sold_quantity' => (int) $suppliers->sum('sold_quantity'),
                'sales_amount' => (float) $suppliers->sum('sales_amount'),
                'cost_amount' => (float) $suppliers->sum('cost_amount'),
                'net_profit' => (float) $suppliers->sum('net_profit'),
                'fifo_remaining_quantity' => (int) $suppliers->sum('fifo_remaining_quantity'),
                'fifo_remaining_value' => (float) $suppliers->sum('fifo_remaining_value'),
            ],
            'movement_scope' => $from || $to ? 'selected period' : 'all dates',
        ];
    }

    private function baseQuantity(InvoiceItem $item): int
    {
        return (int) ($item->base_quantity ?: ($item->quantity * max((int) ($item->unit_multiplier ?? 1), 1)));
    }

    private function purchaseLineTotal(InvoiceItem $item, Collection $invoiceItems, float $invoiceTotal): float
    {
        $lineSubtotal = $this->purchaseSubtotal($item);
        $invoiceSubtotal = (float) $invoiceItems->sum(fn (InvoiceItem $line) => $this->purchaseSubtotal($line));

        return $invoiceSubtotal > 0 ? $lineSubtotal * ($invoiceTotal / $invoiceSubtotal) : $lineSubtotal;
    }

    private function purchaseSubtotal(InvoiceItem $item): float
    {
        $subtotal = (float) $item->subtotal;

        if ($subtotal > 0 || (int) $item->quantity <= 0) {
            return $subtotal;
        }

        return (float) round(
            (int) $item->quantity * (float) ($item->purchase_price ?? 0) * (1 - ((float) ($item->discount ?? 0) / 100)),
            3
        );
    }
}
