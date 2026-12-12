@extends('layouts.app')

@section('content')

<div class="detail-shell">
    {{-- LIGHTING AMBIANCE --}}
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 700px;">

        {{-- HEADER --}}
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">DATABASE MANAGEMENT</div>
            <h1 class="detail-title">Edit Supplier Entity</h1>
            <p class="detail-copy mx-auto">Update contact credentials and regional logistics for this provider.</p>

            <div class="mt-3">
                <a href="{{ route('suppliers.index', request()->query()) }}" class="action-link action-link-muted">
                    ← Return to List
                </a>
            </div>
        </div>

        {{-- FORM PANEL --}}
        <section class="glass-panel">
            <div class="panel-heading mb-4">
                <span>Core Profile Details</span>
                <span class="panel-badge">UID: {{ $supplier->id }}</span>
            </div>

            <form action="{{ route('suppliers.update', array_merge(['supplier' => $supplier->id], request()->query())) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="identity-grid mb-4">
                    {{-- NAME --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Legal Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="pro-input" value="{{ old('name', $supplier->name) }}" required placeholder="e.g. Acme Corp">
                    </div>

                    {{-- PHONE --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Contact Phone</label>
                        <input type="text" name="phone" class="pro-input" value="{{ old('phone', $supplier->phone) }}" placeholder="+1 000 000">
                    </div>

                    {{-- EMAIL --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Communication Email</label>
                        <input type="email" name="email" class="pro-input" value="{{ old('email', $supplier->email) }}" placeholder="vendor@business.com">
                    </div>

                    {{-- ADDRESS --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Primary Address</label>
                        <input type="text" name="address" class="pro-input" value="{{ old('address', $supplier->address) }}" placeholder="Street, City, Zip">
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        💾 Commit Changes
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<style>
/* REUSING YOUR CORE THEME STYLES
   (Copying the essential bits to ensure this page stands alone)
*/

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
    position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none;
}
.detail-orb-one { width: 300px; height: 300px; background: #0ea5e9; top: -100px; right: -80px; }
.detail-orb-two { width: 320px; height: 320px; background: #f59e0b; bottom: -120px; left: -120px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; }
.detail-kicker { color: #38bdf8; font: 500 0.7rem 'DM Mono', monospace; letter-spacing: 0.2em; margin-bottom: 8px; }
.detail-copy { color: #94a3b8; max-width: 450px; line-height: 1.6; font-size: 0.9rem; }

.glass-panel {
    background: rgba(9, 14, 24, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 32px;
    backdrop-filter: blur(18px);
}

.identity-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

/* CUSTOM INPUT STYLING */
.form-group-custom { display: flex; flex-direction: column; }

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
    display: inline-flex; align-items: center; padding: 0 24px; min-height: 50px;
    border-radius: 999px; text-decoration: none; font: 500 0.8rem 'DM Mono', monospace;
    letter-spacing: 0.05em; transition: all 0.3s ease;
}

.action-link-muted { color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,23,42,0.5); }
.action-link-primary { color: #081018; background: linear-gradient(135deg, #f59e0b, #fbbf24); font-weight: 700; cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(245, 158, 11, 0.3); }

@media (max-width: 600px) {
    .identity-grid { grid-template-columns: 1fr; }
}
</style>

@endsection
