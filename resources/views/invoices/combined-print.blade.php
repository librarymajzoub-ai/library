<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $documentLabel }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; background: #f3f4f6; font-family: Arial, Helvetica, sans-serif; }
        .screen-tools { width: min(100%, 210mm); margin: 12px auto; padding: 0 7mm; }
        .screen-tools button { border: 1px solid #000; background: #000; color: #fff; cursor: pointer; padding: 8px 12px; font: 12px Arial, sans-serif; }
        .a4-invoice-layout { width: min(100%, 210mm); min-height: 297mm; margin: 0 auto; padding: 8mm 7mm; background: #fff; }
        .a4-company { min-height: 34mm; font-size: 10.5pt; line-height: 1.18; }
        .brand-name { margin: 0 0 1mm; font-size: 20pt; line-height: 1; letter-spacing: .2mm; }
        .a4-information { display: grid; grid-template-columns: 1.1fr .9fr; gap: 12mm; min-height: 29mm; padding: 2.5mm 1.5mm 2mm; border-top: .25mm solid #777; border-bottom: .25mm solid #777; }
        .a4-details { display: grid; grid-template-columns: 25mm 1fr; align-content: start; row-gap: 2.4mm; margin: 0; font-size: 9.2pt; line-height: 1.08; }
        .a4-details dt, .a4-details dd { margin: 0; }
        .a4-details dt, .bold { font-weight: 700; }
        .a4-details dd { min-width: 0; overflow-wrap: anywhere; }
        .a4-document-details { border: .25mm solid #777; padding: 2.5mm 2mm; }
        .paper-table { width: 100%; table-layout: fixed; border-collapse: collapse; margin: 2.2mm 0 0; font-size: 7.4pt; }
        .paper-table thead { display: table-header-group; }
        .paper-table tr { break-inside: avoid; page-break-inside: avoid; }
        .paper-table th, .paper-table td { border: .25mm solid #333; padding: .65mm 1mm; font-size: 7.4pt; line-height: 1.08; vertical-align: middle; }
        .paper-table th { height: 8mm; padding: 1mm; background: #fff; font-size: 8.2pt; text-align: center; }
        .paper-table td:first-child, .unit-cell { text-align: center; }
        .item-name { text-transform: uppercase; }
        .line-source { display: block; margin-top: .4mm; color: #555; font-size: 6.6pt; text-transform: none; }
        .code-cell { overflow-wrap: anywhere; }
        .number { text-align: right; white-space: nowrap; }
        .paper-summary { display: grid; grid-template-columns: 1fr 70mm; gap: 7mm; margin-top: 3mm; break-inside: avoid; }
        .balance-note { min-height: 25mm; padding: 2mm; border: .25mm solid #777; font-size: 8pt; line-height: 1.45; }
        .summary-table { width: 100%; border-collapse: collapse; font-size: 8pt; }
        .summary-table td { border: .25mm solid #777; padding: 1.2mm 1.5mm; }
        .summary-table td:last-child { text-align: right; }
        .summary-table .grand td { font-size: 9pt; font-weight: 700; }
        .paper-footer { margin-top: 8mm; color: #555; font-size: 8pt; text-align: center; }
        @media screen and (max-width: 700px) { .a4-information, .paper-summary { grid-template-columns: 1fr; gap: 4mm; } .a4-invoice-layout { padding: 5mm; } .paper-table { font-size: 6.5pt; } }
        @media print { body { background: #fff; } .screen-tools { display: none; } .a4-invoice-layout { width: 210mm; margin: 0; } }
    </style>
</head>
<body>
    @php
        $returnType = $isPurchase ? 'purchase_return' : 'sale_return';
        $total = (float) $invoices->sum(fn ($invoice) => $invoice->invoice_type === $returnType ? -(float) $invoice->total : (float) $invoice->total);
        $paid = (float) $invoices->sum(fn ($invoice) => $invoice->invoice_type === $returnType ? -(float) $invoice->paid : (float) $invoice->paid);
        $remaining = (float) $invoices->sum(fn ($invoice) => $invoice->invoice_type === $returnType ? -(float) $invoice->remaining : (float) $invoice->remaining);
        $cashiers = $invoices->pluck('user.name')->filter()->unique()->values();
    @endphp
    <div class="screen-tools"><button type="button" onclick="window.print()">Print</button></div>
    <main class="a4-invoice-layout">
        <section class="a4-company"><h1 class="brand-name">MAJZOUB</h1><div>Library &amp; Stationery</div></section>
        <section class="a4-information">
            <dl class="a4-details">
                <dt>{{ $partyLabel }} :</dt><dd class="bold">{{ strtoupper($party->name ?? '-') }}</dd>
                <dt>Tel :</dt><dd>{{ $party->phone ?: '-' }}</dd>
                <dt>Address :</dt><dd>{{ $party->address ?: '-' }}</dd>
                <dt>Email :</dt><dd>{{ $party->email ?: '-' }}</dd>
            </dl>
            <dl class="a4-details a4-document-details">
                <dt>Invoice Num</dt><dd class="bold">COMBINED — {{ $invoices->pluck('id')->map(fn ($id) => '#'.$id)->implode(', ') }}</dd>
                <dt>Date</dt><dd class="bold">{{ now()->format('d/m/Y') }}</dd>
                <dt>Currency</dt><dd class="bold">USD</dd>
                <dt>Cashier</dt><dd class="bold">{{ $cashiers->isEmpty() ? 'System' : $cashiers->implode(', ') }}</dd>
            </dl>
        </section>
        <table class="paper-table">
            <colgroup><col style="width:6mm"><col style="width:27mm"><col><col style="width:14mm"><col style="width:13mm"><col style="width:15mm"><col style="width:13mm"><col style="width:18mm"></colgroup>
            <thead><tr><th>#</th><th>Code</th><th>Description</th><th>Unit</th><th>Qty</th><th>Price</th><th>Disc</th><th>Total</th></tr></thead>
            <tbody>
                @php $lineNumber = 0; @endphp
                @foreach($invoices as $invoice)
                    @php $isReturn = $invoice->invoice_type === $returnType; $sign = $isReturn ? -1 : 1; @endphp
                    @foreach($invoice->items as $item)
                        @php
                            $lineNumber++;
                            $itemName = $item->actualItem?->name ?? $item->actualItem?->title ?? 'Item #'.$item->item_id;
                            $unitPrice = $isPurchase ? (float) ($item->purchase_price ?? 0) : (float) ($item->sale_price ?? $item->purchase_price ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $lineNumber }}</td><td class="code-cell">{{ $item->actualItem?->code ?? '-' }}</td>
                            <td class="item-name">{{ $itemName }}<span class="line-source">Invoice #{{ $invoice->id }} · {{ \Carbon\Carbon::parse($invoice->date ?? $invoice->created_at)->format('d/m/Y') }}{{ $isReturn ? ' · Return' : '' }}</span></td>
                            <td class="unit-cell">{{ $item->unit_name ?? 'Piece' }}</td><td class="number">{{ number_format($sign * (float) $item->quantity, 2) }}</td>
                            <td class="number">{{ number_format($sign * $unitPrice, 3) }}</td><td class="number">{{ number_format((float) ($item->discount ?? 0), 2) }}</td><td class="number">{{ number_format($sign * (float) $item->subtotal, 3) }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
        <section class="paper-summary">
            <div class="balance-note"><strong>Account Summary</strong><br>{{ $invoices->count() }} selected original invoice{{ $invoices->count() === 1 ? '' : 's' }} combined in this document.<br>This printout does not change the original invoices.</div>
            <table class="summary-table"><tr><td>Subtotal USD</td><td>{{ number_format($total, 3) }}</td></tr><tr><td>Paid USD</td><td>{{ number_format($paid, 3) }}</td></tr><tr class="grand"><td>Balance USD</td><td>{{ number_format($remaining, 3) }}</td></tr></table>
        </section>
        <footer class="paper-footer">Thank you for your business.</footer>
    </main>
</body>
</html>
