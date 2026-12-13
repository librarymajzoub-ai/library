@extends('storefront.layout')
@section('title', 'Order received · '.config('app.name'))
@section('content')
<div class="shop-empty"><div style="font-size:3rem;color:var(--shop-brand);">✓</div><h1>Order request received</h1><p>Thank you, {{ $order->customer_name }}. Our team will contact you to confirm your order.</p><p><strong>Order number: {{ $order->order_number }}</strong></p><p class="shop-meta">Total: {{ number_format((float) $order->total, 3) }} USD</p><a class="shop-button" href="{{ route('storefront.home') }}">Continue shopping</a></div>
@endsection
