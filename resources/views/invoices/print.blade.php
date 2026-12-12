<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>

    @php
        $isPaperLayout = in_array($printLayout ?? 'receipt', ['a4', 'large'], true);
        $party = $invoice->customer ?: $invoice->supplier;
        $partyLabel = $invoice->customer ? 'Customer' : ($invoice->supplier ? 'Supplier' : 'Party');
        $grossTotal = (float) $invoice->gross_total;
        $subtotal = (float) $invoice->line_subtotal;
        $itemDiscountAmount = (float) $invoice->item_discount_amount;
        $invoiceDiscountAmount = (float) $invoice->invoice_level_discount_amount;
        $exchangeRate = (float) ($invoice->exchange_rate ?: 1);
        $subtotalLbp = $subtotal * $exchangeRate;
        $totalLbp = (float) $invoice->total * $exchangeRate;
        $paidLbp = (float) $invoice->paid * $exchangeRate;
        $balanceLbp = (float) $invoice->remaining * $exchangeRate;
        $layoutLinks = [
            'receipt' => 'Receipt',
            'a4' => 'A4',
            'large' => 'Large',
        ];
    @endphp

    <style>
        @page { size: {{ ($printLayout ?? 'receipt') === 'large' ? '279mm 432mm' : (($printLayout ?? 'receipt') === 'a4' ? 'A4' : '80mm auto') }}; margin: {{ $isPaperLayout ? '12mm' : '0' }}; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            color: #000;
            background: #f3f4f6;
            font-family: {{ $isPaperLayout ? "'Segoe UI', Arial, sans-serif" : "monospace" }};
            font-size: {{ $isPaperLayout ? '13px' : '12px' }};
        }

        body.receipt-layout {
            width: 80mm;
            padding: 4mm;
            background: #fff;
        }

        body.paper-layout {
            min-width: 0;
            padding: 18px;
        }

        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .muted { color: #555; }

        .screen-tools {
            width: {{ $isPaperLayout ? 'min(100%, 1100px)' : '80mm' }};
            margin: {{ $isPaperLayout ? '0 auto 14px' : '0' }};
            padding: {{ $isPaperLayout ? '0' : '10px 0 0' }};
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .tool-button,
        .layout-link {
            border: 1px solid #000;
            background: #000;
            color: #fff;
            text-decoration: none;
            text-align: center;
            padding: 8px 10px;
            font: inherit;
            font-size: 12px;
            cursor: pointer;
        }

        .tool-button { flex: 1 1 130px; }

        .tool-button-secondary,
        .layout-link {
            background: #fff;
            color: #000;
        }

        .layout-link.is-active {
            background: #000;
            color: #fff;
        }

        .layout-switcher {
            display: flex;
            gap: 4px;
            flex: 1 1 220px;
        }

        .layout-switcher .layout-link { flex: 1; }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .double-line {
            border-top: 2px solid #000;
            margin: 6px 0;
        }

        .receipt .header h1 {
            margin: 0;
            font-size: 18px;
            letter-spacing: 2px;
        }

        .receipt .info {
            font-size: 11px;
            margin-top: 3px;
        }

        .receipt .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .receipt .items .item { margin-bottom: 5px; }
        .receipt .items .name { font-weight: 700; font-size: 12px; white-space: normal; overflow-wrap: anywhere; word-break: normal; }
        .receipt .items .details {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
        }

        .receipt .totals .row { margin: 2px 0; }
        .receipt .totals .grand { font-size: 14px; font-weight: 700; }
        .receipt .footer {
            text-align: center;
            margin-top: 10px;
            font-size: 11px;
        }

        .paper-invoice {
            width: min(100%, {{ ($printLayout ?? 'receipt') === 'large' ? '255mm' : '186mm' }});
            min-height: {{ ($printLayout ?? 'receipt') === 'large' ? '390mm' : '270mm' }};
            margin: 0 auto;
            background: #fff;
            padding: {{ ($printLayout ?? 'receipt') === 'large' ? '18mm' : '12mm' }};
            border: 1px solid #d8d8d8;
        }

        .paper-header {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 24px;
            align-items: start;
            border-bottom: 2px solid #000;
            padding-bottom: 14px;
        }

        .brand-name {
            margin: 0;
            font-size: {{ ($printLayout ?? 'receipt') === 'large' ? '34px' : '28px' }};
            letter-spacing: 2px;
        }

        .paper-title {
            margin: 0 0 4px;
            font-size: {{ ($printLayout ?? 'receipt') === 'large' ? '26px' : '21px' }};
            text-align: right;
        }

        .paper-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px 18px;
            margin: 18px 0;
        }

        .meta-box {
            border: 1px solid #cfcfcf;
            padding: 9px 10px;
            min-height: 48px;
        }

        .meta-label {
            display: block;
            font-size: 10px;
            text-transform: uppercase;
            color: #555;
            margin-bottom: 4px;
        }

        .meta-value {
            font-size: 13px;
            font-weight: 700;
        }

        .paper-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }

        .paper-table th,
        .paper-table td {
            border: 1px solid #bfbfbf;
            padding: {{ ($printLayout ?? 'receipt') === 'large' ? '9px 10px' : '7px 8px' }};
            vertical-align: top;
        }

        .paper-table th {
            background: #efefef;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
        }

        .paper-table .number { text-align: right; white-space: nowrap; }
        .paper-table .item-name { white-space: normal; overflow-wrap: anywhere; word-break: normal; }
        .line-code { display: block; margin-top: 3px; font-size: 11px; color: #555; }

        /* Compact grid for the A4 invoice: approximately 0.5 cm per normal item row. */
        .a4-invoice-layout .paper-table th,
        .a4-invoice-layout .paper-table td {
            padding: 3px 5px;
            vertical-align: middle;
            font-size: 11px;
            line-height: 1.15;
        }

        .a4-invoice-layout .paper-table th {
            padding: 4px 5px;
            font-size: 9px;
        }

        .a4-invoice-layout .paper-table .item-name strong,
        .a4-invoice-layout .paper-table .line-code {
            display: inline;
            margin: 0;
            font-size: inherit;
        }

        .a4-invoice-layout .paper-table .line-code::before {
            content: ' · ';
            color: #777;
        }

        .a4-invoice-layout { font-family: Arial, Helvetica, sans-serif; }

        .a4-invoice-layout .paper-invoice {
            width: min(100%, 210mm);
            min-height: 297mm;
            padding: 8mm 7mm;
            border: 0;
        }

        .a4-invoice-layout .a4-company {
            min-height: 34mm;
            font-size: 10.5pt;
            line-height: 1.18;
        }

        .a4-invoice-layout .a4-company .brand-name {
            margin: 0 0 1mm;
            font-size: 20pt;
            line-height: 1;
            letter-spacing: .2mm;
        }

        .a4-invoice-layout .a4-information {
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 12mm;
            min-height: 29mm;
            padding: 2.5mm 1.5mm 2mm;
            border-top: .25mm solid #777;
            border-bottom: .25mm solid #777;
        }

        .a4-invoice-layout .a4-details {
            display: grid;
            grid-template-columns: 25mm 1fr;
            align-content: start;
            row-gap: 2.4mm;
            font-size: 9.2pt;
            line-height: 1.08;
        }

        .a4-invoice-layout .a4-details dt,
        .a4-invoice-layout .a4-details dd { margin: 0; }
        .a4-invoice-layout .a4-details dt { font-weight: 700; }
        .a4-invoice-layout .a4-details dd { min-width: 0; overflow-wrap: anywhere; }

        .a4-invoice-layout .a4-document-details {
            border: .25mm solid #777;
            padding: 2.5mm 2mm;
        }

        .a4-invoice-layout .paper-table {
            table-layout: fixed;
            margin: 2.2mm 0 0;
            font-size: 7.4pt;
        }

        .a4-invoice-layout .paper-table thead { display: table-header-group; }
        .a4-invoice-layout .paper-table tr { break-inside: avoid; page-break-inside: avoid; }
        .a4-invoice-layout .paper-table th,
        .a4-invoice-layout .paper-table td {
            border-color: #333;
            padding: .65mm 1mm;
            font-size: 7.4pt;
            line-height: 1.08;
        }

        .a4-invoice-layout .paper-table th {
            height: 8mm;
            padding: 1mm;
            background: #fff;
            font-size: 8.2pt;
            text-align: center;
        }

        .a4-invoice-layout .paper-table td:first-child { text-align: center; }
        .a4-invoice-layout .paper-table .item-name { text-transform: uppercase; }
        .a4-invoice-layout .paper-table .code-cell { overflow-wrap: anywhere; }
        .a4-invoice-layout .paper-table .unit-cell { text-align: center; white-space: nowrap; }

        .a4-invoice-layout .paper-summary {
            grid-template-columns: 1fr 70mm;
            gap: 7mm;
            margin-top: 3mm;
            break-inside: avoid;
        }

        .a4-invoice-layout .balance-note { min-height: 25mm; padding: 2mm; font-size: 8pt; }
        .a4-invoice-layout .summary-table { font-size: 8pt; }
        .a4-invoice-layout .summary-table td { padding: 1.2mm 1.5mm; }
        .a4-invoice-layout .summary-table .grand td { font-size: 9pt; }
        .a4-invoice-layout .paper-footer { margin-top: 8mm; font-size: 8pt; }

        .paper-summary {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(270px, 0.42fr);
            gap: 20px;
            margin-top: 18px;
            align-items: start;
        }

        .balance-note {
            border: 1px solid #cfcfcf;
            padding: 10px;
            min-height: 90px;
        }

        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }

        .summary-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #ddd;
        }

        .summary-table td:last-child {
            text-align: right;
            font-weight: 700;
        }

        .summary-table .grand td {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            font-size: 15px;
            font-weight: 800;
        }

        .paper-footer {
            margin-top: 28px;
            display: grid;
            grid-template-columns: 1fr 220px;
            gap: 24px;
            align-items: end;
        }

        .signature-line {
            border-top: 1px solid #000;
            padding-top: 7px;
            text-align: center;
            font-size: 12px;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .no-print { display: none !important; }

            .paper-invoice {
                width: 100%;
                min-height: 0;
                margin: 0;
                padding: 0;
                border: 0;
            }

            .a4-invoice-layout .paper-invoice {
                width: 100%;
                min-height: 0;
                padding: 0;
            }

            body.receipt-layout::after {
                content: "";
                display: block;
                height: 120px;
            }
        }
    </style>
</head>

<body class="{{ $isPaperLayout ? 'paper-layout' : 'receipt-layout' }} {{ ($printLayout ?? 'receipt') === 'a4' ? 'a4-invoice-layout' : '' }}">

<div class="screen-tools no-print">
    <button type="button" class="tool-button" onclick="window.print()">Print Invoice</button>
    <div class="layout-switcher" aria-label="Print layout">
        @foreach($layoutLinks as $layoutKey => $layoutLabel)
            <a class="layout-link {{ ($printLayout ?? 'receipt') === $layoutKey ? 'is-active' : '' }}"
               href="{{ route('invoices.print', ['invoice' => $invoice->id, 'back' => $printBackUrl, 'layout' => $layoutKey]) }}">
                {{ $layoutLabel }}
            </a>
        @endforeach
    </div>
    @if(config('printer.receipt.enabled') && ! empty($receiptPrinters))
        <form method="POST" action="{{ route('invoices.direct-print', $invoice) }}" style="flex:1 1 150px;">
            @csrf
            <input type="hidden" name="back" value="{{ $printBackUrl }}">
            <input type="hidden" name="layout" value="{{ $printLayout }}">
            <button type="submit" class="tool-button" style="width:100%;">Print XP + E200</button>
        </form>
    @endif
    <a href="{{ $printBackUrl }}" class="tool-button tool-button-secondary">Back</a>
</div>

@if(! $isPaperLayout)
<main class="receipt">
    <div class="header center">
        <h1>MAJZOUB</h1>
        <div class="info">Library & Stationery</div>
        <div class="info">Invoice #{{ $invoice->id }}</div>
        <div class="info" id="current-time"></div>
    </div>

    <div class="divider"></div>

    <div class="row">
        <span>Cashier:</span>
        <span class="bold">{{ $user->name }}</span>
    </div>

    @if($invoice->customer)
    <div class="row">
        <span>{{ $customerBalanceSummary['label'] ?? 'Customer Balance:' }}</span>
        <span>{{ number_format($customerBalanceSummary['amount'] ?? 0, 3) }}</span>
    </div>
    @endif

    @if($invoice->supplier)
    <div class="row">
        <span>{{ $supplierBalanceSummary['label'] ?? 'Supplier Credit:' }}</span>
        <span>{{ number_format($supplierBalanceSummary['amount'] ?? 0, 3) }}</span>
    </div>
    @endif

    <div class="divider"></div>

    <div class="items">
    @foreach($invoice->items as $item)
        @php
            $unitPrice = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true)
                ? (float) ($item->purchase_price ?? 0)
                : (float) ($item->sale_price ?? 0);
        @endphp
        <div class="item">
            <div class="name">{{ $item->actualItem->name ?? $item->actualItem->title ?? '-' }}</div>
            <div class="details">
                <span>{{ $item->quantity }} {{ $item->unit_name ?? 'Piece' }} x {{ number_format($unitPrice, 3) }}</span>
                <span class="right">{{ number_format($item->subtotal, 3) }}</span>
            </div>

            @if((float) ($item->discount ?? 0) > 0)
            <div class="details">
                <span>Item Discount</span>
                <span class="right">{{ number_format((float) $item->discount, 2) }}%</span>
            </div>
            @endif
        </div>
    @endforeach
    </div>

    <div class="divider"></div>

    <div class="totals">
        @if($itemDiscountAmount > 0)
        <div class="row"><span>Gross USD</span><span>{{ number_format($grossTotal, 3) }}</span></div>
        <div class="row"><span>Item Discounts</span><span>-{{ number_format($itemDiscountAmount, 3) }}</span></div>
        @endif

        <div class="row"><span>Subtotal USD</span><span>{{ number_format($subtotal, 3) }}</span></div>
        <div class="row"><span>Subtotal LBP</span><span>{{ number_format($subtotalLbp, 3) }}</span></div>

        @if($invoiceDiscountAmount > 0)
        <div class="row"><span>Discount ({{ $invoice->discount }}%)</span><span>-{{ number_format($invoiceDiscountAmount, 3) }}</span></div>
        @endif

        <div class="double-line"></div>

        <div class="row grand"><span>TOTAL USD</span><span>{{ number_format($invoice->total, 3) }} USD</span></div>
        <div class="row grand"><span>TOTAL LBP</span><span>{{ number_format($totalLbp, 3) }} LBP</span></div>

        <div class="divider"></div>

        <div class="row"><span>Paid USD</span><span>{{ number_format($invoice->paid, 3) }}</span></div>
        <div class="row"><span>Paid LBP</span><span>{{ number_format($paidLbp, 3) }}</span></div>

        @if(($paymentSummary['received_usd'] ?? 0) > 0)
        <div class="row"><span>Received USD</span><span>{{ number_format($paymentSummary['received_usd'] ?? 0, 3) }}</span></div>
        @endif

        @if(($paymentSummary['received_lbp'] ?? 0) > 0)
        <div class="row"><span>Received LBP</span><span>{{ number_format($paymentSummary['received_lbp'] ?? 0, 3) }}</span></div>
        @endif

        @if(isset($paymentSummary['applied_usd']))
        <div class="row"><span>Applied USD</span><span>{{ number_format($paymentSummary['applied_usd'] ?? 0, 3) }}</span></div>
        @endif

        <div class="row grand"><span>Balance USD</span><span>{{ number_format($invoice->remaining, 3) }}</span></div>
        <div class="row"><span>Balance LBP</span><span>{{ number_format($balanceLbp, 3) }}</span></div>

        @if(($paymentSummary['change_usd'] ?? 0) > 0)
        <div class="row"><span>Change USD</span><span>{{ number_format($paymentSummary['change_usd'] ?? 0, 3) }}</span></div>
        @endif

        @if(($paymentSummary['change_lbp'] ?? 0) > 0)
        <div class="row"><span>Change LBP</span><span>{{ number_format($paymentSummary['change_lbp'] ?? 0, 3) }}</span></div>
        @endif
    </div>

    <div class="divider"></div>

    <div class="footer">
        --- THANK YOU --- <br>
        Visit Again
    </div>
</main>
@else
<main class="paper-invoice">
    @if(($printLayout ?? 'receipt') === 'a4')
    <section class="a4-company">
        <h1 class="brand-name">MAJZOUB</h1>
        <div>Library &amp; Stationery</div>
    </section>

    <section class="a4-information">
        <dl class="a4-details">
            <dt>{{ $partyLabel }} :</dt>
            <dd class="bold">{{ strtoupper($party->name ?? '-') }}</dd>
            <dt>Tel :</dt>
            <dd>{{ $party?->phone ?: '-' }}</dd>
            <dt>Address :</dt>
            <dd>{{ $party?->address ?: '-' }}</dd>
            <dt>Email :</dt>
            <dd>{{ $party?->email ?: '-' }}</dd>
        </dl>

        <dl class="a4-details a4-document-details">
            <dt>Invoice Num</dt>
            <dd class="bold">{{ number_format($invoice->id) }} - {{ ucfirst(str_replace('_', ' ', $invoice->invoice_type)) }}</dd>
            <dt>Date</dt>
            <dd class="bold">{{ \Illuminate\Support\Carbon::parse($invoice->date ?: $invoice->created_at)->format('d/m/Y') }}</dd>
            <dt>Currency</dt>
            <dd class="bold">USD</dd>
            <dt>Cashier</dt>
            <dd class="bold">{{ $user->name }}</dd>
        </dl>
    </section>

    <table class="paper-table">
        <colgroup>
            <col style="width:6mm"><col style="width:27mm"><col>
            <col style="width:14mm"><col style="width:13mm"><col style="width:15mm">
            <col style="width:13mm"><col style="width:18mm">
        </colgroup>
        <thead>
            <tr>
                <th>#</th><th>Code</th><th>Description</th><th>Unit</th>
                <th>Qty</th><th>Price</th><th>Disc</th><th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                @php
                    $unitPrice = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true)
                        ? (float) ($item->purchase_price ?? 0)
                        : (float) ($item->sale_price ?? 0);
                    $lineName = $item->actualItem->name ?? $item->actualItem->title ?? '-';
                    $lineCode = $item->actualItem->code ?? '-';
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="code-cell">{{ $lineCode }}</td>
                    <td class="item-name">{{ $lineName }}</td>
                    <td class="unit-cell">{{ $item->unit_name ?? 'Piece' }}</td>
                    <td class="number">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="number">{{ number_format($unitPrice, 3) }}</td>
                    <td class="number">{{ number_format((float) ($item->discount ?? 0), 2) }}</td>
                    <td class="number">{{ number_format($item->subtotal, 3) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="paper-summary">
        <div class="balance-note">
            <strong>Account Summary</strong>
            @if($invoice->customer)
                <div>{{ $customerBalanceSummary['label'] ?? 'Customer Balance:' }} {{ number_format($customerBalanceSummary['amount'] ?? 0, 3) }} USD</div>
            @elseif($invoice->supplier)
                <div>{{ $supplierBalanceSummary['label'] ?? 'Supplier Credit:' }} {{ number_format($supplierBalanceSummary['amount'] ?? 0, 3) }} USD</div>
            @endif
        </div>
        <table class="summary-table">
            <tr><td>Subtotal USD</td><td>{{ number_format($subtotal, 3) }}</td></tr>
            @if($invoiceDiscountAmount > 0)
            <tr><td>Discount ({{ $invoice->discount }}%)</td><td>-{{ number_format($invoiceDiscountAmount, 3) }}</td></tr>
            @endif
            <tr class="grand"><td>Total USD</td><td>{{ number_format($invoice->total, 3) }}</td></tr>
            <tr><td>Paid USD</td><td>{{ number_format($invoice->paid, 3) }}</td></tr>
            <tr class="grand"><td>Balance USD</td><td>{{ number_format($invoice->remaining, 3) }}</td></tr>
        </table>
    </section>
    @else
    <header class="paper-header">
        <div>
            <h1 class="brand-name">MAJZOUB</h1>
            <div class="muted">Library & Stationery</div>
        </div>
        <div>
            <h2 class="paper-title">{{ strtoupper(str_replace('_', ' ', $invoice->invoice_type)) }} INVOICE</h2>
            <div class="right bold">#{{ $invoice->id }}</div>
            <div class="right muted" id="current-time"></div>
        </div>
    </header>

    <section class="paper-meta">
        <div class="meta-box">
            <span class="meta-label">{{ $partyLabel }}</span>
            <span class="meta-value">{{ $party->name ?? '-' }}</span>
            @if(!empty($party?->phone))
                <div class="muted">{{ $party->phone }}</div>
            @endif
            @if(!empty($party?->address))
                <div class="muted">{{ $party->address }}</div>
            @endif
        </div>
        <div class="meta-box">
            <span class="meta-label">Cashier</span>
            <span class="meta-value">{{ $user->name }}</span>
        </div>
        <div class="meta-box">
            <span class="meta-label">Invoice Date</span>
            <span class="meta-value">{{ \Illuminate\Support\Carbon::parse($invoice->date ?: $invoice->created_at)->format('Y-m-d H:i') }}</span>
        </div>
        <div class="meta-box">
            <span class="meta-label">Payment</span>
            <span class="meta-value">{{ ucfirst(str_replace('_', ' ', $invoice->payment_type ?? 'on_account')) }}</span>
        </div>
    </section>

    <table class="paper-table">
        <thead>
            <tr>
                <th style="width:42px;">#</th>
                <th>Description</th>
                <th style="width:95px;">Qty</th>
                <th style="width:115px;">Unit Price</th>
                <th style="width:85px;">Disc %</th>
                <th style="width:120px;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                @php
                    $unitPrice = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true)
                        ? (float) ($item->purchase_price ?? 0)
                        : (float) ($item->sale_price ?? 0);
                    $lineName = $item->actualItem->name ?? $item->actualItem->title ?? '-';
                    $lineCode = $item->actualItem->code ?? null;
                    $schools = $item->item_type === 'book' ? ($item->actualItem?->school_names ?? []) : [];
                    $grades = $item->item_type === 'book' ? ($item->actualItem?->grade_names ?? []) : [];
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="item-name">
                        <strong>{{ $lineName }}</strong>
                        @if($lineCode)
                            <span class="line-code">Code: {{ $lineCode }}</span>
                        @endif
                        @if($schools || $grades)
                            <span class="line-code">
                                @if($schools) Schools: {{ implode(', ', $schools) }} @endif
                                @if($schools && $grades) · @endif
                                @if($grades) Classes: {{ implode(', ', $grades) }} @endif
                            </span>
                        @endif
                    </td>
                    <td class="number">{{ $item->quantity }} {{ $item->unit_name ?? 'Piece' }}</td>
                    <td class="number">{{ number_format($unitPrice, 3) }}</td>
                    <td class="number">{{ number_format((float) ($item->discount ?? 0), 2) }}</td>
                    <td class="number">{{ number_format($item->subtotal, 3) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="paper-summary">
        <div class="balance-note">
            <strong>Account Summary</strong>
            @if($invoice->customer)
                <div>{{ $customerBalanceSummary['label'] ?? 'Customer Balance:' }} {{ number_format($customerBalanceSummary['amount'] ?? 0, 3) }} USD</div>
            @elseif($invoice->supplier)
                <div>{{ $supplierBalanceSummary['label'] ?? 'Supplier Credit:' }} {{ number_format($supplierBalanceSummary['amount'] ?? 0, 3) }} USD</div>
            @else
                <div class="muted">No account balance is linked to this invoice.</div>
            @endif
        </div>

        <table class="summary-table">
            @if($itemDiscountAmount > 0)
            <tr><td>Gross USD</td><td>{{ number_format($grossTotal, 3) }}</td></tr>
            <tr><td>Item Discounts</td><td>-{{ number_format($itemDiscountAmount, 3) }}</td></tr>
            @endif
            <tr><td>Subtotal USD</td><td>{{ number_format($subtotal, 3) }}</td></tr>
            <tr><td>Subtotal LBP</td><td>{{ number_format($subtotalLbp, 3) }}</td></tr>
            @if($invoiceDiscountAmount > 0)
            <tr><td>Discount ({{ $invoice->discount }}%)</td><td>-{{ number_format($invoiceDiscountAmount, 3) }}</td></tr>
            @endif
            <tr class="grand"><td>Total USD</td><td>{{ number_format($invoice->total, 3) }}</td></tr>
            <tr><td>Total LBP</td><td>{{ number_format($totalLbp, 3) }}</td></tr>
            <tr><td>Paid USD</td><td>{{ number_format($invoice->paid, 3) }}</td></tr>
            <tr><td>Paid LBP</td><td>{{ number_format($paidLbp, 3) }}</td></tr>
            <tr class="grand"><td>Balance USD</td><td>{{ number_format($invoice->remaining, 3) }}</td></tr>
            <tr><td>Balance LBP</td><td>{{ number_format($balanceLbp, 3) }}</td></tr>
            @if(($paymentSummary['change_usd'] ?? 0) > 0)
            <tr><td>Change USD</td><td>{{ number_format($paymentSummary['change_usd'] ?? 0, 3) }}</td></tr>
            @endif
            @if(($paymentSummary['change_lbp'] ?? 0) > 0)
            <tr><td>Change LBP</td><td>{{ number_format($paymentSummary['change_lbp'] ?? 0, 3) }}</td></tr>
            @endif
        </table>
    </section>

    <footer class="paper-footer">
        <div class="muted">Thank you for your business.</div>
        <div class="signature-line">Signature</div>
    </footer>
    @endif
</main>
@endif

<script>
const invoiceTotalUsd = {{ json_encode(round((float) $invoice->total, 3)) }};
const announceInvoiceTotal = @json(session()->has('success'));

function updateCurrentTime() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');
    const currentTime = document.getElementById('current-time');

    if (currentTime) {
        currentTime.textContent = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
    }
}

function shouldAutoPrint() {
    const userAgent = navigator.userAgent || '';
    const isMobileDevice = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(userAgent);

    return !isMobileDevice;
}

function speakInvoiceTotal() {
    if (!announceInvoiceTotal || typeof window.speechSynthesis === 'undefined') {
        return;
    }

    const utterance = new SpeechSynthesisUtterance(numberToArabicWords(invoiceTotalUsd));
    utterance.lang = 'ar-LB';
    utterance.rate = 0.95;
    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(utterance);
}

function numberToArabicWords(value) {
    const numericValue = Number(value);
    if (!Number.isFinite(numericValue)) {
        return 'صفر';
    }

    const integerPart = Math.floor(Math.abs(numericValue));
    const decimalPart = Math.round((Math.abs(numericValue) - integerPart) * 100);
    let result = integerToArabicWords(integerPart);

    if (decimalPart > 0) {
        result += ` فاصلة ${integerToArabicWords(decimalPart)}`;
    }

    return result || 'صفر';
}

function integerToArabicWords(number) {
    if (number === 0) {
        return 'صفر';
    }

    const ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة'];
    const teens = ['عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    const tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    const hundreds = ['', 'مئة', 'مئتان', 'ثلاثمئة', 'أربعمئة', 'خمسمئة', 'ستمئة', 'سبعمئة', 'ثمانمئة', 'تسعمئة'];
    const scales = [
        ['', '', ''],
        ['ألف', 'ألفان', 'آلاف'],
        ['مليون', 'مليونان', 'ملايين'],
        ['مليار', 'ملياران', 'مليارات'],
    ];

    function tripletToWords(triplet) {
        const parts = [];
        const hundred = Math.floor(triplet / 100);
        const remainder = triplet % 100;

        if (hundred > 0) {
            parts.push(hundreds[hundred]);
        }

        if (remainder > 0) {
            if (remainder < 10) {
                parts.push(ones[remainder]);
            } else if (remainder < 20) {
                parts.push(teens[remainder - 10]);
            } else {
                const unit = remainder % 10;
                const ten = Math.floor(remainder / 10);

                if (unit > 0) {
                    parts.push(`${ones[unit]} و${tens[ten]}`);
                } else {
                    parts.push(tens[ten]);
                }
            }
        }

        return parts.join(' و');
    }

    const chunks = [];
    let remaining = number;

    while (remaining > 0) {
        chunks.push(remaining % 1000);
        remaining = Math.floor(remaining / 1000);
    }

    const words = [];

    chunks.forEach((chunk, index) => {
        if (!chunk) {
            return;
        }

        if (index === 0) {
            words.unshift(tripletToWords(chunk));
            return;
        }

        const [single, dual, plural] = scales[index] || scales[scales.length - 1];

        if (chunk === 1) {
            words.unshift(single);
            return;
        }

        if (chunk === 2) {
            words.unshift(dual);
            return;
        }

        const chunkWords = tripletToWords(chunk);
        const scaleWord = chunk >= 3 && chunk <= 10 ? plural : single;
        words.unshift(`${chunkWords} ${scaleWord}`.trim());
    });

    return words.filter(Boolean).join(' و');
}

updateCurrentTime();

window.addEventListener('load', function () {
    speakInvoiceTotal();

    if (shouldAutoPrint()) {
        window.print();
    }
});
</script>

</body>
</html>
