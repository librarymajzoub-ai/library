@extends('layouts.app')

@section('content')
<div class="reports-shell">
    <div class="reports-spot reports-spot-one"></div>
    <div class="reports-spot reports-spot-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2;">

        {{-- HEADER --}}
        <div class="reports-header no-print">
            <div>
                <div class="reports-kicker">MARKET INTELLIGENCE</div>
                <h1 class="reports-title">Price Comparison</h1>
                <p class="reports-copy">Analyze supplier pricing history and identify the most cost-effective procurement options.</p>
            </div>
            <div class="reports-header-actions">
                <a href="{{ route('dashboard') }}" class="reports-back">⬅ Dashboard</a>
                <button id="printBtn" class="reports-back text-info border-info">🖨 Print Analysis</button>
            </div>
        </div>

        <div class="report-section-card border-0 shadow-lg">
            {{-- SEARCH & TOOLS --}}
            <div class="row align-items-end g-3 mb-5 no-print">
                <div class="col-md-6 position-relative">
                    <label class="field-label mb-2">Search Product for Comparison</label>
                    <div class="input-group">
                        <input type="text" id="productSearch" class="inv-input" placeholder="Enter product name..." autocomplete="off">
                        <button type="button" id="addProductBtn" class="action-btn btn-blue-glass ms-2 px-4">Add Item</button>
                    </div>
                    <ul id="productDropdown" class="glass-dropdown"></ul>
                </div>
                <div class="col-md-6 report-actions text-md-end">
                    <button class="action-btn btn-primary-glass px-4" id="highlightBtn">
                        ✨ Highlight Min/Max Prices
                    </button>
                </div>
            </div>

            {{-- COMPARISON MATRIX --}}
            <div class="table-responsive">
                <table class="report-table" id="comparisonTable">
                    <thead>
                        <tr class="matrix-header">
                            <th class="text-start">Product Identification</th>
                            {{-- Supplier columns injected here --}}
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Data rows injected here --}}
                    </tbody>
                </table>
            </div>

            <div id="emptyState" class="text-center py-5">
                <div class="opacity-25 mb-3" style="font-size: 3rem;">🔍</div>
                <p class="text">No products added. Start searching to compare supplier prices.</p>
            </div>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap');

.reports-shell {
    min-height: 100vh;
    background: linear-gradient(150deg, #081018 0%, #0f172a 100%);
    position: relative; overflow: hidden; color: #f8fafc; font-family: 'DM Mono', monospace;
}

/* Lights */
.reports-spot { position: fixed; border-radius: 999px; filter: blur(120px); opacity: 0.1; pointer-events: none; }
.reports-spot-one { width: 500px; height: 500px; background: #fbbf24; right: -100px; top: -100px; }
.reports-spot-two { width: 500px; height: 500px; background: #3b82f6; left: -100px; bottom: -100px; }

/* Card & Typography */
.report-section-card {
    background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 28px; padding: 40px;
}
.reports-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 2.5rem; color: #fff; }
.reports-kicker { color: #fbbf24; font-size: 0.7rem; letter-spacing: 0.25em; margin-bottom: 12px; }

/* Comparison Table */
.report-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
.report-table th {
    padding: 15px; font-size: 0.65rem; color: #64748b;
    text-transform: uppercase; letter-spacing: 0.1em; border-bottom: 1px solid rgba(255,255,255,0.05);
}
.report-table td {
    padding: 20px 15px; background: rgba(255,255,255,0.02);
    border-top: 1px solid rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.05);
}
.report-table td:first-child { border-left: 1px solid rgba(255,255,255,0.05); border-radius: 12px 0 0 12px; }
.report-table td:last-child { border-right: 1px solid rgba(255,255,255,0.05); border-radius: 0 12px 12px 0; }

/* Badges */
.price-badge {
    font-family: 'Syne', sans-serif; font-weight: 700;
    padding: 6px 12px; border-radius: 8px; font-size: 0.95rem;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    background: rgba(255,255,255,0.05); color: #94a3b8;
}
.lowest-price { background: #10b981; color: #081018; box-shadow: 0 0 20px rgba(16, 185, 129, 0.3); transform: scale(1.1); }
.highest-price { background: #f43f5e; color: #fff; opacity: 0.8; }

/* Form Elements */
.inv-input {
    width: 100%; background: #0f172a; border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px; color: #f8fafc; padding: 12px 20px; font-size: 0.9rem;
}
.glass-dropdown {
    position: absolute; width: calc(100% - 100px); background: #1e293b; border: 1px solid #334155;
    border-radius: 12px; list-style: none; padding: 0; margin-top: 5px;
    max-height: 250px; overflow-y: auto; z-index: 1000; display: none;
}
.glass-dropdown li { padding: 12px 16px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; color: #94a3b8; }
.glass-dropdown li:hover { background: #334155; color: #fbbf24; }

.action-btn { border: none; border-radius: 12px; font-weight: 600; transition: 0.2s; }
.btn-primary-glass { background: rgba(251, 191, 36, 0.1); border: 1px solid #fbbf24; color: #fbbf24; }
.btn-primary-glass:hover { background: #fbbf24; color: #081018; }
.btn-blue-glass { background: #3b82f6; color: #fff; }

.reports-back {
    text-decoration: none; color: #94a3b8; background: rgba(255,255,255,0.05);
    padding: 10px 20px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.1); font-size: 0.75rem;
}
</style>

<script>
let items = [];
let suppliers = [];
let table = document.getElementById('comparisonTable');
let dropdown = document.getElementById('productDropdown');
let emptyState = document.getElementById('emptyState');

function addSupplierColumn(supplierName) {
    if (!suppliers.includes(supplierName)) {
        suppliers.push(supplierName);
        table.querySelector('thead tr').innerHTML += `<th class="text-center">${supplierName}</th>`;
        table.querySelectorAll('tbody tr').forEach(row => {
            const td = document.createElement('td');
            td.className = "text-center";
            td.innerHTML = `<span class="price-badge">--</span>`;
            row.appendChild(td);
        });
    }
}

function renderProductSummaryCell(product, payload) {
    const summary = payload?.summary || {};
    const lowest = summary.lowest;
    const highest = summary.highest;
    const suppliers = payload?.suppliers || [];
    const productName = product.title ?? product.name ?? 'N/A';

    let html = `<div class="text-white fw-bold">${productName}</div><div class="small text">${product.item_type}</div>`;

    if (lowest) {
        html += `<div class="small text mt-2">Low: ${lowest.supplier_name} (${Number(lowest.latest_price || 0).toFixed(3)} USD)</div>`;
    }

    if (highest) {
        html += `<div class="small text">High: ${highest.supplier_name} (${Number(highest.latest_price || 0).toFixed(3)} USD)</div>`;
    }

    if (suppliers.length) {
        html += `<div class="small text mt-2">Prices:</div>`;
        suppliers.forEach((row) => {
            html += `<div class="small text">${row.supplier_name}: ${Number(row.latest_price || 0).toFixed(3)} USD</div>`;
        });
    } else {
        html += `<div class="small text mt-2">No purchase prices found.</div>`;
    }

    return html;
}

async function addProductToTable(product) {
    if(items.find(i => i.unique_id === product.unique_id)) return;

    emptyState.style.display = 'none';
    items.push(product);

    const tr = document.createElement('tr');
    const payload = await fetch(`/price-comparison/history/${product.id}/${product.item_type}`).then(r => r.json()).catch(() => null);
    tr.innerHTML = `<td class="text-start">${renderProductSummaryCell(product, payload)}</td>`;
    const supplierRows = payload?.suppliers || [];

    supplierRows.forEach(row => addSupplierColumn(row.supplier_name));

    suppliers.forEach(sup => {
        const td = document.createElement('td');
        td.className = "text-center";
        const supplierRow = supplierRows.find(row => row.supplier_name === sup);
        const price = supplierRow?.latest_price ? '$' + parseFloat(supplierRow.latest_price).toFixed(3) : '--';
        td.innerHTML = `<span class="price-badge">${price}</span>`;
        tr.appendChild(td);
    });

    table.querySelector('tbody').appendChild(tr);
}

document.getElementById('productSearch').addEventListener('input', async function() {
    const query = this.value.trim();
    if(!query) { dropdown.style.display = 'none'; return; }

    const products = await fetch(`/products/search?search=${encodeURIComponent(query)}`).then(r => r.json());
    if(!products.length) return;

    dropdown.innerHTML = '';
    products.forEach(p => {
        const li = document.createElement('li');
        li.textContent = p.title ?? p.name;
        li.addEventListener('click', async () => {
            await addProductToTable(p);
            dropdown.style.display = 'none';
            document.getElementById('productSearch').value = '';
        });
        dropdown.appendChild(li);
    });
    dropdown.style.display = 'block';
});

document.getElementById('highlightBtn').addEventListener('click', function() {
    table.querySelectorAll('tbody tr').forEach(tr => {
        const badges = Array.from(tr.querySelectorAll('.price-badge'));
        const prices = badges.map(b => parseFloat(b.textContent.replace('$',''))).filter(p => !isNaN(p));

        if(prices.length === 0) return;
        const min = Math.min(...prices);
        const max = Math.max(...prices);

        badges.forEach(b => {
            const val = parseFloat(b.textContent.replace('$',''));
            b.classList.remove('lowest-price', 'highest-price');
            if(val === min && prices.length > 1) b.classList.add('lowest-price');
            else if(val === max && prices.length > 1) b.classList.add('highest-price');
        });
    });
});

document.getElementById('printBtn').addEventListener('click', function() {
    if(!items.length) return alert('Add products first');
    const url = `/price-comparison/print?products=${encodeURIComponent(JSON.stringify(items.map(i=>i.id)))}&types=${encodeURIComponent(JSON.stringify(items.map(i=>i.item_type)))}`;
    window.open(url, '_blank');
});
</script>
@endsection
