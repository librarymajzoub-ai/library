@extends('layouts.app')

@section('content')
@php
    $transactions = $supplier->cashTransactions ?? collect();
    $hasDateFilter = filled($from) || filled($to);
    $transactionTotal = $transactions->sum(function ($transaction) {
        return $transaction->type === 'expense'
            ? (float) $transaction->amount
            : -(float) $transaction->amount;
    });
@endphp

<div class="detail-shell">
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2;">
        <div class="detail-topbar">
            <div>
                <div class="detail-kicker">SUPPLIER PROFILE</div>
                <h1 class="detail-title">{{ $supplier->name }}</h1>
                <p class="detail-copy">Track supplier identity, payment flow, and every purchase movement in one polished workspace.</p>
            </div>

            <div class="detail-actions">
                <a href="{{ route('suppliers.index', request()->query()) }}" class="action-link action-link-muted">Back to Suppliers</a>
                <a href="{{ route('suppliers.print', ['supplier' => $supplier->id, 'from' => $from, 'to' => $to, 'sections_selected' => 1, 'sections' => ['balance_activity']]) }}" target="_blank" rel="noopener" class="action-link action-link-primary">Print Account Statement</a>
                <details class="print-options">
                    <summary class="action-link action-link-primary">Print Report</summary>
                    <form action="{{ route('suppliers.print', $supplier->id) }}" method="GET" target="_blank" class="print-options-menu">
                        <input type="hidden" name="from" value="{{ $from }}">
                        <input type="hidden" name="to" value="{{ $to }}">
                        <input type="hidden" name="sections_selected" value="1">
                        <strong>Choose sections</strong>
                        @foreach(['summary' => 'Summary', 'balance_activity' => 'Balance Activity', 'invoices' => 'Purchase Invoices', 'transactions' => 'Direct Transactions', 'rebates' => 'Supplier Rebates'] as $value => $label)
                            <label><input type="checkbox" name="sections[]" value="{{ $value }}" checked> {{ $label }}</label>
                        @endforeach
                        <button type="submit">Open A4 Report</button>
                    </form>
                </details>
            </div>
        </div>

        <section class="glass-panel filter-panel">
            <div class="panel-heading">
                <span>Filter Timeline</span>
                @if($from || $to)
                    <span class="panel-badge">From {{ $from ?: 'Beginning' }} to {{ $to ?: 'Today' }}</span>
                @else
                    <span class="panel-badge">All Time</span>
                @endif
            </div>

            <form method="GET" action="{{ route('suppliers.show', $supplier->id) }}" class="filter-grid">
                <div>
                    <label class="metric-label filter-label">From Date</label>
                    <input type="date" name="from" value="{{ $from }}" class="filter-input">
                </div>
                <div>
                    <label class="metric-label filter-label">To Date</label>
                    <input type="date" name="to" value="{{ $to }}" class="filter-input">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="filter-btn filter-btn-primary">Apply Filter</button>
                    <a href="{{ route('suppliers.show', $supplier->id) }}" class="filter-btn filter-btn-muted">Reset</a>
                </div>
            </form>
        </section>

        @if(session('success'))
            <div class="external-entry-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="external-entry-errors"><strong>Entry was not recorded:</strong> {{ $errors->first() }}</div>
        @endif

        <details class="glass-panel external-entry-panel mb-4">
            <summary><span>Register Extra Supplier Entry</span><small>Purchase, payment, debit, or credit</small></summary>
            <form method="POST" action="{{ route('suppliers.balance-adjustments.store', $supplier->id) }}" class="external-entry-form">
                @csrf
                <input type="hidden" name="from" value="{{ $from }}">
                <input type="hidden" name="to" value="{{ $to }}">
                <div><label>Entry Type</label><select name="entry_type" required><option value="external_purchase">External Purchase (Debit)</option><option value="external_payment">Extra Payment (Credit)</option><option value="manual_debit">Manual Debit</option><option value="manual_credit">Manual Credit</option></select></div>
                <div><label>Amount (USD)</label><input type="number" name="amount" min="0.001" step="0.001" required placeholder="0.000" value="{{ old('amount') }}"></div>
                <div><label>Date</label><input type="date" name="date" value="{{ old('date', now()->format('Y-m-d')) }}" required></div>
                <div><label>Reference</label><input type="text" name="reference" maxlength="255" placeholder="Invoice or payment reference" value="{{ old('reference') }}"></div>
                <div class="external-entry-description"><label>Description / Reason</label><textarea name="description" rows="3" maxlength="2000" required>{{ old('description') }}</textarea></div>
                <div class="external-entry-help">Extra Payment records money paid out of the cashbox and reduces the supplier balance once. External Purchase and manual debit/credit entries change the account balance only, with no cash movement. These entries do not change inventory or invoices.</div>
                <button type="submit">Register Supplier Entry</button>
            </form>
        </details>

        <div class="detail-grid detail-grid-main">
            <section class="glass-panel glass-panel-large">
                <div class="panel-heading">
                    <span>General Information</span>
                </div>

                <div class="identity-grid">
                    <div class="identity-card">
                        <span class="metric-label">Supplier ID</span>
                        <strong class="metric-value">#{{ $supplier->id }}</strong>
                    </div>
                    <div class="identity-card">
                        <span class="metric-label">Phone</span>
                        <strong class="metric-value">{{ $supplier->phone ?: 'Not provided' }}</strong>
                    </div>
                    <div class="identity-card">
                        <span class="metric-label">Email</span>
                        <strong class="metric-value">{{ $supplier->email ?: 'Not provided' }}</strong>
                    </div>
                    <div class="identity-card">
                        <span class="metric-label">Address</span>
                        <strong class="metric-value">{{ $supplier->address ?: 'Not provided' }}</strong>
                    </div>
                </div>
            </section>

            <section class="glass-panel balance-panel">
                <div class="panel-heading">
                    <span>{{ $hasDateFilter ? 'Filtered Balance' : 'Current Balance' }}</span>
                </div>
                <div class="balance-amount">{{ number_format($supplier->credit_balance ?? 0, 3) }} $</div>
                <div class="balance-caption">
                    {{ $hasDateFilter ? 'Balance for the selected period' : 'Current supplier balance' }}
                    based on purchase invoices, supplier discount adjustments, and direct supplier cashbox transactions.
                </div>
            </section>
        </div>

        <div class="stats-grid">
            <div class="stat-card stat-card-cyan">
                <span class="metric-label">{{ $hasDateFilter ? 'Invoices In Period' : 'Total Invoices' }}</span>
                <strong class="stat-number">{{ $purchaseInvoices->count() }}</strong>
            </div>
            <div class="stat-card stat-card-green">
                <span class="metric-label">{{ $hasDateFilter ? 'Purchases In Period' : 'Net Purchases' }}</span>
                <strong class="stat-number">{{ number_format($summary['total_purchases'], 3) }}</strong>
            </div>
            <div class="stat-card stat-card-blue">
                <span class="metric-label">Net Cash To Supplier</span>
                <strong class="stat-number">{{ number_format($summary['net_paid'], 3) }}</strong>
            </div>
            <div class="stat-card stat-card-blue">
                <span class="metric-label">Supplier Rebates</span>
                <strong class="stat-number">{{ number_format($summary['adjustment_credits'] ?? 0, 3) }}</strong>
            </div>
            <div class="stat-card stat-card-amber">
                <span class="metric-label">{{ $hasDateFilter ? 'Remaining In Period' : 'Net Remaining' }}</span>
                <strong class="stat-number">{{ number_format($summary['balance'], 3) }}</strong>
            </div>
        </div>

        <section class="glass-panel balance-flow-panel mb-4">
            <div class="panel-heading">
                <span>Balance Activity</span>
                <span class="panel-badge">{{ $balanceFlow->count() }} Entries</span>
            </div>
            <p class="flow-copy">Newest activity first. Purchases are credits; payments, returns, and rebates are debits. Each row shows the balance immediately before and after the action.</p>

            @if($balanceFlow->isNotEmpty())
                <form id="supplier-combined-invoice-form" action="{{ route('suppliers.combined-invoices-print', $supplier) }}" method="GET" target="_blank" class="combined-print-form" data-combined-invoice-form>
                    <span class="combined-print-help">Select invoice rows below, then print them as one custom invoice.</span>
                    <button type="submit" class="combined-print-button" disabled data-combined-print-button>Print selected together</button>
                </form>
                <div class="table-wrap">
                    <table class="pro-table flow-table">
                        <thead><tr><th><input type="checkbox" aria-label="Select all invoice rows" data-select-all-invoices></th><th>Date</th><th>Action</th><th>Reference</th><th>Made By</th><th>Debit</th><th>Credit</th><th>Balance Before</th><th>New Balance</th><th>Actions</th></tr></thead>
                        <tbody>
                            @foreach($balanceFlow as $event)
                                <tr>
                                    <td>@if(!empty($event['invoice_id']))<input type="checkbox" name="invoice_ids[]" value="{{ $event['invoice_id'] }}" form="supplier-combined-invoice-form" aria-label="Select {{ $event['reference'] }}" data-invoice-selector>@endif</td>
                                    <td>{{ optional($event['date'])->format('Y-m-d') }}</td>
                                    <td>{{ $event['action'] }}</td>
                                    <td>@if($event['url'])<a href="{{ $event['url'] }}" class="flow-link invoice-hover-link" data-preview-url="{{ $event['preview_url'] ?? '' }}">{{ $event['reference'] }}</a>@else{{ $event['reference'] }}@endif</td>
                                    <td>{{ $event['actor'] }}</td>
                                    <td><span class="flow-debit">{{ $event['debit'] > 0 ? number_format($event['debit'], 3).' $' : '—' }}</span></td>
                                    <td><span class="flow-credit">{{ $event['credit'] > 0 ? number_format($event['credit'], 3).' $' : '—' }}</span></td>
                                    <td><strong class="flow-balance">{{ number_format($event['balance_before'], 3) }} $</strong></td>
                                    <td><strong class="flow-balance">{{ number_format($event['balance_after'], 3) }} $</strong></td>
                                    <td>
                                        @if($event['delete_url'])
                                            <form method="POST" action="{{ $event['delete_url'] }}" onsubmit="return confirm('Delete this external record? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
                                                <button type="submit" class="table-btn table-btn-danger crud-icon-action" title="Delete" aria-label="Delete external record"><i class="bi bi-trash" aria-hidden="true"></i><span class="visually-hidden">Delete</span></button>
                                            </form>
                                        @else
                                            <span aria-hidden="true">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">No balance-changing activity found for this supplier.</div>
            @endif
        </section>

        <div class="detail-grid detail-grid-split">
            <section class="glass-panel">
                <div class="panel-heading">
                    <span>Direct Cash Transactions</span>
                    <span class="panel-badge">{{ $transactions->count() }} Entries</span>
                </div>

                <div class="mini-summary">
                    <div>
                        <span class="metric-label">Net Cash To Supplier</span>
                        <strong class="metric-value">{{ number_format($transactionTotal, 3) }} $</strong>
                    </div>
                    <div class="mt-3">
                        <span class="metric-label">Invoice Paid Only</span>
                        <strong class="metric-value">{{ number_format($summary['invoice_paid'], 3) }} $</strong>
                    </div>
                    <div class="mt-3">
                        <span class="metric-label">Net Balance Change From Cashbox</span>
                        <strong class="metric-value">{{ number_format($summary['direct_balance_change'] ?? 0, 3) }} $</strong>
                    </div>
                    <div class="mini-note">
                        `Expense` means cash paid to the supplier. `Income` means cash received from the supplier.
                        Income shows as negative in `Net Cash To Supplier`, but on the supplier balance it moves the account back toward zero.
                    </div>
                </div>

                @if($transactions->count() > 0)
                    <div class="table-wrap">
                        <table class="pro-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Cash Flow</th>
                                    <th>Balance Effect</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transactions as $transaction)
                                    <tr>
                                        <td>#{{ $transaction->id }}</td>
                                        <td>{{ ucfirst($transaction->type) }}</td>
                                        <td>{{ $transaction->description ?: 'Direct supplier transaction' }}</td>
                                        <td>{{ number_format($transaction->type === 'expense' ? $transaction->amount : -$transaction->amount, 3) }}</td>
                                        <td>{{ number_format($transaction->type === 'expense' ? -$transaction->amount : $transaction->amount, 3) }}</td>
                                        <td>{{ optional($transaction->date)->format('Y-m-d') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state">No direct cash transactions registered for this supplier.</div>
                @endif
            </section>

            <section class="glass-panel">
                <div class="panel-heading">
                    <span>Purchase Invoices</span>
                    <span class="panel-badge">{{ $purchaseInvoices->count() }} Documents</span>
                </div>

                @if($purchaseInvoices->count() > 0)
                    <div class="table-wrap">
                        <table class="pro-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Type</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Remaining</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchaseInvoices as $invoice)
                                    <tr>
                                        <td>#{{ $invoice->id }}</td>
                                        <td>
                                            <span class="type-pill {{ $invoice->invoice_type === 'purchase' ? 'type-pill-purchase' : 'type-pill-return' }}">
                                                {{ ucfirst(str_replace('_', ' ', $invoice->invoice_type)) }}
                                            </span>
                                        </td>
                                        <td>{{ number_format($invoice->invoice_type === 'purchase' ? $invoice->total : -$invoice->total, 3) }}</td>
                                        <td>{{ number_format($invoice->invoice_type === 'purchase' ? $invoice->paid : -$invoice->paid, 3) }}</td>
                                        <td>{{ number_format($invoice->invoice_type === 'purchase' ? $invoice->remaining : -$invoice->remaining, 3) }}</td>
                                        <td>{{ optional($invoice->date ?? $invoice->created_at)->format('Y-m-d') }}</td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="{{ route('invoices.show', ['invoice' => $invoice->id, 'back' => request()->fullUrl()]) }}" class="table-btn table-btn-dark crud-icon-action" title="View" aria-label="View">
                                                    <i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">View</span>
                                                </a>
                                                <a href="{{ route('invoices.edit', ['invoice' => $invoice->id, 'back' => request()->fullUrl()]) }}" class="table-btn table-btn-warm crud-icon-action" title="Edit" aria-label="Edit">
                                                    <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state">No purchase invoices found for this supplier.</div>
                @endif
            </section>
        </div>
    </div>
</div>

@include('invoices.partials.hover-preview')

<style>
/* Supplier balance register */
.external-entry-panel { background:#fff !important; border-color:#d1d5db !important; color:#111827 !important; }
.external-entry-panel > summary { display:flex; justify-content:space-between; gap:12px; align-items:center; cursor:pointer; list-style:none; color:#111827; font-weight:700; }
.external-entry-panel > summary small { color:#6b7280; font-size:.72rem; }
.external-entry-form { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-top:20px; padding-top:18px; border-top:1px solid #e5e7eb; }
.external-entry-form label { display:block; margin-bottom:7px; color:#374151; font-size:.7rem; font-weight:600; text-transform:uppercase; }
.external-entry-form input,.external-entry-form select,.external-entry-form textarea { width:100%; border:1px solid #9ca3af; border-radius:8px; background:#fff; color:#111827; padding:10px 12px; }
.external-entry-description,.external-entry-help { grid-column:1/-1; }
.external-entry-help { color:#4b5563; font-size:.78rem; }
.external-entry-form button { grid-column:1/-1; justify-self:start; border:0; border-radius:8px; background:#111827; color:#fff; padding:11px 18px; font-weight:700; }
.external-entry-success,.external-entry-errors { margin-bottom:16px; padding:12px 16px; border-radius:8px; }
.external-entry-success { border:1px solid #86efac; background:#f0fdf4; color:#166534; }
.external-entry-errors { border:1px solid #fca5a5; background:#fef2f2; color:#991b1b; }
@media (max-width: 768px) { .external-entry-form { grid-template-columns:1fr; } }
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@500;700;800&family=DM+Mono:wght@400;500&display=swap');

.detail-shell {
    min-height: 100vh;
    background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.15), transparent 26%),
        radial-gradient(circle at bottom right, rgba(245, 158, 11, 0.15), transparent 24%),
        linear-gradient(160deg, #09111a 0%, #0f172a 50%, #111827 100%);
    position: relative;
    overflow: hidden;
}

.detail-orb {
    position: fixed;
    border-radius: 999px;
    filter: blur(110px);
    opacity: 0.26;
    pointer-events: none;
}

.detail-orb-one {
    width: 300px;
    height: 300px;
    background: #0ea5e9;
    top: -100px;
    right: -80px;
}

.detail-orb-two {
    width: 320px;
    height: 320px;
    background: #f59e0b;
    bottom: -120px;
    left: -120px;
}

.detail-topbar {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    align-items: flex-start;
    margin-bottom: 24px;
}

.detail-kicker {
    color: #38bdf8;
    font: 500 0.7rem 'DM Mono', monospace;
    letter-spacing: 0.2em;
    margin-bottom: 8px;
}

.detail-title {
    margin: 0;
    color: #f8fafc;
    font: 800 2.2rem 'Syne', sans-serif;
}

.detail-copy {
    margin: 12px 0 0;
    color: #94a3b8;
    max-width: 620px;
    line-height: 1.65;
}

.detail-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.action-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 0 16px;
    border-radius: 999px;
    text-decoration: none;
    font: 500 0.78rem 'DM Mono', monospace;
    letter-spacing: 0.08em;
}

.action-link-muted {
    color: #cbd5e1;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(15, 23, 42, 0.55);
}

.action-link-primary {
    color: #081018;
    background: linear-gradient(135deg, #f59e0b, #fbbf24);
}

.print-options { position: relative; }
.print-options summary { list-style: none; cursor: pointer; }
.print-options summary::-webkit-details-marker { display: none; }
.print-options-menu { position: absolute; z-index: 20; top: calc(100% + 8px); right: 0; width: 250px; padding: 16px; border: 1px solid #d1d5db; border-radius: 14px; background: #fff; color: #111827; box-shadow: 0 18px 45px rgba(0,0,0,.28); }
.print-options-menu strong { display: block; margin-bottom: 10px; color: #111827 !important; }
.print-options-menu label { display: flex; gap: 9px; align-items: center; margin: 9px 0; color: #374151 !important; font-size: .82rem; }
.print-options-menu button { width: 100%; margin-top: 10px; padding: 10px; border: 0; border-radius: 9px; background: #111827; color: #fff; font-weight: 700; }
.combined-print-form { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin:-3px 0 14px; }
.combined-print-help { color:#94a3b8; font-size:.8rem; }
.combined-print-button { border:0; border-radius:9px; padding:9px 12px; background:#22c55e; color:#052e16; font-weight:800; cursor:pointer; }
.combined-print-button:disabled { cursor:not-allowed; opacity:.45; }

.detail-grid {
    display: grid;
    gap: 20px;
}

.filter-panel {
    margin-bottom: 20px;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr)) auto;
    gap: 14px;
    align-items: end;
}

.filter-label {
    margin-bottom: 8px;
}

.filter-input {
    width: 100%;
    min-height: 46px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(15, 23, 42, 0.72);
    color: #f8fafc;
    padding: 0 14px;
    font-size: 0.9rem;
}

.filter-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 0 18px;
    border-radius: 14px;
    text-decoration: none;
    border: none;
    font: 600 0.82rem 'DM Mono', monospace;
    letter-spacing: 0.06em;
}

.filter-btn-primary {
    color: #081018;
    background: linear-gradient(135deg, #38bdf8, #67e8f9);
}

.filter-btn-muted {
    color: #cbd5e1;
    background: rgba(15, 23, 42, 0.62);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.detail-grid-main {
    grid-template-columns: 2fr 1fr;
    margin-bottom: 20px;
}

.detail-grid-split {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.glass-panel {
    background: rgba(9, 14, 24, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 24px;
    box-shadow: 0 22px 60px rgba(0, 0, 0, 0.35);
    backdrop-filter: blur(18px);
}

.detail-shell .balance-panel {
    background: #fff !important;
    border-color: #d1d5db !important;
    color: #111827 !important;
}

.detail-shell .balance-panel .panel-heading,
.detail-shell .balance-panel .panel-heading span {
    color: #111827 !important;
    -webkit-text-fill-color: #111827 !important;
}

.detail-shell .balance-panel .balance-amount {
    color: #000 !important;
    -webkit-text-fill-color: #000 !important;
}

.detail-shell .balance-panel .balance-caption {
    color: #374151 !important;
    -webkit-text-fill-color: #374151 !important;
}

.panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    color: #f8fafc;
    font: 700 1rem 'Syne', sans-serif;
    margin-bottom: 18px;
}

.panel-badge {
    border-radius: 999px;
    padding: 6px 10px;
    color: #cbd5e1;
    background: rgba(148, 163, 184, 0.12);
    font: 500 0.68rem 'DM Mono', monospace;
    letter-spacing: 0.08em;
}

.identity-grid,
.stats-grid {
    display: grid;
    gap: 16px;
}

.identity-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

.identity-card,
.stat-card {
    border-radius: 18px;
    padding: 18px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(15, 23, 42, 0.92);
}

.stats-grid {
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    margin-bottom: 20px;
}

.detail-shell .stat-card {
    background: #fff !important;
    border-color: #d1d5db !important;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
}

.stat-card .metric-label {
    color: #374151 !important;
    -webkit-text-fill-color: #374151 !important;
    font-weight: 700;
}

.stat-card .stat-number {
    color: #000 !important;
    -webkit-text-fill-color: #000 !important;
    text-shadow: none;
}

.detail-shell .identity-card .metric-label {
    color: #e2e8f0 !important;
    -webkit-text-fill-color: #e2e8f0 !important;
}

.detail-shell .identity-card .metric-value {
    color: #fff !important;
    -webkit-text-fill-color: #fff !important;
}

.metric-label {
    display: block;
    color: #e2e8f0;
    font: 600 0.74rem 'DM Mono', monospace;
    letter-spacing: 0.12em;
    text-transform: uppercase;
}

.metric-value,
.stat-number,
.balance-amount {
    display: block;
    margin-top: 10px;
    color: #f8fafc;
    font-weight: 700;
}

.metric-value { font-size: 1.05rem; line-height: 1.45; }
.stat-number { font-size: 1.6rem; line-height: 1.25; }
.balance-amount { font: 800 2.2rem 'Syne', sans-serif; }
.balance-caption {
    margin-top: 12px;
    color: #94a3b8;
    line-height: 1.6;
}

.balance-flow-panel { background: #fff !important; border-color: #d1d5db !important; }
.balance-flow-panel .panel-heading,
.balance-flow-panel .panel-heading span { color: #111827 !important; -webkit-text-fill-color: #111827 !important; }
.flow-copy { color: #4b5563; margin: -6px 0 16px; font-size: 0.85rem; }
.flow-table th { color: #4b5563 !important; -webkit-text-fill-color: #4b5563 !important; }
.flow-table td { color: #111827 !important; -webkit-text-fill-color: #111827 !important; }
.flow-link { color: #1d4ed8; font-weight: 700; }
.flow-change { display: inline-block; min-width: 105px; font-weight: 800; }
.flow-change-up { color: #b91c1c !important; -webkit-text-fill-color: #b91c1c !important; }
.flow-change-down { color: #047857 !important; -webkit-text-fill-color: #047857 !important; }
.flow-balance { color: #000 !important; -webkit-text-fill-color: #000 !important; }
.flow-debit { color: #b91c1c !important; -webkit-text-fill-color: #b91c1c !important; font-weight: 800; }
.flow-credit { color: #047857 !important; -webkit-text-fill-color: #047857 !important; font-weight: 800; }

.mini-summary {
    margin-bottom: 16px;
}

.mini-note {
    margin-top: 14px;
    color: #94a3b8;
    line-height: 1.6;
    font-size: 0.82rem;
}

.table-wrap {
    overflow-x: auto;
}

.pro-table {
    width: 100%;
    border-collapse: collapse;
}

.pro-table th,
.pro-table td {
    padding: 12px 10px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    color: #dbe4ef;
    font-size: 0.92rem;
    vertical-align: middle;
}

.pro-table th {
    color: #94a3b8;
    font: 500 0.68rem 'DM Mono', monospace;
    letter-spacing: 0.12em;
    text-transform: uppercase;
}

.type-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 6px 10px;
    font: 500 0.68rem 'DM Mono', monospace;
    letter-spacing: 0.08em;
}

.type-pill-purchase {
    color: #bbf7d0;
    background: rgba(34, 197, 94, 0.16);
}

.type-pill-return {
    color: #fde68a;
    background: rgba(245, 158, 11, 0.16);
}

.table-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.table-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 62px;
    min-height: 34px;
    border-radius: 10px;
    text-decoration: none;
    font: 500 0.72rem 'DM Mono', monospace;
}

.table-btn-dark {
    color: #dbeafe;
    background: rgba(30, 64, 175, 0.3);
}

.table-btn-warm {
    color: #fff7ed;
    background: rgba(234, 88, 12, 0.34);
}

.table-btn-danger { background: rgba(239, 68, 68, 0.16); color: #fca5a5; }

.empty-state {
    border-radius: 16px;
    border: 1px dashed rgba(148, 163, 184, 0.24);
    padding: 18px;
    color: #94a3b8;
    text-align: center;
    background: rgba(15, 23, 42, 0.4);
}

@media (max-width: 991px) {
    .filter-grid,
    .detail-grid-main,
    .detail-grid-split,
    .stats-grid,
    .identity-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 767px) {
    .detail-topbar {
        flex-direction: column;
    }

    .filter-actions {
        width: 100%;
    }

    .filter-btn {
        width: 100%;
    }

    .detail-title {
        font-size: 1.8rem;
    }

    .glass-panel,
    .stat-card {
        padding: 18px;
    }
}
</style>
<script>
document.querySelectorAll('[data-combined-invoice-form]').forEach((form) => {
    const selectors = [...document.querySelectorAll('[data-invoice-selector]')];
    const selectAll = document.querySelector('[data-select-all-invoices]');
    const button = form.querySelector('[data-combined-print-button]');
    const sync = () => {
        const selected = selectors.filter((selector) => selector.checked);
        button.disabled = selected.length === 0;
        if (selectAll) { selectAll.checked = selected.length === selectors.length; selectAll.indeterminate = selected.length > 0 && selected.length < selectors.length; }
    };
    selectors.forEach((selector) => selector.addEventListener('change', sync));
    selectAll?.addEventListener('change', () => { selectors.forEach((selector) => selector.checked = selectAll.checked); sync(); });
    sync();
});
</script>
@endsection
