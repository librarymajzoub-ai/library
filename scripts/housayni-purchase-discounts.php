<?php

declare(strict_types=1);

use App\Models\Supplier;
use App\Services\InventoryCostingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const DISCOUNT_TARGETS = [
    'بركات' => 25.0,
    'antoine' => 18.0,
    'samir' => 20.0,
    'دار الفكر' => 20.0,
    'نيو لاين' => 22.0,
    'abjad' => 22.0,
    'sigma sami khoury' => 28.0,
    'دار المكتبة الأهلية' => 22.0,
    'spiral' => 22.0,
    'spectrum' => 18.0,
    'school press' => 18.0,
    'دار المشرق' => 18.0,
    'اسطفان' => 18.0,
    'stephan' => 18.0,
    'dar oun' => 22.0,
    'دار عون' => 22.0,
    'دار المفيد' => 22.0,
];

function usage(): never
{
    fwrite(STDERR, "Usage:\n");
    fwrite(STDERR, "  php scripts/housayni-purchase-discounts.php preview\n");
    fwrite(STDERR, "  php scripts/housayni-purchase-discounts.php apply [--snapshot=path]\n");
    fwrite(STDERR, "  php scripts/housayni-purchase-discounts.php rollback --snapshot=path\n");
    exit(1);
}

function normalizeName(?string $name): string
{
    $name = trim((string) $name);
    $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

    return mb_strtolower($name, 'UTF-8');
}

function targetDiscount(?string $subcategory): ?float
{
    $normalized = normalizeName($subcategory);

    return array_key_exists($normalized, DISCOUNT_TARGETS)
        ? DISCOUNT_TARGETS[$normalized]
        : null;
}

function resolveSupplier(): object
{
    $suppliers = DB::table('suppliers')
        ->whereIn(DB::raw('LOWER(name)'), ['housayni', 'housaymi'])
        ->get(['id', 'name']);

    if ($suppliers->count() !== 1) {
        throw new RuntimeException('Expected exactly one supplier named Housayni/Housaymi; found ' . $suppliers->count() . '.');
    }

    return $suppliers->first();
}

function collectionSubcategories(): array
{
    return DB::table('book_collection_items as bci')
        ->leftJoin('books as b', 'b.id', '=', 'bci.book_id')
        ->leftJoin('book_subcategories as bs', 'bs.id', '=', 'b.book_subcategory_id')
        ->groupBy('bci.book_collection_id')
        ->selectRaw('bci.book_collection_id, COUNT(*) component_count, SUM(CASE WHEN bs.name IS NULL THEN 1 ELSE 0 END) missing_count, COUNT(DISTINCT bs.name) category_count, MIN(bs.name) category_name')
        ->get()
        ->mapWithKeys(function (object $row): array {
            $isHomogeneous = (int) $row->component_count > 0
                && (int) $row->missing_count === 0
                && (int) $row->category_count === 1;

            return [(int) $row->book_collection_id => $isHomogeneous ? (string) $row->category_name : null];
        })
        ->all();
}

function buildPlan(object $supplier): array
{
    $collectionSubcategories = collectionSubcategories();
    $rows = DB::table('invoice_items as ii')
        ->join('invoices as i', 'i.id', '=', 'ii.invoice_id')
        ->leftJoin('books as b', function ($join): void {
            $join->on('b.id', '=', 'ii.item_id')->where('ii.item_type', '=', 'book');
        })
        ->leftJoin('book_subcategories as bs', 'bs.id', '=', 'b.book_subcategory_id')
        ->where('i.invoice_type', 'purchase')
        ->where('i.supplier_id', $supplier->id)
        ->orderBy('i.id')
        ->orderBy('ii.id')
        ->get([
            'i.id as invoice_id',
            'i.date as invoice_date',
            'i.discount as invoice_discount',
            'i.total as invoice_total',
            'i.paid as invoice_paid',
            'i.remaining as invoice_remaining',
            'i.updated_at as invoice_updated_at',
            'ii.id as invoice_item_id',
            'ii.item_type',
            'ii.item_id',
            'ii.quantity',
            'ii.purchase_price',
            'ii.discount as line_discount',
            'ii.subtotal as line_subtotal',
            'ii.updated_at as line_updated_at',
            'bs.name as book_subcategory',
        ]);

    $prepared = $rows->map(function (object $row) use ($collectionSubcategories): object {
        $subcategory = $row->item_type === 'book_collection'
            ? ($collectionSubcategories[(int) $row->item_id] ?? null)
            : $row->book_subcategory;
        $row->resolved_subcategory = $subcategory;
        $row->target_discount = targetDiscount($subcategory);

        return $row;
    });

    $matchedInvoiceIds = $prepared
        ->filter(fn (object $row): bool => $row->target_discount !== null)
        ->pluck('invoice_id')
        ->map(fn ($id): int => (int) $id)
        ->unique()
        ->values();

    $invoices = [];
    $categorySummary = [];
    $changedLineCount = 0;
    $bakedUnmappedLineCount = 0;

    foreach ($prepared->whereIn('invoice_id', $matchedInvoiceIds)->groupBy('invoice_id') as $invoiceId => $invoiceRows) {
        $first = $invoiceRows->first();
        $headerDiscount = (float) $first->invoice_discount;
        $plannedItems = [];
        $newLineTotal = 0.0;

        foreach ($invoiceRows as $row) {
            $oldLineDiscount = (float) $row->line_discount;
            $newLineDiscount = $oldLineDiscount;
            $reason = 'unchanged';

            if ($row->target_discount !== null) {
                $newLineDiscount = (float) $row->target_discount;
                $reason = 'subcategory_target';
                $key = (string) $row->resolved_subcategory;
                $categorySummary[$key] ??= [
                    'subcategory' => $key,
                    'target_discount' => $newLineDiscount,
                    'line_count' => 0,
                    'changed_line_count' => 0,
                    'quantity' => 0,
                ];
                $categorySummary[$key]['line_count']++;
                $categorySummary[$key]['quantity'] += (int) $row->quantity;
                if (abs($newLineDiscount - $oldLineDiscount) > 0.000001) {
                    $categorySummary[$key]['changed_line_count']++;
                }
            } elseif (abs($headerDiscount) > 0.000001) {
                // The header discount is removed on a mixed invoice. Preserve the
                // old effective price of unlisted subcategories at line level.
                $newLineDiscount = round(100 * (1 - ((1 - ($oldLineDiscount / 100)) * (1 - ($headerDiscount / 100)))), 2);
                $reason = 'preserve_unlisted_effective_discount';
                $bakedUnmappedLineCount++;
            }

            $newSubtotal = $reason === 'unchanged'
                ? (float) $row->line_subtotal
                : round(max((int) $row->quantity * (float) $row->purchase_price * (1 - ($newLineDiscount / 100)), 0), 3);
            $lineChanged = abs($newLineDiscount - $oldLineDiscount) > 0.000001
                || abs($newSubtotal - (float) $row->line_subtotal) > 0.0001;

            if ($lineChanged) {
                $changedLineCount++;
            }

            $newLineTotal += $newSubtotal;
            $plannedItems[] = [
                'id' => (int) $row->invoice_item_id,
                'item_type' => (string) $row->item_type,
                'item_id' => (int) $row->item_id,
                'resolved_subcategory' => $row->resolved_subcategory,
                'reason' => $reason,
                'old' => [
                    'discount' => $oldLineDiscount,
                    'subtotal' => (float) $row->line_subtotal,
                    'updated_at' => $row->line_updated_at,
                ],
                'new' => [
                    'discount' => $newLineDiscount,
                    'subtotal' => $newSubtotal,
                ],
                'changed' => $lineChanged,
            ];
        }

        $newTotal = round($newLineTotal, 3);
        $newRemaining = round($newTotal - (float) $first->invoice_paid, 3);
        $invoices[] = [
            'id' => (int) $invoiceId,
            'date' => $first->invoice_date,
            'old' => [
                'discount' => $headerDiscount,
                'total' => (float) $first->invoice_total,
                'remaining' => (float) $first->invoice_remaining,
                'updated_at' => $first->invoice_updated_at,
            ],
            'new' => [
                'discount' => 0.0,
                'total' => $newTotal,
                'remaining' => $newRemaining,
            ],
            'items' => $plannedItems,
        ];
    }

    ksort($categorySummary, SORT_NATURAL | SORT_FLAG_CASE);

    return [
        'supplier' => ['id' => (int) $supplier->id, 'name' => (string) $supplier->name],
        'mapping' => DISCOUNT_TARGETS,
        'summary' => [
            'invoice_count' => count($invoices),
            'line_count_in_affected_invoices' => array_sum(array_map(fn (array $invoice): int => count($invoice['items']), $invoices)),
            'changed_line_count' => $changedLineCount,
            'baked_unmapped_line_count' => $bakedUnmappedLineCount,
            'old_invoice_total' => round(array_sum(array_map(fn (array $invoice): float => $invoice['old']['total'], $invoices)), 3),
            'new_invoice_total' => round(array_sum(array_map(fn (array $invoice): float => $invoice['new']['total'], $invoices)), 3),
        ],
        'categories' => array_values($categorySummary),
        'invoices' => $invoices,
    ];
}

function assertClose(float $actual, float $expected, string $label, float $epsilon = 0.0001): void
{
    if (abs($actual - $expected) > $epsilon) {
        throw new RuntimeException("Concurrent change detected for {$label}: expected {$expected}, found {$actual}.");
    }
}

function applyPlan(array $plan): void
{
    DB::transaction(function () use ($plan): void {
        foreach ($plan['invoices'] as $invoice) {
            $currentInvoice = DB::table('invoices')->where('id', $invoice['id'])->lockForUpdate()->first();
            if (! $currentInvoice) {
                throw new RuntimeException("Invoice {$invoice['id']} no longer exists.");
            }

            assertClose((float) $currentInvoice->discount, (float) $invoice['old']['discount'], "invoice {$invoice['id']} discount");
            assertClose((float) $currentInvoice->total, (float) $invoice['old']['total'], "invoice {$invoice['id']} total");
            assertClose((float) $currentInvoice->remaining, (float) $invoice['old']['remaining'], "invoice {$invoice['id']} remaining");

            foreach ($invoice['items'] as $item) {
                if (! $item['changed']) {
                    continue;
                }

                $currentItem = DB::table('invoice_items')->where('id', $item['id'])->lockForUpdate()->first();
                if (! $currentItem) {
                    throw new RuntimeException("Invoice item {$item['id']} no longer exists.");
                }
                assertClose((float) $currentItem->discount, (float) $item['old']['discount'], "invoice item {$item['id']} discount");
                assertClose((float) $currentItem->subtotal, (float) $item['old']['subtotal'], "invoice item {$item['id']} subtotal");

                DB::table('invoice_items')->where('id', $item['id'])->update([
                    'discount' => $item['new']['discount'],
                    'subtotal' => $item['new']['subtotal'],
                    'updated_at' => now(),
                ]);
            }

            DB::table('invoices')->where('id', $invoice['id'])->update([
                'discount' => $invoice['new']['discount'],
                'total' => $invoice['new']['total'],
                'remaining' => $invoice['new']['remaining'],
                'updated_at' => now(),
            ]);
        }
    }, 5);
}

function rollbackPlan(array $plan): void
{
    DB::transaction(function () use ($plan): void {
        foreach ($plan['invoices'] as $invoice) {
            $currentInvoice = DB::table('invoices')->where('id', $invoice['id'])->lockForUpdate()->first();
            if (! $currentInvoice) {
                throw new RuntimeException("Invoice {$invoice['id']} no longer exists.");
            }

            assertClose((float) $currentInvoice->discount, (float) $invoice['new']['discount'], "invoice {$invoice['id']} discount");
            assertClose((float) $currentInvoice->total, (float) $invoice['new']['total'], "invoice {$invoice['id']} total");
            assertClose((float) $currentInvoice->remaining, (float) $invoice['new']['remaining'], "invoice {$invoice['id']} remaining");

            foreach ($invoice['items'] as $item) {
                if (! $item['changed']) {
                    continue;
                }

                $currentItem = DB::table('invoice_items')->where('id', $item['id'])->lockForUpdate()->first();
                if (! $currentItem) {
                    throw new RuntimeException("Invoice item {$item['id']} no longer exists.");
                }
                assertClose((float) $currentItem->discount, (float) $item['new']['discount'], "invoice item {$item['id']} discount");
                assertClose((float) $currentItem->subtotal, (float) $item['new']['subtotal'], "invoice item {$item['id']} subtotal");

                DB::table('invoice_items')->where('id', $item['id'])->update([
                    'discount' => $item['old']['discount'],
                    'subtotal' => $item['old']['subtotal'],
                    'updated_at' => $item['old']['updated_at'],
                ]);
            }

            DB::table('invoices')->where('id', $invoice['id'])->update([
                'discount' => $invoice['old']['discount'],
                'total' => $invoice['old']['total'],
                'remaining' => $invoice['old']['remaining'],
                'updated_at' => $invoice['old']['updated_at'],
            ]);
        }
    }, 5);
}

function refreshDerivedData(int $supplierId): void
{
    app(InventoryCostingService::class)->rebuild();
    Supplier::syncCreditBalance($supplierId);
}

function printPlan(array $plan): void
{
    echo json_encode([
        'supplier' => $plan['supplier'],
        'summary' => $plan['summary'],
        'categories' => $plan['categories'],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
}

$mode = $argv[1] ?? null;
if (! in_array($mode, ['preview', 'apply', 'rollback'], true)) {
    usage();
}

$options = [];
foreach (array_slice($argv, 2) as $argument) {
    if (str_starts_with($argument, '--snapshot=')) {
        $options['snapshot'] = substr($argument, strlen('--snapshot='));
        continue;
    }

    throw new RuntimeException("Unknown argument: {$argument}");
}

try {
    if ($mode === 'rollback') {
        $snapshotPath = $options['snapshot'] ?? null;
        if (! is_string($snapshotPath) || $snapshotPath === '' || ! is_file($snapshotPath)) {
            throw new RuntimeException('Rollback requires --snapshot=path to an existing JSON snapshot.');
        }

        $plan = json_decode((string) file_get_contents($snapshotPath), true, 512, JSON_THROW_ON_ERROR);
        rollbackPlan($plan);
        refreshDerivedData((int) $plan['supplier']['id']);
        echo "Rollback completed from {$snapshotPath}.\n";
        exit(0);
    }

    $supplier = resolveSupplier();
    $plan = buildPlan($supplier);
    printPlan($plan);

    if ($mode === 'preview') {
        exit(0);
    }

    $snapshotPath = $options['snapshot'] ?? (__DIR__ . '/../backups/database/housayni-discounts-' . now()->format('Ymd-His') . '.json');
    $snapshotDirectory = dirname($snapshotPath);
    if (! is_dir($snapshotDirectory) && ! mkdir($snapshotDirectory, 0775, true) && ! is_dir($snapshotDirectory)) {
        throw new RuntimeException("Could not create snapshot directory {$snapshotDirectory}.");
    }

    $plan['created_at'] = now()->toIso8601String();
    $encodedPlan = json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($snapshotPath, $encodedPlan . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException("Could not write snapshot {$snapshotPath}.");
    }

    applyPlan($plan);
    refreshDerivedData((int) $supplier->id);

    $verification = buildPlan($supplier);
    if ((int) $verification['summary']['changed_line_count'] !== 0) {
        throw new RuntimeException('Post-apply verification found remaining line changes. Use the snapshot to roll back.');
    }

    echo "Applied successfully. Snapshot: {$snapshotPath}\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'ERROR: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
