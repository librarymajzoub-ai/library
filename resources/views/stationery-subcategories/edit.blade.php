@extends('layouts.app')

@section('content')

<div class="detail-shell">
    {{-- LIGHTING AMBIANCE --}}
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 650px;">

        {{-- HEADER --}}
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">INVENTORY CLASSIFICATION</div>
            <h1 class="detail-title">Edit Subcategory</h1>
            <p class="detail-copy mx-auto">Refine the organizational structure of your stationery assets and stock catalogs.</p>

            <div class="mt-3">
                <a href="{{ route('stationery-subcategories.index') }}" class="action-link action-link-muted">
                    ← Back to Taxonomy
                </a>
            </div>
        </div>

        {{-- FORM PANEL --}}
        <section class="glass-panel">
            <div class="panel-heading mb-4">
                <span>Category Properties</span>
                <span class="panel-badge">ID: {{ $subcategory->id }}</span>
            </div>

            <form action="{{ route('stationery-subcategories.update', $subcategory) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group-custom mb-4">
                    <label class="metric-label">Subcategory Designation <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name"
                           class="pro-input @error('name') is-invalid-pro @enderror"
                           value="{{ old('name', $subcategory->name) }}"
                           placeholder="e.g. Fine Writing Instruments" required>

                    @error('name')
                        <small class="text-danger mt-2 d-block" style="font-size: 0.75rem;">{{ $message }}</small>
                    @enderror
                </div>

                <div class="pt-2">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        Update Classification
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<style>
/* THEME CORE (Consistent with Dashboard Language) */
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(139, 92, 246, 0.15), transparent 26%),
                radial-gradient(circle at bottom right, rgba(79, 70, 229, 0.15), transparent 24%),
                linear-gradient(160deg, #09111a 0%, #0f172a 50%, #111827 100%);
    position: relative; overflow: hidden; color: #f8fafc;
}

.detail-orb { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.detail-orb-one { width: 350px; height: 350px; background: #8b5cf6; top: -100px; right: -50px; }
.detail-orb-two { width: 300px; height: 300px; background: #6366f1; bottom: -80px; left: -80px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; }
.detail-kicker { color: #a78bfa; font: 500 0.7rem 'DM Mono', monospace; letter-spacing: 0.2em; margin-bottom: 8px; }
.detail-copy { color: #94a3b8; max-width: 480px; line-height: 1.6; font-size: 0.9rem; }

.glass-panel {
    background: rgba(9, 14, 24, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; padding: 40px; backdrop-filter: blur(18px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}

/* FORM ELEMENTS */
.form-group-custom { display: flex; flex-direction: column; }
.metric-label { color: #94a3b8; font: 500 0.65rem 'DM Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 12px; }

.pro-input {
    background: rgba(15, 23, 42, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px; padding: 16px 20px; color: #f8fafc; font-size: 1rem; transition: all 0.3s ease;
}

.pro-input:focus {
    outline: none; border-color: #8b5cf6; background: rgba(15, 23, 42, 0.9);
    box-shadow: 0 0 15px rgba(139, 92, 246, 0.2);
}

.is-invalid-pro { border-color: #ef4444 !important; }

/* BUTTONS */
.action-link { display: inline-flex; align-items: center; padding: 0 24px; min-height: 54px; border-radius: 14px; text-decoration: none; font: 600 0.85rem 'DM Mono', monospace; letter-spacing: 0.05em; transition: all 0.3s ease; }
.action-link-muted { color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,23,42,0.5); }
.action-link-primary { color: #ffffff; background: linear-gradient(135deg, #8b5cf6, #6366f1); cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(139, 92, 246, 0.4); }

@media (max-width: 600px) { .glass-panel { padding: 25px; } .detail-title { font-size: 1.8rem; } }
</style>

@endsection
