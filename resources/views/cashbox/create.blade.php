@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    {{-- LIGHTING EFFECTS - FINANCIAL SLATE THEME --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 950px;">

        {{-- HEADER --}}
        <div class="reports-header mb-5">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                <div>
                    <div class="reports-kicker">TREASURY & LEDGER</div>
                    <h1 class="reports-title">New Transaction</h1>
                    <p class="reports-copy mt-2">Log cash flow movements. Income or expense can be linked to either a customer or a supplier based on the real transaction.</p>
                </div>
                <a href="{{ route('cashbox.index') }}" class="reports-back">
                    ← Back to Treasury
                </a>
            </div>
        </div>

        {{-- FORM CARD --}}
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="report-section-card shadow-lg">
                    <form action="{{ route('cashbox.store') }}" method="POST">
                        @csrf

                        <div class="row g-4">

                            {{-- TRANSACTION TYPE --}}
                            <div class="col-md-4">
                                <label class="field-label mb-2">Accounting Type</label>
                                <select name="type" class="inv-input" required>
                                    <option value="">-- Select Type --</option>
                                    <option value="income" class="text-success">↑ Income / Deposit</option>
                                    <option value="expense" class="text-danger">↓ Expense / Withdrawal</option>
                                </select>
                            </div>

                            {{-- PARTY SELECTION --}}
                            <div class="col-md-8">
                                <label class="field-label mb-2">Counterparty (Customer or Supplier)</label>
                                <select name="party" class="inv-input" required>
                                    <option value="">-- Select Customer or Supplier --</option>
                                    @foreach(['Customers', 'Employees', 'Suppliers'] as $group)
                                        @if($parties->where('group', $group)->isNotEmpty())
                                            <optgroup label="{{ $group }}">
                                                @foreach($parties->where('group', $group)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $p)
                                                    <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                            </div>

                            {{-- AMOUNT --}}
                            <div class="col-md-4">
                                <label class="field-label mb-2">Transaction Amount</label>
                                <div class="position-relative">
                                    <input type="number" name="amount" step="0.0001" class="inv-input pe-5" placeholder="0.000" required>
                                    <span class="position-absolute top-50 end-0 translate-middle-y me-3 text-muted small">USD</span>
                                </div>
                            </div>

                            {{-- DATE --}}
                            <div class="col-md-4">
                                <label class="field-label mb-2">Execution Date</label>
                                <input type="date" name="date" class="inv-input" value="{{ date('Y-m-d') }}" required>
                            </div>

                            {{-- DESCRIPTION --}}
                            <div class="col-md-4">
                                <label class="field-label mb-2">Reference / Note</label>
                                <input type="text" name="description" class="inv-input" placeholder="Invoice # or reason...">
                            </div>

                            {{-- SUBMIT --}}
                            <div class="col-12 mt-5">
                                <button type="submit" class="action-btn btn-slate-glass w-100 py-3 fs-6">
                                    Commit Transaction to Ledger
                                </button>
                                <div class="text-center mt-3">
                                    <small class="text-muted" style="font-size: 0.65rem; letter-spacing: 0.1em;">
                                        SECURE ENTRY PROTOCOL ACTIVE
                                    </small>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #0f172a 0%, #020617 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Treasury Slate Glows */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.12; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #64748b; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #334155; left: -100px; bottom: -100px; }

/* Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-kicker { color: #94a3b8; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.reports-copy { color: #64748b; font-size: 0.9rem; }

/* Form UI */
.report-section-card {
    background: rgba(15, 23, 42, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 28px; backdrop-filter: blur(20px); padding: 50px;
}
.inv-input {
    width: 100%; background: #020617; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px; color: #f8fafc; padding: 13px 18px; font-size: 0.95rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #94a3b8; box-shadow: 0 0 0 4px rgba(148, 163, 184, 0.1); }
.field-label { font-size: 0.7rem; color: #475569; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; }

/* Buttons */
.action-btn { border: none; border-radius: 14px; font-weight: 700; transition: 0.3s; text-decoration: none; cursor: pointer; }
.btn-slate-glass { background: #f8fafc; color: #020617; box-shadow: 0 4px 15px rgba(255, 255, 255, 0.1); }
.btn-slate-glass:hover { transform: translateY(-2px); background: #cbd5e1; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
.reports-back:hover { background: rgba(255,255,255,0.1); color: #fff; }

@media (max-width: 768px) {
    .report-section-card { padding: 30px; }
    .reports-title { font-size: 2rem; }
}
</style>
