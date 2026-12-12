@extends('layouts.app')

@section('content')
<div class="partner-shell"><div class="partner-wrap">
    @include('partners.partials.styles')
    <header class="partner-head">
        <div><div class="partner-kicker">Unified account registry</div><h1 class="partner-title">Business Partners</h1><p class="partner-subtitle">Customers and suppliers share one identity while receivables, payables, legacy IDs, and transaction histories remain independent.</p></div>
        <div class="partner-actions"><a class="partner-btn partner-btn-warm" href="{{ route('partners.association') }}"><i class="bi bi-link-45deg"></i> Link Existing Accounts</a><a class="partner-btn partner-btn-primary" href="{{ route('partners.create') }}"><i class="bi bi-plus-lg"></i> Add New Partner</a></div>
    </header>
    @if(session('success'))<div class="partner-alert partner-alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="partner-alert partner-alert-danger">{{ $errors->first() }}</div>@endif

    <section class="partner-stats">
        <div class="partner-stat"><span>Total partners</span><strong>{{ number_format($summary['total']) }}</strong></div>
        <div class="partner-stat"><span>Customer only</span><strong>{{ number_format($summary['customer_only']) }}</strong></div>
        <div class="partner-stat"><span>Supplier only</span><strong>{{ number_format($summary['supplier_only']) }}</strong></div>
        <div class="partner-stat"><span>Dual role</span><strong>{{ number_format($summary['both']) }}</strong></div>
        <div class="partner-stat"><span>Receivable</span><strong>{{ number_format($summary['receivable'],3) }} $</strong></div>
        <div class="partner-stat"><span>Payable</span><strong>{{ number_format($summary['payable'],3) }} $</strong></div>
    </section>

    <section class="partner-panel">
        <form class="partner-filters" method="GET">
            <input class="partner-input" name="search" value="{{ request('search') }}" placeholder="Search partner, customer, supplier, phone or email">
            <select class="partner-input" name="type"><option value="">All account types</option><option value="customer" @selected(request('type')==='customer')>Customers only</option><option value="supplier" @selected(request('type')==='supplier')>Suppliers only</option><option value="both" @selected(request('type')==='both')>Customer & supplier</option><option value="unassociated" @selected(request('type')==='unassociated')>Unassociated legacy</option></select>
            <select class="partner-input" name="status"><option value="">Any status</option><option value="active" @selected(request('status')==='active')>Active</option><option value="inactive" @selected(request('status')==='inactive')>Inactive</option></select>
            <select class="partner-input" name="balance"><option value="">Any balance</option><option value="outstanding" @selected(request('balance')==='outstanding')>Outstanding balances</option></select>
            <select class="partner-input" name="sort"><option value="name_asc" @selected(request('sort','name_asc')==='name_asc')>Name A–Z</option><option value="name_desc" @selected(request('sort')==='name_desc')>Name Z–A</option><option value="newest" @selected(request('sort')==='newest')>Newest first</option><option value="receivable_desc" @selected(request('sort')==='receivable_desc')>Highest receivable</option><option value="payable_desc" @selected(request('sort')==='payable_desc')>Highest payable</option></select>
            <button class="partner-btn partner-btn-primary" type="submit"><i class="bi bi-funnel"></i> Apply</button>
        </form>
    </section>

    <section class="partner-panel partner-table-wrap">
        @if($partners->count())
        <table class="partner-table"><thead><tr><th>ID</th><th>Partner</th><th>Phone</th><th>Account type</th><th>Receivable</th><th>Payable</th><th>Net</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @foreach($partners as $partner)
            @php($roleClass=$partner->is_customer&&$partner->is_supplier?'role-both':($partner->is_customer?'role-customer':($partner->is_supplier?'role-supplier':'role-neutral')))
            <tr><td>#{{ $partner->id }}</td><td><strong>{{ $partner->name }}</strong><div class="legacy-option-meta">C: {{ $partner->link?->customer_id ?? '—' }} · S: {{ $partner->link?->supplier_id ?? '—' }}</div></td><td>{{ $partner->phone ?: '—' }}</td><td><span class="role-badge {{ $roleClass }}">{{ $partner->account_type }}</span></td><td>{{ number_format($partner->accounts_receivable,3) }} $</td><td>{{ number_format($partner->accounts_payable,3) }} $</td><td class="{{ $partner->net_balance<0?'money-negative':'money-positive' }}">{{ number_format($partner->net_balance,3) }} $</td><td><span class="status-badge {{ $partner->is_active?'status-active':'status-inactive' }}">{{ $partner->is_active?'Active':'Inactive' }}</span></td><td><div class="partner-actions"><a class="partner-btn" href="{{ route('partners.show',$partner) }}" title="View"><i class="bi bi-eye"></i></a><a class="partner-btn" href="{{ route('partners.edit',$partner) }}" title="Edit"><i class="bi bi-pencil-square"></i></a></div></td></tr>
        @endforeach
        </tbody></table><div class="pagination-wrap">{{ $partners->links() }}</div>
        @else<div class="partner-empty">No business partners match these filters.</div>@endif
    </section>

    @if($unlinkedCustomers->isNotEmpty() || $unlinkedSuppliers->isNotEmpty())
    <section class="partner-panel"><h2 class="partner-section-title">Unassociated legacy accounts</h2><p class="text-muted-partner">These records are unchanged and remain operational. Run the safe legacy sync or link them manually.</p><div class="partner-detail-grid">
        <div><h3 class="partner-section-title">Customers ({{ $unlinkedCustomers->count() }} shown)</h3>@forelse($unlinkedCustomers as $legacy)<div class="activity-row">#{{ $legacy->id }} · {{ $legacy->name }} · {{ number_format((float)$legacy->credit_balance,3) }} $</div>@empty<div class="partner-empty">None</div>@endforelse</div>
        <div><h3 class="partner-section-title">Suppliers ({{ $unlinkedSuppliers->count() }} shown)</h3>@forelse($unlinkedSuppliers as $legacy)<div class="activity-row">#{{ $legacy->id }} · {{ $legacy->name }} · {{ number_format((float)$legacy->credit_balance,3) }} $</div>@empty<div class="partner-empty">None</div>@endforelse</div>
    </div></section>
    @endif
</div></div>
@endsection
