@extends('layouts.app')

@section('content')
<style>
    .daily-shell{max-width:1500px;margin:0 auto}.daily-head{display:flex;justify-content:space-between;gap:18px;align-items:end;margin-bottom:22px}.daily-title{font-size:clamp(1.7rem,3vw,2.5rem);font-weight:800;color:var(--text,#24191d);margin:0}.daily-copy{color:var(--muted,#766b70);margin:6px 0 0}.daily-date{width:180px}.daily-grid{display:grid;grid-template-columns:minmax(290px,31%) 1fr;gap:18px;align-items:start}.daily-panel{background:var(--surface,#fff);border:1px solid rgba(111,16,40,.16);box-shadow:0 14px 35px rgba(45,18,28,.07)}.daily-panel-head{padding:18px;border-bottom:1px solid rgba(111,16,40,.12)}.daily-new{display:grid;grid-template-columns:1fr auto;gap:8px}.daily-select,.daily-input{width:100%;border:1px solid rgba(111,16,40,.22);background:var(--surface,#fff);color:inherit;padding:11px 12px}.daily-btn{border:0;background:#6f1028;color:#fff;text-decoration:none;padding:11px 16px;font-weight:750;display:inline-flex;justify-content:center;align-items:center;gap:7px;cursor:pointer}.daily-btn.outline{background:transparent;color:#6f1028;border:1px solid #6f1028}.daily-list{max-height:670px;overflow:auto}.daily-customer{display:grid;grid-template-columns:1fr auto;gap:8px;padding:14px 18px;border-bottom:1px solid rgba(111,16,40,.09);text-decoration:none;color:inherit}.daily-customer:hover,.daily-customer.active{background:rgba(111,16,40,.07);box-shadow:inset 4px 0 #6f1028}.daily-name{font-weight:800}.daily-meta{font-size:.78rem;color:var(--muted,#766b70);margin-top:3px}.daily-total{text-align:right;font-weight:800}.daily-status{font-size:.72rem;color:#267044;margin-top:4px}.daily-detail-head{display:flex;justify-content:space-between;gap:16px;align-items:start;padding:20px}.daily-detail-head h2{margin:0;font-size:1.3rem}.daily-actions{display:flex;gap:8px;flex-wrap:wrap}.daily-table-wrap{overflow:auto;border-top:1px solid rgba(111,16,40,.12)}.daily-table{width:100%;border-collapse:collapse;min-width:760px}.daily-table th{background:rgba(111,16,40,.06);text-transform:uppercase;font-size:.72rem;letter-spacing:.04em}.daily-table th,.daily-table td{padding:11px 12px;border-bottom:1px solid rgba(111,16,40,.1);text-align:left}.daily-table .num{text-align:right;white-space:nowrap}.daily-summary{display:flex;justify-content:flex-end;padding:18px}.daily-summary-box{width:min(100%,360px)}.daily-summary-row{display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid rgba(111,16,40,.12)}.daily-summary-row.total{font-size:1.15rem;font-weight:850;border-bottom:2px solid #6f1028}.daily-empty{padding:70px 25px;text-align:center;color:var(--muted,#766b70)}@media(max-width:900px){.daily-head{align-items:stretch;flex-direction:column}.daily-date{width:100%}.daily-grid{grid-template-columns:1fr}.daily-list{max-height:330px}.daily-detail-head{flex-direction:column}.daily-actions{width:100%}.daily-actions .daily-btn{flex:1}.daily-new{grid-template-columns:1fr}}
    .daily-title{color:var(--text-primary)}.daily-copy,.daily-meta,.daily-empty{color:var(--text-muted)}.daily-head>.daily-actions{align-items:flex-end}.daily-btn{border-radius:2px}
    .daily-panel{background:var(--theme-surface);color:var(--text-primary);border-color:var(--theme-surface-border);box-shadow:var(--theme-shadow)}
    .daily-select,.daily-input{background:var(--theme-input-bg);border-color:var(--theme-input-border);color:var(--text-primary)}
    .daily-customer{color:var(--text-primary);border-color:var(--theme-table-border)}
    .daily-btn.outline{color:#d68ca0;border-color:#8f2945}
</style>

<div class="daily-shell">
    <div class="daily-head">
        <div><h1 class="daily-title">Daily Customer Sales</h1><p class="daily-copy">One separate sales invoice per customer, per day.</p></div>
        <div class="daily-actions">
            <a class="daily-btn outline" href="{{ route('dashboard') }}">Back to Dashboard</a>
            <form method="GET" action="{{ route('daily-sales.index') }}">
                <label class="field-label" for="daily-date">Working date</label>
                <input class="daily-input daily-date" id="daily-date" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()">
            </form>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <div class="daily-grid">
        <aside class="daily-panel">
            <div class="daily-panel-head">
                <form class="daily-new" method="POST" action="{{ route('daily-sales.start') }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date }}">
                    <select class="daily-select" name="customer_id" required>
                        <option value="">Select customer</option>
                        @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $customerOptions)
                            @if($customerOptions->isNotEmpty())
                                <optgroup label="{{ $group }}">
                                    @foreach($customerOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <button class="daily-btn" type="submit">New Daily Invoice</button>
                </form>
            </div>
            <div class="daily-list">
                @forelse($invoices as $invoice)
                    <a class="daily-customer {{ optional($selectedInvoice)->id === $invoice->id ? 'active' : '' }}" href="{{ route('daily-sales.index',['date'=>$date,'invoice'=>$invoice->id]) }}">
                        <div><div class="daily-name">{{ $invoice->customer->name ?? 'Customer' }}</div><div class="daily-meta">Invoice #{{ $invoice->id }} · {{ $invoice->items->sum('quantity') }} item(s)</div></div>
                        <div><div class="daily-total">${{ number_format($invoice->total,3) }}</div><div class="daily-status">{{ $invoice->remaining <= 0 ? 'Paid' : ($invoice->paid > 0 ? 'Partial' : 'Open') }}</div></div>
                    </a>
                @empty
                    <div class="daily-empty">No customer invoices for this date yet.</div>
                @endforelse
            </div>
        </aside>

        <section class="daily-panel">
            @if($selectedInvoice)
                <div class="daily-detail-head">
                    <div><div class="daily-meta">Customer · {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</div><h2>{{ $selectedInvoice->customer->name }}</h2><div class="daily-meta">Invoice #{{ $selectedInvoice->id }} · {{ ucfirst($selectedInvoice->payment_type) }}</div></div>
                    <div class="daily-actions">
                        <a class="daily-btn outline" target="_blank" href="{{ route('invoices.print',['invoice'=>$selectedInvoice->id,'layout'=>'a4','back'=>route('daily-sales.index',['date'=>$date,'invoice'=>$selectedInvoice->id])]) }}">Print Customer Invoice</a>
                        <a class="daily-btn" href="{{ route('invoices.edit',['invoice'=>$selectedInvoice->id,'daily_sale'=>1]) }}">Add Products / Payment</a>
                    </div>
                </div>
                <div class="daily-table-wrap"><table class="daily-table"><thead><tr><th>#</th><th>Code</th><th>Product</th><th>Unit</th><th class="num">Qty</th><th class="num">Sale Price</th><th class="num">Discount</th><th class="num">Total</th></tr></thead><tbody>
                    @foreach($selectedInvoice->items as $item)<tr><td>{{ $loop->iteration }}</td><td>{{ $item->actualItem->code ?? '-' }}</td><td>{{ $item->actualItem->name ?? $item->actualItem->title ?? '-' }}</td><td>{{ $item->unit_name ?? 'Piece' }}</td><td class="num">{{ $item->quantity }}</td><td class="num">${{ number_format($item->sale_price,3) }}</td><td class="num">{{ number_format($item->discount,2) }}%</td><td class="num">${{ number_format($item->subtotal,3) }}</td></tr>@endforeach
                </tbody></table></div>
                <div class="daily-summary"><div class="daily-summary-box"><div class="daily-summary-row"><span>Paid</span><strong>${{ number_format($selectedInvoice->paid,3) }}</strong></div><div class="daily-summary-row"><span>Balance</span><strong>${{ number_format($selectedInvoice->remaining,3) }}</strong></div><div class="daily-summary-row total"><span>Daily Total</span><strong>${{ number_format($selectedInvoice->total,3) }}</strong></div></div></div>
            @else
                <div class="daily-empty"><h2>Select or create a customer invoice</h2><p>Each customer can have one invoice for {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}.</p></div>
            @endif
        </section>
    </div>
</div>
@endsection
