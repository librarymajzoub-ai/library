@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2;">

        {{-- HEADER --}}
        <div class="reports-header no-print">
            <div>
                <div class="reports-kicker">FINANCIAL LEDGER</div>
                <h1 class="reports-title">Cashbox</h1>
                <p class="reports-copy">Real-time monitoring of liquid assets and operational cash flow.</p>
            </div>
            <div class="d-flex gap-2 align-items-start">
                <a href="{{ route('cashbox.create') }}" class="action-btn btn-primary-glass">+ New Transaction</a>
                <a href="{{ route('dashboard') }}" class="reports-back">⬅ Dashboard</a>
            </div>
        </div>

        {{-- BALANCE CARD --}}
        <div class="report-section-card mb-4 text-center py-4 shadow-lg border-primary-subtle">
            <span class="field-label mb-2">Total Liquid Balance</span>
            <div class="d-flex justify-content-center align-items-baseline gap-2">
                <h2 class="reports-title text-gold" style="font-size: 3rem;">
                    {{ number_format($balance, 3) }}
                </h2>
                <span class="text fw-bold">USD</span>
            </div>
        </div>

        <div class="report-summary-bar no-print mb-4">
            <div class="summary-chip">Showing {{ $transactions->count() }} of {{ $transactions->total() }} transactions</div>
            <div class="summary-chip">Page {{ $transactions->currentPage() }} of {{ $transactions->lastPage() }}</div>
        </div>

        <div class="report-section-card no-print mb-4">
            <form method="GET" action="{{ route('cashbox.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="field-label mb-2">Customer</label>
                        <select name="customer_id" class="filter-input w-100">
                            <option value="">All Customers</option>
                            @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $customerOptions)
                                @if($customerOptions->isNotEmpty())
                                    <optgroup label="{{ $group }}">
                                        @foreach($customerOptions->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                            <option value="{{ $customer->id }}" {{ (string) request('customer_id') === (string) $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="field-label mb-2">Supplier</label>
                        <select name="supplier_id" class="filter-input w-100">
                            <option value="">All Suppliers</option>
                            @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                                <option value="{{ $supplier->id }}" {{ (string) request('supplier_id') === (string) $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="action-btn btn-primary-glass flex-fill">Filter</button>
                        <a href="{{ route('cashbox.index') }}" class="reports-back text-center flex-fill">Reset</a>
                    </div>
                </div>
            </form>
        </div>

        @if(session('success'))
            <div class="alert custom-alert d-flex align-items-center mb-4">
                <span class="me-2">💰</span> {{ session('success') }}
            </div>
        @endif

        {{-- TRANSACTIONS TABLE --}}
        <div class="report-section-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="report-table mb-0">
                    <thead>
                        <tr>
                            <th width="80">ID</th>
                            <th width="120">Type</th>
                            <th>Entity</th>
                            <th class="text-center">Amount</th>
                            <th>Description</th>
                            <th class="text-center">Date</th>
                            <th width="150" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                        <tr>
                            <td class="text small">#{{ $tx->id }}</td>
                            <td>
                                <span class="badge-pill {{ $tx->type == 'income' ? 'status-income' : 'status-expense' }}">
                                    {{ strtoupper($tx->type) }}
                                </span>
                            </td>
                            <td>
                                <div class="text-white fw-bold small">
                                    @if($tx->type == 'income')
                                        {{ $tx->customer?->name ?? $tx->invoice?->customer?->name ?? 'External' }}
                                    @else
                                        {{ $tx->supplier?->name ?? $tx->invoice?->supplier?->name ?? 'Vendor' }}
                                    @endif
                                </div>
                            </td>
                            <td class="text-center fw-bold {{ $tx->type == 'income' ? 'text-success' : 'text-danger' }}">
                                {{ $tx->type == 'income' ? '+' : '-' }} {{ number_format($tx->amount, 3) }}
                            </td>
                            <td class="text small">{{ Str::limit($tx->description, 30) }}</td>
                            <td class="text-center text small">{{ \Carbon\Carbon::parse($tx->date)->format('M d, Y') }}</td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('cashbox.edit', $tx->id) }}" class="btn-icon btn-edit">✎</a>
                                    <form action="{{ route('cashbox.destroy', $tx->id) }}" method="POST" data-confirm="Archive this transaction?" data-confirm-title="Delete Transaction" data-confirm-button="Archive">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-icon btn-delete">✕</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-white-50">No cashbox transactions found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($transactions->hasPages())
            <div class="pagination-shell no-print mt-4">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Background Effects */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.1; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #fbbf24; right: -100px; top: -100px; }
.reports-spot-two { width: 500px; height: 500px; background: #10b981; left: -100px; bottom: -100px; }

/* Components */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 24px; padding: 25px;
}
.report-summary-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.summary-chip {
    background: linear-gradient(135deg, rgba(8, 16, 24, 0.94), rgba(15, 23, 42, 0.88));
    border: 1px solid rgba(59, 130, 246, 0.24);
    border-radius: 999px;
    color: #f8fafc;
    box-shadow: 0 12px 28px rgba(2, 8, 23, 0.24);
    padding: 9px 16px;
    font-size: 0.76rem;
    font-weight: 600;
}
.text-gold { color: #fbbf24 !important; font-family: 'Syne', sans-serif; }
.filter-input {
    background: rgba(8, 16, 24, 0.9);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 14px;
    color: #f8fafc;
    font-size: 0.82rem;
    min-height: 48px;
    padding: 0 14px;
}
.filter-input:focus {
    outline: none;
    border-color: rgba(59, 130, 246, 0.65);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.18);
}

/* Table */
.report-table { width: 100%; border-collapse: collapse; }
.report-table th {
    padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.6rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.1em;
}
.report-table td { padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.03); }
.report-table tbody tr:hover { background: rgba(255,255,255,0.02); }

/* Badges & Status */
.badge-pill { padding: 4px 10px; border-radius: 6px; font-size: 0.65rem; font-weight: 800; }
.status-income { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
.status-expense { background: rgba(244, 63, 94, 0.15); color: #f43f5e; border: 1px solid rgba(244, 63, 94, 0.2); }

/* Icons */
.btn-icon {
    width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center;
    text-decoration: none; font-size: 0.8rem; border: none; transition: 0.2s;
}
.btn-edit { background: rgba(251, 191, 36, 0.1); color: #fbbf24; }
.btn-delete { background: rgba(244, 63, 94, 0.1); color: #f43f5e; }
.btn-edit:hover { background: #fbbf24; color: #000; }
.btn-delete:hover { background: #f43f5e; color: #fff; }

/* Utilities */
.action-btn { border: none; border-radius: 12px; padding: 10px 20px; font-weight: 600; font-size: 0.85rem; text-decoration: none; transition: 0.2s; }
.btn-primary-glass { background: #3b82f6; color: #fff; }
.reports-back { text-decoration: none; color: #94a3b8; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem; }
.custom-alert { background: rgba(59, 130, 246, 0.1); border: 1px solid #3b82f6; color: #3b82f6; border-radius: 12px; }
.field-label { display: block; font-size: 0.65rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.15em; }

.reports-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.2rem; margin: 0; }
.reports-kicker { color: #3b82f6; font-size: 0.7rem; letter-spacing: 0.2em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; max-width: 450px; }
.pagination-shell nav {
    display: flex;
    justify-content: center;
}
.pagination-shell nav > div:first-child {
    display: none;
}
.pagination-shell nav > div:last-child {
    width: 100%;
}
.pagination-shell nav > div:last-child > div {
    display: flex;
    justify-content: center;
}
.pagination-shell nav > div:last-child > div > span,
.pagination-shell nav > div:last-child > div > a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 48px;
    height: 48px;
    margin: 0 6px;
    padding: 0 16px;
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: linear-gradient(135deg, rgba(8, 16, 24, 0.96), rgba(30, 41, 59, 0.88));
    color: #f8fafc;
    font-size: 0.88rem;
    font-weight: 700;
    text-decoration: none;
    box-shadow: 0 16px 32px rgba(2, 8, 23, 0.28);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}
.pagination-shell nav > div:last-child > div > a:hover {
    transform: translateY(-2px);
    border-color: rgba(59, 130, 246, 0.45);
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.22), rgba(14, 165, 233, 0.22));
    box-shadow: 0 20px 36px rgba(59, 130, 246, 0.2);
    color: #ffffff;
}
.pagination-shell nav > div:last-child > div > span[aria-current="page"] span,
.pagination-shell nav > div:last-child > div > span[aria-current="page"] {
    background: linear-gradient(135deg, #60a5fa, #2563eb);
    border-color: rgba(147, 197, 253, 0.95);
    color: #061018;
    box-shadow: 0 18px 34px rgba(37, 99, 235, 0.34);
}
.pagination-shell nav > div:last-child > div > span:first-child,
.pagination-shell nav > div:last-child > div > span:last-child {
    background: linear-gradient(135deg, rgba(8, 16, 24, 0.72), rgba(30, 41, 59, 0.62));
    border-color: rgba(255, 255, 255, 0.06);
    color: #ffffff;
    opacity: 0.55;
    box-shadow: none;
}
.pagination-shell svg {
    width: 18px;
    height: 18px;
    stroke-width: 2.5;
}

html[data-theme="light"] .reports-shell {
    background: linear-gradient(150deg, #eef3f8 0%, #e5edf5 100%) !important;
    color: #0f172a !important;
}

html[data-theme="light"] .reports-shell,
html[data-theme="light"] .reports-shell *:not(svg):not(path):not(circle):not(rect):not(line):not(polyline) {
    color: #0f172a !important;
}

html[data-theme="light"] .report-section-card {
    background: #dbe6f2 !important;
    border-color: rgba(71, 85, 105, 0.34) !important;
    box-shadow: 0 18px 36px rgba(51, 65, 85, 0.18) !important;
}

html[data-theme="light"] .summary-chip,
html[data-theme="light"] .pagination-shell nav > div:last-child > div > span,
html[data-theme="light"] .pagination-shell nav > div:last-child > div > a {
    background: #c9d8e8 !important;
    border-color: rgba(71, 85, 105, 0.34) !important;
    color: #0f172a !important;
    box-shadow: 0 12px 26px rgba(51, 65, 85, 0.16) !important;
}

html[data-theme="light"] .filter-input {
    background: #eef3f8 !important;
    border-color: rgba(51, 65, 85, 0.42) !important;
    color: #0f172a !important;
}

html[data-theme="light"] .filter-input option {
    background: #f8fafc !important;
    color: #0f172a !important;
}

html[data-theme="light"] .report-table th {
    background: #c4d3e4 !important;
    color: #0f172a !important;
    border-bottom-color: rgba(51, 65, 85, 0.34) !important;
}

html[data-theme="light"] .report-table td {
    color: #0f172a !important;
    border-bottom-color: rgba(71, 85, 105, 0.2) !important;
}

html[data-theme="light"] .report-table tbody tr:hover {
    background: #ceddec !important;
}

html[data-theme="light"] .status-income {
    background: #dcfce7 !important;
    border-color: rgba(22, 163, 74, 0.28) !important;
    color: #14532d !important;
}

html[data-theme="light"] .status-expense {
    background: #fee2e2 !important;
    border-color: rgba(220, 38, 38, 0.24) !important;
    color: #7f1d1d !important;
}

html[data-theme="light"] .btn-primary-glass,
html[data-theme="light"] .action-btn.btn-primary-glass {
    background: #dbeafe !important;
    border: 1px solid rgba(37, 99, 235, 0.2) !important;
    color: #0f172a !important;
    box-shadow: 0 12px 24px rgba(37, 99, 235, 0.12) !important;
}

html[data-theme="light"] .reports-back {
    background: #dbe6f2 !important;
    border-color: rgba(71, 85, 105, 0.34) !important;
    color: #0f172a !important;
}

html[data-theme="light"] .btn-edit {
    background: #fef3c7 !important;
    color: #78350f !important;
}

html[data-theme="light"] .btn-delete {
    background: #fee2e2 !important;
    color: #7f1d1d !important;
}

html[data-theme="light"] .pagination-shell nav > div:last-child > div > a:hover,
html[data-theme="light"] .pagination-shell nav > div:last-child > div > span[aria-current="page"],
html[data-theme="light"] .pagination-shell nav > div:last-child > div > span[aria-current="page"] span {
    background: #aac7e8 !important;
    border-color: rgba(37, 99, 235, 0.42) !important;
    color: #0f172a !important;
}

html[data-theme="light"] .pagination-shell nav > div:last-child > div > span:first-child,
html[data-theme="light"] .pagination-shell nav > div:last-child > div > span:last-child {
    background: #cbd5e1 !important;
    border-color: rgba(71, 85, 105, 0.28) !important;
    color: #334155 !important;
}

@media (max-width: 767px) {
    .pagination-shell nav > div:last-child > div {
        flex-wrap: wrap;
        gap: 10px;
    }

    .pagination-shell nav > div:last-child > div > span,
    .pagination-shell nav > div:last-child > div > a {
        margin: 0;
        min-width: 44px;
        height: 44px;
        padding: 0 14px;
        border-radius: 14px;
    }
}
</style>
@endsection
