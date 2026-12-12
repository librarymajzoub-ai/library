@extends('layouts.app')

@section('content')

<div class="detail-shell">
    {{-- LIGHTING AMBIANCE --}}
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 750px;">

        {{-- HEADER --}}
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">CASHFLOW MANAGEMENT / ADJUSTMENT</div>
            <h1 class="detail-title">Edit Transaction</h1>
            <p class="detail-copy mx-auto">Update ledger entries for manual income or business expenses, and attach any customer or supplier when needed.</p>

            <div class="mt-3">
                <a href="{{ route('cashbox.index') }}" class="action-link action-link-muted">
                    ← Back to Cashbox Ledger
                </a>
            </div>
        </div>

        {{-- FORM PANEL --}}
        <section class="glass-panel">
            <div class="panel-heading mb-4 border-bottom pb-3" style="border-color: rgba(255,255,255,0.05) !important;">
                <span>Entry Specifications</span>
                <span class="panel-badge opacity-75">REF ID: #{{ $transaction->id }}</span>
            </div>

            <form action="{{ route('cashbox.update', $transaction->id) }}" method="POST">
                @csrf
                @method('PUT')

                @if($errors->any())
                    <div class="alert glass-panel border-danger mb-4 py-2" style="color: #ef4444; font-size: 0.85rem;">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                        </ul>
                    </div>
                @endif

                <div class="identity-grid">
                    {{-- TRANSACTION TYPE --}}
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Financial Flow</label>
                        <select name="type" id="transactionType" class="pro-input pro-select w-100" required>
                            <option value="">Select Direction</option>
                            <option value="income" {{ old('type', $transaction->type)=='income' ? 'selected' : '' }}>📈 Income (Inflow)</option>
                            <option value="expense" {{ old('type', $transaction->type)=='expense' ? 'selected' : '' }}>📉 Expense (Outflow)</option>
                        </select>
                    </div>

                    @php
                        $selectedParty = old(
                            'party',
                            $transaction->customer_id
                                ? 'customer_' . $transaction->customer_id
                                : ($transaction->supplier_id ? 'supplier_' . $transaction->supplier_id : '')
                        );
                    @endphp
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Counterparty</label>
                        <select name="party" class="pro-input pro-select">
                            <option value="">Select Customer or Supplier</option>
                            @foreach(['Customers', 'Employees', 'Suppliers'] as $group)
                                @if($parties->where('group', $group)->isNotEmpty())
                                    <optgroup label="{{ $group }}">
                                        @foreach($parties->where('group', $group)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $party)
                                            <option value="{{ $party['id'] }}" {{ $selectedParty === $party['id'] ? 'selected' : '' }}>{{ $party['name'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    {{-- VALUATION --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Amount (USD)</label>
                        <div class="position-relative">
                            <span class="position-absolute top-50 translate-middle-y ps-3 text-muted">$</span>
                            <input type="number" name="amount" step="0.001" class="pro-input w-100 ps-5"
                                   value="{{ old('amount', $transaction->amount) }}" required>
                        </div>
                    </div>

                    {{-- DATE --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Effective Date</label>
                        <input type="date" name="date" class="pro-input"
                               value="{{ old('date', \Carbon\Carbon::parse($transaction->date)->format('Y-m-d')) }}" required>
                    </div>

                    {{-- DESCRIPTION --}}
                    <div class="form-group-custom span-full">
                        <label class="metric-label">Memorandum / Notes</label>
                        <input type="text" name="description" class="pro-input"
                               value="{{ old('description', $transaction->description) }}" placeholder="e.g., Office utilities, Cash sale, etc.">
                    </div>
                </div>

                <div class="pt-4 mt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        💾 Update Ledger Entry
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<style>
/* THEME CORE */
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(14, 165, 233, 0.08), transparent 40%),
                linear-gradient(160deg, #050a0f 0%, #0c121d 100%);
    position: relative; overflow: hidden; color: #f8fafc;
}

.detail-orb { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.12; pointer-events: none; }
.detail-orb-one { width: 500px; height: 500px; background: #0ea5e9; top: -100px; left: -150px; }
.detail-orb-two { width: 400px; height: 400px; background: #a78bfa; bottom: -100px; right: -100px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; color: #fff; }
.detail-kicker { color: #38bdf8; font: 600 0.7rem 'DM Mono', monospace; letter-spacing: 0.25em; text-transform: uppercase; }
.detail-copy { color: #94a3b8; max-width: 500px; font-size: 0.9rem; margin-top: 0.5rem; }

.glass-panel {
    background: rgba(15, 23, 42, 0.65);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px; padding: 30px; backdrop-filter: blur(15px);
}

/* GRID & FORMS */
.identity-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
.span-full { grid-column: span 2; }

.form-group-custom { display: flex; flex-direction: column; }
.metric-label { color: #64748b; font: 600 0.65rem 'DM Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 8px; }

.pro-input {
    background: rgba(15, 23, 42, 0.6); border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px; padding: 12px 16px; color: #fff; font-size: 0.9rem; transition: 0.3s;
}
.pro-input:focus { outline: none; border-color: #38bdf8; background: rgba(15, 23, 42, 0.9); box-shadow: 0 0 10px rgba(14, 165, 233, 0.2); }

.pro-select { cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 1rem center; background-size: 1em; }

/* BUTTONS */
.action-link { display: inline-flex; align-items: center; padding: 0 24px; min-height: 50px; border-radius: 10px; text-decoration: none; font: 600 0.8rem 'DM Mono', monospace; transition: 0.3s; }
.action-link-muted { color: #94a3b8; border: 1px solid rgba(255,255,255,0.08); background: rgba(30, 41, 59, 0.4); }
.action-link-primary { background: #38bdf8; color: #0f172a; cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3); }

.panel-badge { padding: 4px 8px; border-radius: 6px; font: 700 0.6rem 'DM Mono', monospace; background: rgba(255,255,255,0.05); color: #94a3b8; border: 1px solid rgba(255,255,255,0.05); }

@media (max-width: 600px) { .identity-grid { grid-template-columns: 1fr; } .span-full { grid-column: span 1; } }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const transactionType = document.getElementById('transactionType');

    function updatePanelAccent() {
        const panel = document.querySelector('.glass-panel');
        if (transactionType.value === 'income') {
            panel.style.borderColor = 'rgba(16, 185, 129, 0.3)';
        } else if (transactionType.value === 'expense') {
            panel.style.borderColor = 'rgba(239, 68, 68, 0.3)';
        } else {
            panel.style.borderColor = 'rgba(255, 255, 255, 0.08)';
        }
    }

    updatePanelAccent();
    transactionType.addEventListener('change', updatePanelAccent);
});
</script>

@endsection
