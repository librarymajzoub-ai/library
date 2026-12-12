<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; }
        .page { width: 1020px; margin: 0 auto; padding: 20px; }
        .header { border-bottom: 2px solid #222; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 8px; font-size: 24px; }
        .meta { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; font-weight: bold; }
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 24px; }
        .summary-card { border: 1px solid #bbb; padding: 12px; }
        .summary-card strong { display: block; margin-top: 8px; font-size: 18px; }
        .section-block { margin-bottom: 30px; }
        .section-title { margin: 0 0 12px; padding: 10px 12px; background: #111827; color: #fff; font-size: 18px; }
        .section-copy { margin: 0 0 14px; color: #555; line-height: 1.6; }
        .group { margin-bottom: 28px; }
        .group h2 { margin: 0 0 10px; font-size: 18px; border-left: 5px solid #111827; padding-left: 10px; }
        .group-meta { margin-bottom: 10px; font-size: 11px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #bbb; padding: 8px; text-align: left; }
        th { background: #f3f4f6; text-transform: uppercase; font-size: 11px; }
        .qty-low { color: #b45309; font-weight: bold; }
        .qty-out { color: #b91c1c; font-weight: bold; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .note { color: #b91c1c; font-size: 10px; margin-top: 4px; }
        .footer { border-top: 1px solid #ccc; margin-top: 30px; padding-top: 10px; font-size: 10px; text-align: center; color: #666; }
    </style>
@include('reports.partials.compact-print-grid')
</head>
<body onload="window.print()">
<div class="page">
    <div class="header">
        <h1>Low-Stock Reorder Report</h1>
        <div>Generated on <span id="current-time"></span></div>
    </div>

    <div class="meta">
        <span>Supplier: {{ $selectedSupplier?->name ?? 'All Suppliers' }}</span>
        <span>Type: {{ $type === 'book' ? 'Books' : 'Stationery' }}</span>
        <span>Layout: {{ $layout === 'subcategory' ? 'Subcategory View' : 'Supplier View' }}</span>
    </div>

    <div class="section-block">
        <h2 class="section-title">Order Builder</h2>
        <p class="section-copy">This print view reflects the current order quantities and total order amounts.</p>

        <div class="summary">
            <div class="summary-card">Order Lines<strong>{{ number_format($summary['product_count']) }}</strong></div>
            <div class="summary-card">Out of Stock<strong>{{ number_format($summary['out_of_stock_count']) }}</strong></div>
            <div class="summary-card">Order Qty<strong>{{ number_format($summary['total_order_quantity']) }}</strong></div>
            <div class="summary-card">Order Amount<strong>${{ number_format($summary['total_order_amount'], 3) }}</strong></div>
        </div>

        @forelse($groupSummaries as $group)
            <div class="group">
                <h2>{{ $group['group'] }}</h2>
                <div class="group-meta">
                    Low Stock: {{ number_format($group['low_stock_count']) }} |
                    Order Qty: {{ number_format($group['total_order_quantity']) }} |
                    Amount: ${{ number_format($group['total_order_amount'], 3) }}
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Product Name</th>
                            <th>Supplier</th>
                            <th class="text-end">Purchase Price</th>
                            <th class="text-center">Order Qty</th>
                            <th class="text-end">Total Order Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($group['items'] as $item)
                            <tr>
                                <td>{{ $item['code'] }}</td>
                                <td>
                                    {{ $item['product_name'] }}
                                    <div class="note" style="color:#555;">Current Qty: {{ number_format($item['current_quantity']) }}</div>
                                    @if($supplierId && ! $item['linked_to_selected_supplier'])
                                        <div class="note">Not previously linked to selected supplier</div>
                                    @endif
                                </td>
                                <td>{{ $item['supplier_name'] }}</td>
                                <td class="text-end">${{ number_format($item['purchase_price'], 3) }}</td>
                                <td class="text-center">{{ number_format($item['order_quantity']) }}</td>
                                <td class="text-end">${{ number_format($item['order_amount'], 3) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">Group Totals</th>
                            <th class="text-center">{{ number_format($group['total_order_quantity']) }}</th>
                            <th class="text-end">${{ number_format($group['total_order_amount'], 3) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @empty
            <p>No products found for the selected filters.</p>
        @endforelse
    </div>

    <div class="footer">End of Report - Internal Procurement Planning Document</div>
</div>
<script>
(function () {
    const now = new Date();
    const pad = value => String(value).padStart(2, '0');
    document.getElementById('current-time').textContent = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
})();
</script>
</body>
</html>
