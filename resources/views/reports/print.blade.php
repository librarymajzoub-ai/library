<!DOCTYPE html>
<html>
<head>
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; color: #333; }
        .report-container { width: 900px; margin: auto; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #444; margin-bottom: 20px; padding-bottom: 10px; }
        .header h2 { margin: 0; text-transform: uppercase; letter-spacing: 2px; }
        .meta-info { margin-bottom: 20px; display: flex; justify-content: space-between; font-weight: bold; flex-wrap: wrap; gap: 10px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        th { background-color: #f8f9fa; }
        .lowest-price { background-color: #28a745; color: white; font-weight: bold; }
        .highest-price { background-color: #dc3545; color: white; font-weight: bold; }

        .summary-table td { font-weight: bold; font-size: 13px; }
        h3 { border-left: 5px solid #0d6efd; padding-left: 10px; margin-top: 30px; }

        .footer { margin-top: 50px; text-align: center; font-size: 10px; color: #777; border-top: 1px solid #eee; padding-top: 10px; }

        @media print {
            body { -webkit-print-color-adjust: exact; }
            .report-container { width: 100%; padding: 0; }
        }
    </style>
@include('reports.partials.compact-print-grid')
</head>
<body onload="window.print()">

<div class="report-container">
    <div class="header">
        <h2>Price Comparison Report</h2>
        <p>Generated on {{ now()->format('Y-m-d H:i') }}</p>
    </div>

    <div class="meta-info">
        <span>Number of Products: {{ count($products) }}</span>
        <span>Suppliers Included: {{ count($suppliers) }}</span>
    </div>

    <h3>Price Details</h3>
    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                @foreach($suppliers as $supplier)
                    <th>{{ $supplier }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
                @php
                    $prices = $product['prices'];
                    $numericPrices = array_filter($prices, fn($p) => $p !== null);
                    $minPrice = $numericPrices ? min($numericPrices) : null;
                    $maxPrice = $numericPrices ? max($numericPrices) : null;
                @endphp
                <tr>
                    <td>{{ $product['name'] }}</td>
                    @foreach($suppliers as $supplier)
                        @php $price = $prices[$supplier] ?? null; @endphp
                        <td class="
                            @if($price !== null)
                                {{ $price == $minPrice ? 'lowest-price' : ($price == $maxPrice ? 'highest-price' : '') }}
                            @endif
                        ">
                            {{ $price !== null ? '$' . number_format($price, 3) : '-' }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        End of Report - Confidential Business Data
    </div>
</div>

</body>
</html>
