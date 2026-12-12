@extends('layouts.app')

@section('content')
<div class="taxonomy-page">
    <div class="taxonomy-shell">
        <header class="taxonomy-page-header">
            <div>
                <h1>Product Classification</h1>
                <p>Organize book types, stationery categories, publishers and brands without changing inventory or accounting records.</p>
            </div>
            <a class="taxonomy-back" href="{{ route('products.catalog') }}"><i class="bi bi-arrow-left"></i><span>Back to unified catalog</span></a>
        </header>

        @if(session('success'))
            <div class="taxonomy-notice is-success"><i class="bi bi-check-circle"></i><span>{{ session('success') }}</span></div>
        @endif
        @if($errors->any())
            <div class="taxonomy-notice is-error"><i class="bi bi-exclamation-circle"></i><div><strong>Please review the form.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
        @endif

        <section class="taxonomy-panel taxonomy-create-panel">
            <div class="taxonomy-panel-heading"><i class="bi bi-plus-square-fill"></i><h2>Add classification</h2></div>
            <form method="POST" action="{{ route('products.taxonomy.classifications.store') }}" class="taxonomy-create-grid">
                @csrf
                <label><span>Product scope</span><select name="scope" required><option value="book" @selected(old('scope')==='book')>Books</option><option value="stationery" @selected(old('scope')==='stationery')>Stationery</option><option value="book_collection" @selected(old('scope')==='book_collection')>Book collections</option></select></label>
                <label><span>Parent</span><select name="parent_id" required>@foreach($classificationParents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id')==$parent->id)>{{ str_replace('_',' ',ucfirst($parent->scope)) }} · {{ $parent->name }}</option>@endforeach</select></label>
                <label class="taxonomy-name-field"><span>Name</span><input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Literary Fiction"></label>
                <button type="submit" class="taxonomy-primary-action"><i class="bi bi-plus-lg"></i><span>Add</span></button>
            </form>
            <p class="taxonomy-help">Books use one clear classification level. Stationery categories may contain nested subcategories.</p>
        </section>

        <section class="taxonomy-panel taxonomy-table-panel">
            <div class="taxonomy-panel-heading"><i class="bi bi-layers-fill"></i><h2>Classification management</h2><span class="taxonomy-heading-count">{{ $classifications->count() }} classifications</span></div>
            <div class="taxonomy-table-scroll">
                <table class="taxonomy-table">
                    <thead><tr><th>Scope</th><th>Parent</th><th>Classification</th><th>Source</th><th class="is-number">Products</th><th>Status / actions</th></tr></thead>
                    <tbody>
                        @forelse($classifications as $classification)
                            @php($manual = str_starts_with($classification->code, 'manual.'))
                            <tr>
                                <td><span class="taxonomy-scope"><i class="bi {{ $classification->scope === 'book' ? 'bi-book' : ($classification->scope === 'stationery' ? 'bi-pencil' : 'bi-collection') }}"></i>{{ str_replace('_',' ',ucfirst($classification->scope)) }}</span></td>
                                <td>{{ $classification->parent?->name ?? '—' }}</td>
                                <td><strong>{{ $classification->name }}</strong><small>{{ $classification->code }}</small></td>
                                <td><span class="taxonomy-source {{ $manual ? 'is-manual' : 'is-system' }}">{{ $manual ? 'Manual' : ($classification->source_type ? 'Legacy' : 'System') }}</span></td>
                                <td class="is-number">{{ number_format($classification->products_count) }}</td>
                                <td>
                                    <div class="taxonomy-row-actions">
                                        <span class="taxonomy-status {{ $classification->is_active ? 'is-active' : 'is-inactive' }}"><i class="bi {{ $classification->is_active ? 'bi-check2' : 'bi-dash' }}"></i>{{ $classification->is_active ? 'Active' : 'Inactive' }}</span>
                                        @if($manual)
                                            <button type="button" class="taxonomy-outline-action" data-editor-toggle="classification-{{ $classification->id }}"><i class="bi bi-pencil"></i>Edit</button>
                                            @if(!$classification->children_count && !$classification->products_count)
                                                <form method="POST" action="{{ route('products.taxonomy.classifications.destroy',$classification) }}">@csrf @method('DELETE')<button class="taxonomy-delete-action" onclick="return confirm('Delete this classification?')"><i class="bi bi-trash3"></i>Delete</button></form>
                                            @endif
                                        @else
                                            <span class="taxonomy-locked" title="System classifications are managed by the registry"><i class="bi bi-lock"></i>Registry</span>
                                        @endif
                                    </div>
                                    @if($manual)
                                        <form id="classification-{{ $classification->id }}" method="POST" action="{{ route('products.taxonomy.classifications.update',$classification) }}" class="taxonomy-inline-editor" hidden>
                                            @csrf @method('PUT')
                                            <input name="name" value="{{ $classification->name }}" required maxlength="255">
                                            <label class="taxonomy-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($classification->is_active)> Active</label>
                                            <button type="submit" class="taxonomy-primary-small">Save</button><button type="button" class="taxonomy-link-button" data-editor-toggle="classification-{{ $classification->id }}">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="taxonomy-empty"><i class="bi bi-folder2-open"></i><strong>No classifications yet</strong><span>Add the first classification using the form above.</span></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="taxonomy-directory-grid">
            @foreach([['Publishers',$publishers,'publisher','bi-bank','e.g. Hachette'],['Brands',$brands,'brand','bi-tag','e.g. Faber-Castell']] as [$title,$records,$kind,$icon,$placeholder])
                <section class="taxonomy-panel taxonomy-directory" data-directory>
                    <div class="taxonomy-panel-heading"><i class="bi {{ $icon }}"></i><h2>{{ $title }}</h2><span class="taxonomy-heading-count">{{ number_format($records->count()) }}</span></div>
                    <form method="POST" action="{{ route('products.taxonomy.'.$kind.'s.store') }}" class="taxonomy-directory-add">@csrf<input name="name" required maxlength="255" aria-label="New {{ $kind }} name" placeholder="Add new {{ $kind }} ({{ $placeholder }})"><button type="submit" class="taxonomy-primary-action"><i class="bi bi-plus-lg"></i><span>Add</span></button></form>
                    @if($records->isNotEmpty())<div class="taxonomy-directory-search"><i class="bi bi-search"></i><input type="search" aria-label="Search {{ strtolower($title) }}" placeholder="Search {{ strtolower($title) }}" data-directory-search></div>@endif
                    <div class="taxonomy-directory-list" data-directory-list>
                        @forelse($records as $record)
                            <article class="taxonomy-directory-row" data-directory-row data-search-text="{{ mb_strtolower($record->name) }}">
                                <div><strong>{{ $record->name }}</strong><span>{{ number_format($record->products_count) }} {{ Str::plural('product',$record->products_count) }}</span></div>
                                <div class="taxonomy-row-actions"><span class="taxonomy-status {{ $record->is_active ? 'is-active' : 'is-inactive' }}">{{ $record->is_active ? 'Active' : 'Inactive' }}</span><button type="button" class="taxonomy-outline-action" data-editor-toggle="{{ $kind }}-{{ $record->id }}"><i class="bi bi-pencil"></i>Edit</button>@if(!$record->products_count)<form method="POST" action="{{ route('products.taxonomy.'.$kind.'s.destroy',$record) }}">@csrf @method('DELETE')<button class="taxonomy-delete-action" onclick="return confirm('Delete this {{ $kind }}?')"><i class="bi bi-trash3"></i></button></form>@endif</div>
                                <form id="{{ $kind }}-{{ $record->id }}" method="POST" action="{{ route('products.taxonomy.'.$kind.'s.update',$record) }}" class="taxonomy-inline-editor taxonomy-directory-editor" hidden>@csrf @method('PUT')<input name="name" value="{{ $record->name }}" required maxlength="255"><label class="taxonomy-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($record->is_active)> Active</label><button type="submit" class="taxonomy-primary-small">Save</button><button type="button" class="taxonomy-link-button" data-editor-toggle="{{ $kind }}-{{ $record->id }}">Cancel</button></form>
                            </article>
                        @empty
                            <div class="taxonomy-empty"><i class="bi {{ $icon }}"></i><strong>No {{ strtolower($title) }} yet</strong><span>Add one above to make it available on product forms.</span></div>
                        @endforelse
                    </div>
                    <div class="taxonomy-no-results" data-directory-empty hidden>No matching {{ strtolower($title) }}.</div>
                </section>
            @endforeach
        </div>
    </div>
</div>

<style>
:root{--tx-burgundy:#8a0f2d;--tx-burgundy-dark:#65091f;--tx-ink:#22252b;--tx-muted:#69717d;--tx-line:#d8dde3;--tx-soft:#f3f5f7;--tx-page:#f7f8fa;--tx-success:#28643a;--tx-success-bg:#e2f2df;--tx-danger:#a5122f}
.taxonomy-page{min-height:100vh;background:var(--tx-page);color:var(--tx-ink);padding:32px 20px 56px;font-family:Inter,"Segoe UI",sans-serif}.taxonomy-shell{max-width:1480px;margin:0 auto}.taxonomy-page-header{display:flex;align-items:flex-start;justify-content:space-between;gap:24px;margin-bottom:24px}.taxonomy-page-header h1{margin:0;color:#4f0a20;font-family:Georgia,"Times New Roman",serif;font-size:clamp(2rem,3.2vw,3rem);font-weight:700;letter-spacing:-.025em}.taxonomy-page-header p{max-width:780px;margin:8px 0 0;color:var(--tx-muted);font-size:.96rem;line-height:1.55}.taxonomy-back{display:inline-flex;align-items:center;gap:9px;min-height:42px;padding:0 15px;border:1px solid var(--tx-burgundy);border-radius:5px;background:#fff;color:var(--tx-burgundy);font-size:.84rem;font-weight:700;text-decoration:none;white-space:nowrap}.taxonomy-back:hover{background:var(--tx-burgundy);color:#fff}.taxonomy-panel{overflow:hidden;border:1px solid var(--tx-line);border-radius:7px;background:#fff;box-shadow:0 8px 24px rgba(24,31,42,.045)}.taxonomy-panel+.taxonomy-panel{margin-top:20px}.taxonomy-panel-heading{display:flex;align-items:center;gap:11px;min-height:44px;padding:0 16px;border-bottom:1px solid var(--tx-line);background:linear-gradient(180deg,#fafbfc,#f0f2f4)}.taxonomy-panel-heading>i{color:var(--tx-burgundy);font-size:1.05rem}.taxonomy-panel-heading h2{margin:0;font-family:Georgia,"Times New Roman",serif;font-size:1.16rem;font-weight:700;color:#27242a}.taxonomy-heading-count{margin-left:auto;color:var(--tx-muted);font-size:.74rem;font-weight:700}.taxonomy-create-panel{margin-bottom:20px}.taxonomy-create-grid{display:grid;grid-template-columns:minmax(180px,.85fr) minmax(240px,1.05fr) minmax(280px,1.5fr) auto;gap:16px;align-items:end;padding:16px}.taxonomy-create-grid label,.taxonomy-inline-editor label{min-width:0}.taxonomy-create-grid label>span{display:block;margin-bottom:6px;color:#343943;font-size:.74rem;font-weight:750}.taxonomy-create-grid input,.taxonomy-create-grid select,.taxonomy-directory-add input,.taxonomy-directory-search input,.taxonomy-inline-editor input{width:100%;height:39px;border:1px solid #bcc4cd;border-radius:4px;background:#fff;color:var(--tx-ink);padding:0 12px;font-size:.85rem;outline:0}.taxonomy-create-grid input:focus,.taxonomy-create-grid select:focus,.taxonomy-directory-add input:focus,.taxonomy-directory-search input:focus,.taxonomy-inline-editor input:focus{border-color:var(--tx-burgundy);box-shadow:0 0 0 3px rgba(138,15,45,.1)}.taxonomy-help{margin:0;padding:0 16px 15px;color:var(--tx-muted);font-size:.75rem}.taxonomy-primary-action{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:39px;padding:0 21px;border:0;border-radius:4px;background:var(--tx-burgundy);color:#fff;font-size:.82rem;font-weight:800}.taxonomy-primary-action:hover{background:var(--tx-burgundy-dark)}.taxonomy-table-scroll{overflow:auto}.taxonomy-table{width:100%;min-width:980px;border-collapse:collapse}.taxonomy-table th{padding:10px 14px;border-bottom:1px solid var(--tx-line);background:#f8f9fa;color:#353a43;font-size:.72rem;font-weight:800;text-align:left;white-space:nowrap}.taxonomy-table td{padding:10px 14px;border-bottom:1px solid #e6e9ed;font-size:.81rem;vertical-align:middle}.taxonomy-table tbody tr:last-child td{border-bottom:0}.taxonomy-table tbody tr:hover{background:#fbfbfc}.taxonomy-table td strong{display:block;font-size:.84rem}.taxonomy-table td small{display:block;margin-top:2px;color:#8a929d;font-size:.67rem}.taxonomy-table .is-number{text-align:right;font-variant-numeric:tabular-nums}.taxonomy-scope{display:inline-flex;align-items:center;gap:7px;text-transform:capitalize}.taxonomy-scope i{color:var(--tx-burgundy)}.taxonomy-source{font-size:.7rem;font-weight:750;color:#59616d}.taxonomy-source.is-manual{color:#204f78}.taxonomy-status{display:inline-flex;align-items:center;gap:4px;min-height:24px;padding:0 8px;border-radius:4px;font-size:.69rem;font-weight:750;white-space:nowrap}.taxonomy-status.is-active{background:var(--tx-success-bg);color:var(--tx-success)}.taxonomy-status.is-inactive{background:#eceff2;color:#666e78}.taxonomy-row-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}.taxonomy-row-actions form{margin:0}.taxonomy-outline-action,.taxonomy-delete-action,.taxonomy-primary-small,.taxonomy-link-button{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:28px;padding:0 9px;border-radius:4px;background:#fff;font-size:.7rem;font-weight:750}.taxonomy-outline-action{border:1px solid #bcc4cd;color:#343943}.taxonomy-outline-action:hover{border-color:var(--tx-burgundy);color:var(--tx-burgundy)}.taxonomy-delete-action{border:1px solid #d8919f;color:var(--tx-danger)}.taxonomy-delete-action:hover{background:#fff1f3}.taxonomy-locked{display:inline-flex;align-items:center;gap:5px;color:#7a828d;font-size:.69rem}.taxonomy-inline-editor{display:flex;align-items:center;gap:8px;margin-top:9px;padding:9px;border:1px solid #d7dce2;border-radius:5px;background:#f8f9fa}.taxonomy-inline-editor[hidden]{display:none}.taxonomy-inline-editor input{min-width:180px}.taxonomy-check{display:flex;align-items:center;gap:5px;color:#4e5660;font-size:.7rem;white-space:nowrap}.taxonomy-check input{width:14px;height:14px;min-width:14px}.taxonomy-primary-small{border:1px solid var(--tx-burgundy);background:var(--tx-burgundy);color:#fff}.taxonomy-link-button{border:0;background:transparent;color:#616a75}.taxonomy-directory-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:28px}.taxonomy-directory{margin:0!important}.taxonomy-directory-add{display:grid;grid-template-columns:1fr auto;gap:10px;padding:16px;border-bottom:1px solid #e5e8ec}.taxonomy-directory-search{position:relative;padding:12px 16px;background:#fafbfc;border-bottom:1px solid #e5e8ec}.taxonomy-directory-search i{position:absolute;left:28px;top:50%;transform:translateY(-50%);color:#8a929c}.taxonomy-directory-search input{height:36px;padding-left:35px}.taxonomy-directory-list{max-height:440px;overflow:auto}.taxonomy-directory-row{display:grid;grid-template-columns:minmax(180px,1fr) auto;gap:12px;align-items:center;padding:11px 16px;border-bottom:1px solid #e5e8ec}.taxonomy-directory-row>div:first-child strong{display:block;font-size:.82rem}.taxonomy-directory-row>div:first-child span{display:block;margin-top:2px;color:var(--tx-muted);font-size:.68rem}.taxonomy-directory-editor{grid-column:1/-1;margin:0}.taxonomy-empty{display:flex;min-height:150px;flex-direction:column;align-items:center;justify-content:center;gap:7px;padding:28px;color:#808893;text-align:center}.taxonomy-empty i{color:#a8afb8;font-size:1.7rem}.taxonomy-empty strong{color:#4f5660;font-size:.86rem}.taxonomy-empty span{font-size:.73rem}.taxonomy-no-results{padding:28px;color:var(--tx-muted);font-size:.8rem;text-align:center}.taxonomy-notice{display:flex;align-items:flex-start;gap:10px;margin-bottom:18px;padding:12px 14px;border:1px solid;border-radius:5px;font-size:.8rem}.taxonomy-notice.is-success{border-color:#a9d3ad;background:#edf8ee;color:#245b30}.taxonomy-notice.is-error{border-color:#e0a4af;background:#fff1f3;color:#8c1730}.taxonomy-notice ul{margin:5px 0 0;padding-left:18px}
@media(max-width:1000px){.taxonomy-create-grid{grid-template-columns:1fr 1fr}.taxonomy-primary-action{width:100%}.taxonomy-directory-grid{grid-template-columns:1fr}.taxonomy-directory-list{max-height:360px}}
@media(max-width:680px){.taxonomy-page{padding:22px 12px 40px}.taxonomy-page-header{flex-direction:column}.taxonomy-back{width:100%;justify-content:center}.taxonomy-create-grid{grid-template-columns:1fr;padding:14px}.taxonomy-panel-heading{padding:0 13px}.taxonomy-directory-add{grid-template-columns:1fr}.taxonomy-directory-row{grid-template-columns:1fr}.taxonomy-row-actions{justify-content:flex-start}.taxonomy-inline-editor{align-items:stretch;flex-direction:column}.taxonomy-inline-editor input{min-width:0}.taxonomy-table th,.taxonomy-table td{padding:9px 11px}}
@media(prefers-reduced-motion:no-preference){.taxonomy-back,.taxonomy-primary-action,.taxonomy-outline-action,.taxonomy-delete-action{transition:background-color .16s ease,border-color .16s ease,color .16s ease,transform .16s ease}.taxonomy-primary-action:hover{transform:translateY(-1px)}}
</style>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    document.querySelectorAll('[data-editor-toggle]').forEach(button=>button.addEventListener('click',()=>{
        const editor=document.getElementById(button.dataset.editorToggle);if(!editor)return;
        editor.hidden=!editor.hidden;if(!editor.hidden)editor.querySelector('input:not([type="hidden"]):not([type="checkbox"])')?.focus();
    }));
    document.querySelectorAll('[data-directory]').forEach(directory=>{
        const search=directory.querySelector('[data-directory-search]');if(!search)return;
        const rows=[...directory.querySelectorAll('[data-directory-row]')];const empty=directory.querySelector('[data-directory-empty]');
        search.addEventListener('input',()=>{const term=search.value.trim().toLocaleLowerCase();let visible=0;rows.forEach(row=>{const show=!term||row.dataset.searchText.includes(term);row.hidden=!show;if(show)visible++;});empty.hidden=visible!==0;});
    });
});
</script>
@endsection
