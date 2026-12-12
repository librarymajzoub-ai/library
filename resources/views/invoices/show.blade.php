<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
body { background: #f4f6f9; }
.invoice-container { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 1000px; margin: 40px auto; }
.invoice-header h2 { font-weight: 600; color: #333; }
.table th, .table td { vertical-align: middle; }
.invoice-item-name { white-space: normal; overflow-wrap: anywhere; word-break: normal; }
.summary { font-weight: 600; }
</style>
</head>
<body>

<div class="invoice-container">
    <div class="invoice-header mb-4">
        <h2>Invoice #{{ $invoice->id }}</h2>
        <div class="row">
            <div class="col-md-3"><strong>Type:</strong> {{ ucfirst(str_replace('_',' ',$invoice->invoice_type)) }}</div>
            <div class="col-md-3"><strong>Customer:</strong> {{ $invoice->customer->name ?? 'N/A' }}</div>
            <div class="col-md-3"><strong>Supplier:</strong> {{ $invoice->supplier->name ?? 'N/A' }}</div>
        </div>
    </div>

    <h4>Items</h4>
    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Code</th>
                <th>Category</th>
                <th>Description</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Price</th>
                <th>Discount %</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @php
                $subtotal = (float) $invoice->line_subtotal;
                $discountAmount = (float) $invoice->discount_amount;
            @endphp
            @foreach($invoice->items as $i => $item)
                @php
                    $lineSubtotal = (float) $item->subtotal;
                    $unitPrice = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true)
                        ? (float) ($item->purchase_price ?? 0)
                        : (float) ($item->sale_price ?? 0);
                @endphp
                <tr>
                    <td>{{ $i+1 }}</td>
                    <td>{{ $item->actualItem?->code ?? '' }}</td>
                    <td>{{ match($item->item_type) { 'book' => 'Book', 'book_collection' => 'Book Collection', default => 'Stationery' } }}</td>
                    <td class="invoice-item-name">{{ $item->actualItem?->title ?? $item->actualItem?->name ?? '' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $item->unit_name ?? 'Piece' }}</td>
                    <td>{{ number_format($unitPrice, 3) }}</td>
                    <td>{{ number_format((float) ($item->discount ?? 0), 2) }}</td>
                    <td>{{ number_format($lineSubtotal, 3) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="row mt-4">
        <div class="col-md-3"><span class="summary">Subtotal:</span> {{ number_format($subtotal, 3) }}</div>
        <div class="col-md-3"><span class="summary">Discount:</span> {{ number_format($discountAmount, 3) }}</div>
        <div class="col-md-3"><span class="summary">Paid:</span> {{ number_format($invoice->paid, 3) }}</div>
        <div class="col-md-3"><span class="summary">Remaining:</span> {{ number_format($invoice->remaining, 3) }}</div>
    </div>

    <div class="mt-4">
        <a href="{{ route('invoices.edit', $invoice->id) }}" class="btn btn-primary crud-icon-action" title="Edit" aria-label="Edit">
            <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
        </a>
        <a href="{{ route('invoices.index') }}" class="btn btn-secondary">Back to List</a>
    </div>
</div>

</body>
</html>
