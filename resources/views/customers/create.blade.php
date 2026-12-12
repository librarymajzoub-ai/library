@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    {{-- LIGHTING EFFECTS - CRM CYAN THEME --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 900px;">

        {{-- HEADER --}}
        <div class="reports-header mb-5 text-center">
            <div>
                <div class="reports-kicker">RELATIONSHIP MANAGEMENT</div>
                <h1 class="reports-title">New {{ request('type') === 'employee' ? 'Employee' : 'Customer' }} Account</h1>
                <p class="reports-copy mt-2">Register this buyer for invoicing, payments, and balance tracking.</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('customers.index', request()->query()) }}" class="reports-back">
                    ← Return to Client List
                </a>
            </div>
        </div>

        {{-- FORM CARD --}}
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="report-section-card shadow-lg">
                    <form action="{{ route('customers.store', request()->query()) }}" method="POST">
                        @csrf
                        <input type="hidden" name="customer_type" value="{{ request('type') === 'employee' ? 'employee' : 'customer' }}">

                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="field-label mb-2">Legal Name / Business Entity <span class="text-info">*</span></label>
                                <input type="text" name="name" class="inv-input" placeholder="Full Name" required autofocus>
                            </div>

                            <div class="col-md-6">
                                <label class="field-label mb-2">Primary Contact Number</label>
                                <input type="text" name="phone" class="inv-input" placeholder="+1 (000) 000-0000">
                            </div>

                            <div class="col-md-6">
                                <label class="field-label mb-2">Electronic Mail</label>
                                <input type="email" name="email" class="inv-input" placeholder="client@example.com">
                            </div>

                            <div class="col-12">
                                <label class="field-label mb-2">Physical Billing Address</label>
                                <input type="text" name="address" class="inv-input" placeholder="Street, City, State, Zip Code">
                            </div>

                            <div class="col-12 mt-5">
                                <button type="submit" class="action-btn btn-cyan-glass w-100 py-3 fs-6">
                                    Initialize Customer Record
                                </button>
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
    background: linear-gradient(150deg, #060b13 0%, #0a141a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Cyan Theme Glows */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #06b6d4; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #3b82f6; left: -100px; bottom: -100px; }

/* Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-kicker { color: #22d3ee; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.95rem; }

/* Form UI */
.report-section-card {
    background: rgba(10, 20, 30, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 28px; backdrop-filter: blur(20px); padding: 40px;
}
.inv-input {
    width: 100%; background: #060b13; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px; color: #f8fafc; padding: 12px 18px; font-size: 0.95rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #06b6d4; box-shadow: 0 0 0 4px rgba(6, 182, 212, 0.1); }
.field-label { font-size: 0.7rem; color: #64748b; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; }

/* Buttons */
.action-btn { border: none; border-radius: 14px; font-weight: 700; transition: 0.3s; text-decoration: none; cursor: pointer; }
.btn-cyan-glass { background: #06b6d4; color: #060b13; box-shadow: 0 4px 15px rgba(6, 182, 212, 0.2); }
.btn-cyan-glass:hover { transform: translateY(-2px); background: #22d3ee; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
.reports-back:hover { background: rgba(255,255,255,0.1); color: #fff; }

@media (max-width: 576px) {
    .report-section-card { padding: 25px; }
    .reports-title { font-size: 2rem; }
}
</style>
@endsection
