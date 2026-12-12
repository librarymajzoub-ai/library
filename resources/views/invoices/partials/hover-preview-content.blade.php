@php
    $isPurchase = in_array($invoice->invoice_type, ['purchase', 'purchase_return'], true);
    $partyName = $invoice->customer?->name ?? $invoice->supplier?->name ?? 'No linked account';
@endphp
<div class="invoice-preview-head">
    <div>
        <span>{{ ucfirst(str_replace('_', ' ', $invoice->invoice_type)) }}</span>
        <strong>Invoice #{{ $invoice->id }}</strong>
    </div>
    <time>{{ \Illuminate\Support\Carbon::parse($invoice->date ?? $invoice->created_at)->format('Y-m-d') }}</time>
</div>
<div class="invoice-preview-party">{{ $partyName }} <span>·</span> {{ $invoice->user?->name ?? 'System' }}</div>
<div class="invoice-preview-items">
    @foreach($invoice->items as $item)
        @php
            $name = $item->item_type === 'book'
                ? ($item->actualItem?->title ?? 'Deleted book')
                : ($item->actualItem?->name ?? 'Deleted item');
            $unitPrice = $isPurchase ? (float) ($item->purchase_price ?? 0) : (float) ($item->sale_price ?? 0);
        @endphp
        <div class="invoice-preview-item">
            <div><strong>{{ $name }}</strong>@if($item->actualItem?->code)<small>{{ $item->actualItem->code }}</small>@endif</div>
            <span>{{ $item->quantity }} {{ $item->unit_name ?? 'Piece' }} × {{ number_format($unitPrice, 3) }}</span>
            <b>{{ number_format((float) $item->subtotal, 3) }}</b>
        </div>
    @endforeach
</div>
<div class="invoice-preview-totals">
    <span>Total <strong>{{ number_format((float) $invoice->total, 3) }} USD</strong></span>
    <span>Paid <strong>{{ number_format((float) $invoice->paid, 3) }} USD</strong></span>
    <span>Remaining <strong>{{ number_format((float) $invoice->remaining, 3) }} USD</strong></span>
</div>
<div class="invoice-preview-actions">
    <a href="{{ route('invoices.edit', ['invoice' => $invoice->id, 'back' => request()->query('back', url()->previous())]) }}" class="invoice-preview-edit">
        <i class="bi bi-pencil-square" aria-hidden="true"></i>
        Edit invoice
    </a>
</div>
