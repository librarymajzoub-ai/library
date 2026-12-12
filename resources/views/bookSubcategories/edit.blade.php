@extends('layouts.app')

@section('content')
<div class="detail-shell">
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 650px;">
        <header class="mb-4 text-center">
            <div class="detail-kicker">LITERARY CLASSIFICATION</div>
            <h1 class="detail-title">Edit Book Subcategory</h1>
            <p class="detail-copy mx-auto mt-2">Refine how this group is identified throughout the library collection.</p>

            <div class="mt-3">
                <a href="{{ route('bookSubcategories.index') }}" class="action-link action-link-muted">
                    &larr; Back to Book Categories
                </a>
            </div>
        </header>

        <section class="glass-panel">
            <div class="panel-heading mb-4">
                <span>Category Properties</span>
                <span class="panel-badge">ID: {{ $bookSubcategory->id }}</span>
            </div>

            <form action="{{ route('bookSubcategories.update', $bookSubcategory) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group-custom mb-4">
                    <label for="name" class="metric-label">Subcategory Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="name"
                           class="pro-input @error('name') is-invalid-pro @enderror"
                           value="{{ old('name', $bookSubcategory->name) }}"
                           placeholder="e.g. Science Fiction, Reference, History"
                           required autofocus>

                    @error('name')
                        <small class="text-danger mt-2 d-block validation-message">{{ $message }}</small>
                    @enderror
                </div>

                <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                    Update Classification
                </button>
            </form>
        </section>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500;600&display=swap');

.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(139, 92, 246, 0.15), transparent 26%),
                radial-gradient(circle at bottom right, rgba(59, 130, 246, 0.14), transparent 24%),
                linear-gradient(160deg, #080a12 0%, #111827 55%, #0f172a 100%);
    position: relative;
    overflow: hidden;
    color: #f8fafc;
    font-family: 'DM Mono', monospace;
}

.detail-orb { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.detail-orb-one { width: 350px; height: 350px; background: #8b5cf6; top: -100px; right: -50px; }
.detail-orb-two { width: 300px; height: 300px; background: #3b82f6; bottom: -80px; left: -80px; }

.detail-title { margin: 0; color: #fff; font: 800 2.2rem 'Syne', sans-serif; }
.detail-kicker { margin-bottom: 8px; color: #a78bfa; font-size: 0.7rem; font-weight: 500; letter-spacing: 0.22em; }
.detail-copy { max-width: 480px; color: #94a3b8; font-size: 0.9rem; line-height: 1.6; }

.glass-panel {
    padding: 40px;
    background: rgba(15, 23, 42, 0.72);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    backdrop-filter: blur(18px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
}

.panel-heading { display: flex; align-items: center; justify-content: space-between; color: #e2e8f0; font-size: 0.78rem; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; }
.panel-badge { padding: 5px 10px; color: #c4b5fd; background: rgba(139, 92, 246, 0.12); border: 1px solid rgba(139, 92, 246, 0.24); border-radius: 8px; font-size: 0.68rem; }
.form-group-custom { display: flex; flex-direction: column; }
.metric-label { margin-bottom: 12px; color: #94a3b8; font-size: 0.65rem; font-weight: 500; letter-spacing: 0.12em; text-transform: uppercase; }

.pro-input {
    width: 100%;
    padding: 16px 20px;
    color: #f8fafc;
    background: rgba(8, 10, 18, 0.72);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    font-size: 1rem;
    transition: 0.25s ease;
}
.pro-input:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.12); }
.is-invalid-pro { border-color: #ef4444 !important; }
.validation-message { font-size: 0.75rem; }

.action-link { display: inline-flex; align-items: center; min-height: 54px; padding: 0 24px; border-radius: 14px; font-size: 0.82rem; font-weight: 600; letter-spacing: 0.04em; text-decoration: none; transition: 0.25s ease; }
.action-link-muted { min-height: 44px; color: #cbd5e1; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.1); }
.action-link-muted:hover { color: #fff; background: rgba(255, 255, 255, 0.08); }
.action-link-primary { color: #fff; background: linear-gradient(135deg, #8b5cf6, #6366f1); cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(139, 92, 246, 0.35); }

@media (max-width: 600px) {
    .glass-panel { padding: 25px; }
    .detail-title { font-size: 1.8rem; }
}
</style>
@endsection
