<!DOCTYPE html>
<html>
<head>
<title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>

<style>

body{
font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
font-size:12px;
color:#333;
}

.report-container{
width:800px;
margin:auto;
padding:20px;
}

.header{
text-align:center;
border-bottom:2px solid #444;
margin-bottom:20px;
padding-bottom:10px;
}

.header h2{
margin:0;
text-transform:uppercase;
letter-spacing:2px;
}

.meta-info{
margin-bottom:20px;
display:flex;
justify-content:space-between;
font-weight:bold;
}

table{
width:100%;
border-collapse:collapse;
margin-bottom:30px;
}

th,td{
border:1px solid #ccc;
padding:10px;
text-align:left;
}

th{
background-color:#f8f9fa;
}

.summary-table td{
font-weight:bold;
font-size:14px;
}

.highlight{
background-color:#f1f8ff;
}

h3{
border-left:5px solid #0d6efd;
padding-left:10px;
margin-top:30px;
}

.footer{
margin-top:50px;
text-align:center;
font-size:10px;
color:#777;
border-top:1px solid #eee;
padding-top:10px;
}

</style>

@include('reports.partials.compact-print-grid')
</head>

<body onload="window.print()">

<div class="report-container">

<div class="header">
<h2>Customer Sales Report</h2>
<p>Generated on <span class="info" id="current-time"></span></p>

</div>

<h3>Financial Summary</h3>

<table class="summary-table">

<tr>
<th>Net Sales</th>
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
<th>Actual Cash Collected</th>
<td style="color:green;">
${{ number_format($cashIn, 3) }}
</td>
</tr>

<tr style="border-top:2px solid #000">
<th>Net Cash Flow</th>
<td class="highlight">
${{ number_format($netCash, 3) }}
</td>
</tr>

</table>

<h3>Sales by Customer</h3>

<table>

<thead>

<tr style="background-color:#eee">

<th>Customer Name</th>
<th>Net Sales Volume</th>
<th>Outstanding Balance</th>

</tr>

</thead>

<tbody>

@foreach($customerSales as $c)

<tr>

<td>{{ $c->customer }}</td>

<td>
${{ number_format($c->net_sales_per_customer, 3) }}
</td>

<td style="color:{{ $c->outstanding > 0 ? 'red':'black' }}">

${{ number_format($c->outstanding, 3) }}

</td>

</tr>

@endforeach

</tbody>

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
