@extends('storefront.layout')
@section('title', 'Checkout · '.config('app.name'))
@section('content')
<h1 style="margin:0 0 20px;letter-spacing:-.04em;">Checkout</h1>
<div class="shop-two-col">
    <section class="shop-panel">
        <h2 style="margin-top:0;">Your details</h2>
        <p class="shop-meta">Submit your order request and our team will contact you to confirm availability and payment.</p>
        <form method="POST" action="{{ route('storefront.checkout.place') }}" class="shop-form-grid">
            @csrf
            <div class="shop-field"><label for="customer_name">Full name *</label><input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required></div>
            <div class="shop-field"><label for="phone">Phone *</label><input id="phone" name="phone" value="{{ old('phone') }}" required></div>
            <div class="shop-field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}"></div>
            <div class="shop-field"><label for="address">Delivery / pickup address</label><input id="address" name="address" value="{{ old('address') }}"></div>
            <div class="shop-field full"><label for="notes">Notes</label><textarea id="notes" name="notes">{{ old('notes') }}</textarea></div>
            <div class="shop-field full"><button class="shop-button">Place order request</button></div>
        </form>
    </section>
    <aside class="shop-panel"><h2 style="margin-top:0;">Order summary</h2>@foreach($lines as $line)<div style="display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid var(--shop-line);"><span>{{ $line['name'] }} × {{ $line['quantity'] }}</span><strong>{{ number_format($line['line_total'], 3) }}</strong></div>@endforeach<div class="shop-summary"><span>Total</span><span>{{ number_format($lines->sum('line_total'), 3) }} USD</span></div></aside>
</div>
@endsection
