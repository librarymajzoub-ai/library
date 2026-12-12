@extends('layouts.app')

@section('content')
<div class="adjust-shell">
    <div class="adjust-orb adjust-orb-one"></div>
    <div class="adjust-orb adjust-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index:2; max-width:1400px;">
        <div class="adjust-header">
            <div>
                <div class="adjust-kicker">SUPPLIER CREDIT ADJUSTMENTS</div>
                <h1 class="adjust-title">Supplier Discount Adjustments</h1>
                <p class="adjust-copy">Select purchased lines across multiple invoices, record the supplier's later discount as a separate document, and let stock value plus financial reporting adjust safely without rewriting the original purchases.</p>
            </div>
            <a href="{{ route('invoices.index') }}" class="adjust-link adjust-link-muted">Back to Invoices</a>
        </div>

        <section class="adjust-panel mb-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label class="adjust-label">Supplier</label>
                    <select name="supplier_id" class="adjust-input" onchange="this.form.submit()">
                        <option value="">Choose supplier to load purchase lines</option>
                        @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                            <option value="{{ $supplier->id }}" @selected($selectedSupplierId === $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="adjust-label">Book Subcategory</label>
                    <select name="book_subcategory_id" class="adjust-input">
                        <option value="">All book subcategories</option>
                        @foreach($bookSubcategories as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected($selectedBookSubcategoryId === $subcategory->id)>{{ $subcategory->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3">
                    <label class="adjust-label">Stationery Subcategory</label>
                    <select name="stationery_subcategory_id" class="adjust-input">
                        <option value="">All stationery subcategories</option>
                        @foreach($stationerySubcategories as $subcategory)
                            <option value="{{ $subcategory->id }}" @selected($selectedStationerySubcategoryId === $subcategory->id)>{{ $subcategory->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 d-flex gap-2">
                    <button class="adjust-link adjust-link-primary border-0 flex-grow-1">Load Lines</button>
                    <a href="{{ route('supplier-discount-adjustments.index') }}" class="adjust-link adjust-link-muted flex-grow-1">Reset</a>
                </div>
            </form>
        </section>

        @if($reverseAdjustment)
            <section class="adjust-panel adjust-panel-warn mb-4">
                <div class="section-head mb-0">
                    <div>
                        <div class="adjust-kicker">REVERSAL MODE</div>
                        <h2 class="section-title">Reverse Adjustment #{{ $reverseAdjustment->id }}</h2>
                        <p class="adjust-copy">This creates a separate reversal document for the selected supplier adjustment. After it is posted, you can add a new corrected discount document with the supplier's latest terms.</p>
                    </div>
                    <a href="{{ route('supplier-discount-adjustments.index', ['supplier_id' => $selectedSupplierId]) }}" class="adjust-link adjust-link-muted">Cancel Reversal</a>
                </div>
            </section>
        @endif

        <div class="row g-4">
            <div class="col-xl-8">
                <section class="adjust-panel">
                    <div class="section-head">
                        <div>
                            <div class="adjust-kicker">{{ $reverseAdjustment ? 'CREATE REVERSAL' : 'CREATE DOCUMENT' }}</div>
                            <h2 class="section-title">{{ $reverseAdjustment ? 'Review Reversal Lines' : 'Select Purchase Lines' }}</h2>
                        </div>
                        @if(! $reverseAdjustment && $selectedSupplierId && $purchaseItems->isNotEmpty())
                            <div class="select-all-tools">
                                <label class="select-all">
                                    <input type="checkbox" id="selectAllAdjustmentLines">
                                    <span>Select all visible lines</span>
                                </label>
                                <button type="button" id="clearAllAdjustmentLines" class="adjust-link adjust-link-muted select-all-action">Clear</button>
                            </div>
                        @endif
                    </div>

                    @if(! $tablesReady)
                        <div class="empty-state">Supplier adjustments are admin-only and the database migration is still missing on this server. Run <code>php artisan migrate</code> to enable this feature.</div>
                    @elseif(! $selectedSupplierId)
                        <div class="empty-state">Choose a supplier first to load purchase invoice lines.</div>
                    @elseif($reverseAdjustment)
                        <form method="POST" action="{{ route('supplier-discount-adjustments.store') }}" id="supplierAdjustmentForm">
                            @csrf
                            <input type="hidden" name="supplier_id" value="{{ $selectedSupplierId }}">
                            <input type="hidden" name="reverse_adjustment_id" value="{{ $reverseAdjustment->id }}">

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="adjust-label">Reversal Date</label>
                                    <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" class="adjust-input" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="adjust-label">Reference</label>
                                    <input type="text" name="reference" value="{{ old('reference', 'REV-' . ($reverseAdjustment->reference ?: ('Adjustment-' . $reverseAdjustment->id))) }}" class="adjust-input" placeholder="Reference for the reversal">
                                </div>
                                <div class="col-md-4">
                                    <label class="adjust-label">Notes</label>
                                    <input type="text" name="notes" value="{{ old('notes', 'Reverse adjustment #' . $reverseAdjustment->id) }}" class="adjust-input" placeholder="Why this adjustment is being reversed">
                                </div>
                            </div>

                            @error('reverse_adjustment_id')
                                <div class="alert-strip">{{ $message }}</div>
                            @enderror

                            <div class="empty-state mb-3">
                                Original adjustment total: <strong>${{ number_format($reverseAdjustment->total_amount, 3) }}</strong><br>
                                Reversal document total: <strong>-${{ number_format(abs($reverseAdjustment->total_amount), 3) }}</strong>
                            </div>

                            <div class="invoice-groups">
                                <article class="invoice-group">
                                    <button
                                        type="button"
                                        class="invoice-group-head invoice-group-toggle"
                                        data-adjustment-group-toggle
                                        data-target="adjustmentReversalGroup{{ $reverseAdjustment->id }}"
                                        aria-expanded="true"
                                    >
                                        <div>
                                            <div class="invoice-number">Adjustment #{{ $reverseAdjustment->id }} Reversal Lines</div>
                                            <div class="invoice-meta">{{ optional($reverseAdjustment->date)->format('Y-m-d H:i') ?: 'No adjustment date recorded' }}</div>
                                        </div>
                                        <div class="invoice-group-side">
                                            <div class="invoice-meta">{{ $reverseAdjustment->lines->count() }} line(s)</div>
                                            <span class="invoice-group-indicator" aria-hidden="true"></span>
                                        </div>
                                    </button>

                                    <div id="adjustmentReversalGroup{{ $reverseAdjustment->id }}" class="table-wrap">
                                        <table class="adjust-table">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th class="text-center">Qty</th>
                                                    <th class="text-end">Adjusted Cost</th>
                                                    <th class="text-end">Reversal Change</th>
                                                    <th class="text-end">Restored Cost</th>
                                                    <th class="text-end">Document Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($reverseAdjustment->lines as $line)
                                                    <tr>
                                                        <td>
                                                            <div class="product-name">{{ $line->actualItem?->title ?? $line->actualItem?->name ?? 'Unknown Item' }}</div>
                                                            <div class="product-meta">Invoice #{{ $line->purchase_invoice_id }} · {{ ucfirst($line->item_type) }}</div>
                                                        </td>
                                                        <td class="text-center">{{ number_format($line->quantity) }}</td>
                                                        <td class="text-end">${{ number_format($line->adjusted_unit_cost, 4) }}</td>
                                                        <td class="text-end text-accent-soft">+${{ number_format($line->unit_discount_amount, 4) }}</td>
                                                        <td class="text-end">${{ number_format($line->original_unit_cost, 4) }}</td>
                                                        <td class="text-end">-${{ number_format(abs($line->line_total_discount), 3) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </article>
                            </div>

                            <div class="form-actions">
                                <button class="adjust-link adjust-link-primary border-0">Create Reversal Document</button>
                            </div>
                        </form>
                    @elseif($purchaseItems->isEmpty())
                        <div class="empty-state">No purchase invoice lines were found for this supplier.</div>
                    @else
                        <form method="POST" action="{{ route('supplier-discount-adjustments.store') }}" id="supplierAdjustmentForm">
                            @csrf
                            <input type="hidden" name="supplier_id" value="{{ $selectedSupplierId }}">

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="adjust-label">Adjustment Date</label>
                                    <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" class="adjust-input" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="adjust-label">Reference</label>
                                    <input type="text" name="reference" value="{{ old('reference') }}" class="adjust-input" placeholder="Supplier memo or credit note">
                                </div>
                                <div class="col-md-4">
                                    <label class="adjust-label">Notes</label>
                                    <input type="text" name="notes" value="{{ old('notes') }}" class="adjust-input" placeholder="Why the supplier changed the cost">
                                </div>
                            </div>

                            <div class="bulk-discount-panel mb-4">
                                <div>
                                    <div class="adjust-label mb-2">Bulk Discount Helper</div>
                                    <div class="bulk-discount-copy">Enter a percentage discount and the revised costs will update live for the selected visible lines. You can still fine-tune any line manually after that.</div>
                                </div>
                                <div class="bulk-discount-controls">
                                    <input
                                        type="number"
                                        step="0.0001"
                                        min="0"
                                        max="100"
                                        id="bulkDiscountPercent"
                                        class="adjust-input"
                                        placeholder="Discount %"
                                    >
                                </div>
                            </div>

                            @error('lines')
                                <div class="alert-strip">{{ $message }}</div>
                            @enderror

                            <div class="invoice-groups">
                                @foreach($purchaseItems as $purchaseInvoiceId => $items)
                                    @php $invoiceDate = optional($items->first()->invoice_date)?->format('Y-m-d H:i'); @endphp
                                    <article class="invoice-group">
                                        <button
                                            type="button"
                                            class="invoice-group-head invoice-group-toggle"
                                            data-adjustment-group-toggle
                                            data-target="adjustmentInvoiceGroup{{ $purchaseInvoiceId }}"
                                            aria-expanded="false"
                                        >
                                            <div>
                                                <div class="invoice-number">Purchase Invoice #{{ $purchaseInvoiceId }}</div>
                                                <div class="invoice-meta">{{ $invoiceDate ?: 'No invoice date recorded' }}</div>
                                            </div>
                                            <div class="invoice-group-side">
                                                <div class="invoice-meta">{{ $items->count() }} line(s)</div>
                                                <span class="invoice-group-indicator" aria-hidden="true"></span>
                                            </div>
                                        </button>

                                        <div id="adjustmentInvoiceGroup{{ $purchaseInvoiceId }}" class="table-wrap" hidden>
                                            <table class="adjust-table">
                                                <thead>
                                                    <tr>
                                                        <th>Select</th>
                                                        <th>Product</th>
                                                        <th class="text-center">Qty</th>
                                                        <th class="text-center">Sold</th>
                                                        <th class="text-center">Remaining</th>
                                                        <th class="text-end">Current Cost</th>
                                                        <th class="text-end">Revised Cost</th>
                                                        <th class="text-end">Existing Discount</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($items as $item)
                                                        <tr>
                                                            <td class="text-center">
                                                                <input
                                                                    type="checkbox"
                                                                    class="line-selector"
                                                                    name="lines[{{ $item->invoice_item_id }}][selected]"
                                                                    value="1"
                                                                    {{ old("lines.{$item->invoice_item_id}.selected") ? 'checked' : '' }}
                                                                >
                                                            </td>
                                                            <td>
                                                                <div class="product-name">{{ $item->product_name }}</div>
                                                                <div class="product-meta">{{ $item->product_code }} · {{ ucfirst($item->item_type) }} · {{ $item->subcategory_name }}</div>
                                                                @error("lines.{$item->invoice_item_id}")
                                                                    <div class="line-error">{{ $message }}</div>
                                                                @enderror
                                                            </td>
                                                            <td class="text-center">{{ number_format($item->quantity) }}</td>
                                                            <td class="text-center">{{ number_format($item->sold_quantity) }}</td>
                                                            <td class="text-center">{{ number_format($item->remaining_quantity) }}</td>
                                                            <td class="text-end">${{ number_format($item->current_unit_cost, 4) }}</td>
                                                            <td class="text-end">
                                                                <input
                                                                    type="number"
                                                                    step="0.0001"
                                                                    min="0"
                                                                    max="{{ number_format($item->current_unit_cost, 4, '.', '') }}"
                                                                    name="lines[{{ $item->invoice_item_id }}][new_unit_cost]"
                                                                    value="{{ old("lines.{$item->invoice_item_id}.new_unit_cost", number_format($item->current_unit_cost, 4, '.', '')) }}"
                                                                    class="adjust-input adjust-input-compact text-end"
                                                                >
                                                                @error("lines.{$item->invoice_item_id}.new_unit_cost")
                                                                    <div class="line-error">{{ $message }}</div>
                                                                @enderror
                                                                @if($item->has_previous_adjustment)
                                                                    <div class="line-hint">{{ $item->has_reversal_history ? 'Adjusted before and already has reversal history.' : 'Adjusted before. Add another discount if the supplier changed terms again.' }}</div>
                                                                @endif
                                                            </td>
                                                            <td class="text-end">${{ number_format($item->total_discount_so_far, 3) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            <div class="form-actions">
                                <button class="adjust-link adjust-link-primary border-0">Create Adjustment Document</button>
                            </div>
                        </form>
                    @endif
                </section>
            </div>

            <div class="col-xl-4">
                <section class="adjust-panel">
                    <div class="section-head">
                        <div>
                            <div class="adjust-kicker">RECENT HISTORY</div>
                            <h2 class="section-title">Latest Adjustments</h2>
                        </div>
                    </div>

                    <div class="history-list">
                        @forelse($adjustments as $adjustment)
                            <article class="history-card">
                                <div class="history-top">
                                    <div>
                                        <div class="history-supplier">{{ $adjustment->supplier->name ?? 'Unknown Supplier' }}</div>
                                        <div class="history-meta">{{ optional($adjustment->date)->format('Y-m-d H:i') }} · {{ $adjustment->reference ?: 'No reference' }}</div>
                                    </div>
                                    <div class="history-amount {{ ($adjustment->adjustment_type ?? 'discount') === 'reversal' ? 'history-amount-reversal' : '' }}">
                                        {{ ($adjustment->total_amount ?? 0) < 0 ? '-$' . number_format(abs($adjustment->total_amount), 3) : '$' . number_format($adjustment->total_amount, 3) }}
                                    </div>
                                </div>

                                <div class="history-badges">
                                    <span class="history-badge {{ ($adjustment->adjustment_type ?? 'discount') === 'reversal' ? 'history-badge-reversal' : '' }}">
                                        {{ ($adjustment->adjustment_type ?? 'discount') === 'reversal' ? 'Reversal' : 'Discount' }}
                                    </span>
                                    @if(($adjustment->adjustment_type ?? 'discount') === 'discount' && $adjustment->reversalAdjustments->isNotEmpty())
                                        <span class="history-badge history-badge-muted">Reversed</span>
                                    @endif
                                </div>

                                <div class="history-notes">{{ $adjustment->notes ?: 'No notes added.' }}</div>

                                @if(($adjustment->adjustment_type ?? 'discount') === 'reversal' && $adjustment->reversedAdjustment)
                                    <div class="history-linked">Reverses adjustment #{{ $adjustment->reversedAdjustment->id }}</div>
                                @endif

                                <div class="history-lines">
                                    @foreach($adjustment->lines as $line)
                                        <div class="history-line">
                                            <span>{{ $line->actualItem?->title ?? $line->actualItem?->name ?? 'Unknown Item' }}</span>
                                            <span>#{{ $line->purchase_invoice_id }} · {{ number_format($line->quantity) }} x ${{ number_format($line->unit_discount_amount, 4) }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                @if(($adjustment->adjustment_type ?? 'discount') === 'discount' && $reversalColumnsReady)
                                    <div class="history-actions">
                                        @if($adjustment->reversalAdjustments->isEmpty())
                                            <a href="{{ route('supplier-discount-adjustments.index', ['supplier_id' => $adjustment->supplier_id, 'reverse_adjustment_id' => $adjustment->id]) }}" class="adjust-link adjust-link-muted history-link">Reverse Adjustment</a>
                                        @else
                                            <span class="history-badge history-badge-muted">Reversal Created</span>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div class="empty-state">No supplier discount adjustments recorded yet.</div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<style>
.adjust-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(249, 115, 22, 0.12), transparent 34%),
                radial-gradient(circle at bottom right, rgba(14, 165, 233, 0.1), transparent 30%),
                linear-gradient(155deg, #090c11 0%, #111827 55%, #0f172a 100%);
    position: relative;
    color: #f8fafc;
}
.adjust-orb { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.15; pointer-events: none; }
.adjust-orb-one { width: 520px; height: 520px; background: #f97316; top: -140px; right: -120px; }
.adjust-orb-two { width: 460px; height: 460px; background: #0284c7; left: -120px; bottom: -140px; }
.adjust-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; margin-bottom: 28px; }
.adjust-kicker { color: #fb923c; font: 600 0.68rem 'DM Mono', monospace; letter-spacing: 0.24em; text-transform: uppercase; }
.adjust-title { margin: 8px 0 10px; font: 800 2.6rem 'Syne', sans-serif; color: #fff; }
.adjust-copy { max-width: 760px; color: #94a3b8; margin: 0; }
.adjust-panel { background: rgba(15, 23, 42, 0.62); border: 1px solid rgba(255,255,255,0.08); border-radius: 22px; padding: 24px; backdrop-filter: blur(14px); }
.adjust-panel-warn { border-color: rgba(251, 146, 60, 0.24); background: rgba(51, 25, 6, 0.34); }
.adjust-link { display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 0 18px; border-radius: 12px; text-decoration: none; font: 600 0.8rem 'DM Mono', monospace; }
.adjust-link-primary { background: linear-gradient(135deg, #fb923c, #f97316); color: #1c1917; }
.adjust-link-muted { background: rgba(255,255,255,0.05); color: #cbd5e1; border: 1px solid rgba(255,255,255,0.08); }
.adjust-label { display: block; margin-bottom: 8px; color: #64748b; font: 600 0.66rem 'DM Mono', monospace; letter-spacing: 0.14em; text-transform: uppercase; }
.adjust-input { width: 100%; min-height: 46px; background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; color: #f8fafc; padding: 10px 14px; }
.adjust-input-compact { min-height: 40px; padding: 8px 10px; }
.section-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 18px; }
.section-title { margin: 6px 0 0; font: 800 1.5rem 'Syne', sans-serif; color: #fff; }
.select-all { display: inline-flex; align-items: center; gap: 10px; color: #cbd5e1; font-size: 0.82rem; }
.select-all-tools { display: flex; align-items: center; gap: 10px; }
.select-all-action { min-height: 34px; padding: 0 12px; font-size: 0.72rem; }
.empty-state { padding: 22px; border-radius: 16px; background: rgba(255,255,255,0.03); border: 1px dashed rgba(255,255,255,0.1); color: #94a3b8; }
.alert-strip { margin-bottom: 14px; padding: 12px 14px; border-radius: 12px; background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.22); color: #fecaca; }
.bulk-discount-panel {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    padding: 18px;
    border-radius: 16px;
    border: 1px solid rgba(255,255,255,0.08);
    background: rgba(255,255,255,0.03);
}
.bulk-discount-copy { color: #94a3b8; font-size: 0.82rem; max-width: 620px; }
.bulk-discount-controls { display: flex; align-items: center; gap: 12px; min-width: 320px; }
.invoice-groups { display: grid; gap: 16px; }
.invoice-group { border: 1px solid rgba(255,255,255,0.07); border-radius: 18px; overflow: hidden; background: rgba(255,255,255,0.02); }
.invoice-group-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid rgba(255,255,255,0.06); }
.invoice-group-toggle { width: 100%; background: transparent; border: 0; color: inherit; text-align: left; }
.invoice-group-toggle[aria-expanded="true"] { background: rgba(249, 115, 22, 0.06); }
.invoice-group-side { display: flex; align-items: center; gap: 12px; }
.invoice-number { font-weight: 700; color: #fff; }
.invoice-meta { color: #94a3b8; font-size: 0.8rem; }
.invoice-group-indicator {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 76px;
    min-height: 30px;
    padding: 0 12px;
    border-radius: 999px;
    border: 1px solid rgba(249, 115, 22, 0.22);
    background: rgba(249, 115, 22, 0.08);
    color: #fdba74;
    font: 600 0.68rem 'DM Mono', monospace;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.invoice-group-toggle[aria-expanded="true"] .invoice-group-indicator::before { content: 'Close'; }
.invoice-group-toggle[aria-expanded="false"] .invoice-group-indicator::before { content: 'Open'; }
.table-wrap { overflow-x: auto; }
.adjust-table { width: 100%; min-width: 980px; border-collapse: collapse; }
.adjust-table th { padding: 14px 12px; border-bottom: 1px solid rgba(255,255,255,0.08); color: #64748b; font: 600 0.68rem 'DM Mono', monospace; text-transform: uppercase; }
.adjust-table td { padding: 14px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: top; color: #e2e8f0; }
.product-name { font-weight: 700; color: #fff; }
.product-meta { color: #94a3b8; font-size: 0.78rem; margin-top: 3px; }
.line-error { color: #fca5a5; font-size: 0.74rem; margin-top: 6px; }
.line-hint { color: #94a3b8; font-size: 0.74rem; margin-top: 6px; }
.form-actions { margin-top: 18px; display: flex; justify-content: flex-end; }
.history-list { display: grid; gap: 12px; }
.history-card { padding: 16px; border-radius: 16px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); }
.history-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.history-supplier { font-weight: 700; color: #fff; }
.history-meta, .history-notes { color: #94a3b8; font-size: 0.8rem; }
.history-notes { margin-top: 10px; }
.history-amount { color: #fdba74; font-weight: 800; }
.history-amount-reversal { color: #93c5fd; }
.history-badges { margin-top: 10px; display: flex; flex-wrap: wrap; gap: 8px; }
.history-badge { display: inline-flex; align-items: center; min-height: 28px; padding: 0 10px; border-radius: 999px; border: 1px solid rgba(249, 115, 22, 0.2); background: rgba(249, 115, 22, 0.08); color: #fdba74; font: 600 0.68rem 'DM Mono', monospace; text-transform: uppercase; letter-spacing: 0.06em; }
.history-badge-reversal { border-color: rgba(96, 165, 250, 0.24); background: rgba(59, 130, 246, 0.1); color: #bfdbfe; }
.history-badge-muted { border-color: rgba(255,255,255,0.08); background: rgba(255,255,255,0.05); color: #cbd5e1; }
.history-linked { margin-top: 10px; color: #93c5fd; font-size: 0.8rem; }
.history-lines { margin-top: 12px; display: grid; gap: 8px; }
.history-line { display: flex; justify-content: space-between; gap: 12px; font-size: 0.78rem; color: #cbd5e1; }
.history-actions { margin-top: 14px; display: flex; justify-content: flex-end; }
.history-link { min-height: 38px; font-size: 0.72rem; }
.text-accent-soft { color: #93c5fd; }
@media (max-width: 991px) {
    .adjust-header, .section-head, .history-top, .invoice-group-head, .invoice-group-side, .bulk-discount-panel, .bulk-discount-controls { flex-direction: column; align-items: stretch; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('selectAllAdjustmentLines');
    const clearAll = document.getElementById('clearAllAdjustmentLines');
    const lineSelectors = Array.from(document.querySelectorAll('.line-selector'));
    const groupToggles = Array.from(document.querySelectorAll('[data-adjustment-group-toggle]'));
    const bulkDiscountInput = document.getElementById('bulkDiscountPercent');
    const getVisibleLineSelectors = () => lineSelectors.filter((checkbox) => {
        const panel = checkbox.closest('.table-wrap');

        return panel && !panel.hasAttribute('hidden');
    });

    groupToggles.forEach((toggle) => {
        toggle.addEventListener('click', function () {
            const targetId = this.dataset.target;
            const panel = targetId ? document.getElementById(targetId) : null;

            if (!panel) {
                return;
            }

            const isOpen = !panel.hasAttribute('hidden');

            if (isOpen) {
                panel.setAttribute('hidden', '');
                this.setAttribute('aria-expanded', 'false');
                syncState();
                return;
            }

            panel.removeAttribute('hidden');
            this.setAttribute('aria-expanded', 'true');
            syncState();
        });
    });

    if (!selectAll || !lineSelectors.length) {
        return;
    }

    const syncState = () => {
        const visibleLineSelectors = getVisibleLineSelectors();

        if (!visibleLineSelectors.length) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
            return;
        }

        const checkedCount = visibleLineSelectors.filter((checkbox) => checkbox.checked).length;
        selectAll.checked = checkedCount === visibleLineSelectors.length;
        selectAll.indeterminate = checkedCount > 0 && checkedCount < visibleLineSelectors.length;
    };

    selectAll.addEventListener('change', function () {
        getVisibleLineSelectors().forEach((checkbox) => {
            checkbox.checked = this.checked;
        });
        syncState();
        applyBulkDiscountToSelected();
    });

    if (clearAll) {
        clearAll.addEventListener('click', function () {
            lineSelectors.forEach((checkbox) => {
                checkbox.checked = false;
            });
            syncState();
        });
    }

    lineSelectors.forEach((checkbox) => {
        checkbox.addEventListener('change', function () {
            syncState();
            applyBulkDiscountToSelected();
        });
    });

    syncState();

    if (!bulkDiscountInput || !lineSelectors.length) {
        return;
    }

    function applyBulkDiscountToSelected() {
        const percent = Number.parseFloat(bulkDiscountInput.value);

        if (Number.isNaN(percent) || percent < 0 || percent > 100) {
            return;
        }

        lineSelectors.forEach((checkbox) => {
            if (!checkbox.checked) {
                return;
            }

            const row = checkbox.closest('tr');
            const costCell = row ? row.querySelector('td:nth-child(6)') : null;
            const revisedInput = row ? row.querySelector('input[name*="[new_unit_cost]"]') : null;

            if (!costCell || !revisedInput) {
                return;
            }

            const currentCost = Number.parseFloat(costCell.textContent.replace(/[^0-9.\\-]/g, ''));

            if (Number.isNaN(currentCost)) {
                return;
            }

            const revisedCost = Math.max(currentCost * (1 - (percent / 100)), 0);
            revisedInput.value = revisedCost.toFixed(4);
        });
    }

    bulkDiscountInput.addEventListener('input', applyBulkDiscountToSelected);
});
</script>
@endsection
