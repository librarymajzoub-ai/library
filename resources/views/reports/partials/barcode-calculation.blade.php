@if($barcodeCalculation)
    <div class="report-section-card mb-4 barcode-calculation-card">
        @if($barcodeCalculation['not_found'])
            <div class="text-loss">No book or stationery item was found for barcode <strong>{{ $barcodeCalculation['barcode'] }}</strong>.</div>
        @else
            @php($total = $barcodeCalculation['totals'])
            <div class="d-flex justify-content-between gap-3 flex-wrap mb-3">
                <div>
                    <span class="field-label d-block mb-1">Barcode Calculation - {{ strtoupper($barcodeCalculation['movement_scope']) }}</span>
                    <h2 class="h5 text-white mb-1">{{ $barcodeCalculation['name'] }}</h2>
                    <span class="reports-copy">{{ ucfirst($barcodeCalculation['item_type']) }} - {{ $barcodeCalculation['barcode'] }} - {{ $barcodeCalculation['subcategory'] }}</span>
                </div>
                <div class="text-end">
                    <span class="field-label d-block mb-1">Live Current Stock</span>
                    <strong class="fs-4 text-blue">{{ number_format($barcodeCalculation['current_stock']) }}</strong>
                </div>
            </div>

            <div class="barcode-equation mb-3">
                Gross Purchased <strong>{{ number_format($total['purchased_quantity']) }}</strong>
                - Returns <strong>{{ number_format($total['returned_quantity']) }}</strong>
                = Net Purchased <strong>{{ number_format($total['net_purchased_quantity']) }}</strong>
                - Sold <strong>{{ number_format($total['sold_quantity']) }}</strong>
                = Remaining Stock <strong>{{ number_format($total['fifo_remaining_quantity']) }}</strong>
            </div>

            <div class="table-responsive">
                <table class="report-table barcode-calculation-table">
                    <thead>
                        <tr>
                            <th>Supplier</th><th class="text-end">Purchased</th><th class="text-end">Returned</th><th class="text-end">Net Purchased</th><th class="text-end">Sold</th><th class="text-end">Remaining Stock</th><th class="text-end">Purchase Value</th><th class="text-end">Sales</th><th class="text-end">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($barcodeCalculation['suppliers'] as $supplier)
                            <tr>
                                <td class="text-white fw-bold">{{ $supplier->supplier }}</td>
                                <td class="text-end">{{ number_format($supplier->purchased_quantity) }}</td>
                                <td class="text-end text-loss">{{ number_format($supplier->returned_quantity) }}</td>
                                <td class="text-end">{{ number_format($supplier->net_purchased_quantity) }}</td>
                                <td class="text-end">{{ number_format($supplier->sold_quantity) }}</td>
                                <td class="text-end text-blue">{{ number_format($supplier->fifo_remaining_quantity) }}</td>
                                <td class="text-end">${{ number_format($supplier->purchase_amount, 3) }}</td>
                                <td class="text-end">${{ number_format($supplier->sales_amount, 3) }}</td>
                                <td class="text-end {{ $supplier->net_profit >= 0 ? 'text-profit' : 'text-loss' }}">${{ number_format($supplier->net_profit, 3) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="total-row">
                        <tr>
                            <th>Total</th><th class="text-end">{{ number_format($total['purchased_quantity']) }}</th><th class="text-end">{{ number_format($total['returned_quantity']) }}</th><th class="text-end">{{ number_format($total['net_purchased_quantity']) }}</th><th class="text-end">{{ number_format($total['sold_quantity']) }}</th><th class="text-end">{{ number_format($total['fifo_remaining_quantity']) }}</th><th class="text-end">${{ number_format($total['purchase_amount'], 3) }}</th><th class="text-end">${{ number_format($total['sales_amount'], 3) }}</th><th class="text-end">${{ number_format($total['net_profit'], 3) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
@endif

<style>
.barcode-calculation-card { border-color: rgba(56, 189, 248, .45); }
.barcode-equation { padding: 12px 14px; border: 1px solid #7dd3fc; border-radius: 10px; background: #e0f2fe; color: #0f172a !important; font-weight: 600; line-height: 1.8; }
.barcode-equation strong { color: #7d102c !important; margin: 0 3px; }
.barcode-calculation-table { min-width: 1040px; }
</style>
