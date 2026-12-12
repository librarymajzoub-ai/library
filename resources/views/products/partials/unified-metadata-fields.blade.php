@if(($unifiedMetadata['enabled'] ?? false) === true)
    @php
        $selectedClassifications = collect(old('unified_classification_ids', $unifiedMetadata['selected_classification_ids'] ?? []))->map(fn($id)=>(int)$id)->all();
        $attributes = $unifiedMetadata['attributes'] ?? [];
        $type = $unifiedMetadata['type'];
    @endphp
    <div class="col-12 unified-metadata-wrapper"><div class="border rounded p-4 mt-2 unified-metadata-panel" style="background:rgba(125,16,44,.04)">
        <div class="d-flex justify-content-between gap-3 flex-wrap mb-3 unified-metadata-header"><div><h3 class="h6 mb-1">Unified catalog metadata</h3><small class="text-muted">These fields classify the legacy product; inventory and accounting still use the existing record.</small></div><a href="{{ route('products.taxonomy.index') }}" target="_blank" class="small">Manage classifications, publishers and brands</a></div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="field-label mb-2" for="unified_classification_ids">{{ $type === 'book' ? 'Book classification' : ($type === 'stationery' ? 'Stationery categories' : 'Collection classification') }}</label>
                <select id="unified_classification_ids" name="unified_classification_ids[]" class="inv-input" @if($type !== 'book') multiple size="5" @endif>
                    @if($type === 'book')<option value="">Select a book classification</option>@endif
                    @foreach($unifiedMetadata['classifications'] as $classification)
                        <option value="{{ $classification->id }}" @selected(in_array((int)$classification->id,$selectedClassifications,true))>{{ $classification->parent?->name }} &rarr; {{ $classification->name }}</option>
                    @endforeach
                </select>
                <small class="text-muted">@if($type === 'book')Choose semantic book types such as Novels or School Books. Publisher is managed separately.@else You may select more than one applicable category. @endif</small>
            </div>

            @if(in_array($type, ['book','book_collection'], true))
                <div class="col-md-6"><label class="field-label mb-2" for="unified_publisher_id">Publisher</label><select id="unified_publisher_id" name="unified_publisher_id" class="inv-input"><option value="">Use legacy publisher if available</option>@foreach($unifiedMetadata['publishers'] as $publisher)<option value="{{ $publisher->id }}" @selected(old('unified_publisher_id',$unifiedMetadata['selected_publisher_id'] ?? null)==$publisher->id)>{{ $publisher->name }}</option>@endforeach</select></div>
            @endif

            @if($type === 'stationery')
                <div class="col-md-6"><label class="field-label mb-2" for="unified_brand_id">Brand</label><select id="unified_brand_id" name="unified_brand_id" class="inv-input"><option value="">No brand</option>@foreach($unifiedMetadata['brands'] as $brand)<option value="{{ $brand->id }}" @selected(old('unified_brand_id',$unifiedMetadata['selected_brand_id'] ?? null)==$brand->id)>{{ $brand->name }}</option>@endforeach</select></div>
            @endif

            @if($type === 'book')
                @foreach(['author'=>'Author','language'=>'Language','isbn'=>'ISBN','subject'=>'Subject','edition'=>'Edition'] as $key=>$label)
                    <div class="col-md-4"><label class="field-label mb-2" for="unified_{{ $key }}">{{ $label }}</label><input id="unified_{{ $key }}" class="inv-input" name="unified_attributes[{{ $key }}]" value="{{ old('unified_attributes.'.$key,$attributes[$key] ?? '') }}" maxlength="255"></div>
                @endforeach
            @endif
        </div>
    </div></div>
@endif
