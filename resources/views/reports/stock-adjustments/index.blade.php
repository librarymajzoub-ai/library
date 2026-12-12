@extends('layouts.app')

@section('content')
<div class="adjustment-shell">
    <div class="container py-5 position-relative" style="z-index:2;max-width:1450px;">
        <div class="adjustment-header">
            <div>
                <div class="adjustment-kicker">INVENTORY RECONCILIATION</div>
                <h1 class="adjustment-title">Stock Adjustment</h1>
                <p class="adjustment-copy">Filter the stock report, enter verified physical quantities, then open a purchase or sale invoice containing only the differences.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('reports.stocks', request()->query()) }}" class="adjustment-link">Stock Report</a>
                <a href="{{ route('reports.index') }}" class="adjustment-link">Back to Reports</a>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="adjustment-card mb-4">
            <form method="GET" action="{{ route('reports.stock-adjustments') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="field-label">Supplier filter</label>
                    <select name="supplier_id" class="adjustment-input">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string)$supplierId === (string)$supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="field-label">Categories</label>
                    <details class="filter-dropdown" data-multi-filter data-all-label="All Categories" data-selected-label="categories selected">
                        <summary class="adjustment-input filter-toggle"><span>All Categories</span></summary>
                        <div class="filter-panel">
                            <label class="check-row"><input type="checkbox" data-select-all><span>All Categories</span></label>
                            <label class="check-row"><input type="checkbox" name="types[]" value="book" @checked($types->contains('book'))><span>Books</span></label>
                            <label class="check-row"><input type="checkbox" name="types[]" value="stationery" @checked($types->contains('stationery'))><span>Stationery</span></label>
                        </div>
                    </details>
                </div>
                <div class="col-md-3">
                    <label class="field-label">Subcategories</label>
                    <details class="filter-dropdown" data-multi-filter data-all-label="All Subcategories" data-selected-label="subcategories selected">
                        <summary class="adjustment-input filter-toggle"><span>All Subcategories</span></summary>
                        <div class="filter-panel">
                            <label class="check-row"><input type="checkbox" data-select-all><span>All Subcategories</span></label>
                            @foreach($bookSubcategories as $subcategory)
                                <label class="check-row"><input type="checkbox" name="subcategory_keys[]" value="book:{{ $subcategory->id }}" @checked($subcategoryKeys->contains('book:' . $subcategory->id))><span>{{ $subcategory->name }} (Book)</span></label>
                            @endforeach
                            @foreach($stationerySubcategories as $subcategory)
                                <label class="check-row"><input type="checkbox" name="subcategory_keys[]" value="stationery:{{ $subcategory->id }}" @checked($subcategoryKeys->contains('stationery:' . $subcategory->id))><span>{{ $subcategory->name }} (Stationery)</span></label>
                            @endforeach
                        </div>
                    </details>
                </div>
                <div class="col-md-2">
                    <label class="field-label">Name / Title</label>
                    <input type="search" name="name" class="adjustment-input" value="{{ $nameSearch }}" placeholder="Search product">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="action-btn action-primary flex-grow-1">Filter</button>
                    <a href="{{ route('reports.stock-adjustments') }}" class="action-btn action-muted">Reset</a>
                </div>
            </form>
        </div>

        @if(!$reportLoaded)
            <div class="adjustment-card text-center py-5">
                <h2 class="h5 mb-2">Choose a category or subcategory to begin</h2>
                <p class="adjustment-copy mb-0 mx-auto">The physical quantity fields will appear beside the current system stock.</p>
            </div>
        @else
            <form method="POST" action="{{ route('reports.stock-adjustments.invoice', request()->query()) }}" id="stockAdjustmentForm">
                @csrf
                <div class="adjustment-card mb-4 party-card">
                    <div class="party-grid">
                        <div>
                            <span class="party-label">For stock increases</span>
                            <div class="party-controls">
                                <select name="supplier_id" class="adjustment-input" aria-label="Purchase invoice supplier">
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $supplier)
                                        <option value="{{ $supplier->id }}" @selected((string)old('supplier_id') === (string)$supplier->id)>{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" name="invoice_type" value="purchase" class="action-btn action-purchase">Open Purchase Invoice</button>
                            </div>
                            <small>Uses only positive differences: physical stock greater than system stock.</small>
                        </div>
                        <div>
                            <span class="party-label">For stock decreases</span>
                            <div class="party-controls">
                                <select name="customer_id" class="adjustment-input" aria-label="Sale invoice customer">
                                    <option value="">Select Customer</option>
                                    @foreach(['Customers' => $customers->where('customer_type', '!=', 'employee'), 'Employees' => $customers->where('customer_type', 'employee')] as $group => $options)
                                        @if($options->isNotEmpty())
                                            <optgroup label="{{ $group }}">
                                                @foreach($options->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $customer)
                                                    <option value="{{ $customer->id }}" @selected((string)old('customer_id') === (string)$customer->id)>{{ $customer->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                                <button type="submit" name="invoice_type" value="sale" class="action-btn action-sale">Open Sale Invoice</button>
                            </div>
                            <small>Uses only negative differences: physical stock lower than system stock.</small>
                        </div>
                    </div>
                    <div class="variance-summary" aria-live="polite">
                        <span><strong id="changedLineCount">0</strong> changed products</span>
                        <span class="variance-positive">Purchase difference: <strong id="positiveVariance">0</strong></span>
                        <span class="variance-negative">Sale difference: <strong id="negativeVariance">0</strong></span>
                    </div>
                </div>

                <div class="adjustment-card p-0 overflow-hidden">
                    <div class="table-responsive">
                        <table class="adjustment-table">
                            <thead>
                                <tr>
                                    <th>Type</th><th>Title / Name</th><th>Barcode</th><th>Supplier</th><th>Subcategory</th>
                                    <th class="text-center">Purchased</th><th class="text-center">Sold</th><th class="text-center">System Stock</th>
                                    <th class="physical-column">Physical Quantity</th><th class="text-center">Difference</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($allProducts->take(250) as $product)
                                    @php($itemType = strtolower($product['type']))
                                    <tr data-adjustment-row>
                                        <td><span class="type-badge">{{ $product['type'] }}</span></td>
                                        <td class="product-name">{{ $product['title'] }}</td>
                                        <td>{{ $product['code'] ?: '-' }}</td><td>{{ $product['supplier'] }}</td><td>{{ $product['subcategory'] }}</td>
                                        <td class="text-center">{{ $product['net_quantity'] }}</td><td class="text-center">{{ $product['sales'] }}</td>
                                        <td class="text-center system-quantity">{{ $product['remaining_stock'] }}</td>
                                        <td>
                                            <input type="hidden" name="lines[{{ $loop->index }}][item_type]" value="{{ $itemType }}">
                                            <input type="hidden" name="lines[{{ $loop->index }}][item_id]" value="{{ $product['id'] }}">
                                            <input type="hidden" name="lines[{{ $loop->index }}][system_quantity]" value="{{ $product['remaining_stock'] }}">
                                            <input type="number" min="0" step="1" inputmode="numeric" name="lines[{{ $loop->index }}][physical_quantity]" value="{{ old('lines.' . $loop->index . '.physical_quantity') }}" class="physical-input" data-system-quantity="{{ $product['remaining_stock'] }}" placeholder="Count" aria-label="Physical quantity for {{ $product['title'] }}">
                                        </td>
                                        <td class="text-center"><span class="difference-badge" data-difference>—</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center py-5">No products match the selected filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($allProducts->count() > 250)<div class="limit-note">Showing the first 250 products. Narrow the filters before entering the physical count.</div>@endif
                </div>
            </form>
        @endif
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;800&family=DM+Mono:wght@400;500&display=swap');
.adjustment-shell{min-height:100vh;background:radial-gradient(circle at 90% 5%,rgba(16,185,129,.16),transparent 28%),linear-gradient(150deg,#081018,#111827 55%,#0f172a);color:#f8fafc;font-family:'DM Mono',monospace}.adjustment-header{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:28px}.adjustment-kicker{color:#34d399;font-size:.7rem;letter-spacing:.2em;margin-bottom:8px}.adjustment-title{margin:0;font:800 clamp(2rem,3vw,2.5rem) 'Syne',sans-serif}.adjustment-copy{margin:9px 0 0;color:#94a3b8;max-width:760px;line-height:1.6}.adjustment-link,.action-btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 15px;border:0;border-radius:11px;text-decoration:none;font-weight:700;font-size:.76rem;white-space:nowrap}.adjustment-link,.action-muted{color:#e2e8f0;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1)}.adjustment-card{padding:22px;background:rgba(30,41,59,.58);border:1px solid rgba(255,255,255,.09);border-radius:18px;box-shadow:0 20px 55px rgba(0,0,0,.22)}.field-label,.party-label{display:block;margin-bottom:8px;color:#94a3b8;font-size:.65rem;letter-spacing:.1em;text-transform:uppercase}.adjustment-input,.physical-input{width:100%;min-height:42px;padding:9px 11px;color:#f8fafc;background:#0f172a;border:1px solid rgba(255,255,255,.13);border-radius:10px;font-size:.8rem}.adjustment-input option,.adjustment-input optgroup{color:#0f172a;background:#fff}.action-primary{background:#38bdf8;color:#081018}.filter-dropdown{position:relative}.filter-toggle{display:flex;align-items:center;justify-content:space-between;list-style:none;cursor:pointer;background:#fff;color:#0f172a}.filter-toggle::-webkit-details-marker{display:none}.filter-toggle::after{content:'▾'}.filter-panel{position:absolute;z-index:20;top:calc(100% + 7px);left:0;right:0;max-height:280px;overflow:auto;padding:9px;background:#fff;border-radius:12px;box-shadow:0 18px 45px rgba(0,0,0,.4)}.check-row{display:flex;gap:9px;align-items:center;padding:8px;color:#0f172a;font-size:.77rem;border-radius:8px}.check-row:hover{background:#f1f5f9}.party-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px}.party-controls{display:grid;grid-template-columns:minmax(180px,1fr) auto;gap:10px}.party-card small{display:block;margin-top:8px;color:#64748b}.action-purchase{background:#10b981;color:#052e24}.action-sale{background:#f97316;color:#431407}.variance-summary{display:flex;gap:22px;flex-wrap:wrap;margin-top:20px;padding-top:16px;border-top:1px solid rgba(255,255,255,.08);font-size:.76rem;color:#cbd5e1}.variance-positive{color:#34d399}.variance-negative{color:#fb923c}.adjustment-table{width:100%;min-width:1150px;border-collapse:collapse}.adjustment-table th{padding:14px 11px;color:#64748b;border-bottom:1px solid rgba(255,255,255,.1);font-size:.63rem;letter-spacing:.06em;text-transform:uppercase}.adjustment-table td{padding:12px 11px;border-bottom:1px solid rgba(255,255,255,.055);font-size:.78rem;color:#cbd5e1}.product-name{color:#fff!important;font-weight:700}.type-badge{display:inline-flex;padding:4px 7px;color:#38bdf8;background:rgba(56,189,248,.1);border-radius:6px;text-transform:uppercase;font-size:.66rem}.physical-column{min-width:155px}.physical-input{min-width:120px;text-align:center}.difference-badge{display:inline-flex;min-width:46px;justify-content:center;padding:5px 8px;border-radius:8px;color:#64748b;background:rgba(255,255,255,.05)}.difference-badge.is-positive{color:#6ee7b7;background:rgba(16,185,129,.13)}.difference-badge.is-negative{color:#fdba74;background:rgba(249,115,22,.13)}.limit-note{padding:14px 20px;color:#94a3b8;font-size:.74rem}.alert-danger{background:#3f151b;border-color:#7f1d1d;color:#fecaca}@media(max-width:900px){.adjustment-header{flex-direction:column}.party-grid{grid-template-columns:1fr}.party-controls{grid-template-columns:1fr}.variance-summary{gap:12px}.adjustment-card{padding:16px}}
/* Light, high-contrast stock-count workspace. */
.adjustment-shell { background:#f4f5f7;color:#20242c; }
.adjustment-kicker { color:#6f1028; }
.adjustment-title { color:#20242c; }
.adjustment-copy { color:#66707d; }
.adjustment-link,.action-muted { color:#4a535f;background:#fff;border:1px solid #cdd2d9; }
.adjustment-link:hover,.action-muted:hover { color:#6f1028;background:#f6e9ed;border-color:#cda9b4; }
.adjustment-card { background:#fff;border:1px solid #d9dde3;box-shadow:0 10px 28px rgba(32,36,44,.08); }
.field-label,.party-label { color:#5d6672; }
.adjustment-input,.physical-input { color:#20242c;background:#fff;border-color:#bcc3cc; }
.adjustment-input::placeholder,.physical-input::placeholder { color:#89919c; }
.adjustment-input:focus,.physical-input:focus { outline:0;border-color:#6f1028;box-shadow:0 0 0 3px rgba(111,16,40,.12); }
.adjustment-input option,.adjustment-input optgroup { color:#20242c;background:#fff; }
.action-primary { color:#fff;background:#6f1028; }
.action-primary:hover { color:#fff;background:#570b1f; }
.filter-toggle { color:#20242c;background:#fff; }
.filter-panel { background:#fff;border:1px solid #d9dde3;box-shadow:0 14px 34px rgba(32,36,44,.16); }
.check-row { color:#20242c; }
.check-row:hover { background:#f6e9ed; }
.check-row input { accent-color:#6f1028; }
.party-card small { color:#66707d; }
.action-purchase { color:#fff;background:#276749; }
.action-purchase:hover { color:#fff;background:#1f523b; }
.action-sale { color:#fff;background:#6f1028; }
.action-sale:hover { color:#fff;background:#570b1f; }
.variance-summary { color:#4a535f;border-top-color:#e3e6ea; }
.variance-positive { color:#276749; }
.variance-negative { color:#9a3412; }
.table-responsive { background:#fff; }
.adjustment-table th { color:#6f1028;background:#f6e9ed;border-bottom-color:#cda9b4; }
.adjustment-table td { color:#4a535f;border-bottom-color:#e6e8eb; }
.adjustment-table tbody tr:hover { background:#faf5f7; }
.product-name { color:#20242c!important; }
.type-badge { color:#6f1028;background:#f6e9ed; }
.difference-badge { color:#66707d;background:#eef0f3; }
.difference-badge.is-positive { color:#1f523b;background:#e2f3e9; }
.difference-badge.is-negative { color:#9a3412;background:#ffedd5; }
.limit-note { color:#66707d;background:#f8f9fa; }
.alert-danger { color:#842029;background:#f8d7da;border-color:#f1aeb5; }
</style>

<script>
document.querySelectorAll('[data-multi-filter]').forEach(function(dropdown){
    const all=dropdown.querySelector('[data-select-all]');const items=Array.from(dropdown.querySelectorAll('input[name]'));const label=dropdown.querySelector('.filter-toggle span');
    const sync=()=>{const count=items.filter(input=>input.checked).length;all.checked=count===0;label.textContent=count===0?dropdown.dataset.allLabel:`${count} ${dropdown.dataset.selectedLabel}`};
    all.addEventListener('change',()=>{if(all.checked)items.forEach(input=>input.checked=false);sync()});items.forEach(input=>input.addEventListener('change',sync));sync();
});
const physicalInputs=Array.from(document.querySelectorAll('.physical-input'));
function updateVarianceSummary(){let changed=0,positive=0,negative=0;physicalInputs.forEach(input=>{const badge=input.closest('tr').querySelector('[data-difference]');badge.classList.remove('is-positive','is-negative');if(input.value===''){badge.textContent='—';return}const difference=Number(input.value)-Number(input.dataset.systemQuantity);badge.textContent=difference>0?`+${difference}`:String(difference);if(difference>0){changed++;positive+=difference;badge.classList.add('is-positive')}if(difference<0){changed++;negative+=Math.abs(difference);badge.classList.add('is-negative')}});document.getElementById('changedLineCount').textContent=changed;document.getElementById('positiveVariance').textContent=positive;document.getElementById('negativeVariance').textContent=negative}
physicalInputs.forEach(input=>input.addEventListener('input',updateVarianceSummary));updateVarianceSummary();
document.getElementById('stockAdjustmentForm')?.addEventListener('submit', function () {
    const countedLines = physicalInputs
        .filter(input => input.value !== '')
        .map(input => {
            const row = input.closest('[data-adjustment-row]');
            const valueFor = field => row?.querySelector(`input[name$="[${field}]"]`)?.value ?? '';

            return {
                item_type: valueFor('item_type'),
                item_id: valueFor('item_id'),
                system_quantity: valueFor('system_quantity'),
                physical_quantity: input.value,
            };
        });
    const payloadInput = document.createElement('input');
    payloadInput.type = 'hidden';
    payloadInput.name = 'lines_payload';
    payloadInput.value = JSON.stringify(countedLines);
    this.appendChild(payloadInput);
    this.querySelectorAll('[name^="lines["]').forEach(input => {
        input.disabled = true;
    });
});
</script>
@endsection
