@extends('storefront.layout')
@section('title', 'Your cart · '.config('app.name'))
@section('content')
<h1 style="margin:0 0 20px;letter-spacing:-.04em;">Your cart</h1>
@if($lines->isEmpty())
    <div class="shop-empty"><h2>Your cart is empty</h2><p>Find the books and stationery your student needs.</p><a class="shop-button" href="{{ route('storefront.home') }}">Continue shopping</a></div>
@else
    <div class="shop-two-col">
        <section class="shop-panel">
            <table class="shop-table"><thead><tr><th>Product</th><th>Qty</th><th class="shop-number">Price</th><th class="shop-number">Total</th><th></th></tr></thead><tbody>
                @foreach($lines as $line)
                    <tr><td><strong>{{ $line['name'] }}</strong><div class="shop-meta">{{ ucfirst($line['type']) }} · {{ $line['code'] ?: 'No code' }}</div></td>
                        <td><form method="POST" action="{{ route('storefront.cart.update', [$line['type'], $line['id']]) }}" style="display:flex;gap:5px;align-items:center;">@csrf @method('PATCH')<input style="width:60px;padding:7px;border:1px solid var(--shop-line);border-radius:7px;" type="number" name="quantity" min="1" max="{{ $line['stock'] }}" value="{{ $line['quantity'] }}"><button class="shop-button secondary" style="padding:7px 9px;">Update</button></form></td>
                        <td class="shop-number">{{ number_format($line['price'], 3) }}</td><td class="shop-number">{{ number_format($line['line_total'], 3) }}</td>
                        <td><form method="POST" action="{{ route('storefront.cart.remove', [$line['type'], $line['id']]) }}">@csrf @method('DELETE')<button class="shop-button secondary" style="padding:7px 9px;">Remove</button></form></td>
                    </tr>
                @endforeach
            </tbody></table>
        </section>
        <aside class="shop-panel"><h2 style="margin-top:0;">Order summary</h2><div class="shop-summary"><span>Total</span><span>{{ number_format($lines->sum('line_total'), 3) }} USD</span></div><a class="shop-button" style="width:100%;margin-top:18px;" href="{{ route('storefront.checkout') }}">Continue to checkout</a></aside>
    </div>
@endif
@endsection
