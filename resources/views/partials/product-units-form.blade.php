@php
    $existingUnits = collect(old('units', isset($product) ? $product->units->where('multiplier', '>', 1)->values()->toArray() : []));
    if ($existingUnits->isEmpty()) {
        $existingUnits = collect([[]]);
    }
@endphp

<div class="col-12 product-units-wrapper">
    <div class="p-3 rounded border border-secondary border-opacity-25 product-units-panel" style="background:rgba(255,255,255,0.04);">
        <div class="field-label mb-2">Extra Units</div>
        <div class="small text-muted mb-3">Stock stays in pieces. Add units such as Set = 12 pieces, Pack = 4 pieces, Box = 144 pieces.</div>

        <div id="{{ $unitFormId ?? 'productUnitsForm' }}" class="d-grid gap-2">
            @foreach($existingUnits as $index => $unit)
                <div class="row g-2 align-items-end product-unit-row">
                    <div class="col-md-3">
                        <label class="field-label mb-1">Unit</label>
                        <input type="text" name="units[{{ $index }}][name]" class="inv-input" placeholder="Set" value="{{ data_get($unit, 'name') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="field-label mb-1">Pieces</label>
                        <input type="number" name="units[{{ $index }}][multiplier]" class="inv-input" min="2" placeholder="12" value="{{ data_get($unit, 'multiplier') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="field-label mb-1">Sale $</label>
                        <input type="number" step="0.0001" name="units[{{ $index }}][sale_price]" class="inv-input" placeholder="0.000" value="{{ data_get($unit, 'sale_price') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="field-label mb-1">Purchase $</label>
                        <input type="number" step="0.0001" name="units[{{ $index }}][purchase_price]" class="inv-input" placeholder="0.000" value="{{ data_get($unit, 'purchase_price') }}">
                    </div>
                    <div class="col-md-3 d-flex gap-3 align-items-center pb-2">
                        <label class="small text-muted"><input type="checkbox" name="units[{{ $index }}][can_sell]" value="1" @checked(data_get($unit, 'can_sell', true))> Sell</label>
                        <label class="small text-muted"><input type="checkbox" name="units[{{ $index }}][can_purchase]" value="1" @checked(data_get($unit, 'can_purchase', true))> Buy</label>
                        <button type="button" class="btn btn-sm btn-outline-light product-unit-remove">Remove</button>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" class="btn btn-sm btn-outline-light mt-3" data-add-product-unit="#{{ $unitFormId ?? 'productUnitsForm' }}">Add Unit</button>
    </div>
</div>

@once
        <script>
        document.addEventListener('click', function (event) {
            const addButton = event.target.closest('[data-add-product-unit]');
            if (addButton) {
                const target = document.querySelector(addButton.dataset.addProductUnit);
                if (!target) return;

                const index = target.querySelectorAll('.product-unit-row').length;
                const row = document.createElement('div');
                row.className = 'row g-2 align-items-end product-unit-row';
                row.innerHTML = `
                    <div class="col-md-3"><label class="field-label mb-1">Unit</label><input type="text" name="units[${index}][name]" class="inv-input" placeholder="Set"></div>
                    <div class="col-md-2"><label class="field-label mb-1">Pieces</label><input type="number" name="units[${index}][multiplier]" class="inv-input" min="2" placeholder="12"></div>
                    <div class="col-md-2"><label class="field-label mb-1">Sale $</label><input type="number" step="0.0001" name="units[${index}][sale_price]" class="inv-input" placeholder="0.000"></div>
                    <div class="col-md-2"><label class="field-label mb-1">Purchase $</label><input type="number" step="0.0001" name="units[${index}][purchase_price]" class="inv-input" placeholder="0.000"></div>
                    <div class="col-md-3 d-flex gap-3 align-items-center pb-2">
                        <label class="small text-muted"><input type="checkbox" name="units[${index}][can_sell]" value="1" checked> Sell</label>
                        <label class="small text-muted"><input type="checkbox" name="units[${index}][can_purchase]" value="1" checked> Buy</label>
                        <button type="button" class="btn btn-sm btn-outline-light product-unit-remove">Remove</button>
                    </div>`;
                target.appendChild(row);
                return;
            }

            const removeButton = event.target.closest('.product-unit-remove');
            if (removeButton) {
                removeButton.closest('.product-unit-row')?.remove();
            }
        });
        </script>
@endonce
