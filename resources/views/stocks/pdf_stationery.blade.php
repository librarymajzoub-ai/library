<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Stationery Stock</title>@include('stocks.partials.pdf_styles')</head><body>
<h1>Stationery Stock</h1><div class="meta">Generated {{ now()->format('d/m/Y H:i') }} · {{ $stationeries->count() }} records</div>
<table><thead><tr><th>#</th><th>Code</th><th>Stationery</th><th>Subcategory</th><th class="num">Purchase</th><th class="num">Sale</th><th class="num">Qty</th><th class="num">Sold</th></tr></thead><tbody>
@forelse($stationeries as $item)<tr><td>{{ $loop->iteration }}</td><td>{{ $item->code ?: '-' }}</td><td>{{ $item->name }}</td><td>{{ $item->subcategory?->name ?? '-' }}</td><td class="num">{{ number_format($item->purchase_price ?? 0,3) }}</td><td class="num">{{ number_format($item->sale_price ?? 0,3) }}</td><td class="num">{{ $item->quantity ?? 0 }}</td><td class="num">{{ $item->sold_quantity ?? 0 }}</td></tr>@empty<tr><td colspan="8">No stationery found.</td></tr>@endforelse
</tbody></table></body></html>
