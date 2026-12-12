<?php

namespace App\Services;

use App\Models\CashboxTransaction;
use App\Models\Invoice;
use App\Models\SupplierDiscountAdjustment;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\Process\Process;

class ReceiptPrinterService
{
    public function availablePrinters(): array
    {
        return collect(config('printer.receipt.devices', []))
            ->filter(fn (array $printer) => (bool) ($printer['enabled'] ?? true))
            ->all();
    }

    public function printInvoice(Invoice $invoice, ?string $printerKey = null): string
    {
        if (! config('printer.receipt.enabled')) {
            throw new RuntimeException('Receipt printing is disabled.');
        }

        $printer = $this->resolvePrinter($printerKey);
        $payload = $this->initializePrinter();
        $payload .= $this->formatInvoice($invoice, $this->invoiceLayoutWidth());
        $payload .= $this->cutPaper();

        match ($printer['transport'] ?? 'network') {
            'windows_raw' => $this->printToWindowsRawPrinter($payload, (string) $printer['windows_name'], 'Invoice #' . $invoice->id),
            'network' => $this->printToNetworkPrinter($payload),
            default => throw new RuntimeException("Unsupported printer transport '{$printer['transport']}'."),
        };

        return (string) ($printer['label'] ?? $printer['windows_name'] ?? config('printer.receipt.name'));
    }

    public function printInvoiceToAll(Invoice $invoice): array
    {
        if (! config('printer.receipt.enabled')) {
            throw new RuntimeException('Receipt printing is disabled.');
        }

        $printerKeys = array_keys($this->availablePrinters());

        if (empty($printerKeys)) {
            throw new RuntimeException('No receipt printers are enabled.');
        }

        return collect($printerKeys)
            ->map(fn (string $printerKey) => $this->printInvoice($invoice, $printerKey))
            ->all();
    }

    private function resolvePrinter(?string $printerKey): array
    {
        $printers = config('printer.receipt.devices', []);
        $printerKey = $printerKey ?: (string) config('printer.receipt.default', 'xp');

        if (isset($printers[$printerKey]) && (bool) ($printers[$printerKey]['enabled'] ?? true)) {
            return $printers[$printerKey];
        }

        if (empty($printers)) {
            return [
                'label' => config('printer.receipt.name'),
                'transport' => 'network',
                'paper_width' => config('printer.receipt.paper_width', 32),
            ];
        }

        throw new RuntimeException("Receipt printer '{$printerKey}' is not configured or is disabled.");
    }

    private function printToNetworkPrinter(string $payload): void
    {
        $host = (string) config('printer.receipt.host');
        $port = (int) config('printer.receipt.port');
        $timeout = (float) config('printer.receipt.timeout', 3.0);

        $socket = @fsockopen($host, $port, $errorNumber, $errorMessage, $timeout);

        if (! is_resource($socket)) {
            throw new RuntimeException("Unable to connect to printer {$host}:{$port}. {$errorMessage}");
        }

        stream_set_timeout($socket, (int) ceil($timeout));

        fwrite($socket, $payload);
        fclose($socket);
    }

    private function invoiceLayoutWidth(): int
    {
        return max((int) config('printer.receipt.devices.xp.paper_width', config('printer.receipt.paper_width', 48)), 24);
    }

    private function printToWindowsRawPrinter(string $payload, string $printerName, string $documentName): void
    {
        $scriptPath = base_path('scripts/print-raw-windows.ps1');

        if (! is_file($scriptPath)) {
            throw new RuntimeException("Windows print helper was not found at {$scriptPath}.");
        }

        $jobDirectory = storage_path('app/private/print-jobs');
        if (! is_dir($jobDirectory) && ! mkdir($jobDirectory, 0775, true) && ! is_dir($jobDirectory)) {
            throw new RuntimeException("Unable to create print job directory {$jobDirectory}.");
        }

        $payloadPath = $jobDirectory . DIRECTORY_SEPARATOR . 'receipt-' . uniqid('', true) . '.bin';
        file_put_contents($payloadPath, $payload);

        try {
            $process = new Process([
                'powershell.exe',
                '-NoProfile',
                '-ExecutionPolicy',
                'Bypass',
                '-File',
                $scriptPath,
                '-PrinterName',
                $printerName,
                '-PayloadPath',
                $payloadPath,
                '-DocumentName',
                $documentName,
            ]);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                $error = trim($process->getErrorOutput() ?: $process->getOutput());
                throw new RuntimeException($error ?: "Windows raw print failed for {$printerName}.");
            }
        } finally {
            @unlink($payloadPath);
        }
    }

    private function formatInvoice(Invoice $invoice, ?int $paperWidth = null): string
    {
        $invoice->loadMissing('items.actualItem', 'customer', 'supplier', 'user');

        $width = max((int) ($paperWidth ?? config('printer.receipt.paper_width', 32)), 24);
        $grossTotal = (float) $invoice->gross_total;
        $subtotal = (float) $invoice->line_subtotal;
        $itemDiscountAmount = (float) $invoice->item_discount_amount;
        $invoiceDiscountAmount = (float) $invoice->invoice_level_discount_amount;
        $exchangeRate = (float) ($invoice->exchange_rate ?: 1);
        $subtotalLbp = $subtotal * $exchangeRate;
        $totalLbp = (float) $invoice->total * $exchangeRate;
        $paidLbp = (float) $invoice->paid * $exchangeRate;
        $balanceLbp = (float) $invoice->remaining * $exchangeRate;
        $lines = [];

        $lines[] = $this->center('MAJZOUB', $width);
        $lines[] = $this->center('Library & Stationery', $width);
        $lines[] = $this->center('Invoice #' . $invoice->id, $width);
        $lines[] = $this->center(now()->format('Y-m-d H:i'), $width);
        $lines[] = str_repeat('-', $width);
        $lines[] = $this->fit('Cashier', $invoice->user?->name ?? 'Unknown', $width);

        if ($invoice->customer) {
            $customerBalanceSummary = $this->formatCustomerBalanceSummary(
                $this->calculateCustomerOutstandingBalance((int) $invoice->customer->id)
            );

            $lines[] = $this->fit(
                $customerBalanceSummary['label'],
                number_format($customerBalanceSummary['amount'], 3),
                $width
            );
        }

        if ($invoice->supplier) {
            $supplierBalanceSummary = $this->formatSupplierBalanceSummary(
                $this->calculateSupplierOutstandingBalance((int) $invoice->supplier->id)
            );

            $lines[] = $this->fit(
                $supplierBalanceSummary['label'],
                number_format($supplierBalanceSummary['amount'], 3),
                $width
            );
        }

        $lines[] = str_repeat('-', $width);

        foreach ($invoice->items as $item) {
            $name = $item->actualItem->name ?? $item->actualItem->title ?? 'Item';
            $unitPrice = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true)
                ? (float) ($item->purchase_price ?? 0)
                : (float) ($item->sale_price ?? 0);
            $lines[] = $this->truncate($name, $width);
            $lines[] = $this->fit(
                sprintf('%s x %s', (int) $item->quantity, number_format($unitPrice, 3)),
                number_format((float) $item->subtotal, 3),
                $width
            );

            if ($item->item_type === 'book') {
                $schools = $item->actualItem?->school_names ?? [];
                $grades = $item->actualItem?->grade_names ?? [];
                $education = collect([
                    $schools ? 'Schools: ' . implode(', ', $schools) : null,
                    $grades ? 'Classes: ' . implode(', ', $grades) : null,
                ])->filter()->implode(' | ');

                if ($education !== '') {
                    $lines[] = $this->truncate($education, $width);
                }
            }

            if ((float) ($item->discount ?? 0) > 0) {
                $lineDiscountAmount = round(((int) $item->quantity * $unitPrice) * ((float) $item->discount / 100), 3);
                $lines[] = $this->fit('Item Discount', number_format((float) $item->discount, 2) . '%', $width);
                $lines[] = $this->fit('Discount Value', '-' . number_format($lineDiscountAmount, 3), $width);
            }
        }

        $lines[] = str_repeat('-', $width);
        if ($itemDiscountAmount > 0) {
            $lines[] = $this->fit('Gross USD', number_format($grossTotal, 3), $width);
            $lines[] = $this->fit('Item Discounts', '-' . number_format($itemDiscountAmount, 3), $width);
        }
        $lines[] = $this->fit('Subtotal USD', number_format($subtotal, 3), $width);
        $lines[] = $this->fit('Subtotal LBP', number_format($subtotalLbp, 3), $width);

        if ($invoiceDiscountAmount > 0) {
            $lines[] = $this->fit(
                'Discount (' . rtrim(rtrim(number_format((float) $invoice->discount, 2), '0'), '.') . '%)',
                '-' . number_format($invoiceDiscountAmount, 3),
                $width
            );
        }

        $lines[] = str_repeat('=', $width);
        $lines[] = $this->fit('TOTAL USD', number_format((float) $invoice->total, 3) . ' USD', $width);
        $lines[] = $this->fit('TOTAL LBP', number_format($totalLbp, 3) . ' LBP', $width);
        $lines[] = str_repeat('-', $width);
        $lines[] = $this->fit('Paid USD', number_format((float) $invoice->paid, 3), $width);
        $lines[] = $this->fit('Paid LBP', number_format($paidLbp, 3), $width);
        $lines[] = $this->fit('Balance USD', number_format((float) $invoice->remaining, 3), $width);
        $lines[] = $this->fit('Balance LBP', number_format($balanceLbp, 3), $width);
        $lines[] = str_repeat('-', $width);
        $lines[] = $this->center('--- THANK YOU ---', $width);
        $lines[] = $this->center('Visit Again', $width);
        $lines[] = '';
        $lines[] = '';

        return implode("\n", $lines) . "\n";
    }

    private function initializePrinter(): string
    {
        return "\x1B\x40";
    }

    private function cutPaper(): string
    {
        return "\n\n\n\x1D\x56\x00";
    }

    private function fit(string $left, string $right, int $width): string
    {
        $left = $this->sanitize($left);
        $right = $this->sanitize($right);

        $available = max($width - strlen($right) - 1, 1);
        $left = $this->truncate($left, $available);

        return str_pad($left, $width - strlen($right), ' ') . $right;
    }

    private function center(string $value, int $width): string
    {
        $value = $this->sanitize($value);
        $value = $this->truncate($value, $width);

        $padding = max($width - strlen($value), 0);
        $left = intdiv($padding, 2);
        $right = $padding - $left;

        return str_repeat(' ', $left) . $value . str_repeat(' ', $right);
    }

    private function truncate(string $value, int $width): string
    {
        $value = $this->sanitize($value);

        if (strlen($value) <= $width) {
            return $value;
        }

        return substr($value, 0, max($width - 1, 1));
    }

    private function sanitize(string $value): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $value = $converted !== false ? $converted : $value;
        $value = preg_replace('/[^\x20-\x7E]/', '', $value) ?? '';

        return trim($value);
    }

    private function calculateSupplierOutstandingBalance(int $supplierId): float
    {
        $invoiceBalance = (float) Invoice::query()
            ->where('supplier_id', $supplierId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoice_type = 'purchase' THEN remaining
                        WHEN invoice_type = 'purchase_return' THEN -remaining
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $adjustmentCredits = Schema::hasTable('supplier_discount_adjustments')
            ? (float) SupplierDiscountAdjustment::query()
                ->where('supplier_id', $supplierId)
                ->sum('total_amount')
            : 0.0;

        $directCashSettlements = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('supplier_id', $supplierId)
            ->get()
            ->sum(function (CashboxTransaction $tx) {
                $normalizedAmount = (float) ($tx->amount_usd ?? $tx->amount ?? 0);

                return $tx->type === 'expense' ? $normalizedAmount : -$normalizedAmount;
            });

        $manualBalanceChange = Schema::hasTable('supplier_balance_adjustments')
            ? (float) \App\Models\SupplierBalanceAdjustment::query()
                ->where('supplier_id', $supplierId)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
                ->value('balance')
            : 0.0;

        return $invoiceBalance - $adjustmentCredits - $directCashSettlements + $manualBalanceChange;
    }

    private function calculateCustomerOutstandingBalance(int $customerId): float
    {
        $invoiceBalance = (float) Invoice::query()
            ->where('customer_id', $customerId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoice_type = 'sale' THEN remaining
                        WHEN invoice_type = 'sale_return' THEN -remaining
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $directCashBalance = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('customer_id', $customerId)
            ->where('type', 'income')
            ->get()
            ->sum(function (CashboxTransaction $tx) {
                $normalizedAmount = (float) ($tx->amount_usd ?? $tx->amount ?? 0);

                return $tx->type === 'income' ? $normalizedAmount : -$normalizedAmount;
            });

        $manualBalanceChange = Schema::hasTable('customer_balance_adjustments')
            ? (float) \App\Models\CustomerBalanceAdjustment::query()
                ->where('customer_id', $customerId)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
                ->value('balance')
            : 0.0;

        return $invoiceBalance - $directCashBalance + $manualBalanceChange;
    }

    private function formatSupplierBalanceSummary(float $balance): array
    {
        return [
            'label' => $balance < 0 ? 'Supp. Owes Us' : 'Supplier Cr.',
            'amount' => abs($balance),
        ];
    }

    private function formatCustomerBalanceSummary(float $balance): array
    {
        return [
            'label' => $balance < 0 ? 'Customer Cr.' : 'Customer Bal.',
            'amount' => abs($balance),
        ];
    }
}
