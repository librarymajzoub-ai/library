<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; color: #333; }
        .report-container { width: 900px; margin: auto; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #444; margin-bottom: 20px; padding-bottom: 10px; }
        .header h2 { margin: 0; text-transform: uppercase; letter-spacing: 2px; }

        .meta-info { margin-bottom: 20px; display: flex; justify-content: space-between; font-weight: bold; }


        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f8f9fa; }

        .summary-table td { font-weight: bold; font-size: 13px; }
        .highlight { background-color: #f1f8ff; }

        h3 { border-left: 5px solid #0d6efd; padding-left: 10px; margin-top: 30px; }
        .footer { margin-top: 50px; text-align: center; font-size: 10px; color: #777; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
@include('reports.partials.compact-print-grid')
</head>
<body onload="window.print()">

<div class="report-container">
    <div class="header">
        <h2>Stock Report</h2>
        <p>Generated on <span class="info" id="current-time"></span></p>
    </div>

    <div class="meta-info">
        <span>Supplier: {{ request('supplier_id') ? App\Models\Supplier::find(request('supplier_id'))->name : 'All' }}</span>
        <span>Categories: {{ $types->isEmpty() ? 'All' : $types->map(fn ($type) => ucfirst($type))->implode(', ') }}</span>
        <span>Subcategories:
            @php
                $subcategoryLabels = $subcategoryKeys->map(function ($key) {
                    [$itemType, $id] = explode(':', $key, 2);
                    $subcategory = $itemType === 'book'
                        ? App\Models\BookSubcategory::find($id)
                        : App\Models\StationerySubcategory::find($id);

                    return $subcategory ? $subcategory->name . ' (' . ucfirst($itemType) . ')' : null;
                })->filter();
            @endphp
            {{ $subcategoryLabels->isEmpty() ? 'All' : $subcategoryLabels->implode(', ') }}
        </span>
        <span>Stock: {{ match ($stockStatus) {
            'out_of_stock' => 'Out of Stock (zero or negative)',
            'negative_stock' => 'Minus Quantity Only',
            'in_stock' => 'In Stock',
            default => 'All (includes out of stock)',
        } }}</span>
        <span>Name: {{ request('name') ?: 'All' }}</span>
        <span>Supplier Name: {{ $supplierName ?: 'All' }}</span>
    </div>

    <h3>Stock Details</h3>
    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th>Title / Name</th>
                <th>Barcode</th>
                <th>Supplier</th>
                <th>Subcategory</th>
                <th>Purchased Qty</th>
                <th>Returned Qty</th>
                <th>Net Purchased</th>
                <th>Sale Price</th>
                <th>Sales Qty</th>
                <th>Current Stock</th>
                <th>Total Purchase</th>
                <th>Total Sales Amount</th>
                <th>Remaining Cost</th>
            </tr>
        </thead>
        <tbody>
            @foreach($allProducts as $p)
            <tr>
                <td>{{ $p['type'] }}</td>
                <td>{{ $p['title'] }}</td>
                <td style="white-space: nowrap;">{{ $p['code'] ?? '-' }}</td>
                <td>{{ $p['supplier'] }}</td>
                <td>{{ $p['subcategory'] }}</td>
                <td>{{ $p['quantity'] }}</td>
                <td>{{ $p['returned_quantity'] }}</td>
                <td>{{ $p['net_quantity'] }}</td>
                <td>${{ number_format($p['sale_price'], 3) }}</td>
                <td>{{ $p['sales'] }}</td>
                <td>{{ $p['remaining_stock'] }}</td>
                <td>${{ number_format($p['total_purchase'], 3) }}</td>
                <td>${{ number_format($p['total_sales_amount'], 3) }}</td>
                <td style="color:red;">${{ number_format($p['remaining_amount'], 3) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="highlight">
                <td colspan="5">TOTAL</td>
                <td>{{ number_format($totals['quantity'] ?? 0) }}</td>
                <td>{{ number_format($totals['returned_quantity'] ?? 0) }}</td>
                <td>{{ number_format($totals['net_quantity'] ?? 0) }}</td>
                <td colspan="2"></td>
                <td>{{ $totals['stock'] }}</td>
                <td>${{ number_format($totals['purchase'], 3) }}</td>
                <td>${{ number_format($totals['sales'], 3) }}</td>
                <td>${{ number_format($totals['remaining_cost'] ?? 0, 3) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        End of Report - Confidential Business Data
    </div>
</div>

</body>
<script>
// Function to format current date and time
function updateCurrentTime() {
    const now = new Date();

    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0'); // Months are 0-based
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');

    const formatted = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
    document.getElementById('current-time').textContent = formatted;
}

// Update immediately
updateCurrentTime();
</script>
</html>
