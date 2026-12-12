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
                <div class="reports-kicker">LITERARY CLASSIFICATION</div>
                <h1 class="reports-title">Book Categories</h1>
                <p class="reports-copy">Organize the library collection by genre, subject matter, or archival category.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('bookSubcategories.create') }}" class="action-btn btn-primary-glass px-4">+ New Category</a>
                <a href="{{ route('books.index') }}" class="reports-back">← Back to Library</a>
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
                            <th>Classification Name</th>
                            <th class="text-center">Titles in Collection</th>
                            <th class="text-center">Management</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subcategories as $sub)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="table-avatar purple-grad">
                                        {{ strtoupper(substr($sub->name, 0, 1)) }}
                                    </div>
                                    <div class="ms-3 fw-bold text-white fs-6">{{ $sub->name }}</div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge-type">
                                    {{ $sub->books()->count() }} Vol.
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="{{ route('bookSubcategories.edit', $sub) }}" class="btn-table text-warning crud-icon-action" title="Edit" aria-label="Edit">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                    </a>
                                    <form action="{{ route('bookSubcategories.destroy', $sub) }}" method="POST" class="d-inline" data-confirm="Delete this classification? High-level data may be affected." data-confirm-title="Delete Subcategory" data-confirm-button="Delete">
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
                            <td colspan="3" class="text-center py-5 text-white-50">The library registry has no defined categories yet.</td>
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
    background: linear-gradient(150deg, #080a12 0%, #111827 55%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}
.reports-spot { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.15; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #8b5cf6; right: -100px; top: -100px; } /* Purple tint for Books */
.reports-spot-two { width: 400px; height: 400px; background: #3b82f6; left: -100px; bottom: -100px; }

/* Typography */
.reports-header { display: flex; justify-content: space-between; align-items: flex-start; }
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.5rem; color: #fff; margin: 0; }
.reports-kicker { color: #a78bfa; font-size: 0.7rem; letter-spacing: 0.25em; margin-bottom: 8px; }
.reports-copy { color: #94a3b8; font-size: 0.9rem; max-width: 500px; }

/* Table Styling */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; padding: 24px; backdrop-filter: blur(12px);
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
    width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center;
    justify-content: center; font-weight: 800; font-size: 1rem; color: #fff;
}
.purple-grad { background: linear-gradient(135deg, #8b5cf6, #6366f1); }
.badge-type { background: rgba(167, 139, 250, 0.1); color: #a78bfa; padding: 5px 12px; border-radius: 8px; font-size: 0.75rem; }

.action-btn { border: none; border-radius: 12px; font-weight: 600; font-size: 0.85rem; transition: 0.2s; text-decoration: none; }
.btn-primary-glass { background: #8b5cf6; color: #fff; padding: 10px 20px; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3); }
.btn-table { font-size: 0.7rem; font-weight: bold; text-decoration: none; text-transform: uppercase; opacity: 0.7; transition: 0.2s; }
.btn-table:hover { opacity: 1; }

.reports-back { text-decoration: none; color: #f8fafc; background: rgba(255,255,255,0.05); padding: 10px 20px; border-radius: 999px; font-size: 0.75rem; border: 1px solid rgba(255,255,255,0.1); }
.custom-alert-blue { background: rgba(139, 92, 246, 0.1); border: 1px solid #8b5cf6; color: #c4b5fd; border-radius: 12px; padding: 15px; }
</style>
@endsection
