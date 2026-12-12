@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    {{-- LIGHTING EFFECTS - LOGISTICS AMBER/SAPPHIRE THEME --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 850px;">

        {{-- HEADER --}}
        <div class="reports-header mb-5 text-center">
            <div>
                <div class="reports-kicker">SUPPLY CHAIN & PROCUREMENT</div>
                <h1 class="reports-title">Create Supplier</h1>
                <p class="reports-copy mt-2">Initialize a new vendor partnership profile for streamlined purchasing and inventory replenishment.</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('suppliers.index', request()->query()) }}" class="reports-back">
                    ← Back to Supplier Directory
                </a>
            </div>
        </div>

        {{-- FORM CARD --}}
        <div class="row justify-content-center">
            <div class="col-lg-11">
                <div class="report-section-card shadow-lg">

                    @if ($errors->any())
                        <div class="panel-alert mb-4">
                            <div class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.1em;">⚠️ Validation Errors</div>
                            <ul class="mb-0 ps-3 small">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('suppliers.store', request()->query()) }}" method="POST">
                        @csrf

                        <div class="row g-4">
                            <div class="col-12">
                                <label class="field-label mb-2">Corporate Entity Name <span class="text-warning">*</span></label>
                                <input type="text" name="name" class="inv-input" placeholder="e.g. Majzoub Trading, Global Logistics" value="{{ old('name') }}" required autofocus>
                            </div>

                            <div class="col-md-6">
                                <label class="field-label mb-2">Business Contact Line</label>
                                <input type="text" name="phone" class="inv-input" placeholder="+961 ..." value="{{ old('phone') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="field-label mb-2">Procurement Email</label>
                                <input type="email" name="email" class="inv-input" placeholder="orders@supplier.com" value="{{ old('email') }}">
                            </div>

                            <div class="col-12">
                                <label class="field-label mb-2">Headquarters / Warehouse Address</label>
                                <input type="text" name="address" class="inv-input" placeholder="Street, Industrial Area, City" value="{{ old('address') }}">
                            </div>

                            <div class="col-12 mt-5">
                                <button type="submit" class="action-btn btn-amber-glass w-100 py-3 fs-6">
                                    Finalize Vendor Profile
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
    background: linear-gradient(150deg, #080d12 0%, #0c141d 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Logistics Glows */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #f59e0b; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #2563eb; left: -100px; bottom: -120px; }

/* Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-kicker { color: #fbbf24; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.95rem; }

/* Form UI */
.report-section-card {
    background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 28px; backdrop-filter: blur(20px); padding: 40px;
}
.inv-input {
    width: 100%; background: #080d12; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px; color: #f8fafc; padding: 13px 18px; font-size: 0.95rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #f59e0b; box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1); }
.field-label { font-size: 0.7rem; color: #64748b; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; }

/* Alert Styling */
.panel-alert {
    border: 1px solid rgba(248, 113, 113, 0.3);
    background: rgba(127, 29, 29, 0.2);
    color: #fecaca;
    border-radius: 18px;
    padding: 18px;
}

/* Buttons */
.action-btn { border: none; border-radius: 14px; font-weight: 700; transition: 0.3s; text-decoration: none; cursor: pointer; }
.btn-amber-glass { background: linear-gradient(135deg, #f59e0b, #fbbf24); color: #080d12; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.2); }
.btn-amber-glass:hover { transform: translateY(-2px); filter: brightness(1.1); }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
.reports-back:hover { background: rgba(255,255,255,0.1); color: #fff; }

@media (max-width: 576px) {
    .report-section-card { padding: 25px; }
    .reports-title { font-size: 2rem; }
}
</style>
@endsection
