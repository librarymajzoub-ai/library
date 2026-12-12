@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1100px;">
        <div class="reports-header">
            <div>
                <div class="reports-kicker">ANALYTICS HUB</div>
                <h1 class="reports-title">Reports Center</h1>
                <p class="reports-copy">Move between stock, supplier, customer, sales, purchase, and financial analysis from a single professional dashboard.</p>
            </div>

            <a href="{{ route('dashboard') }}" class="reports-back">Back to Dashboard</a>
        </div>

        <div class="reports-grid">
            <a href="{{ route('reports.stocks') }}" class="report-card report-card-blue">
                <span class="report-kicker">Inventory</span>
                <strong class="report-title">Stock Reports</strong>
                <span class="report-copy">Monitor quantities, movement, and remaining stock value.</span>
            </a>

            <a href="{{ route('reports.stock-adjustments') }}" class="report-card report-card-green">
                <span class="report-kicker">Inventory Count</span>
                <strong class="report-title">Stock Adjustment</strong>
                <span class="report-copy">Enter physical quantities and open a purchase or sale invoice for the difference.</span>
            </a>

            <a href="{{ route('reports.suppliers') }}" class="report-card report-card-slate">
                <span class="report-kicker">Partners</span>
                <strong class="report-title">Supplier Reports</strong>
                <span class="report-copy">Review supplier balances, purchases, and payment movement.</span>
            </a>

            <a href="{{ route('reports.customers') }}" class="report-card report-card-slate">
                <span class="report-kicker">Partners</span>
                <strong class="report-title">Customer Reports</strong>
                <span class="report-copy">Track customer balances, paid amounts, and return impact.</span>
            </a>

            <a href="{{ route('reports.sales') }}" class="report-card report-card-cyan">
                <span class="report-kicker">Performance</span>
                <strong class="report-title">Sales Analysis</strong>
                <span class="report-copy">Measure net sales, discount impact, and customer contribution.</span>
            </a>

            <a href="{{ route('reports.purchases') }}" class="report-card report-card-amber">
                <span class="report-kicker">Operations</span>
                <strong class="report-title">Purchase Reports</strong>
                <span class="report-copy">Open purchase calculations or jump into the order-building page.</span>
            </a>

            <a href="{{ route('reports.financial') }}" class="report-card report-card-light">
                <span class="report-kicker">Overview</span>
                <strong class="report-title">Financial Summary</strong>
                <span class="report-copy">See top-level cash flow, sales, purchases, and overall performance.</span>
            </a>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@500;700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.15), transparent 28%),
        radial-gradient(circle at bottom right, rgba(16, 185, 129, 0.13), transparent 24%),
        linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative;
    overflow: hidden;
}

.reports-spot {
    position: fixed;
    border-radius: 999px;
    filter: blur(110px);
    opacity: 0.28;
    pointer-events: none;
}

.reports-spot-one {
    width: 300px;
    height: 300px;
    background: #0ea5e9;
    right: -90px;
    top: -80px;
}

.reports-spot-two {
    width: 320px;
    height: 320px;
    background: #10b981;
    left: -110px;
    bottom: -120px;
}

.reports-header {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    align-items: flex-start;
    margin-bottom: 26px;
}

.reports-kicker {
    color: #38bdf8;
    font: 500 0.7rem 'DM Mono', monospace;
    letter-spacing: 0.22em;
    margin-bottom: 8px;
}

.reports-title {
    margin: 0;
    color: #f8fafc;
    font: 800 2.3rem 'Syne', sans-serif;
}

.reports-copy {
    margin: 12px 0 0;
    max-width: 620px;
    color: #94a3b8;
    line-height: 1.65;
}

.reports-back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 0 18px;
    border-radius: 999px;
    color: #dbeafe;
    text-decoration: none;
    background: rgba(15, 23, 42, 0.72);
    border: 1px solid rgba(255, 255, 255, 0.1);
    font: 500 0.74rem 'DM Mono', monospace;
    letter-spacing: 0.08em;
}

.reports-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.report-card {
    min-height: 210px;
    padding: 24px;
    border-radius: 24px;
    text-decoration: none;
    color: #f8fafc;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.28);
    backdrop-filter: blur(18px);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.report-card:hover {
    transform: translateY(-6px);
    border-color: rgba(255, 255, 255, 0.16);
    box-shadow: 0 28px 70px rgba(0, 0, 0, 0.34);
}

.report-kicker {
    color: rgba(255, 255, 255, 0.72);
    font: 500 0.68rem 'DM Mono', monospace;
    letter-spacing: 0.14em;
    text-transform: uppercase;
}

.report-title {
    display: block;
    margin-top: 12px;
    font: 800 1.5rem 'Syne', sans-serif;
}

.report-copy {
    display: block;
    margin-top: 18px;
    color: rgba(255, 255, 255, 0.78);
    line-height: 1.6;
}

.report-card-blue { background: linear-gradient(160deg, rgba(37, 99, 235, 0.35), rgba(15, 23, 42, 0.9)); }
.report-card-green { background: linear-gradient(160deg, rgba(5, 150, 105, 0.35), rgba(15, 23, 42, 0.9)); }
.report-card-slate { background: linear-gradient(160deg, rgba(71, 85, 105, 0.45), rgba(15, 23, 42, 0.9)); }
.report-card-cyan { background: linear-gradient(160deg, rgba(8, 145, 178, 0.36), rgba(15, 23, 42, 0.9)); }
.report-card-amber { background: linear-gradient(160deg, rgba(217, 119, 6, 0.38), rgba(15, 23, 42, 0.9)); }
.report-card-light { background: linear-gradient(160deg, rgba(148, 163, 184, 0.26), rgba(15, 23, 42, 0.9)); }

@media (max-width: 991px) {
    .reports-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 767px) {
    .reports-header {
        flex-direction: column;
    }

    .reports-grid {
        grid-template-columns: 1fr;
    }

    .reports-title {
        font-size: 1.9rem;
    }
}
</style>
@endsection
