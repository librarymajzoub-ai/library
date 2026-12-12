@extends('layouts.app')

@section('content')

<div class="detail-shell">
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 700px;">
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">RELATIONSHIP MANAGEMENT</div>
            <h1 class="detail-title">Edit Customer Profile</h1>
            <p class="detail-copy mx-auto">Update contact details and billing identity for this customer record.</p>

            <div class="mt-3">
                <a href="{{ route('customers.index', request()->query()) }}" class="action-link action-link-muted">
                    Back to Customers
                </a>
            </div>
        </div>

        <section class="glass-panel customer-card-panel">
            <div class="panel-heading mb-4">
                <span>Core Customer Details</span>
                <span class="panel-badge">UID: {{ $customer->id }}</span>
            </div>

            @if ($errors->any())
                <div class="panel-alert mb-4">
                    <div class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.1em;">Validation Errors</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('customers.update', array_merge(['customer' => $customer->id], request()->query())) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group-custom mb-4">
                    <label class="metric-label">Account Type</label>
                    <select name="customer_type" class="pro-input" required>
                        <option value="customer" @selected(old('customer_type', $customer->customer_type) === 'customer')>Customer</option>
                        <option value="employee" @selected(old('customer_type', $customer->customer_type) === 'employee')>Employee</option>
                    </select>
                </div>

                <div class="identity-grid mb-4">
                    <div class="form-group-custom">
                        <label class="metric-label">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="pro-input" value="{{ old('name', $customer->name) }}" required placeholder="e.g. John Smith">
                    </div>

                    <div class="form-group-custom">
                        <label class="metric-label">Contact Phone</label>
                        <input type="text" name="phone" class="pro-input" value="{{ old('phone', $customer->phone) }}" placeholder="+961 ...">
                    </div>

                    <div class="form-group-custom">
                        <label class="metric-label">Communication Email</label>
                        <input type="email" name="email" class="pro-input" value="{{ old('email', $customer->email) }}" placeholder="customer@example.com">
                    </div>

                    <div class="form-group-custom">
                        <label class="metric-label">Primary Address</label>
                        <input type="text" name="address" class="pro-input" value="{{ old('address', $customer->address) }}" placeholder="Street, City, Zip">
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        Save Changes
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<style>
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(14, 165, 233, 0.15), transparent 26%),
                radial-gradient(circle at bottom right, rgba(245, 158, 11, 0.15), transparent 24%),
                linear-gradient(160deg, #09111a 0%, #0f172a 50%, #111827 100%);
    position: relative;
    overflow: hidden;
    color: #f8fafc;
}

.detail-orb {
    position: fixed;
    border-radius: 999px;
    filter: blur(110px);
    opacity: 0.2;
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

.detail-title {
    font: 800 2.2rem 'Syne', sans-serif;
    margin: 0;
}

.detail-kicker {
    color: #38bdf8;
    font: 500 0.7rem 'DM Mono', monospace;
    letter-spacing: 0.2em;
    margin-bottom: 8px;
}

.detail-copy {
    color: #94a3b8;
    max-width: 450px;
    line-height: 1.6;
    font-size: 0.9rem;
}

.glass-panel {
    background: rgba(9, 14, 24, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 32px;
    backdrop-filter: blur(18px);
}

.customer-card-panel {
    position: relative;
    box-shadow: 0 30px 80px rgba(2, 8, 23, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.12);
}

.customer-card-panel::before {
    content: '';
    position: absolute;
    inset: 1px;
    border-radius: 23px;
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.08), rgba(255, 255, 255, 0.01));
    pointer-events: none;
}

.panel-heading {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    color: #e2e8f0;
    font-weight: 700;
}

.panel-badge {
    display: inline-flex;
    align-items: center;
    padding: 7px 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #cbd5e1;
    font: 600 0.75rem 'DM Mono', monospace;
}

.panel-alert {
    position: relative;
    z-index: 1;
    border: 1px solid rgba(248, 113, 113, 0.3);
    background: rgba(127, 29, 29, 0.2);
    color: #fecaca;
    border-radius: 18px;
    padding: 18px;
}

.identity-grid {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.form-group-custom {
    display: flex;
    flex-direction: column;
}

.metric-label {
    color: #94a3b8;
    font: 500 0.65rem 'DM Mono', monospace;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.pro-input {
    background: rgba(15, 23, 42, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 12px 16px;
    color: #f8fafc;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.pro-input:focus {
    outline: none;
    border-color: #f59e0b;
    background: rgba(15, 23, 42, 0.9);
    box-shadow: 0 0 15px rgba(245, 158, 11, 0.15);
}

.action-link {
    display: inline-flex;
    align-items: center;
    padding: 0 24px;
    min-height: 50px;
    border-radius: 999px;
    text-decoration: none;
    font: 500 0.8rem 'DM Mono', monospace;
    letter-spacing: 0.05em;
    transition: all 0.3s ease;
}

.action-link-muted {
    color: #cbd5e1;
    border: 1px solid rgba(255,255,255,0.1);
    background: rgba(15,23,42,0.5);
}

.action-link-primary {
    color: #081018;
    background: linear-gradient(135deg, #f59e0b, #fbbf24);
    font-weight: 700;
    cursor: pointer;
}

.action-link-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(245, 158, 11, 0.3);
}

.action-link-primary.w-100 {
    position: relative;
    z-index: 1;
    min-height: 54px;
    box-shadow: 0 18px 36px rgba(245, 158, 11, 0.22);
}

@media (max-width: 600px) {
    .identity-grid {
        grid-template-columns: 1fr;
    }

    .panel-heading {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

@endsection
