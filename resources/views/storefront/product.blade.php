@extends('storefront.layout')
@section('title', $product['name'].' · '.config('app.name'))
@section('content')
<div class="shop-two-col">
    <section class="shop-panel">
        @if($product['image_url']) <img class="shop-card-image" style="height:420px;" src="{{ $product['image_url'] }}" alt="{{ $product['name'] }}"> @else <div class="shop-placeholder" style="height:420px;">{{ strtoupper(substr($product['name'], 0, 1)) }}</div> @endif
    </section>
    <section class="shop-panel">
        <div class="shop-meta">{{ ucfirst($product['type']) }}{{ $product['subcategory'] ? ' · '.$product['subcategory'] : '' }}</div>
        <h1 style="margin:8px 0;font-size:2rem;letter-spacing:-.04em;">{{ $product['name'] }}</h1>
        <p class="shop-meta">{{ $product['code'] ?: 'No product code' }} · {{ $product['stock'] }} available</p>
        @if($product['description']) <p style="line-height:1.7;">{{ $product['description'] }}</p> @endif
        <div class="shop-price" style="font-size:1.6rem;margin:25px 0;">{{ number_format($product['price'], 3) }} USD</div>
        <form method="POST" action="{{ route('storefront.cart.add') }}" style="display:flex;gap:10px;">
            @csrf <input type="hidden" name="type" value="{{ $product['type'] }}"><input type="hidden" name="id" value="{{ $product['id'] }}">
            <input class="shop-field input" style="width:80px;border:1px solid var(--shop-line);border-radius:9px;text-align:center;" type="number" name="quantity" value="1" min="1" max="{{ $product['stock'] }}">
            <button class="shop-button" style="flex:1;">Add to cart</button>
        </form>
    </section>
</div>
@endsection
