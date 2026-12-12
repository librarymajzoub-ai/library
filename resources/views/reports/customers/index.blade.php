@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1200px;">

        {{-- HEADER SECTION --}}
        <div class="reports-header">
            <div>
                <div class="reports-kicker">PARTNER ANALYTICS</div>
                <h1 class="reports-title">Customer Report</h1>
                <p class="reports-copy">Track customer revenue, discount impacts, and outstanding balances with precision.</p>
            </div>
            <a href="{{ route('reports.index') }}" class="reports-back">⬅ Back to Reports</a>
        </div>

        {{-- FILTER SECTION --}}
        <div class="report-section-card report-filter-card mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="field-label">From Date</label>
                    <input type="date" name="from_date" class="inv-input" value="{{ request('from_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="field-label">To Date</label>
                    <input type="date" name="to_date" class="inv-input" value="{{ request('to_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="field-label">Customers</label>
                    <div class="customer-multi-filter" data-placeholder="All Customers">
                        <button type="button" class="customer-multi-trigger" aria-expanded="false">
                            <span>{{ $customerIds->isEmpty() ? 'All Customers' : $customerIds->count() . ' customers selected' }}</span>
                            <span class="customer-multi-chevron">⌄</span>
                        </button>
                        <div class="customer-multi-menu" hidden>
                            <div class="customer-multi-actions">
                                <button type="button" data-customer-action="all">Select all</button>
                                <button type="button" data-customer-action="none">Clear all</button>
                            </div>
                            @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $customerOptions)
                                @if($customerOptions->isNotEmpty())
                                    <div class="customer-multi-group">{{ $group }}</div>
                                    @foreach($customerOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                        <label class="customer-multi-option">
                                            <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" @checked($customerIds->contains((int) $customer->id))>
                                            <span>{{ $customer->name }}</span>
                                        </label>
                                    @endforeach
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-md-3 report-actions">
                    <button class="action-btn btn-primary-glass">Filter</button>
                    <a href="{{ route('reports.customers') }}" class="action-btn btn-dark-glass">Reset</a>
                    <a href="{{ route('reports.customers.print', request()->all()) }}" target="_blank" class="action-btn btn-dark-glass">
                        Print
                    </a>
                </div>
            </form>
        </div>

        @if(!$reportLoaded)
            <div class="report-section-card text-center py-5">
                <h2 class="section-title">Choose filters to load the customer report</h2>
                <p class="reports-copy mb-0">Select a date range or one or more customers, then click Filter.</p>
            </div>
        @else
        {{-- SUMMARY CARDS --}}
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card stat-green">
                    <span class="stat-label">Gross Sales</span>
                    <strong class="stat-value">{{ number_format($grossSales, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-amber">
                    <span class="stat-label">Total Discount</span>
                    <strong class="stat-value">{{ number_format($discountTotal, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-blue">
                    <span class="stat-label">Net Sales</span>
                    <strong class="stat-value">{{ number_format($netSales, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-red">
                    <span class="stat-label">Total Balance</span>
                    <strong class="stat-value">{{ number_format($totalBalance, 3) }}</strong>
                </div>
            </div>
        </div>

        {{-- DATA TABLE --}}
        <div class="report-section-card">
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th class="text-end">Gross Sales</th>
                            <th class="text-end">Discount</th>
                            <th class="text-end">Net Sales</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customerBalances as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold">{{ $row->customer }}</td>
                            <td class="text-end text-green">{{ number_format($row->gross_sales, 3) }}</td>
                            <td class="text-end text-amber">{{ number_format($row->discount_amount, 3) }}</td>
                            <td class="text-end text-blue">{{ number_format($row->net_sales, 3) }}</td>
                            <td class="text-end">{{ number_format($row->paid, 3) }}</td>
                            <td class="text-end text-red fw-bold">{{ number_format($row->balance, 3) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');

/* Base Layout */
.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative;
    overflow: hidden;
    color: #f8fafc;
    font-family: 'DM Mono', monospace;
}

.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.reports-spot-one { width: 400px; height: 400px; background: #0ea5e9; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #10b981; left: -100px; bottom: -100px; }

/* Header */
.reports-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
.reports-kicker { color: #38bdf8; font-size: 0.7rem; letter-spacing: 0.2em; margin-bottom: 8px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.2rem; margin: 0; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; margin-top: 10px; }

.reports-back {
    text-decoration: none; color: #dbeafe; background: rgba(255,255,255,0.05);
    padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1);
    font-size: 0.75rem; transition: 0.2s;
}
.reports-back:hover { background: rgba(255,255,255,0.1); }

/* Section Cards */
.report-section-card {
    background: rgba(30, 41, 59, 0.5);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 24px;
}

/* Form Elements */
.field-label { display: block; font-size: 0.65rem; color: #94a3b8; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.1em; }
.inv-input {
    width: 100%; background: #0f172a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 10px; color: #f8fafc; padding: 10px; font-size: 0.85rem;
}
.inv-input:focus { outline: none; border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2); }

.customer-multi-filter { position: relative; }
.customer-multi-trigger {
    width: 100%; min-height: 42px; display: flex; align-items: center; justify-content: space-between; gap: 8px;
    background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #f8fafc;
    padding: 10px; font: inherit; font-size: 0.85rem; text-align: left;
}
.customer-multi-trigger > span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.customer-multi-chevron { color: #94a3b8; font-size: 1.2rem; line-height: 1; }
.customer-multi-menu {
    position: absolute; z-index: 50; top: calc(100% + 6px); left: 0; width: 100%; min-width: 240px; max-height: 280px;
    overflow-y: auto; padding: 6px; background: #111c2d; border: 1px solid rgba(56, 189, 248, 0.35); border-radius: 10px;
    box-shadow: 0 16px 32px rgba(0,0,0,0.32);
}
.customer-multi-actions { display: flex; gap: 6px; padding: 3px 3px 7px; border-bottom: 1px solid rgba(255,255,255,.1); margin-bottom: 4px; }
.customer-multi-actions button { border: 0; border-radius: 6px; padding: 5px 7px; background: rgba(56, 189, 248, .12); color: #bae6fd; font: inherit; font-size: .72rem; }
.customer-multi-group { padding: 8px 8px 4px; color: #7dd3fc; font-size: .68rem; letter-spacing: .08em; text-transform: uppercase; }
.customer-multi-option { display: flex; align-items: center; gap: 9px; padding: 8px; border-radius: 7px; color: #f8fafc; cursor: pointer; font-size: .8rem; }
.customer-multi-option span { color: #f8fafc; }
.customer-multi-option:hover { background: rgba(56, 189, 248, .12); }
.customer-multi-option input { accent-color: #38bdf8; }

/* The application theme applies light text defaults to labels; keep this dark menu readable. */
.reports-shell .customer-multi-menu,
.reports-shell .customer-multi-option,
.reports-shell .customer-multi-option span { color: #f8fafc !important; -webkit-text-fill-color: #f8fafc !important; }
.reports-shell .customer-multi-group { color: #7dd3fc !important; -webkit-text-fill-color: #7dd3fc !important; }

/* Buttons */
.action-btn {
    border: none; border-radius: 12px; padding: 10px 20px; font-weight: 600;
    font-size: 0.85rem; transition: 0.2s; text-decoration: none; text-align: center;
}
.btn-primary-glass { background: #38bdf8; color: #081018; }
.btn-dark-glass { background: rgba(255,255,255,0.1); color: #f8fafc; border: 1px solid rgba(255,255,255,0.1); }

/* Stat Cards */
.stat-card {
    padding: 20px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.05);
    display: flex; flex-direction: column; background: rgba(15, 23, 42, 0.6);
}
.stat-label { font-size: 0.7rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.1em; }
.stat-value { font-family: 'Syne', sans-serif; font-size: 1.6rem; margin-top: 5px; }

.stat-green .stat-value { color: #10b981; }
.stat-amber .stat-value { color: #f59e0b; }
.stat-blue .stat-value { color: #3b82f6; }
.stat-red .stat-value { color: #ef4444; }

/* Table Styling */
.report-table { width: 100%; border-collapse: collapse; }
.report-table th {
    padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.7rem; text-transform: uppercase; color: #64748b; text-align: left;
}
.report-table td { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.85rem; }

.text-green { color: #10b981; }
.text-amber { color: #f59e0b; }
.text-blue { color: #3b82f6; }
.text-red { color: #ef4444; }

@media (max-width: 768px) {
    .reports-header { flex-direction: column; gap: 15px; }
}
</style>
<script>
window.addEventListener('load', function () {
    document.querySelectorAll('.customer-multi-filter').forEach((filter) => {
        const trigger = filter.querySelector('.customer-multi-trigger');
        const menu = filter.querySelector('.customer-multi-menu');
        const label = trigger.querySelector('span:first-child');
        const updateLabel = () => {
            const selected = filter.querySelectorAll('input[type="checkbox"]:checked').length;
            label.textContent = selected ? `${selected} customers selected` : filter.dataset.placeholder;
        };
        const close = () => {
            filter.classList.remove('is-open');
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        };

        updateLabel();
        trigger.addEventListener('click', () => {
            const willOpen = menu.hidden;
            document.querySelectorAll('.customer-multi-filter.is-open').forEach((openFilter) => {
                openFilter.querySelector('.customer-multi-menu').hidden = true;
                openFilter.classList.remove('is-open');
                openFilter.querySelector('.customer-multi-trigger').setAttribute('aria-expanded', 'false');
            });
            if (willOpen) {
                filter.classList.add('is-open');
                menu.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
            }
        });

        filter.querySelectorAll('input[type="checkbox"]').forEach((input) => input.addEventListener('change', updateLabel));
        filter.querySelectorAll('[data-customer-action]').forEach((action) => action.addEventListener('click', () => {
            const shouldSelect = action.dataset.customerAction === 'all';
            filter.querySelectorAll('input[type="checkbox"]').forEach((input) => { input.checked = shouldSelect; });
            updateLabel();
        }));
        document.addEventListener('click', (event) => { if (!filter.contains(event.target)) close(); });
    });
});
</script>
@endsection
