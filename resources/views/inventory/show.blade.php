@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 900px;">

        {{-- HEADER ACTIONS --}}
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <a href="{{ route('inventory.index', request()->query()) }}" class="reports-back">
                ← Back to Inventory
            </a>
            <button class="action-btn btn-primary-glass px-4" onclick="window.print()">
                🖨 Print Record
            </button>
        </div>

        {{-- SESSION CARD --}}
        <div class="report-section-card shadow-lg">

            <div class="row align-items-start mb-5">
                <div class="col-md-7">
                    <div class="reports-kicker">{{ ($session->source ?? 'manual_count') === 'supplier_delivery' ? 'SUPPLIER DELIVERY CHECK' : 'AUDIT LOG ENTRY' }}</div>
                    <p class="reports-title mb-1 ">Session: {{ optional($session->recorded_at ?? $session->created_at)->format('Y-m-d H:i') ?? $session->date }}</p>
                    <p class="reports-copy">
                        {{ ($session->source ?? 'manual_count') === 'supplier_delivery' ? 'Verified supplier delivery record prepared for purchase invoicing.' : 'Verified audit record of physical stock levels.' }}
                        Source: {{ strtoupper(str_replace('_', ' ', $session->source ?? 'manual_count')) }}
                        • Status: {{ strtoupper(str_replace('_', ' ', $session->status ?? 'approved')) }}
                    </p>
                </div>
                <div class="col-md-5 text-md-end pt-3">
                    <div class="stat-card py-2 px-3 d-inline-block">
                        <span class="stat-label">Total SKUs Tracked</span>
                        <strong class="stat-value text-blue" style="font-size: 1.4rem;">{{ $session->items->count() }}</strong>
                    </div>
                </div>
            </div>

            @if(Auth::user()->role === 'admin')
            <div class="session-meta mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="user-avatar-placeholder">
                        {{ substr($session->items->first()?->user?->name ?? 'S', 0, 1) }}
                    </div>
                    <div>
                        <span class="field-label m-0">Submitted By</span>
                        <span class="text-white fw-bold">{{ $session->user->name ?? ($session->items->first()?->user?->name ?? 'System') }}</span>
                    </div>
                </div>
                @if($session->approver)
                    <div class="mt-3 small text-white">Approved By: {{ $session->approver->name }} at {{ $session->approved_at?->format('Y-m-d H:i') }}</div>
                @endif
            </div>
            @endif

            {{-- ITEMS TABLE --}}
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Product Information</th>
                            <th class="text-center">Type</th>
                            <th class="text-end">Recorded Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($session->items as $item)
                            <tr>
                                <td>
                                    <div class="text-white fw-bold">{{ $item->display_name }}</div>
                                    <div class="text small">Code: {{ $item->display_code }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge-pill">{{ ucfirst($item->item_type) }}</span>
                                </td>
                                <td class="text-end">
                                    <span class="qty-verified">{{ $item->quantity }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5 pt-4 border-top border-white border-opacity-10 text-center text small">
                End of Audit Record - {{ optional($session->recorded_at ?? $session->created_at)->format('M d, Y H:i') }}
            </div>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

/* Main Theme Shell */
.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.1; pointer-events: none; }
.reports-spot-one { width: 400px; height: 400px; background: #3b82f6; right: -50px; top: -50px; }
.reports-spot-two { width: 400px; height: 400px; background: #6366f1; left: -50px; bottom: -50px; }

/* Detail Card */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 28px; padding: 45px;
}
.reports-title { font-family: 'Syne', sans-serif; font-weight: 500; font-size: 2.2rem; color: #fff; }
.reports-kicker { color: #3b82f6; font-size: 0.7rem; letter-spacing: 0.25em; margin-bottom: 12px; }

/* Table Styling */
.report-table { width: 100%; border-collapse: collapse; }
.report-table th {
    padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.65rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.1em;
}
.report-table td { padding: 20px 15px; border-bottom: 1px solid rgba(255,255,255,0.03); }

/* Elements */
.qty-verified {
    font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.2rem;
    color: #10b981; background: rgba(16, 185, 129, 0.1);
    padding: 4px 12px; border-radius: 8px; border: 1px solid rgba(16, 185, 129, 0.2);
}
.badge-pill {
    background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
    padding: 5px 12px; border-radius: 999px; font-size: 0.7rem; color: #94a3b8;
}
.user-avatar-placeholder {
    width: 40px; height: 40px; border-radius: 12px; background: #3b82f6;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 800; font-family: 'Syne';
}

/* UI Logic */
.reports-back {
    text-decoration: none; color: #94a3b8; background: rgba(255,255,255,0.05);
    padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1);
    font-size: 0.75rem; transition: 0.3s;
}
.reports-back:hover { color: #fff; background: rgba(255,255,255,0.1); }

.action-btn {
    border: none; border-radius: 12px; padding: 10px 20px; font-weight: 600;
    font-size: 0.85rem; transition: 0.2s;
}
.btn-primary-glass { background: #3b82f6; color: #fff; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3); }

@media print {
    .no-print { display: none !important; }
    .reports-shell { background: #fff !important; color: #000 !important; }
    .report-section-card { border: none !important; backdrop-filter: none !important; padding: 0 !important; }
    .text-white, .stat-value, .reports-title { color: #000 !important; }
    .qty-verified { border: 1px solid #000 !important; color: #000 !important; background: none !important; }
}
</style>
@endsection
