@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1100px;">
        <div class="reports-header">
            <div>
                <div class="reports-kicker">PURCHASE CENTER</div>
                <h1 class="reports-title">Purchase Reports</h1>
                <p class="reports-copy">Choose which purchase page you want to open: purchase calculations for supplier totals and balances, or the order builder for low-stock replenishment.</p>
            </div>

            <a href="{{ route('reports.index') }}" class="reports-back">Back to Reports</a>
        </div>

        <div class="reports-grid reports-grid-double">
            <a href="{{ route('reports.purchases.calculations') }}" class="report-card report-card-green">
                <span class="report-kicker">Section 1</span>
                <strong class="report-title">Purchase Calculations</strong>
                <span class="report-copy">Open supplier-based purchase analysis with totals, balances, profit, and detailed purchased products.</span>
            </a>

            <a href="{{ route('reports.purchases.orders') }}" class="report-card report-card-amber">
                <span class="report-kicker">Section 2</span>
                <strong class="report-title">Orders</strong>
                <span class="report-copy">Open the low-stock order page to calculate reorder quantities and prepare supplier purchase orders.</span>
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

.reports-grid-double {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.report-card {
    min-height: 260px;
    padding: 28px;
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
    font: 800 1.7rem 'Syne', sans-serif;
}

.report-copy {
    display: block;
    margin-top: 18px;
    color: rgba(255, 255, 255, 0.78);
    line-height: 1.6;
}

.report-card-green { background: linear-gradient(160deg, rgba(5, 150, 105, 0.35), rgba(15, 23, 42, 0.9)); }
.report-card-amber { background: linear-gradient(160deg, rgba(217, 119, 6, 0.38), rgba(15, 23, 42, 0.9)); }

@media (max-width: 767px) {
    .reports-header {
        flex-direction: column;
    }

    .reports-grid-double {
        grid-template-columns: 1fr;
    }

    .reports-title {
        font-size: 1.9rem;
    }
}
</style>
@endsection
