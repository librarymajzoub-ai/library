<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <style>
        body {
            font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
            font-size:12px;
            color:#333;
            margin:0;
            padding:0;
        }
        .report-container {
            width:800px;
            margin:auto;
            padding:20px;
        }
        .header {
            text-align:center;
            border-bottom:2px solid #444;
            margin-bottom:20px;
            padding-bottom:10px;
        }
        .header h2 {
            margin:0;
            text-transform:uppercase;
            letter-spacing:2px;
        }
        .info {
            margin-bottom:20px;
        }
        .info p {
            margin:4px 0;
        }
        table {
            width:100%;
            border-collapse:collapse;
            margin-bottom:30px;
        }
        th, td {
            border:1px solid #ccc;
            padding:10px;
            text-align:left;
        }
        th {
            background-color:#f8f9fa;
        }
        .highlight {
            background-color:#f1f8ff;
        }
        h3 {
            border-left:5px solid #0d6efd;
            padding-left:10px;
            margin-top:30px;
        }
        .footer {
            margin-top:50px;
            text-align:center;
            font-size:10px;
            color:#777;
            border-top:1px solid #eee;
            padding-top:10px;
        }
    </style>
</head>
<body onload="window.print()">

    <div class="report-container">

    <div class="header">
        <h2>Inventory Report</h2>
        <p>Generated on <span class="info" id="current-time"></span></p>

    </div>

    <div class="info">
        <p><strong>Date & Time:</strong> {{ optional($session->recorded_at ?? $session->created_at)->format('Y-m-d H:i') ?? $session->date }}</p>
        @if(Auth::user()->role === 'admin')
        <p><strong>User:</strong> {{ $session->items->first()?->user?->name ?? 'N/A' }}</p>
        @endif
        <p><strong>Total Items:</strong> {{ $session->items->count() }}</p>
    </div>

    <h3>Inventory Details</h3>
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Code</th>
                <th>Type</th>
                <th>Quantity</th>
            </tr>
        </thead>
        <tbody>
            @foreach($session->items as $item)
                <tr>
                    <td>{{ $item->display_name }}</td>
                    <td>{{ $item->display_code }}</td>
                    <td>{{ ucfirst($item->item_type) }}</td>
                    <td>{{ $item->quantity }}</td>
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
