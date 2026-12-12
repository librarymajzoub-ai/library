@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    {{-- LIGHTING EFFECTS - ADMIN PURPLE THEME --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 800px;">

        {{-- HEADER --}}
        <div class="reports-header mb-5 text-center">
            <div>
                <div class="reports-kicker">ACCESS CONTROL & PRIVILEGES</div>
                <h1 class="reports-title">Create New User</h1>
                <p class="reports-copy mt-2">Provision a new operator account and define system access levels.</p>
            </div>
            <div class="mt-4">
                <a href="{{ route('users.index') }}" class="reports-back">
                    ← Back to User Management
                </a>
            </div>
        </div>

        {{-- FORM CARD --}}
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="report-section-card shadow-lg">
                    <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="row g-4">
                            <div class="col-12">
                                <label class="field-label mb-2">Profile Image</label>
                                <input type="file" name="profile_image" class="inv-input @error('profile_image') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp">
                                <small class="d-block mt-2 text-white-50">Optional. JPG, PNG, or WEBP up to 6MB.</small>
                                @error('profile_image') <small class="text-danger d-block mt-2">{{ $message }}</small> @enderror
                            </div>

                            <div class="col-md-12">
                                <label class="field-label mb-2">Full Identity Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="inv-input" placeholder="e.g. John Doe" value="{{ old('name') }}" required autofocus>
                            </div>

                            <div class="col-md-12">
                                <label class="field-label mb-2">Authentication Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="inv-input" placeholder="name@company.com" value="{{ old('email') }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="field-label mb-2">Security Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="inv-input" placeholder="••••••••" required>
                            </div>

                            <div class="col-md-6">
                                <label class="field-label mb-2">Verify Password <span class="text-danger">*</span></label>
                                <input type="password" name="password_confirmation" class="inv-input" placeholder="••••••••" required>
                            </div>

                            <div class="col-12">
                                <label class="field-label mb-2">System Authorization Level</label>
                                <select name="role" class="inv-input" required>
                                    <option value="user" @selected(old('role', 'user') === 'user')>Standard User (Restricted)</option>
                                    <option value="admin" @selected(old('role') === 'admin')>Administrator (Full Access)</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="permission-toggle">
                                    <input type="checkbox" name="can_create_inventory_items" value="1" @checked(old('can_create_inventory_items'))>
                                    <span>
                                        <strong>Allow creating missing inventory items</strong>
                                        <small>Lets this user create a new book or stationery item directly from the inventory barcode/code search when no match is found.</small>
                                    </span>
                                </label>
                            </div>

                            <div class="col-12">
                                <label class="permission-toggle">
                                    <input type="checkbox" name="can_receive_supplier_deliveries" value="1" @checked(old('can_receive_supplier_deliveries'))>
                                    <span>
                                        <strong>Allow supplier delivery receiving</strong>
                                        <small>Lets this user verify supplier deliveries inside Inventory and transform the checked delivery into a purchase invoice draft.</small>
                                    </span>
                                </label>
                            </div>

                            <div class="col-12">
                                <label class="permission-toggle">
                                    <input type="checkbox" name="can_use_product_units" value="1" @checked(old('can_use_product_units'))>
                                    <span>
                                        <strong>Allow product unit conversions</strong>
                                        <small>Lets this user use Set, Pack, Box, and other product units in invoices. Stock will still be counted in base pieces.</small>
                                    </span>
                                </label>
                            </div>

                            <div class="col-12 mt-5">
                                <button type="submit" class="action-btn btn-purple-glass w-100 py-3 fs-6">
                                    Authorize & Save User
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
    background: linear-gradient(150deg, #0f0a1a 0%, #09060f 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Admin Purple Theme Glows */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.18; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #8b5cf6; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #ec4899; left: -100px; bottom: -100px; }

/* Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-kicker { color: #a78bfa; font-size: 0.7rem; letter-spacing: 0.3em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.95rem; }

/* Form UI */
.report-section-card {
    background: rgba(20, 10, 30, 0.45); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 28px; backdrop-filter: blur(20px); padding: 40px;
}
.inv-input {
    width: 100%; background: #0f0a1a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px; color: #f8fafc; padding: 13px 18px; font-size: 0.95rem; transition: 0.3s;
}
.inv-input:focus { outline: none; border-color: #8b5cf6; box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.15); }
.field-label { font-size: 0.7rem; color: #64748b; text-transform: uppercase; font-weight: bold; letter-spacing: 0.05em; }
.permission-toggle {
    display: flex; align-items: flex-start; gap: 14px; padding: 16px 18px;
    border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; background: rgba(255,255,255,0.03);
}
.permission-toggle input {
    width: 18px; height: 18px; margin-top: 2px; accent-color: #8b5cf6;
}
.permission-toggle span { display: flex; flex-direction: column; gap: 4px; }
.permission-toggle strong { color: #f8fafc; font-size: 0.92rem; }
.permission-toggle small { color: #94a3b8; line-height: 1.5; }

/* Buttons */
.action-btn { border: none; border-radius: 14px; font-weight: 700; transition: 0.3s; text-decoration: none; cursor: pointer; }
.btn-purple-glass { background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: #fff; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3); }
.btn-purple-glass:hover { transform: translateY(-2px); filter: brightness(1.1); }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); transition: 0.3s; }
.reports-back:hover { background: rgba(255,255,255,0.1); color: #fff; }

@media (max-width: 576px) {
    .report-section-card { padding: 25px; }
    .reports-title { font-size: 2rem; }
}
</style>
@endsection
