@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    {{-- ADMINISTRATIVE GLOWS --}}
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1200px;">

        {{-- HEADER --}}
        <div class="reports-header mb-5">
            <div>
                <div class="reports-kicker">SYSTEM ADMINISTRATION</div>
                <h1 class="reports-title">User Accounts</h1>
                <p class="reports-copy">Manage team access, assign administrative roles, and monitor system users.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3 mt-md-0">
                <a href="{{ route('users.create') }}" class="action-btn btn-silver-glass px-4 py-2">+ Create User</a>
                <a href="{{ route('dashboard') }}" class="reports-back">← Back to Dashboard</a>
            </div>
        </div>

        {{-- ALERTS --}}
        @if(session('success'))
            <div class="alert custom-alert-silver mb-4">
                <span class="me-2">👤</span> {{ session('success') }}
            </div>
        @endif

        {{-- USERS REGISTRY TABLE --}}
        <div class="report-section-card p-0 overflow-hidden shadow-lg border-0">
            <div class="table-responsive">
                <table class="report-table mb-0">
                    <thead>
                        <tr>
                            <th>User Identification</th>
                            <th>Contact Email</th>
                            <th class="text-center">System Role</th>
                            <th class="text-center">Inventory Create</th>
                            <th class="text-center">Supplier Delivery</th>
                            <th class="text-center">Product Units</th>
                            <th class="text-center">Management</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    @include('partials.avatar', [
                                        'name' => $user->name,
                                        'imageUrl' => $user->profile_image_url,
                                        'wrapperClass' => 'table-avatar silver-grad',
                                        'imageClass' => 'table-avatar-image',
                                        'fallbackClass' => '',
                                    ])
                                    <div class="ms-3">
                                        <div class="fw-bold text-white fs-6">{{ $user->name }}</div>
                                        <span class="text-muted small">ID: #{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-white-50">{{ $user->email }}</span>
                            </td>
                            <td class="text-center">
                                <span class="role-badge {{ $user->role == 'admin' ? 'role-admin' : 'role-staff' }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="role-badge {{ ($user->can_create_inventory_items || $user->role === 'admin') ? 'role-enabled' : 'role-disabled' }}">
                                    {{ ($user->can_create_inventory_items || $user->role === 'admin') ? 'Enabled' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="role-badge {{ ($user->can_receive_supplier_deliveries || $user->role === 'admin') ? 'role-enabled' : 'role-disabled' }}">
                                    {{ ($user->can_receive_supplier_deliveries || $user->role === 'admin') ? 'Enabled' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="role-badge {{ ($user->can_use_product_units || $user->role === 'admin') ? 'role-enabled' : 'role-disabled' }}">
                                    {{ ($user->can_use_product_units || $user->role === 'admin') ? 'Enabled' : 'Disabled' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="{{ route('users.edit', $user->id) }}" class="btn-table text-warning crud-icon-action" title="Edit" aria-label="Edit">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                    </a>
                                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline" data-confirm="Revoke user access permanently?" data-confirm-title="Delete User" data-confirm-button="Revoke">
                                        @csrf @method('DELETE')
                                        <button class="btn-table text-danger border-0 bg-transparent crud-icon-action" type="submit" title="Delete" aria-label="Delete">
                                            <i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-white-50">No registered users found in the system.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #0f172a 0%, #1e293b 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Lights - Silver/Slate Palette */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #94a3b8; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #64748b; left: -100px; bottom: -100px; }

/* Table Structure */
.report-section-card {
    background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; backdrop-filter: blur(15px);
}
.report-table { width: 100%; border-collapse: collapse; }
.report-table th {
    padding: 22px 15px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.65rem; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.1em;
}
.report-table td { padding: 18px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.9rem; vertical-align: middle; }
.report-table tbody tr:hover { background: rgba(255, 255, 255, 0.04); }

/* UI Components */
.table-avatar {
    width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center;
    justify-content: center; font-weight: 800; font-size: 1.1rem; color: #0f172a;
    overflow: hidden;
}
.table-avatar-image { width: 100%; height: 100%; object-fit: cover; }
.silver-grad { background: linear-gradient(135deg, #f8fafc, #94a3b8); }

/* Role Badges */
.role-badge { padding: 4px 12px; border-radius: 6px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; }
.role-admin { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.3); }
.role-staff { background: rgba(148, 163, 184, 0.1); color: #cbd5e1; border: 1px solid rgba(203, 213, 225, 0.2); }
.role-enabled { background: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.28); }
.role-disabled { background: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(248, 113, 113, 0.28); }

/* Header & Typography */
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.8rem; color: #fff; margin: 0; }
.reports-kicker { color: #94a3b8; font-size: 0.7rem; letter-spacing: 0.4em; margin-bottom: 8px; }
.reports-copy { color: #64748b; font-size: 0.95rem; max-width: 600px; }

/* Buttons */
.action-btn { border: none; border-radius: 12px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; text-decoration: none; }
.btn-silver-glass { background: #f8fafc; color: #0f172a; box-shadow: 0 4px 15px rgba(255,255,255,0.1); }
.btn-silver-glass:hover { transform: translateY(-2px); background: #fff; }

.btn-table { font-size: 0.7rem; font-weight: bold; text-decoration: none; text-transform: uppercase; opacity: 0.6; transition: 0.2s; }
.btn-table:hover { opacity: 1; letter-spacing: 0.05em; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); }
.custom-alert-silver { background: rgba(248, 250, 252, 0.05); border-left: 4px solid #f8fafc; color: #f8fafc; padding: 18px; border-radius: 8px; }
</style>
@endsection
