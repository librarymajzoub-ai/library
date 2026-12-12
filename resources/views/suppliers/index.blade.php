@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2;">

        <div class="reports-header no-print mb-5">
            <div>
                <div class="reports-kicker">SUPPLY CHAIN & LOGISTICS</div>
                <h1 class="reports-title">Suppliers</h1>
                <p class="reports-copy">Manage procurement partners and track outstanding credit balances.</p>
            </div>
            <div class="d-flex gap-3 mt-3 mt-md-0">
                <div class="stat-pill">
                    <span class="pill-label">Partners</span>
                    <span class="pill-value">{{ $suppliers->count() }}</span>
                </div>
                <div class="stat-pill border-warning-subtle">
                    <span class="pill-label">Active Credit</span>
                    <span class="pill-value text-warning">{{ $suppliers->where('credit_balance','>',0)->count() }}</span>
                </div>
            </div>
            <div class="mt-5 text-center">
                <a href="{{ route('dashboard') }}" class="reports-back">Back to Dashboard</a>
            </div>
        </div>

        <div class="report-section-card py-3 mb-4 no-print">
            <form action="{{ route('suppliers.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="field-label mb-2">Search Partners</label>
                    <input type="text" name="search" class="inv-input" placeholder="Name, phone, or email..." value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <label class="field-label mb-2">Sort Order</label>
                    <select name="sort" class="inv-input">
                        <option value="">Default Order</option>
                        <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Name (A-Z)</option>
                        <option value="name_desc" {{ request('sort') == 'name_desc' ? 'selected' : '' }}>Name (Z-A)</option>
                        <option value="phone_asc" {{ request('sort') == 'phone_asc' ? 'selected' : '' }}>Phone (Asc)</option>
                        <option value="email_asc" {{ request('sort') == 'email_asc' ? 'selected' : '' }}>Email (Asc)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="d-flex gap-2">
                        <button class="action-btn btn-gold-glass w-100 py-2">Apply</button>
                        <a href="{{ route('suppliers.create', request()->query()) }}" class="action-btn btn-primary-glass px-4 py-2 text-nowrap">+ Add New</a>
                    </div>
                </div>
            </form>
        </div>

        @if(session('success'))
            <div class="alert custom-alert-gold mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="report-section-card p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="directory-table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Supplier</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Credit Balance</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $supplier)
                            <tr>
                                <td class="meta-cell">#{{ $supplier->id }}</td>
                                <td>
                                    <div class="name-cell">
                                        <div class="supplier-avatar">
                                            {{ strtoupper(substr($supplier->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="supplier-name">{{ $supplier->name }}</div>
                                            <div class="cell-subtle">Supplier record</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $supplier->phone ?: '-' }}</td>
                                <td>{{ $supplier->email ?: '-' }}</td>
                                <td>{{ $supplier->address ? Str::limit($supplier->address, 45) : '-' }}</td>
                                <td>
                                    <span class="credit-badge {{ $supplier->credit_balance > 0 ? 'credit-badge-warning' : 'credit-badge-success' }}">
                                        {{ number_format($supplier->credit_balance, 3) }} $
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions justify-content-end">
                                        <a href="{{ route('suppliers.show', array_merge(['supplier' => $supplier->id], request()->query())) }}" class="table-btn table-btn-dark crud-icon-action" title="View" aria-label="View">
                                            <i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">View</span>
                                        </a>
                                        <a href="{{ route('suppliers.edit', array_merge(['supplier' => $supplier->id], request()->query())) }}" class="table-btn table-btn-warm crud-icon-action" title="Edit" aria-label="Edit">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                        </a>
                                        <form action="{{ route('suppliers.destroy', array_merge(['supplier' => $supplier->id], request()->query())) }}" method="POST" data-confirm="Archive supplier?" data-confirm-title="Delete Supplier" data-confirm-button="Archive">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-btn table-btn-danger crud-icon-action" title="Delete" aria-label="Delete">
                                                <i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state-cell">No suppliers found in the registry.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #0f172a 100%);
    position: relative;
    overflow: hidden;
    color: #f8fafc;
    font-family: 'DM Mono', monospace;
}

.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.1; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #fbbf24; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #64748b; left: -100px; bottom: -100px; }

.reports-header { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.5rem; color: #fff; margin: 0; }
.reports-kicker { color: #fbbf24; font-size: 0.7rem; letter-spacing: 0.25em; margin-bottom: 8px; }

.stat-pill {
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    padding: 10px 20px;
    border-radius: 16px;
    text-align: center;
    min-width: 110px;
}

.pill-label { display: block; font-size: 0.65rem; font-weight: 500; text-transform: uppercase; color: #cbd5e1; margin-bottom: 3px; }
.pill-value { display: block; color: #fff; font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.25rem; }

.supplier-avatar {
    width: 42px;
    height: 42px;
    border-radius: 14px;
    background: linear-gradient(135deg, #fbbf24, #d97706);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: 1.1rem;
    color: #081018;
}

.supplier-name { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1rem; color: #fff; }
.cell-subtle,
.meta-cell { font-size: 0.72rem; color: #94a3b8; }

.report-section-card {
    background: rgba(30, 41, 59, 0.4);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 25px;
}

.inv-input {
    width: 100%;
    background: #0f172a;
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px;
    color: #f8fafc;
    padding: 10px 15px;
    font-size: 0.85rem;
}

.field-label { font-size: 0.65rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.1em; }

.directory-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    color: #e2e8f0;
}

.directory-table th,
.directory-table td {
    padding: 16px 18px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    font-size: 0.84rem;
    vertical-align: middle;
}

.directory-table th {
    color: #94a3b8;
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.16em;
    background: rgba(15, 23, 42, 0.72);
}

.directory-table tbody tr:hover {
    background: rgba(251, 191, 36, 0.08);
}

.directory-table tbody tr:last-child td {
    border-bottom: none;
}

.name-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.credit-badge {
    display: inline-flex;
    align-items: center;
    padding: 8px 12px;
    border-radius: 999px;
    font-family: 'Syne', sans-serif;
    font-size: 0.82rem;
    font-weight: 700;
    border: 1px solid transparent;
}

.credit-badge-warning {
    background: rgba(251, 191, 36, 0.12);
    border-color: rgba(251, 191, 36, 0.25);
    color: #fcd34d;
}

.credit-badge-success {
    background: rgba(34, 197, 94, 0.12);
    border-color: rgba(34, 197, 94, 0.2);
    color: #86efac;
}

.table-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.table-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 76px;
    padding: 8px 12px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.12);
    background: rgba(255,255,255,0.04);
    color: #e2e8f0;
    text-decoration: none;
    font-size: 0.74rem;
    font-weight: 700;
    transition: 0.2s ease;
}

.table-btn:hover {
    color: #fff;
    border-color: rgba(255,255,255,0.24);
}

.table-btn-dark {
    background: rgba(251, 191, 36, 0.12);
    border-color: rgba(251, 191, 36, 0.28);
    color: #fde68a;
}

.table-btn-warm {
    background: rgba(245, 158, 11, 0.12);
    border-color: rgba(245, 158, 11, 0.28);
    color: #fcd34d;
}

.table-btn-danger {
    background: rgba(239, 68, 68, 0.12);
    border-color: rgba(239, 68, 68, 0.24);
    color: #fca5a5;
}

.action-btn { border: none; border-radius: 12px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; }
.btn-gold-glass { background: #fbbf24; color: #081018; }
.btn-primary-glass { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #fff; }

.reports-back { text-decoration: none; color: #94a3b8; background: rgba(255,255,255,0.05); padding: 10px 25px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem; }
.custom-alert-gold { background: rgba(251, 191, 36, 0.1); border: 1px solid #fbbf24; color: #fbbf24; border-radius: 12px; padding: 15px; }
.empty-state-cell { text-align: center; color: #94a3b8; padding: 32px 18px; }

@media (max-width: 767.98px) {
    .directory-table th,
    .directory-table td {
        padding: 14px 12px;
    }

    .table-actions {
        justify-content: flex-start;
    }
}
</style>
@endsection
