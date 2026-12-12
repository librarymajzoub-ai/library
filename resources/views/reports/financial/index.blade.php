@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1200px;">

        {{-- HEADER --}}
        <div class="reports-header no-print">
            <div>
                <div class="reports-kicker">EXECUTIVE DASHBOARD</div>
                <h1 class="reports-title">Financial Summary</h1>
                <p class="reports-copy">A comprehensive view of liquidity, revenue velocity, and capital expenditure.</p>
            </div>
            <div class="reports-header-actions">
                <a href="{{ route('reports.index') }}" class="reports-back">⬅ Back to Reports</a>
                <a href="{{ route('reports.financial.print', ['from'=>$from,'to'=>$to]) }}" target="_blank" class="action-btn btn-dark-glass">
                    🖨 Print Summary
                </a>
            </div>
        </div>

        {{-- FILTER --}}
        <div class="report-section-card mb-4 no-print">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="field-label">Period From</label>
                    <input type="date" name="from" class="inv-input" value="{{ $from }}">
                </div>
                <div class="col-md-5">
                    <label class="field-label">Period To</label>
                    <input type="date" name="to" class="inv-input" value="{{ $to }}">
                </div>
                <div class="col-md-4 report-actions">
                    <button class="action-btn btn-primary-glass">Refresh Data</button>
                    <a href="{{ route('reports.financial') }}" class="action-btn btn-dark-glass">Reset</a>
                </div>
            </form>
        </div>

        @if(!$reportLoaded)
            <div class="report-section-card text-center py-5">
                <h2 class="section-title">Choose a period to load the financial report</h2>
                <p class="reports-copy mb-0">Select at least one date and click Refresh Data.</p>
            </div>
        @else
        {{-- TOP STATS --}}
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card stat-blue">
                    <span class="stat-label">Net Sales</span>
                    <strong class="stat-value">${{ number_format($totalSales, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-amber">
                    <span class="stat-label">Gross Purchases</span>
                    <strong class="stat-value">${{ number_format($totalPurchases, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-cyan">
                    <span class="stat-label">Supplier Rebates</span>
                    <strong class="stat-value">${{ number_format($totalSupplierAdjustments, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-blue">
                    <span class="stat-label">Net Purchases</span>
                    <strong class="stat-value">${{ number_format($netPurchases, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-cyan">
                    <span class="stat-label">Total Discounts</span>
                    <strong class="stat-value">${{ number_format($totalDiscountUSD, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-red">
                    <span class="stat-label">Avg Discount Rate</span>
                    <strong class="stat-value">{{ number_format($discountPercent, 1) }}%</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-cyan">
                    <span class="stat-label">Cash In</span>
                    <strong class="stat-value">${{ number_format($cashIn, 3) }}</strong>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-red">
                    <span class="stat-label">Cash Out</span>
                    <strong class="stat-value">${{ number_format($cashOut, 3) }}</strong>
                </div>
            </div>
        </div>

        {{-- HERO CASH FLOW CARD --}}
        <div class="cash-flow-hero mb-5">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="m-0 text-white-50 small text-uppercase fw-bold letter-spacing-1">Net Cash Flow</h5>
                    <p class="m-0 text-muted small">Total liquidity change for the selected period.</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <h2 class="m-0 fw-800 {{ $netCash >= 0 ? 'text-green' : 'text-red' }}" style="font-family: 'Syne'; font-size: 3rem;">
                        ${{ number_format($netCash, 3) }}
                    </h2>
                </div>
            </div>
        </div>

        {{-- CHARTS --}}
        <div class="row g-4">
            <div class="col-md-6">
                <div class="report-section-card h-100">
                    <span class="field-label mb-3">📈 Sales Velocity</span>
                    <div style="height: 300px;">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="report-section-card h-100">
                    <span class="field-label mb-3">📉 Purchase Distribution</span>
                    <div style="height: 300px;">
                        <canvas id="purchaseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');

/* Base Styles */
.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #3b82f6; right: -100px; top: -100px; }
.reports-spot-two { width: 500px; height: 500px; background: #ec4899; left: -100px; bottom: -100px; }

/* Header & Typography */
.reports-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; }
.reports-kicker { color: #38bdf8; font-size: 0.7rem; letter-spacing: 0.25em; margin-bottom: 10px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; margin: 0; }
.reports-copy { color: #94a3b8; font-size: 0.95rem; max-width: 500px; }

/* Stat Cards */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; padding: 28px;
}
.stat-card { padding: 24px; border-radius: 20px; background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255,255,255,0.05); }
.stat-label { font-size: 0.65rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.12em; }
.stat-value { font-family: 'Syne', sans-serif; font-size: 1.6rem; display: block; margin-top: 8px; }

.stat-blue .stat-value { color: #38bdf8; }
.stat-amber .stat-value { color: #fbbf24; }
.stat-cyan .stat-value { color: #22d3ee; }
.stat-red .stat-value { color: #f43f5e; }

/* Cash Flow Hero */
.cash-flow-hero {
    background: linear-gradient(90deg, rgba(56, 189, 248, 0.1) 0%, rgba(15, 23, 42, 0.8) 100%);
    border-left: 4px solid #38bdf8; padding: 40px; border-radius: 24px;
    border-top: 1px solid rgba(255,255,255,0.05);
}

.field-label { display: block; font-size: 0.65rem; color: #64748b; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.15em; }
.inv-input {
    width: 100%; background: #0f172a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px; color: #f8fafc; padding: 12px; font-size: 0.9rem;
}

/* Actions */
.action-btn { border: none; border-radius: 12px; padding: 12px 20px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; text-decoration: none; }
.btn-primary-glass { background: #38bdf8; color: #081018; }
.btn-dark-glass { background: rgba(255,255,255,0.05); color: #f8fafc; border: 1px solid rgba(255,255,255,0.1); }
.reports-back { text-decoration: none; color: #dbeafe; background: rgba(255,255,255,0.05); padding: 12px 24px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem; }

.text-green { color: #10b981 !important; }
.text-red { color: #f43f5e !important; }

@media print { .no-print { display: none !important; } }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const salesLabels = {!! json_encode($salesChart->pluck('chart_date')) !!};
    const salesData = {!! json_encode($salesChart->pluck('total')) !!};
    const purchaseLabels = {!! json_encode($purchaseChart->pluck('chart_date')) !!};
    const purchaseData = {!! json_encode($purchaseChart->pluck('total')) !!};

    const chartOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#64748b', font: { family: 'DM Mono' } } },
            x: { grid: { display: false }, ticks: { color: '#64748b', font: { family: 'DM Mono' } } }
        }
    };

    // SALES LINE CHART
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesGradient = salesCtx.createLinearGradient(0, 0, 0, 300);
    salesGradient.addColorStop(0, 'rgba(16, 185, 129, 0.2)');
    salesGradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: salesLabels,
            datasets: [{
                data: salesData,
                borderColor: '#10b981',
                borderWidth: 3,
                fill: true,
                backgroundColor: salesGradient,
                tension: 0.4,
                pointRadius: 0
            }]
        },
        options: chartOptions
    });

    // PURCHASES BAR CHART
    new Chart(document.getElementById('purchaseChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: purchaseLabels,
            datasets: [{
                data: purchaseData,
                backgroundColor: '#fbbf24',
                borderRadius: 8
            }]
        },
        options: chartOptions
    });
});
</script>
@endsection
