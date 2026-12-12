@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 1200px;">

        {{-- HEADER SECTION --}}
        <div class="reports-header mb-5">
            <div>
                <div class="reports-kicker">DATA STRUCTURE</div>
                <h1 class="reports-title">Subcategories</h1>
                <p class="reports-copy">Organize your stationery inventory by grouping items into distinct classifications.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('stationery-subcategories.create') }}" class="action-btn btn-primary-glass px-4">+ New Category</a>
                <a href="{{ route('stationeries.index') }}" class="reports-back">← Back to Items</a>
            </div>
        </div>

        {{-- ALERTS --}}
        @if(session('success'))
            <div class="alert custom-alert-blue mb-4">
                <span>✓</span> {{ session('success') }}
            </div>
        @endif

        {{-- DATA TABLE --}}
        <div class="report-section-card p-0 overflow-hidden shadow-lg">
            <div class="table-responsive">
                <table class="report-table mb-0">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th class="text-center">Associated Items</th>
                            <th class="text-center">Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subcategories as $sub)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="table-avatar blue-grad">
                                        {{ strtoupper(substr($sub->name, 0, 1)) }}
                                    </div>
                                    <div class="ms-3 fw-bold text-white fs-6">{{ $sub->name }}</div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge-type">
                                    {{ $sub->stationeries()->count() }} Products
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="{{ route('stationery-subcategories.edit', $sub) }}" class="btn-table text-warning crud-icon-action" title="Edit" aria-label="Edit">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                    </a>
                                    <form action="{{ route('stationery-subcategories.destroy', $sub) }}" method="POST" class="d-inline" data-confirm="Delete category? Ensure it has no items linked." data-confirm-title="Delete Subcategory" data-confirm-button="Delete">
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
                            <td colspan="3" class="text-center py-5 text-white-50">No subcategories defined yet.</td>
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

/* Shell & Glows */
.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #111827 55%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}
.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #0ea5e9; right: -100px; top: -100px; }
.reports-spot-two { width: 400px; height: 400px; background: #10b981; left: -100px; bottom: -100px; }

/* Typography */
.reports-header { display: flex; justify-content: space-between; align-items: flex-start; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.5rem; color: #fff; margin: 0; }
.reports-kicker { color: #38bdf8; font-size: 0.7rem; letter-spacing: 0.25em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; max-width: 500px; }

/* Table Styling */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px; padding: 24px; backdrop-filter: blur(12px);
}
.report-table { width: 100%; border-collapse: collapse; }
.report-table th {
    padding: 20px 15px; border-bottom: 1px solid rgba(255,255,255,0.1);
    font-size: 0.65rem; text-transform: uppercase; color: #64748b; text-align: left;
}
.report-table td { padding: 18px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.9rem; vertical-align: middle; }
.report-table tbody tr:hover { background: rgba(255, 255, 255, 0.03); }

/* UI Components */
.table-avatar {
    width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center;
    justify-content: center; font-weight: 800; font-size: 1rem; color: #fff;
}
.blue-grad { background: linear-gradient(135deg, #0ea5e9, #2563eb); }
.badge-type { background: rgba(56, 189, 248, 0.1); color: #38bdf8; padding: 5px 12px; border-radius: 6px; font-size: 0.75rem; }

.action-btn { border: none; border-radius: 12px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; text-decoration: none; }
.btn-primary-glass { background: #38bdf8; color: #081018; padding: 10px 20px; }
.btn-table { font-size: 0.7rem; font-weight: bold; text-decoration: none; text-transform: uppercase; opacity: 0.7; transition: 0.2s; }
.btn-table:hover { opacity: 1; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); }
.custom-alert-blue { background: rgba(56, 189, 248, 0.1); border: 1px solid #38bdf8; color: #38bdf8; border-radius: 12px; padding: 15px; }
</style>
@endsection
