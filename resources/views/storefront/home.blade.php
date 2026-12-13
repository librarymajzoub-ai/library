@extends('storefront.layout')
@section('title', 'Shop · '.config('app.name'))
@section('content')
<section class="shop-hero">
    <h1>Everything students need, in one place.</h1>
    <p>Browse school books and stationery, add what you need to your cart, and send your order request to our team.</p>
    <form class="shop-search" method="GET" action="{{ route('storefront.index') }}">
        <input name="q" value="{{ $search }}" placeholder="Search by book title, product name, or code..." aria-label="Search products">
        <button class="shop-button dark">Search</button>
    </form>
</section>
<div class="shop-category-cards">
    <a class="shop-category-card books" href="{{ route('storefront.index', ['type' => 'book']) }}">School books<small>Find books by title or code</small></a>
    <a class="shop-category-card stationery" href="{{ route('storefront.index', ['type' => 'stationery']) }}">Stationery<small>Writing, drawing and classroom essentials</small></a>
    <a class="shop-category-card school" href="{{ route('storefront.index', ['type' => 'book']) }}">Back to school<small>Build your cart for the new term</small></a>
</div>
<div class="shop-filters">
    <a class="shop-filter {{ $type === 'all' ? 'active' : '' }}" href="{{ route('storefront.index', $search !== '' ? ['q' => $search] : []) }}">All products</a>
    <a class="shop-filter {{ $type === 'book' ? 'active' : '' }}" href="{{ route('storefront.index', array_filter(['q' => $search, 'type' => 'book'])) }}">Books</a>
    <a class="shop-filter {{ $type === 'stationery' ? 'active' : '' }}" href="{{ route('storefront.index', array_filter(['q' => $search, 'type' => 'stationery'])) }}">Stationery</a>
</div>
@if($products->isEmpty())
    <div class="shop-empty"><h2>No products found</h2><p>Try another search or browse all products.</p><a class="shop-button" href="{{ route('storefront.index') }}">Browse all</a></div>
@else
    <div class="shop-section-heading"><div><h2>{{ $search ? 'Search results' : ($type === 'book' ? 'School books' : ($type === 'stationery' ? 'Stationery' : 'Popular in the shop')) }}</h2><p>{{ $products->count() }} products ready to order</p></div><a class="shop-filter" href="{{ route('storefront.index') }}">View all</a></div>
    <div class="shop-grid">
        @foreach($products as $product)
            <article class="shop-card">
                <a href="{{ route('storefront.product', [$product['type'], $product['id']]) }}">
                    @if($product['image_url']) <img class="shop-card-image" src="{{ $product['image_url'] }}" alt="{{ $product['name'] }}"> @else <div class="shop-placeholder">{{ strtoupper(substr($product['name'], 0, 1)) }}</div> @endif
                </a>
                <div class="shop-card-body">
                    <div class="shop-meta">{{ ucfirst($product['type']) }}{{ $product['subcategory'] ? ' · '.$product['subcategory'] : '' }}</div>
                    <h3><a href="{{ route('storefront.product', [$product['type'], $product['id']]) }}">{{ $product['name'] }}</a></h3>
                    <div class="shop-meta">{{ $product['code'] ?: 'No product code' }} · {{ $product['stock'] }} available</div>
                    <div class="shop-price">{{ number_format($product['price'], 3) }} USD</div>
                    <form class="shop-card-form" method="POST" action="{{ route('storefront.cart.add') }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $product['type'] }}"><input type="hidden" name="id" value="{{ $product['id'] }}">
                        <input type="number" name="quantity" value="1" min="1" max="{{ $product['stock'] }}" aria-label="Quantity">
                        <button class="shop-button" style="flex:1;">Add to cart</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
