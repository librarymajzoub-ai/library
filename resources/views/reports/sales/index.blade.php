@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container-fluid py-5 position-relative" style="z-index: 2; max-width: 1300px;">

        {{-- HEADER --}}
        <div class="reports-header no-print">
            <div>
                <div class="reports-kicker">PERFORMANCE ANALYTICS</div>
                <h1 class="reports-title">Sales Analysis</h1>
                <p class="reports-copy">Visualize revenue trends, discount impacts, and customer contributions in real-time.</p>
            </div>
            <div class="reports-header-actions">
                <a href="{{ route('reports.index') }}" class="reports-back">⬅ Back to Reports</a>
                <form method="GET" action="{{ route('reports.sales.print') }}" target="_blank" class="print-options-form">
                    @foreach(request()->except('show_product_tracking') as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $nestedValue)
                                <input type="hidden" name="{{ $key }}[]" value="{{ $nestedValue }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label class="print-toggle">
                        <input type="hidden" name="show_product_tracking" value="0">
                        <input type="checkbox" name="show_product_tracking" value="1" checked>
                        <span>Print product tracking</span>
                    </label>
                    <button type="submit" class="action-btn btn-dark-glass px-4">
                        Print Report
                    </button>
                </form>
            </div>
        </div>

        {{-- FILTERS --}}
        <div class="report-section-card mb-4 no-print">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="field-label">From Date</label>
                    <input type="date" name="from" value="{{ $from }}" class="inv-input">
                </div>
                <div class="col-md-2">
                    <label class="field-label">To Date</label>
                    <input type="date" name="to" value="{{ $to }}" class="inv-input">
                </div>
                <div class="col-md-2">
                    <label class="field-label">Customer</label>
                    <select name="customer_id" class="inv-input">
                        <option value="">All Customers</option>
                        @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $customerOptions)
                            @if($customerOptions->isNotEmpty())
                                <optgroup label="{{ $group }}">
                                    @foreach($customerOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                        <option value="{{ $customer->id }}" @selected((int) $customerId === (int) $customer->id)>{{ $customer->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="field-label">Supplier</label>
                    <div class="sales-multi-filter" data-filter-kind="supplier" data-placeholder="All Suppliers">
                        <button type="button" class="sales-multi-trigger" aria-expanded="false"><span>{{ $supplierIds->isEmpty() ? 'All Suppliers' : $supplierIds->count() . ' suppliers selected' }}</span><span class="sales-multi-chevron">&#9662;</span></button>
                        <div class="sales-multi-menu" hidden>
                            <div class="sales-multi-actions"><button type="button" data-multi-action="all">Select all</button><button type="button" data-multi-action="none">Clear all</button></div>
                            @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                                <label class="sales-multi-option"><input type="checkbox" name="supplier_ids[]" value="{{ $supplier->id }}" @checked($supplierIds->contains((int) $supplier->id))><span>{{ $supplier->name }}</span></label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="field-label">Barcode Calculation</label>
                    <input type="search" name="barcode" value="{{ $barcode }}" class="inv-input" placeholder="Scan or enter barcode" data-barcode-input data-barcode-scan-target data-barcode-submit-on-scan="true" autocomplete="off">
                </div>
                <div class="col-md-4">
                    <label class="field-label">Subcategories</label>
                    <div class="sales-multi-filter" data-filter-kind="subcategory" data-placeholder="Optional - all selected categories">
                        <button type="button" class="sales-multi-trigger" aria-expanded="false">
                            <span>All Subcategories</span><span class="sales-multi-chevron">&#9662;</span>
                        </button>
                        <div class="sales-multi-menu sales-multi-menu-wide" hidden>
                            <input type="hidden" name="category_filter" value="1">
                            <div class="sales-category-toggles">
                                <label class="sales-multi-option sales-category-option">
                                    <input type="checkbox" name="types[]" value="book" data-category-toggle="book" @checked($types->isEmpty() || $types->contains('book'))>
                                    <span>All Books</span>
                                </label>
                                <label class="sales-multi-option sales-category-option">
                                    <input type="checkbox" name="types[]" value="stationery" data-category-toggle="stationery" @checked($types->isEmpty() || $types->contains('stationery'))>
                                    <span>All Stationery</span>
                                </label>
                            </div>
                            <div class="sales-multi-group" data-subcategory-group="book">Books</div>
                        @foreach($bookSubcategories as $subcategory)
                                <label class="sales-multi-option" data-subcategory-type="book">
                                    <input type="checkbox" name="subcategory_keys[]" value="book:{{ $subcategory->id }}" data-item-type="book" @checked($subcategoryKeys->contains('book:' . $subcategory->id))>
                                    <span>{{ $subcategory->name }}</span>
                                </label>
                        @endforeach
                            <div class="sales-multi-group" data-subcategory-group="stationery">Stationery</div>
                        @foreach($stationerySubcategories as $subcategory)
                                <label class="sales-multi-option" data-subcategory-type="stationery">
                                    <input type="checkbox" name="subcategory_keys[]" value="stationery:{{ $subcategory->id }}" data-item-type="stationery" @checked($subcategoryKeys->contains('stationery:' . $subcategory->id))>
                                    <span>{{ $subcategory->name }}</span>
                                </label>
                        @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-md-4 report-actions">
                    <button class="action-btn btn-primary-glass">Filter Analysis</button>
                    <a href="{{ route('reports.sales') }}" class="action-btn btn-dark-glass">Reset</a>
                </div>
            </form>
        </div>

        @if(!$reportLoaded)
            <div class="report-section-card text-center py-5">
                <h2 class="reports-title" style="font-size: 1.5rem;">Choose filters to load sales analysis</h2>
                <p class="reports-copy mb-0">Search by barcode, period, supplier, or category, then click Filter Analysis.</p>
            </div>
        @else
        @include('reports.partials.barcode-calculation')

        @if($barcodeCalculation && ! $barcodeCalculation['not_found'])
            <div class="report-section-card mb-4">
                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
                    <div>
                        <span class="field-label d-block mb-1">Barcode Sales by Customer</span>
                        <span class="reports-copy">Every sale and return for {{ $barcodeCalculation['barcode'] }} is grouped by customer.</span>
                    </div>
                    <span class="badge-pill">{{ number_format($barcodeCustomerSales->count()) }} customer{{ $barcodeCustomerSales->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="table-responsive">
                    <table class="report-table report-table-wide">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th class="text-end">Invoices</th>
                                <th class="text-end">Net Qty</th>
                                <th class="text-end">Net Sales</th>
                                <th class="text-end">Cost</th>
                                <th class="text-end">Net Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($barcodeCustomerSales as $row)
                                <tr>
                                    <td class="text-white fw-bold">{{ $row->customer }}</td>
                                    <td class="text-end">{{ number_format($row->invoice_count) }}</td>
                                    <td class="text-end">{{ number_format($row->quantity_sold) }}</td>
                                    <td class="text-end text-blue fw-bold">${{ number_format($row->sales_amount, 3) }}</td>
                                    <td class="text-end">${{ number_format($row->cost_amount, 3) }}</td>
                                    <td class="text-end {{ $row->net_profit >= 0 ? 'text-green' : 'text-red' }} fw-bold">${{ number_format($row->net_profit, 3) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4">No sales were found for this barcode in the selected period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($barcodeCustomerSales->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <th colspan="2" class="text-end text-white">Totals</th>
                                    <th class="text-end">{{ number_format($barcodeCustomerSales->sum('quantity_sold')) }}</th>
                                    <th class="text-end text-blue">${{ number_format($barcodeCustomerSales->sum('sales_amount'), 3) }}</th>
                                    <th class="text-end">${{ number_format($barcodeCustomerSales->sum('cost_amount'), 3) }}</th>
                                    <th class="text-end {{ $barcodeCustomerSales->sum('net_profit') >= 0 ? 'text-green' : 'text-red' }}">${{ number_format($barcodeCustomerSales->sum('net_profit'), 3) }}</th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endif

        {{-- SUMMARY CARDS --}}
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card stat-blue">
                    <span class="stat-label">Net Sales</span>
                    <strong class="stat-value">${{ number_format($totalSales, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-amber">
                    <span class="stat-label">Discounts Given</span>
                    <strong class="stat-value">${{ number_format($totalDiscountUSD, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-cyan">
                    <span class="stat-label">Avg. Discount %</span>
                    <strong class="stat-value">{{ number_format($discountPercent, 1) }}%</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-red">
                    <span class="stat-label">Total Purchases</span>
                    <strong class="stat-value">${{ number_format($totalPurchases, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-amber">
                    <span class="stat-label">Cost Of Goods Sold</span>
                    <strong class="stat-value">${{ number_format($totalCostOfGoods, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-blue">
                    <span class="stat-label">Net Profit</span>
                    <strong class="stat-value">${{ number_format($netProfit, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-cyan">
                    <span class="stat-label">Gross Profit</span>
                    <strong class="stat-value">${{ number_format($grossProfit, 3) }}</strong>
                </div>
            </div>
        </div>

        {{-- TREND & CUSTOMERS --}}
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="report-section-card h-100">
                    <div class="d-flex justify-content-between mb-4">
                        <span class="field-label m-0">📈 Sales Trendline</span>
                    </div>
                    <div style="height: 350px;">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="report-section-card h-100">
                    <span class="field-label mb-1">👥 Sales by Customer</span>
                    <p class="reports-copy mb-3">
                        {{ $customerId ? optional($customers->firstWhere('id', $customerId))->name : 'All customers' }}
                        &middot; {{ $from ?: 'Beginning' }} to {{ $to ?: 'Today' }}
                    </p>
                    <div class="table-responsive">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customerSales as $row)
                                <tr>
                                    <td class="text-white fw-bold">{{ $row->customer }}</td>
                                    <td class="text-end text-blue fw-bold">
                                        @if($row->total_sales < 0)
                                            <span class="text-red">(${{ number_format(abs($row->total_sales), 3) }})</span>
                                        @else
                                            ${{ number_format($row->total_sales, 3) }}
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="2" class="text-center py-4">No customer sales found for this period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                            @if($customerSales->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <th class="text-white">Net Total</th>
                                    <th class="text-end text-blue">${{ number_format($customerSales->sum('total_sales'), 3) }}</th>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-2 mb-4">
            <div class="col-md-3">
                <div class="stat-card stat-cyan">
                    <span class="stat-label">Tracked Products</span>
                    <strong class="stat-value">{{ number_format($productSummary['product_count']) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-blue">
                    <span class="stat-label">Quantity Sold</span>
                    <strong class="stat-value">{{ number_format($productSummary['quantity_sold'], 0) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-amber">
                    <span class="stat-label">Tracked Sales</span>
                    <strong class="stat-value">${{ number_format($productSummary['sales_amount'], 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-red">
                    <span class="stat-label">Tracked Net Profit</span>
                    <strong class="stat-value">${{ number_format($productSummary['net_profit'], 3) }}</strong>
                </div>
            </div>
        </div>

        <div class="report-section-card">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <span class="field-label m-0">Product Tracking</span>
                <span class="reports-copy m-0">Track sales by product, category, subcategory, and contributing suppliers.</span>
            </div>
            <div class="table-responsive">
                <table class="report-table report-table-wide">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Product</th>
                            <th>Subcategory</th>
                            <th>Suppliers</th>
                            <th class="text-end">Purchased Qty</th>
                            <th class="text-end">Qty Sold</th>
                            <th class="text-end">Remaining Stock</th>
                            <th class="text-end">Sales</th>
                            <th class="text-end">Cost</th>
                            <th class="text-end">Net Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productRows->take(250) as $row)
                            <tr>
                                <td>{{ $row->category }}</td>
                                <td class="text-white fw-bold">{{ $row->product }}</td>
                                <td class="text-white">{{ $row->subcategory }}</td>
                                <td class="supplier-list">{{ $row->suppliers ?: 'N/A' }}</td>
                                <td class="text-end text-white" data-purchased-qty="{{ (int) $row->purchased_qty }}">{{ number_format($row->purchased_qty, 0) }}</td>
                                <td class="text-end">{{ number_format($row->quantity_sold, 0) }}</td>
                                <td class="text-end text-white" data-ending-stock-qty="{{ (int) $row->ending_stock_qty }}">{{ number_format($row->ending_stock_qty, 0) }}</td>
                                <td class="text-end text-blue fw-bold">${{ number_format($row->sales_amount, 3) }}</td>
                                <td class="text-end">${{ number_format($row->cost_amount, 3) }}</td>
                                <td class="text-end {{ $row->net_profit >= 0 ? 'text-green' : 'text-red' }} fw-bold">${{ number_format($row->net_profit, 3) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4">No product sales found for the selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="7" class="text-end text-white">Totals</th>
                            <th class="text-end text-blue">${{ number_format($productSummary['sales_amount'], 3) }}</th>
                            <th class="text-end text-white">${{ number_format($productSummary['cost_amount'], 3) }}</th>
                            <th class="text-end {{ $productSummary['net_profit'] >= 0 ? 'text-green' : 'text-red' }}">${{ number_format($productSummary['net_profit'], 3) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @if($productRows->count() > 250)
                <div class="small text-muted mt-3">Showing the first 250 products for faster loading. Use the filters or Print to view the complete report.</div>
            @endif
        </div>
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');

/* Base Layout & Theme */
.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}
.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 400px; height: 400px; background: #0ea5e9; right: -50px; top: -50px; }
.reports-spot-two { width: 400px; height: 400px; background: #10b981; left: -50px; bottom: -50px; }

/* Header */
.reports-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
.reports-kicker { color: #38bdf8; font-size: 0.7rem; letter-spacing: 0.2em; margin-bottom: 8px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.2rem; margin: 0; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; max-width: 500px; }

/* UI Components */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 20px; padding: 24px;
}
.field-label { display: block; font-size: 0.65rem; color: #64748b; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.12em; }
.inv-input {
    width: 100%; background: #0f172a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px; color: #f8fafc; padding: 10px; font-size: 0.85rem;
}
.report-section-card.no-print { position: relative; overflow: visible; z-index: 40; }
.sales-multi-filter { position: relative; }
.sales-multi-trigger {
    width: 100%; min-height: 42px; display: flex; align-items: center; justify-content: space-between; gap: 8px;
    padding: 10px 12px; background: #fff; color: #20242c; border: 1px solid #bcc3cc; border-radius: 2px;
    font: inherit; font-size: .85rem; text-align: left; cursor: pointer;
}
.sales-multi-trigger:focus, .sales-multi-filter.is-open .sales-multi-trigger {
    border-color: #6f1028; box-shadow: 0 0 0 3px rgba(111,16,40,.12); outline: none;
}
.sales-multi-trigger > span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sales-multi-chevron { color: #66707d; transition: transform .16s ease; }
.sales-multi-filter.is-open .sales-multi-chevron { transform: rotate(180deg); }
.sales-multi-menu {
    position: absolute; top: calc(100% + 6px); left: 0; z-index: 90; width: 100%; min-width: 220px;
    max-height: 290px; overflow-y: auto; padding: 7px; background: #fff; color: #20242c;
    border: 1px solid #bcc3cc; border-radius: 2px; box-shadow: 0 14px 34px rgba(32,36,44,.18);
}
.sales-multi-menu-wide { min-width: 280px; }
.sales-multi-actions { display: flex; gap: 6px; padding: 2px 2px 7px; margin-bottom: 4px; border-bottom: 1px solid #d9dde3; }
.sales-multi-actions button {
    border: 1px solid #cda9b4; border-radius: 2px; padding: 5px 7px; background: #f6e9ed;
    color: #6f1028; font: inherit; font-size: .7rem; cursor: pointer;
}
.sales-category-toggles{margin-bottom:5px;padding-bottom:5px;border-bottom:1px solid #d9dde3}.sales-category-option{font-weight:800;color:#430716}
.sales-filter-help{display:block;margin-top:6px;color:#64748b;font-size:.68rem;line-height:1.35}
.sales-multi-option { display: flex; align-items: center; gap: 9px; width: 100%; padding: 8px; color: #20242c; cursor: pointer; font-size: .8rem; }
.sales-multi-option:hover { background: #fbf5f7; }
.sales-multi-option input { width: 16px; height: 16px; accent-color: #6f1028; flex: 0 0 auto; }
.sales-multi-group { padding: 8px 8px 4px; color: #6f1028; font-size: .66rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }

/* Stat Cards */
.stat-card { padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05); background: rgba(15, 23, 42, 0.6); }
.stat-label { font-size: 0.65rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.1em; }
.stat-value { font-family: 'Syne', sans-serif; font-size: 1.5rem; display: block; margin-top: 5px; }

.stat-blue .stat-value { color: #38bdf8; }
.stat-amber .stat-value { color: #f59e0b; }
.stat-cyan .stat-value { color: #22d3ee; }
.stat-red .stat-value { color: #ef4444; }

/* Table */
.report-table { width: 100%; border-collapse: collapse; }
.report-table th { padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.1); font-size: 0.65rem; color: #64748b; text-transform: uppercase; }
.report-table td { padding: 14px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.85rem; }
.report-table tfoot th,
.report-table tfoot td {
    padding: 14px 12px;
    border-top: 1px solid rgba(255,255,255,0.14);
    font-size: 0.78rem;
    text-transform: uppercase;
    background: rgba(15, 23, 42, 0.72);
}
.report-table-wide { min-width: 1120px; }
.supplier-list { min-width: 220px; white-space: normal; color: #f8fafc; }

/* Buttons */
.action-btn { border: none; border-radius: 12px; padding: 10px 18px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; text-decoration: none; text-align: center; display: inline-flex; align-items: center; justify-content: center; }
.btn-primary-glass { background: #38bdf8; color: #081018; }
.btn-dark-glass { background: rgba(255,255,255,0.05); color: #f8fafc; border: 1px solid rgba(255,255,255,0.1); }
.reports-back { text-decoration: none; color: #dbeafe; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem; }
.print-options-form { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
.print-toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #dbeafe;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 999px;
    padding: 9px 14px;
    font-size: 0.75rem;
    cursor: pointer;
}
.print-toggle input[type="checkbox"] { width: 15px; height: 15px; accent-color: #38bdf8; }

@media print { .no-print { display: none !important; } .reports-shell { background: white; color: black; } }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.sales-multi-filter').forEach(function (filter) {
        const trigger = filter.querySelector('.sales-multi-trigger');
        const menu = filter.querySelector('.sales-multi-menu');
        const label = trigger.querySelector('span:first-child');
        const inputs = Array.from(filter.querySelectorAll('input[type="checkbox"]'));

        const updateLabel = function () {
            const selected = inputs.filter(input => input.checked).map(input => input.nextElementSibling.textContent.trim());
            label.textContent = selected.length === 0
                ? filter.dataset.placeholder
                : (selected.length <= 2 ? selected.join(', ') : `${selected.length} selected`);
        };
        const close = function () {
            filter.classList.remove('is-open');
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        };

        trigger.addEventListener('click', function () {
            const shouldOpen = menu.hidden;
            document.querySelectorAll('.sales-multi-filter.is-open').forEach(function (openFilter) {
                openFilter.classList.remove('is-open');
                openFilter.querySelector('.sales-multi-menu').hidden = true;
                openFilter.querySelector('.sales-multi-trigger').setAttribute('aria-expanded', 'false');
            });
            if (shouldOpen) {
                filter.classList.add('is-open');
                menu.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
        inputs.forEach(input => input.addEventListener('change', updateLabel));
        filter.querySelectorAll('[data-multi-action]').forEach(function (action) {
            action.addEventListener('click', function () {
                const checked = action.dataset.multiAction === 'all';
                inputs.forEach(input => { input.checked = checked; });
                updateLabel();
            });
        });
        document.addEventListener('click', function (event) {
            if (!filter.contains(event.target)) close();
        });
        filter.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
                trigger.focus();
            }
        });
        updateLabel();
    });

    const subcategoryFilter = document.querySelector('[data-filter-kind="subcategory"]');
    if (subcategoryFilter) {
        const categoryInputs = Array.from(subcategoryFilter.querySelectorAll('input[data-category-toggle]'));
        const subcategoryInputs = Array.from(subcategoryFilter.querySelectorAll('input[data-item-type]'));
        const productFilter = document.getElementById('salesProductFilter');
        const syncSubcategoryChoices = function () {
            const selectedTypes = categoryInputs.filter(input => input.checked).map(input => input.dataset.categoryToggle);

            ['book', 'stationery'].forEach(function (type) {
                const isAvailable = selectedTypes.includes(type);
                subcategoryFilter.querySelector(`[data-subcategory-group="${type}"]`)?.toggleAttribute('hidden', !isAvailable);
                subcategoryFilter.querySelectorAll(`[data-subcategory-type="${type}"]`).forEach(function (option) {
                    option.toggleAttribute('hidden', !isAvailable);
                    const input = option.querySelector('input');
                    if (!isAvailable) input.checked = false;
                });
            });

            if (productFilter) {
                const productOptions = Array.from(productFilter.querySelectorAll('option[data-item-type]'));
                productOptions.forEach(function (option) {
                    option.hidden = !selectedTypes.includes(option.dataset.itemType);
                });
                if (productFilter.selectedOptions[0]?.hidden) productFilter.value = '';
                productFilter.options[0].textContent = selectedTypes.length === 1
                    ? `All ${selectedTypes[0] === 'book' ? 'Books' : 'Stationery'}`
                    : 'All Products';
            }

            const selectedSubcategories = subcategoryInputs.filter(input => input.checked);
            const enabledCategories = categoryInputs.filter(input => input.checked).map(input => input.nextElementSibling.textContent.trim());
            subcategoryFilter.querySelector('.sales-multi-trigger span:first-child').textContent = selectedSubcategories.length
                ? `${enabledCategories.join(', ')} - ${selectedSubcategories.length} subcategories`
                : (enabledCategories.join(', ') || 'No categories enabled');
        };

        categoryInputs.forEach(function (input) {
            input.addEventListener('change', function () {
                subcategoryInputs.forEach(subcategory => { subcategory.checked = false; });
                syncSubcategoryChoices();
            });
        });
        syncSubcategoryChoices();
    }

    const chartCanvas = document.getElementById('salesChart');
    if (!chartCanvas || typeof Chart === 'undefined') return;
    const ctx = chartCanvas.getContext('2d');

    // Create a gradient for the line
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(56, 189, 248, 0.3)');
    gradient.addColorStop(1, 'rgba(56, 189, 248, 0)');

    const labels = @json($dailySales->pluck('sale_date'));
    const data = @json($dailySales->pluck('daily_net'));

    new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Daily Net Sales ($)',
                data,
                borderColor: '#38bdf8',
                borderWidth: 3,
                pointBackgroundColor: '#38bdf8',
                pointHoverRadius: 6,
                fill: true,
                backgroundColor: gradient,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { color: '#64748b', font: { family: 'DM Mono' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b', font: { family: 'DM Mono' } }
                }
            }
        }
    });
});
</script>
@endsection
