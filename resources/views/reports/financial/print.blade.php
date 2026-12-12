<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <style>
        body { font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; font-size:12px; color:#333; }
        .report-container { width:800px; margin:auto; padding:20px; }
        .header { text-align:center; border-bottom:2px solid #444; margin-bottom:20px; padding-bottom:10px; }
        .header h2 { margin:0; text-transform:uppercase; letter-spacing:2px; }
        table { width:100%; border-collapse:collapse; margin-bottom:30px; }
        th, td { border:1px solid #ccc; padding:10px; text-align:left; }
        th { background-color:#f8f9fa; }
        .highlight { background-color:#f1f8ff; }
        h3 { border-left:5px solid #0d6efd; padding-left:10px; margin-top:30px; }
        .footer { margin-top:50px; text-align:center; font-size:10px; color:#777; border-top:1px solid #eee; padding-top:10px; }
        </style>
@include('reports.partials.compact-print-grid')
</head>
<body onload="window.print()">

    <div class="report-container">

        <div class="header">
            <h2>Financial Report</h2>
            <p>Generated on <span class="info" id="current-time"></span></p>

        @if($from || $to)
        <p>From: {{ $from ?? 'Beginning' }} | To: {{ $to ?? 'Today' }}</p>
        @endif
    </div>

    <h3>Summary</h3>
    <table>
        <tr>
            <th>Net Sales (after discount)</th>
            <td class="highlight">${{ number_format($totalSales, 3) }}</td>
        </tr>
        <tr>
            <th>Total Discounts</th>
            <td>${{ number_format($totalDiscountUSD, 3) }}</td>
        </tr>
        <tr>
            <th>Average Discount Rate</th>
            <td>{{ number_format($discountPercent,1) }}%</td>
        </tr>
        <tr>
            <th>Gross Purchases</th>
            <td>${{ number_format($totalPurchases, 3) }}</td>
        </tr>
        <tr>
            <th>Supplier Rebates / Credits</th>
            <td>${{ number_format($totalSupplierAdjustments, 3) }}</td>
        </tr>
        <tr>
            <th>Net Purchases</th>
            <td>${{ number_format($netPurchases, 3) }}</td>
        </tr>
        <tr>
            <th>Cash In</th>
            <td style="color:green;">${{ number_format($cashIn, 3) }}</td>
        </tr>
        <tr>
            <th>Cash Out</th>
            <td style="color:red;">${{ number_format($cashOut, 3) }}</td>
        </tr>
        <tr style="border-top:2px solid #000;">
            <th>Net Cash Flow</th>
            <td class="highlight">${{ number_format($netCash, 3) }}</td>
        </tr>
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
