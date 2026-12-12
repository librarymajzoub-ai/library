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
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background-color: #f8f9fa; }

        .summary-table td { font-weight: bold; font-size: 14px; }
        .highlight { background-color: #f1f8ff; }

        h3 { border-left: 5px solid #0d6efd; padding-left: 10px; margin-top: 30px; }
        .footer { margin-top: 50px; text-align: center; font-size: 10px; color: #777; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
@include('reports.partials.compact-print-grid')
</head>
<body onload="window.print()">

    <div class="report-container">
        <div class="header">
            <h2>Sales Report</h2>
            <p>Generated on <span class="info" id="current-time"></span></p>

    </div>

    <div class="meta-info">
        <span>From: {{ $from ?? 'Beginning' }}</span>
        <span>To: {{ $to ?? 'Today' }}</span>
        <span>Total Customers: {{ $customerSales->count() }}</span>
    </div>

    <div class="meta-info">
        <span>Supplier Filter:
            {{ $supplierId ? optional($suppliers->firstWhere('id', $supplierId))->name : 'All' }}
        </span>
        <span>Customer Filter: {{ $customerId ? optional($customers->firstWhere('id', $customerId))->name : 'All' }}</span>
        <span>Category Filter: {{ $types->isNotEmpty() ? $types->map(fn ($value) => ucfirst($value))->implode(', ') : 'All' }}</span>
        <span>Subcategory Filter: {{ $subcategoryLabels->isNotEmpty() ? $subcategoryLabels->implode(', ') : 'All' }}</span>
        @if($showProductTracking)
            <span>Tracked Products: {{ $productSummary['product_count'] ?? 0 }}</span>
        @else
            <span>Product Tracking: Hidden</span>
        @endif
    </div>

    <h3>Customer Sales Summary</h3>
    <table class="summary-table">
        <thead>
            <tr>
                <th>Customer</th>
                <th>Total Sales ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($customerSales as $row)
            <tr>
                <td>{{ $row->customer }}</td>
                <td>${{ number_format($row->total_sales, 3) }}</td>
            </tr>
            @endforeach
            <tr class="highlight">
                <td>Total</td>
                <td>${{ number_format($customerSales->sum('total_sales'), 3) }}</td>
            </tr>
        </tbody>
    </table>

    <h3>Daily Sales Report</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Net Sales ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dailySales as $day)
            <tr>
                <td>{{ $day->sale_date }}</td>
                <td>${{ number_format($day->daily_net, 3) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h3>Top Metrics</h3>
    <table class="summary-table">
        <tbody>
            <tr>
                <td>Net Sales</td>
                <td>${{ number_format($totalSales, 3) }}</td>
            </tr>
            <tr>
                <td>Total Discounts Given</td>
                <td>${{ number_format($totalDiscountUSD, 3) }}</td>
            </tr>
            <tr>
                <td>Average Discount %</td>
                <td>{{ number_format($discountPercent,1) }}%</td>
            </tr>
            <tr>
                <td>Cost Of Goods Sold</td>
                <td>${{ number_format($totalCostOfGoods, 3) }}</td>
            </tr>
            <tr>
                <td>Net Profit</td>
                <td>${{ number_format($netProfit, 3) }}</td>
            </tr>
            <tr>
                <td>Gross Profit</td>
                <td>${{ number_format($grossProfit, 3) }}</td>
            </tr>
        </tbody>
    </table>

    @if($showProductTracking)
    <h3>Product Tracking</h3>
    <table>
        <thead>
            <tr>
                <th>Category</th>
                <th>Product</th>
                <th>Subcategory</th>
                <th>Suppliers</th>
                <th>Purchased Qty</th>
                <th>Qty Sold</th>
                <th>Remaining Stock</th>
                <th>Sales</th>
                <th>Cost</th>
                <th>Net Profit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($productRows as $row)
                <tr>
                    <td>{{ $row->category }}</td>
                    <td>{{ $row->product }}</td>
                    <td>{{ $row->subcategory }}</td>
                    <td>{{ $row->suppliers ?: 'N/A' }}</td>
                    <td>{{ number_format($row->purchased_qty, 0) }}</td>
                    <td>{{ number_format($row->quantity_sold, 0) }}</td>
                    <td>{{ number_format($row->ending_stock_qty, 0) }}</td>
                    <td>${{ number_format($row->sales_amount, 3) }}</td>
                    <td>${{ number_format($row->cost_amount, 3) }}</td>
                    <td>${{ number_format($row->net_profit, 3) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">No product sales found for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="highlight">
                <td colspan="7" style="text-align: right;">Totals</td>
                <td>${{ number_format($productSummary['sales_amount'], 3) }}</td>
                <td>${{ number_format($productSummary['cost_amount'], 3) }}</td>
                <td>${{ number_format($productSummary['net_profit'], 3) }}</td>
            </tr>
        </tfoot>
    </table>
    @endif

    <div class="footer">
        End of Sales Report - Confidential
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
