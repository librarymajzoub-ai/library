@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    {{-- LIGHTING EFFECTS - AMBER THEME --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 800px;">

        {{-- HEADER --}}
        <div class="reports-header mb-5 text-center">
            <div>
                <div class="reports-kicker">SUPPLY TAXONOMY</div>
                <h1 class="reports-title">New Supply Class</h1>
                <p class="reports-copy mt-2">Create a new classification category for office and stationery supplies.</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('stationery-subcategories.index') }}" class="reports-back">
                    ← Return to Classifications
                </a>
            </div>
        </div>

        {{-- FORM CARD --}}
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="report-section-card shadow-lg">
                    <form action="{{ route('stationery-subcategories.store') }}" method="POST">
                        @csrf

                        <div class="mb-4">
                            <label for="name" class="field-label mb-2">Subcategory Nomenclature</label>
                            <input type="text" name="name" id="name"
                                   class="inv-input @error('name') border-danger @enderror"
                                   placeholder="e.g. Writing Instruments, Paper Products, Adhesives"
                                   value="{{ old('name') }}" required autofocus>

                            @error('name')
                                <div class="small mt-2 text-danger fw-bold" style="font-size: 0.7rem;">
                                    <span class="me-1">⚠️</span> {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="action-btn btn-amber-glass w-100 py-3 fs-6">
                                Create Supply Category
                            </button>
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
    background: linear-gradient(150deg, #0d0c06 0%, #1a160a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Amber Theme Glows */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #f59e0b; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #fbbf24; left: -100px; bottom: -100px; }

/* Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.5rem; color: #fff; margin: 0; }
.reports-kicker { color: #f59e0b; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; }

/* Form UI */
.report-section-card {
    background: rgba(25, 20, 10, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 28px; backdrop-filter: blur(20px); padding: 40px;
}
.inv-input {
    width: 100%; background: #0d0c06; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px; color: #f8fafc; padding: 12px 18px; font-size: 0.95rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #f59e0b; box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1); }
.field-label { font-size: 0.7rem; color: #94a3b8; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; }

/* Buttons */
.action-btn { border: none; border-radius: 14px; font-weight: 700; transition: 0.3s; text-decoration: none; cursor: pointer; }
.btn-amber-glass { background: #f59e0b; color: #0d0c06; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.2); }
.btn-amber-glass:hover { transform: translateY(-2px); background: #fbbf24; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
.reports-back:hover { background: rgba(255,255,255,0.1); color: #fff; }

@media (max-width: 576px) {
    .report-section-card { padding: 25px; }
    .reports-title { font-size: 2rem; }
}
</style>
@endsection
