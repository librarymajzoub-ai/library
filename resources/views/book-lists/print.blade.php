<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $bookList->name ?: $bookList->school->name.' / '.$bookList->bookClass->name }} - Book List</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #333; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; }
        .report-container { width: min(900px, calc(100% - 32px)); margin: 20px auto; padding: 20px; }
        .toolbar { width: min(900px, calc(100% - 32px)); margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
        button, a { border: 1px solid #198754; border-radius: 4px; padding: 9px 14px; background: #198754; color: #fff; text-decoration: none; font: inherit; cursor: pointer; }
        a { background: #fff; color: #198754; }
        .header { text-align: center; border-bottom: 2px solid #444; margin-bottom: 20px; padding-bottom: 10px; }
        .header h1 { margin: 0; text-transform: uppercase; letter-spacing: 2px; font-size: 21px; }
        .header h2 { margin: 6px 0 0; font-size: 17px; }
        .header p { margin: 7px 0 0; color: #64748b; }
        .meta-info { margin-bottom: 20px; display: flex; justify-content: space-between; font-weight: bold; flex-wrap: wrap; gap: 10px 24px; }
        h3 { border-left: 5px solid #0d6efd; padding-left: 10px; margin: 28px 0 12px; font-size: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #f8f9fa; font-size: 11px; text-transform: uppercase; }
        td.number, th.number { text-align: right; }
        .summary-table { width: 360px; margin-left: auto; }
        .summary-table td { font-weight: bold; font-size: 13px; }
        .highlight { background: #f1f8ff; }
        .footer { margin-top: 50px; text-align: center; font-size: 10px; color: #777; border-top: 1px solid #eee; padding-top: 10px; }
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .toolbar { display: none; }
            .report-container { width: 100%; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print paper</button>
        <a href="{{ route('book-lists.index') }}">Back to lists</a>
    </div>

    <main class="report-container">
        <div class="header">
            <h1>{{ config('app.name', 'Al Maaref Majzoub Library') }}</h1>
            <h2>School Book List Report</h2>
            <p>Generated on {{ $printedAt->format('Y-m-d H:i') }}</p>
        </div>

        <div class="meta-info">
            <span>School: {{ $bookList->school->name }}</span>
            <span>Class: {{ $bookList->bookClass->name }}</span>
            <span>List: {{ $bookList->name ?: $bookList->school->name.' / '.$bookList->bookClass->name }}</span>
        </div>

        <h3>Book Details</h3>

        <table>
            <thead>
                <tr>
                    <th style="width: 42px;">#</th>
                    <th style="width: 135px;">Book code</th>
                    <th>Book title</th>
                    <th style="width: 150px;">Category</th>
                    <th class="number" style="width: 80px;">Qty</th>
                    <th class="number" style="width: 105px;">Sale price</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookList->items as $position => $item)
                    <tr>
                        <td>{{ $position + 1 }}</td>
                        <td>{{ $item->book->code ?: '-' }}</td>
                        <td>{{ $item->book->title }}</td>
                        <td>{{ $item->book->subcategory?->name ?: '-' }}</td>
                        <td class="number">{{ $item->quantity }}</td>
                        <td class="number">{{ number_format((float) $item->book->sale_price, 3) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No books have been added to this list.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="summary-table">
            <tr class="highlight"><td>Total books</td><td class="number">{{ $bookList->items->count() }}</td></tr>
            <tr><td>Prepared by</td><td>____________________</td></tr>
        </table>

        <div class="footer">End of School Book List Report - Confidential</div>
    </main>
</body>
</html>
