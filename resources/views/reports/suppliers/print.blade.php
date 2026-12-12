<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
    <style>
        @page {
            size: A4;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            color: #111827;
            background: #f8fafc;
        }

        .page {
            width: 1020px;
            max-width: 100%;
            margin: 0 auto;
            padding: 24px;
            background: #ffffff;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 18px;
            margin-bottom: 18px;
            border-bottom: 2px solid #0f172a;
        }

        .header-copy h1 {
            margin: 0 0 8px;
            font-size: 26px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .header-copy p {
            margin: 0;
            color: #475569;
            line-height: 1.6;
        }

        .meta {
            min-width: 250px;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 14px 16px;
            background: #f8fafc;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 4px 0;
        }

        .meta-row + .meta-row {
            border-top: 1px dashed #cbd5e1;
        }

        .meta-label {
            color: #64748b;
            font-weight: 600;
        }

        .meta-value {
            text-align: right;
            font-weight: 700;
            color: #0f172a;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 22px;
        }

        .summary-card {
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            padding: 14px 16px;
            background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        }

        .summary-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 8px;
        }

        .summary-value {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
        }

        .summary-note {
            margin-top: 6px;
            color: #64748b;
            font-size: 11px;
        }

        .section-title {
            margin: 26px 0 12px;
            padding-left: 10px;
            border-left: 5px solid #2563eb;
            font-size: 17px;
            color: #0f172a;
        }

        .table-shell {
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        th {
            background: #eff6ff;
            color: #334155;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            text-align: left;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .purchase-calculation-print .table-shell { border-radius: 0; }
        .purchase-calculation-print th,
        .purchase-calculation-print td {
            padding: 3px 5px;
            border: 1px solid #cbd5e1;
            font-size: 9px;
            line-height: 1.15;
            vertical-align: middle;
        }
        .purchase-calculation-print th { padding: 4px 5px; font-size: 8px; }
        .purchase-calculation-print .product-name,
        .purchase-calculation-print .product-meta { display: inline; font-size: inherit; }
        .purchase-calculation-print .product-meta::before { content: ' · '; color: #64748b; }
        .purchase-calculation-print .badge { padding: 2px 4px; font-size: 8px; }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .supplier-name {
            font-weight: 700;
            color: #0f172a;
        }

        .product-name {
            font-weight: 600;
            color: #0f172a;
        }

        .product-meta {
            margin-top: 3px;
            font-size: 11px;
            color: #64748b;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            background: #e2e8f0;
            color: #334155;
        }

        .money-positive {
            color: #0f766e;
            font-weight: 700;
        }

        .money-negative {
            color: #b91c1c;
            font-weight: 700;
        }

        .money-neutral {
            color: #0f172a;
            font-weight: 700;
        }

        .supplier-section {
            page-break-inside: avoid;
            margin-bottom: 24px;
        }

        .supplier-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            margin-bottom: 10px;
        }

        .supplier-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            color: #475569;
            font-size: 11px;
        }

        .supplier-stat {
            padding: 4px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            background: #f8fafc;
        }

        .empty-state {
            padding: 16px;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            color: #64748b;
            background: #f8fafc;
        }

        .footer {
            margin-top: 26px;
            padding-top: 12px;
            border-top: 1px solid #cbd5e1;
            text-align: center;
            color: #64748b;
            font-size: 10px;
        }

        @media print {
            body {
                background: #ffffff;
            }

            .page {
                width: auto;
                padding: 0;
            }
        }

        @media (max-width: 900px) {
            .header {
                flex-direction: column;
            }

            .meta {
                width: 100%;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
@include('reports.partials.compact-print-grid')
</head>
<body onload="window.print()">
@php
    $selectedSupplier = collect($supplierBalances)->first();
@endphp

<div class="page {{ $isPurchaseCalculation ? 'purchase-calculation-print' : '' }}">
    <div class="header">
        <div class="header-copy">
            <h1>Supplier Report</h1>
            <p>Procurement totals, remaining balances, and a clear split between stock-value reductions and realized profit for the selected reporting window.</p>
        </div>

        <div class="meta">
            <div class="meta-row">
                <span class="meta-label">Generated</span>
                <span class="meta-value" id="current-time"></span>
            </div>
            <div class="meta-row">
                <span class="meta-label">From</span>
                <span class="meta-value">{{ $from ?: 'Beginning' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">To</span>
                <span class="meta-value">{{ $to ?: 'Today' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Supplier</span>
                <span class="meta-value">
                    {{ count($supplierIds) === 1 ? ($selectedSupplier->supplier ?? 'Selected Supplier') : (count($supplierIds) > 1 ? count($supplierIds) . ' Selected Suppliers' : 'All Suppliers') }}
                </span>
            </div>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-label">Total Purchases</div>
            <div class="summary-value">${{ number_format($summary['total_purchases'] ?? 0, 3) }}</div>
            <div class="summary-note">Net purchase value for the visible suppliers.</div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Total Items</div>
            <div class="summary-value">{{ number_format($summary['total_item_count'] ?? 0) }}</div>
            <div class="summary-note">Total purchased item quantity in the visible calculations.</div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Supplier Outstanding</div>
            <div class="summary-value">${{ number_format($summary['total_balance'] ?? 0, 3) }}</div>
            <div class="summary-note">Covers all subcategories for the selected suppliers and dates, after payments and rebates.</div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Supplier Rebates</div>
            <div class="summary-value">${{ number_format($summary['total_adjustments'] ?? 0, 3) }}</div>
            <div class="summary-note">Later supplier discount documents in the selected period.</div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Inventory Value Reduction</div>
            <div class="summary-value">${{ number_format($summary['total_inventory_reduction'] ?? 0, 3) }}</div>
            <div class="summary-note">Supplier discount value still sitting in remaining stock. Not profit yet.</div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Sold Qty Cost Correction</div>
            <div class="summary-value">${{ number_format($summary['total_cogs_correction'] ?? 0, 3) }}</div>
            <div class="summary-note">Only the sold portion of a later supplier discount changes realized profit.</div>
        </div>
        <div class="summary-card">
            <div class="summary-label">Realized Profit</div>
            <div class="summary-value">${{ number_format($summary['total_profit'] ?? 0, 3) }}</div>
            <div class="summary-note">Profit from sold quantities allocated back to supplier layers.</div>
        </div>
    </div>

    <h2 class="section-title">Supplier Summary</h2>
    <div class="table-shell">
        <table>
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th class="text-center">Items</th>
                    <th class="text-end">Total Purchases</th>
                    <th class="text-end">Rebates</th>
                    <th class="text-end">Stock Impact</th>
                    <th class="text-end">Sold Correction</th>
                    <th class="text-center">Sold Qty</th>
                    <th class="text-end">Realized Profit</th>
                    <th class="text-end">Supplier Balance (All Subcategories)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($supplierBalances as $row)
                    <tr>
                        <td class="supplier-name">{{ $row->supplier }}</td>
                        <td class="text-center">{{ number_format($row->item_count ?? 0) }}</td>
                        <td class="text-end">${{ number_format($row->total, 3) }}</td>
                        <td class="text-end">${{ number_format($row->adjustments, 3) }}</td>
                        <td class="text-end">${{ number_format($row->inventory_reduction, 3) }}</td>
                        <td class="text-end">${{ number_format($row->cogs_correction, 3) }}</td>
                        <td class="text-center">{{ number_format($row->sold_quantity, 0) }}</td>
                        <td class="text-end {{ $row->profit >= 0 ? 'money-positive' : 'money-negative' }}">${{ number_format($row->profit, 3) }}</td>
                        <td class="text-end {{ $row->balance > 0 ? 'money-negative' : 'money-neutral' }}">${{ number_format($row->balance, 3) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">No supplier rows matched the selected filters.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @foreach($supplierBalances as $row)
        <section class="supplier-section">
            <div class="supplier-head">
                <h2 class="section-title" style="margin: 0;">{{ $row->supplier }} Product Details</h2>
                <div class="supplier-stats">
                    <span class="supplier-stat">Purchases: ${{ number_format($row->total, 3) }}</span>
                    <span class="supplier-stat">Items: {{ number_format($row->item_count ?? 0) }}</span>
                    <span class="supplier-stat">Rebates: ${{ number_format($row->adjustments, 3) }}</span>
                    <span class="supplier-stat">Stock Impact: ${{ number_format($row->inventory_reduction, 3) }}</span>
                    <span class="supplier-stat">Sold Correction: ${{ number_format($row->cogs_correction, 3) }}</span>
                    <span class="supplier-stat">Sold: {{ number_format($row->sold_quantity, 0) }}</span>
                    <span class="supplier-stat">Supplier balance (all subcategories): ${{ number_format($row->balance, 3) }}</span>
                </div>
            </div>

            <div class="table-shell">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Subcategory</th>
                            <th class="text-center">Type</th>
                            <th class="text-center">Gross Purchased</th>
                            <th class="text-center">Returned</th>
                            <th class="text-center">Net Purchased</th>
                            <th class="text-center">Remaining Stock</th>
                            <th class="text-center">Actual Stock</th>
                            <th class="text-center">Sold</th>
                            <th class="text-end">Avg Cost</th>
                            <th class="text-end">Purchase Amount</th>
                            <th class="text-end">Rebates</th>
                            <th class="text-end">Remaining Stock Impact</th>
                            <th class="text-end">Sold Qty Correction</th>
                            <th class="text-end">Realized Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($row->products as $product)
                            <tr>
                                <td>
                                    <div class="product-name">{{ $product->name }}</div>
                                    <div class="product-meta">{{ $product->code ?: 'No code' }}</div>
                                </td>
                                <td>{{ $product->subcategory }}</td>
                                <td class="text-center">
                                    <span class="badge">{{ ucfirst($product->item_type) }}</span>
                                </td>
                                <td class="text-center">{{ number_format($product->purchased_quantity, 0) }}</td>
                                <td class="text-center">{{ number_format($product->returned_quantity, 0) }}</td>
                                <td class="text-center">{{ number_format($product->net_purchased_quantity, 0) }}</td>
                                <td class="text-center">{{ number_format($product->remaining_quantity, 0) }}</td>
                                <td class="text-center">{{ number_format($product->current_stock, 0) }}</td>
                                <td class="text-center">{{ number_format($product->sold_quantity, 0) }}</td>
                                <td class="text-end">${{ number_format($product->avg_cost, 3) }}</td>
                                <td class="text-end">${{ number_format($product->purchase_amount, 3) }}</td>
                                <td class="text-end">${{ number_format($product->discount_amount, 3) }}</td>
                                <td class="text-end">${{ number_format($product->inventory_reduction, 3) }}</td>
                                <td class="text-end">${{ number_format($product->cogs_correction, 3) }}</td>
                                <td class="text-end {{ $product->realized_profit >= 0 ? 'money-positive' : 'money-negative' }}">${{ number_format($product->realized_profit, 3) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15">
                                    <div class="empty-state">No product movement found for this supplier in the selected period.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="product-meta" style="margin-top: 8px;">
                Net Purchased = Gross Purchased - Returned. Actual Stock is the live product quantity; Remaining Stock is the supplier-cost allocation. Remaining Stock Impact lowers inventory value only. Sold Qty Correction affects realized profit only for quantities already sold.
            </div>
        </section>
    @endforeach

    <div class="footer">End of Report - Internal Supplier Performance and Liability Summary</div>
</div>

<script>
(function () {
    const now = new Date();
    const pad = (value) => String(value).padStart(2, '0');
    document.getElementById('current-time').textContent =
        `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
})();
</script>
</body>
</html>
