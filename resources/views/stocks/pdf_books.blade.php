<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Books Stock</title>@include('stocks.partials.pdf_styles')</head><body>
<h1>Books Stock</h1><div class="meta">Generated {{ now()->format('d/m/Y H:i') }} · {{ $books->count() }} records</div>
<table><thead><tr><th>#</th><th>Code</th><th>Book</th><th>Subcategory</th><th class="num">Purchase</th><th class="num">Sale</th><th class="num">Qty</th><th class="num">Sold</th></tr></thead><tbody>
@forelse($books as $book)<tr><td>{{ $loop->iteration }}</td><td>{{ $book->code ?: '-' }}</td><td>{{ $book->title }}</td><td>{{ $book->subcategory?->name ?? '-' }}</td><td class="num">{{ number_format($book->purchase_price ?? 0,3) }}</td><td class="num">{{ number_format($book->sale_price ?? 0,3) }}</td><td class="num">{{ $book->quantity ?? 0 }}</td><td class="num">{{ $book->sold_quantity ?? 0 }}</td></tr>@empty<tr><td colspan="8">No books found.</td></tr>@endforelse
</tbody></table></body></html>
