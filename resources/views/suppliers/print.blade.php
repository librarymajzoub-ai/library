<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    @php
        $purchaseInvoices = $supplier->invoices ?? collect();
        $transactions = $supplier->cashTransactions ?? collect();
        $discountAdjustments = $supplier->discountAdjustments ?? collect();
        $invoiceRecords = collect();

        foreach ($purchaseInvoices as $invoice) {
            $invoiceRecords->push((object) [
                'id' => $invoice->id,
                'type' => $invoice->invoice_type,
                'description' => $invoice->invoice_type === 'purchase' ? 'Purchase Invoice' : 'Purchase Return',
                'amount' => $invoice->invoice_type === 'purchase' ? (float) $invoice->total : -(float) $invoice->total,
                'paid' => $invoice->invoice_type === 'purchase' ? (float) $invoice->paid : -(float) $invoice->paid,
                'remaining' => $invoice->invoice_type === 'purchase' ? (float) $invoice->remaining : -(float) $invoice->remaining,
                'date' => $invoice->date ?? $invoice->created_at,
            ]);
        }

        $invoiceRecords = $invoiceRecords->sortByDesc('date')->values();
        $invoiceTotals = [
            'amount' => $invoiceRecords->sum('amount'),
            'paid' => $invoiceRecords->sum('paid'),
            'remaining' => $invoiceRecords->sum('remaining'),
        ];
        $adjustmentTotal = (float) $discountAdjustments->sum('total_amount');
        $transactionTotal = $transactions->sum(function ($transaction) {
            return $transaction->type === 'expense'
                ? (float) $transaction->amount
                : -(float) $transaction->amount;
        });
    @endphp
    <style>
        @page { size:A4; margin:12mm; }
        * { box-sizing:border-box; }
        body { margin:0; padding:18px; background:#f3f4f6; font-family:Arial,Helvetica,sans-serif; font-size:9pt; color:#000; }
        .report-container { width:min(100%,186mm); min-height:270mm; margin:auto; padding:8mm 7mm; background:#fff; border:1px solid #d8d8d8; }
        .company { min-height:30mm; }.company h1 { margin:0 0 1mm; font-size:20pt; letter-spacing:.2mm; }
        .report-information { display:grid; grid-template-columns:1.1fr .9fr; gap:12mm; padding:2.5mm 1.5mm 2mm; border-top:.25mm solid #777; border-bottom:.25mm solid #777; }
        .details { display:grid; grid-template-columns:25mm 1fr; row-gap:2.4mm; margin:0; line-height:1.1; }.details dt,.details dd { margin:0; }.details dt { font-weight:700; }.details dd { overflow-wrap:anywhere; }.document-details { border:.25mm solid #777; padding:2.5mm 2mm; }
        .meta-info { margin-bottom:20px; display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; font-weight:bold; }
        table { width:100%; border-collapse:collapse; margin:2mm 0 5mm; table-layout:auto; } thead { display:table-header-group; } tr { break-inside:avoid; page-break-inside:avoid; }
        th, td { border:1px solid #444; padding:1.2mm 1.4mm; text-align:left; font-size:7.5pt; line-height:1.15; } th { background:#fff; text-transform:uppercase; font-size:7.2pt; }
        .summary-table td { font-weight:bold; font-size:14px; }
        .highlight { background-color:#f1f8ff; }
        h3 { margin:5mm 0 1.5mm; padding-bottom:1mm; border-bottom:.4mm solid #000; font-size:11pt; text-transform:uppercase; }
        .badge-purchase { background-color:#d1fae5; color:#065f46; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:bold; }
        .badge-return { background-color:#fef3c7; color:#92400e; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:bold; }
        .badge-transaction { background-color:#e2e8f0; color:#334155; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:bold; }
        .text-end { text-align:right; }
        .text-center { text-align:center; }
        .footer { margin-top:8mm; text-align:center; font-size:8pt; color:#555; border-top:1px solid #aaa; padding-top:2mm; }
        @media print { body { padding:0; background:#fff; } .report-container { width:100%; min-height:0; padding:0; border:0; } }
    </style>
</head>
<body onload="window.print()">

<div class="report-container">

    <section class="company"><h1>MAJZOUB</h1><div>Library &amp; Stationery</div></section>
    <section class="report-information">
        <dl class="details"><dt>Supplier :</dt><dd><strong>{{ strtoupper($supplier->name) }}</strong></dd><dt>Tel :</dt><dd>{{ $supplier->phone ?: '-' }}</dd><dt>Address :</dt><dd>{{ $supplier->address ?: '-' }}</dd><dt>Email :</dt><dd>{{ $supplier->email ?: '-' }}</dd></dl>
        <dl class="details document-details"><dt>Report</dt><dd><strong>{{ $printSections === ['balance_activity'] ? 'Account Statement' : 'Supplier Financial' }}</strong></dd><dt>Supplier ID</dt><dd>#{{ $supplier->id }}</dd><dt>Period</dt><dd>{{ $from ?: 'Beginning' }} — {{ $to ?: 'Today' }}</dd><dt>Generated</dt><dd id="current-time"></dd></dl>
    </section>

    @if(in_array('summary', $printSections, true))
    <h3>Summary</h3>
    <table class="summary-table">
        <tr>
            <th>Phone</th>
            <td>{{ $supplier->phone ?: '-' }}</td>
            <th>Email</th>
            <td>{{ $supplier->email ?: '-' }}</td>
        </tr>
        <tr>
            <th>Address</th>
            <td colspan="3">{{ $supplier->address ?: '-' }}</td>
        </tr>
        <tr>
            <th>Total Purchases</th>
            <td class="highlight">${{ number_format($summary['total_purchases'] ?? 0, 3) }}</td>
            <th>Invoice Paid</th>
            <td>${{ number_format($summary['invoice_paid'] ?? 0, 3) }}</td>
        </tr>
        <tr>
            <th>Direct Cash</th>
            <td>${{ number_format($summary['direct_cash'] ?? 0, 3) }}</td>
            <th>Net Cash To Supplier</th>
            <td>${{ number_format($summary['net_paid'] ?? 0, 3) }}</td>
        </tr>
        <tr>
            <th>Supplier Rebates</th>
            <td>${{ number_format($adjustmentTotal, 3) }}</td>
            <th>Net Balance Change From Cashbox</th>
            <td>${{ number_format($summary['direct_balance_change'] ?? 0, 3) }}</td>
        </tr>
        <tr>
            <th>Filtered Credit Impact</th>
            <td>${{ number_format($summary['adjustment_credits'] ?? 0, 3) }}</td>
            <th></th>
            <td></td>
        </tr>
        <tr style="border-top:2px solid #000;">
            <th>Outstanding Balance</th>
            <td class="highlight">${{ number_format($summary['balance'] ?? 0, 3) }}</td>
            <th>Current Credit Balance</th>
            <td>${{ number_format($supplier->credit_balance ?? 0, 3) }}</td>
        </tr>
    </table>
    @endif

    @if(in_array('balance_activity', $printSections, true))
        @include('partials.account-statement')
    @endif

    @if(in_array('invoices', $printSections, true))
    <h3>Purchase Invoices</h3>
    @if($invoiceRecords->isEmpty())
        <p>No purchase invoices or purchase returns were found for this supplier.</p>
    @else
        <table>
            <thead>
                <tr style="background-color:#eee">
                    <th>ID</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Paid</th>
                    <th class="text-end">Remaining</th>
                    <th class="text-center">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoiceRecords as $record)
                    <tr>
                        <td>#{{ $record->id }}</td>
                        <td>
                            <span class="{{ $record->type === 'purchase' ? 'badge-purchase' : 'badge-return' }}">
                                {{ ucfirst(str_replace('_', ' ', $record->type)) }}
                            </span>
                        </td>
                        <td>{{ $record->description }}</td>
                        <td class="text-end">${{ number_format($record->amount, 3) }}</td>
                        <td class="text-end">${{ number_format($record->paid, 3) }}</td>
                        <td class="text-end">${{ number_format($record->remaining, 3) }}</td>
                        <td class="text-center">{{ optional($record->date)->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
                <tr>
                    <th colspan="3">Totals</th>
                    <th class="text-end">${{ number_format($invoiceTotals['amount'], 3) }}</th>
                    <th class="text-end">${{ number_format($invoiceTotals['paid'], 3) }}</th>
                    <th class="text-end">${{ number_format($invoiceTotals['remaining'], 3) }}</th>
                    <th>-</th>
                </tr>
            </tbody>
        </table>
    @endif
    @endif

    @if(in_array('transactions', $printSections, true))
    <h3>Direct Supplier Transactions</h3>
    @if($transactions->isEmpty())
        <p>No direct supplier cash transactions were found.</p>
    @else
        <table>
            <thead>
                <tr style="background-color:#eee">
                    <th>ID</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th class="text-end">Cash Flow</th>
                    <th class="text-end">Balance Effect</th>
                    <th class="text-center">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions->sortByDesc('date') as $transaction)
                    @php
                        $transactionAmount = $transaction->type === 'expense'
                            ? (float) $transaction->amount
                            : -(float) $transaction->amount;
                    @endphp
                    <tr>
                        <td>#{{ $transaction->id }}</td>
                        <td><span class="badge-transaction">{{ ucfirst(str_replace('_', ' ', $transaction->type)) }}</span></td>
                        <td>{{ $transaction->description ?: 'Direct Supplier Transaction' }}</td>
                        <td class="text-end">${{ number_format($transactionAmount, 3) }}</td>
                        <td class="text-end">${{ number_format($transaction->type === 'expense' ? -(float) $transaction->amount : (float) $transaction->amount, 3) }}</td>
                        <td class="text-center">{{ optional($transaction->date)->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
                <tr>
                    <th colspan="3">Transaction Total</th>
                    <th class="text-end">${{ number_format($transactionTotal, 3) }}</th>
                    <th class="text-end">${{ number_format($summary['direct_balance_change'] ?? 0, 3) }}</th>
                    <th>-</th>
                </tr>
            </tbody>
        </table>
        <p style="margin-top:8px; color:#64748b;">
            Expense means cash paid to the supplier. Income means cash received from the supplier.
            Income shows as negative in cash flow, but on the supplier balance it moves the account back toward zero.
        </p>
    @endif
    @endif

    @if(in_array('rebates', $printSections, true))
    <h3>Supplier Rebates</h3>
    @if($discountAdjustments->isEmpty())
        <p>No supplier rebates were found for the selected date range.</p>
    @else
        <table><thead><tr><th>ID</th><th>Date</th><th class="text-end">Credit Impact</th></tr></thead><tbody>
        @foreach($discountAdjustments as $adjustment)
            <tr><td>#{{ $adjustment->id }}</td><td>{{ \Carbon\Carbon::parse($adjustment->date ?? $adjustment->created_at)->format('Y-m-d') }}</td><td class="text-end">{{ number_format((float) $adjustment->total_amount, 3) }} $</td></tr>
        @endforeach
        </tbody></table>
    @endif
    @endif

    <div class="footer">
        End of Report - Confidential Business Data
    </div>

</div>

</body>
<script>
function updateCurrentTime() {
    const now = new Date();

    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');

    const formatted = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
    document.getElementById('current-time').textContent = formatted;
}

updateCurrentTime();
</script>
</html>
