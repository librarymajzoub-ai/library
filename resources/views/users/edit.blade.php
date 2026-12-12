@extends('layouts.app')

@section('content')

<div class="detail-shell">
    {{-- LIGHTING AMBIANCE --}}
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 750px;">

        {{-- HEADER --}}
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">ACCESS CONTROL & PERMISSIONS</div>
            <h1 class="detail-title">Edit Account: {{ $user->name }}</h1>
            <p class="detail-copy mx-auto">Modify administrative privileges, authentication credentials, and identity profiles for system operators.</p>

            <div class="mt-3">
                <a href="{{ route('users.index') }}" class="action-link action-link">
                    ← Back to Management
                </a>
            </div>
        </div>

        {{-- FORM PANEL --}}
        <section class="glass-panel">
            <div class="panel-heading mb-4 border-bottom pb-3" style="border-color: rgba(255,255,255,0.05) !important;">
                <span>Operator Configuration</span>
                <span class="panel-badge">ROLE: {{ strtoupper($user->role) }}</span>
            </div>

            <form action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="identity-grid mb-4">
                    <div class="form-group-custom">
                        <label class="metric-label">Current Profile Image</label>
                        @include('partials.avatar', [
                            'name' => $user->name,
                            'imageUrl' => $user->profile_image_url,
                            'wrapperClass' => '',
                            'imageClass' => 'user-photo-preview',
                            'fallbackClass' => 'user-photo-fallback',
                        ])
                    </div>

                    <div class="form-group-custom">
                        <label class="metric-label">Upload New Image</label>
                        <input type="file" name="profile_image" class="pro-input @error('profile_image') is-invalid-pro @enderror" accept=".jpg,.jpeg,.png,.webp">
                        <small class="text mt-2" style="font-size: 0.65rem;">Optional. JPG, PNG, or WEBP up to 6MB.</small>
                        @error('profile_image') <small class="text-danger mt-1">{{ $message }}</small> @enderror
                    </div>

                    {{-- NAME --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="pro-input @error('name') is-invalid-pro @enderror"
                               value="{{ old('name', $user->name) }}" required placeholder="Operator Name">
                        @error('name') <small class="text-danger mt-1">{{ $message }}</small> @enderror
                    </div>

                    {{-- EMAIL --}}
                    <div class="form-group-custom">
                        <label class="metric-label">System Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="pro-input @error('email') is-invalid-pro @enderror"
                               value="{{ old('email', $user->email) }}" required placeholder="email@domain.com">
                        @error('email') <small class="text-danger mt-1">{{ $message }}</small> @enderror
                    </div>

                    {{-- ROLE SELECTION --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Access Level</label>
                        <select name="role" class="pro-input pro-select">
                            <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Administrative (Full Access)</option>
                            <option value="user" {{ $user->role == 'user' ? 'selected' : '' }}>Standard User (Limited)</option>
                        </select>
                    </div>

                    <div class="form-group-custom empty-spacer d-none d-md-block"></div>

                    <div class="form-group-custom" style="grid-column: 1 / -1;">
                        <label class="permission-toggle">
                            <input type="checkbox" name="can_create_inventory_items" value="1" @checked(old('can_create_inventory_items', $user->can_create_inventory_items))>
                            <span>
                                <strong>Allow creating missing inventory items</strong>
                                <small>Lets this user add a new book or stationery item from the inventory code/barcode search when the code does not already exist.</small>
                            </span>
                        </label>
                    </div>

                    <div class="form-group-custom" style="grid-column: 1 / -1;">
                        <label class="permission-toggle">
                            <input type="checkbox" name="can_receive_supplier_deliveries" value="1" @checked(old('can_receive_supplier_deliveries', $user->can_receive_supplier_deliveries))>
                            <span>
                                <strong>Allow supplier delivery receiving</strong>
                                <small>Lets this user verify supplier deliveries in Inventory and send the checked delivery into a purchase invoice draft.</small>
                            </span>
                        </label>
                    </div>

                    <div class="form-group-custom" style="grid-column: 1 / -1;">
                        <label class="permission-toggle">
                            <input type="checkbox" name="can_use_product_units" value="1" @checked(old('can_use_product_units', $user->can_use_product_units))>
                            <span>
                                <strong>Allow product unit conversions</strong>
                                <small>Lets this user use Set, Pack, Box, and other product units in invoices while stock remains counted in base pieces.</small>
                            </span>
                        </label>
                    </div>

                    {{-- PASSWORD --}}
                    <div class="form-group-custom">
                        <label class="metric-label">New Password</label>
                        <input type="password" name="password" class="pro-input" placeholder="••••••••">
                        <small class="text mt-1" style="font-size: 0.65rem;">Leave blank to maintain current.</small>
                    </div>

                    {{-- CONFIRM PASSWORD --}}
                    <div class="form-group-custom">
                        <label class="metric-label">Verify Password</label>
                        <input type="password" name="password_confirmation" class="pro-input" placeholder="••••••••">
                    </div>
                </div>

                <div class="pt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        Confirm Update & Sync
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<style>
/* THEME CORE (Synced with your Profile/Edit views) */
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(16, 185, 129, 0.12), transparent 30%),
                radial-gradient(circle at bottom right, rgba(14, 165, 233, 0.12), transparent 30%),
                linear-gradient(160deg, #09111a 0%, #0f172a 50%, #111827 100%);
    position: relative; overflow: hidden; color: #f8fafc;
}

.detail-orb { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.detail-orb-one { width: 400px; height: 400px; background: #10b981; top: -150px; left: -100px; }
.detail-orb-two { width: 350px; height: 350px; background: #0ea5e9; bottom: -100px; right: -50px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; }
.detail-kicker { color: #10b981; font: 500 0.7rem 'DM Mono', monospace; letter-spacing: 0.2em; margin-bottom: 8px; }
.detail-copy { color: #94a3b8; max-width: 500px; line-height: 1.6; font-size: 0.9rem; }

.glass-panel {
    background: rgba(9, 14, 24, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; padding: 40px; backdrop-filter: blur(18px);
}

.identity-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
.user-photo-preview,
.user-photo-fallback {
    width: 96px;
    height: 96px;
    border-radius: 22px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}
.user-photo-preview {
    object-fit: cover;
    background: rgba(15, 23, 42, 0.7);
}
.user-photo-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #10b981, #0ea5e9);
    color: #ffffff;
    font: 800 2rem 'Syne', sans-serif;
}

/* FORM ELEMENTS */
.form-group-custom { display: flex; flex-direction: column; }
.metric-label { color: #94a3b8; font: 500 0.65rem 'DM Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 10px; }
.permission-toggle {
    display: flex; align-items: flex-start; gap: 14px; padding: 16px 18px;
    border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; background: rgba(15, 23, 42, 0.45);
}
.permission-toggle input {
    width: 18px; height: 18px; margin-top: 2px; accent-color: #10b981;
}
.permission-toggle span { display: flex; flex-direction: column; gap: 4px; }
.permission-toggle strong { color: #f8fafc; font-size: 0.92rem; }
.permission-toggle small { color: #94a3b8; line-height: 1.5; }

.pro-input {
    background: rgba(15, 23, 42, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px; padding: 14px 18px; color: #f8fafc; font-size: 0.95rem; transition: all 0.3s ease;
}

.pro-input:focus {
    outline: none; border-color: #10b981; background: rgba(15, 23, 42, 0.9);
    box-shadow: 0 0 15px rgba(16, 185, 129, 0.15);
}

.is-invalid-pro { border-color: #ef4444 !important; }

.pro-select { cursor: pointer; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 1rem center; background-size: 1.2em; padding-right: 2.5rem; }

/* BUTTONS */
.action-link { display: inline-flex; align-items: center; padding: 0 24px; min-height: 52px; border-radius: 12px; text-decoration: none; font: 600 0.85rem 'DM Mono', monospace; letter-spacing: 0.05em; transition: all 0.3s ease; }
.action-link-muted { color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,23,42,0.5); }
.action-link-primary { color: #ffffff; background: linear-gradient(135deg, #10b981, #059669); cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3); }

@media (max-width: 600px) { .identity-grid { grid-template-columns: 1fr; } }
</style>

@endsection
