@extends('layouts.app')

@section('content')
<div class="reports-shell"><div class="container py-5" style="max-width:1500px">
    <div class="reports-header mb-4">
        <div><div class="reports-kicker">BOOK INVENTORY</div><h1 class="reports-title">Book Collections</h1><p class="reports-copy">Combine books into one scannable product while keeping component stock accurate.</p></div>
        <div class="header-actions"><a href="{{ route('books.index') }}" class="reports-back">Book Registry</a><button class="action-btn btn-emerald-glass px-4 py-2" type="button" onclick="openEditor()">+ New Collection</button></div>
    </div>
    @if(session('success'))<div class="alert custom-alert-emerald">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row g-4">
        <div class="col-xl-7">
            <form class="mb-3"><input class="inv-input" name="search" value="{{ request('search') }}" placeholder="Search collection name or code…"></form>
            <div class="report-section-card p-0 overflow-hidden"><div class="table-responsive"><table class="report-table mb-0"><thead><tr><th>Code</th><th>Collection</th><th>Books</th><th class="text-end">Sale</th><th class="text-end">Purchase</th><th class="text-center">Available</th><th></th></tr></thead><tbody>
            @forelse($collections as $collection)<tr><td><code>{{ $collection->code }}</code></td><td><strong>{{ $collection->name }}</strong></td><td>{{ $collection->items->sum('quantity') }}</td><td class="text-end">{{ number_format($collection->sale_price,3) }}</td><td class="text-end">{{ number_format($collection->purchase_price,3) }}</td><td class="text-center">{{ $collection->quantity }}</td><td class="text-nowrap"><a class="crud-icon-action" href="{{ route('book-collections.index',['edit'=>$collection->id]) }}" title="Edit"><i class="bi bi-pencil"></i></a><form class="d-inline" method="POST" action="{{ route('book-collections.destroy',$collection) }}">@csrf @method('DELETE')<button class="crud-icon-action border-0 bg-transparent text-danger" onclick="return confirm('Delete this collection?')"><i class="bi bi-trash"></i></button></form></td></tr>
            @empty<tr><td colspan="7" class="text-center py-5">No book collections yet.</td></tr>@endforelse
            </tbody></table></div></div><div class="mt-3">{{ $collections->links() }}</div>
        </div>
        <div class="col-xl-5" id="collectionEditor" @if(!$editing && !$errors->any()) style="display:none" @endif>
            <form method="POST" action="{{ $editing ? route('book-collections.update',$editing) : route('book-collections.store') }}" class="report-section-card p-4 position-sticky" style="top:1rem">
                @csrf @if($editing) @method('PUT') @endif
                <div class="d-flex justify-content-between align-items-start mb-4"><div><h2 class="reports-import-title">{{ $editing ? 'Edit Collection' : 'New Collection' }}</h2><p class="reports-copy mb-0">Add at least two component books.</p></div><button type="button" class="collection-close" onclick="closeEditor()" aria-label="Close">×</button></div>
                <label class="field-label mb-2">Collection Name</label><input class="inv-input mb-3" name="name" required value="{{ old('name',$editing?->name) }}">
                <label class="field-label mb-2">Collection Code</label><div class="d-flex gap-2 mb-3"><input id="collectionCode" class="inv-input" name="code" required value="{{ old('code',$editing?->code) }}"><button type="button" id="generateCode" class="action-btn btn-primary-glass">Generate</button></div>
                <label class="field-label mb-2" for="bookBarcode">Scan Book Barcode</label>
                <div class="barcode-entry mb-2"><i class="bi bi-upc-scan" aria-hidden="true"></i><input id="bookBarcode" class="inv-input" inputmode="numeric" autocomplete="off" placeholder="Scan the book barcode…" data-barcode-input data-barcode-scan-target><button type="button" id="addBarcode" class="action-btn btn-primary-glass">Add</button></div>
                <div id="barcodeStatus" class="barcode-status mb-3" aria-live="polite">Ready for barcode scanner.</div>
                <div id="componentRows"></div>
                <div class="collection-totals mt-3"><div><span>Collection sale price</span><strong id="saleTotal">0.000</strong></div><div><span>Collection purchase price</span><strong id="purchaseTotal">0.000</strong></div><div><span>Available collections</span><strong id="availableTotal">0</strong></div></div>
                <p class="collection-note mt-3 mb-4"><i class="bi bi-info-circle"></i> Selling or purchasing one collection updates every component book.</p>
                <div class="row g-3 mb-4">@include('products.partials.unified-metadata-fields')</div>
                <button class="action-btn btn-emerald-glass w-100 py-3">Save Collection</button>
            </form>
        </div>
    </div>
</div></div>
@can('create-inventory-items')
<div class="modal fade" id="createCollectionBookModal" tabindex="-1" aria-labelledby="createCollectionBookTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="createCollectionBookTitle">Create Missing Book</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <p class="text-muted small">This barcode is not in the catalog. Create the book and it will be added to this collection automatically.</p>
            <div id="createCollectionBookError" class="alert alert-danger d-none"></div>
            <div class="row g-3">
                <div class="col-12"><label class="field-label" for="newBookCode">Barcode</label><input id="newBookCode" class="inv-input" data-barcode-input readonly></div>
                <div class="col-12"><label class="field-label" for="newBookTitle">Book Title</label><input id="newBookTitle" class="inv-input" autocomplete="off"></div>
                <div class="col-12"><label class="field-label" for="newBookSubcategory">Book Subcategory</label><select id="newBookSubcategory" class="inv-input"><option value="">No subcategory</option>@foreach($bookSubcategories as $subcategory)<option value="{{ $subcategory->id }}">{{ $subcategory->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="field-label" for="newBookSalePrice">Sale Price</label><input id="newBookSalePrice" class="inv-input" type="number" min="0" step="0.001"></div>
                <div class="col-md-6"><label class="field-label" for="newBookPurchasePrice">Purchase Price</label><input id="newBookPurchasePrice" class="inv-input" type="number" min="0" step="0.001"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" id="createCollectionBookSubmit" class="action-btn btn-emerald-glass">Create Book & Add</button></div>
    </div></div>
</div>
@endcan
<style>
.reports-shell .inv-input{display:block;width:100%;min-height:46px;padding:10px 13px;border:1px solid #cfd5dd;border-radius:3px;background:#fff;color:#20242c;box-shadow:none}.reports-shell .inv-input:focus{border-color:#7d102c;box-shadow:0 0 0 3px rgba(125,16,44,.1);outline:0}.reports-shell .report-section-card{background:#fff;color:#20242c;border:1px solid #e0e4e9;border-radius:4px;box-shadow:0 12px 30px rgba(28,35,45,.07)}.reports-shell .report-table{width:100%;border-collapse:collapse;color:#20242c}.reports-shell .report-table th{padding:13px 12px;background:#f7f8fa;color:#56606d;font-size:.72rem;letter-spacing:.03em;white-space:nowrap}.reports-shell .report-table td{padding:14px 12px;border-top:1px solid #e6e9ed;vertical-align:middle}.reports-shell .reports-back{display:inline-flex;align-items:center;min-height:42px;padding:0 15px;border:1px solid #cfd5dd;border-radius:3px;background:#fff;color:#303741;text-decoration:none}.barcode-entry{display:grid;grid-template-columns:42px minmax(0,1fr) auto;align-items:center}.barcode-entry>i{display:grid;place-items:center;height:46px;border:1px solid #cfd5dd;border-right:0;color:#7d102c}.barcode-entry .inv-input{border-radius:0}.barcode-entry .action-btn{height:46px;border-radius:0 3px 3px 0}.barcode-status{min-height:20px;font-size:.78rem;color:#718096}.barcode-status.is-error{color:#b42318}.barcode-status.is-success{color:#16794b}.collection-close{width:38px;height:38px;border:0;background:transparent;color:#343a43;font-size:2rem;line-height:1}.collection-row{display:grid;grid-template-columns:minmax(0,1fr) 80px 42px;gap:10px;align-items:center;padding:12px 0;border-bottom:1px solid #e6e9ed}.collection-row small{display:block;color:#718096}.collection-totals{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.collection-totals div{padding:12px;border:1px solid #e0e4e9;border-radius:4px;background:#f8f9fb}.collection-totals span{display:block;min-height:34px;font-size:.7rem;color:#718096}.collection-totals strong{font-size:1rem;color:#7d102c}.collection-note{padding:12px;border:1px solid #f2d599;border-radius:4px;background:#fff8e9;color:#875d0a}
@media(max-width:1199px){#collectionEditor form{position:static!important}.reports-shell .reports-header{align-items:flex-start}}
@media(max-width:700px){.reports-shell .container{padding:24px 14px!important}.reports-shell .reports-title{font-size:2rem}.reports-shell .reports-header,.reports-shell .header-actions{display:flex;flex-direction:column;align-items:stretch!important;width:100%;gap:10px}.reports-shell .header-actions .action-btn,.reports-shell .reports-back{justify-content:center;width:100%}.collection-totals{grid-template-columns:1fr}.collection-totals span{min-height:0}.collection-row{grid-template-columns:minmax(0,1fr) 70px 40px}.reports-shell .report-table th,.reports-shell .report-table td{padding:11px 9px}}
</style>
<script>
const booksDB={{ Illuminate\Support\Js::from($bookScannerData) }};
const initialItems=@json(old('items', $editing?->items->map(fn($i)=>['book_id'=>$i->book_id,'quantity'=>$i->quantity])->values()->all() ?? []));
const rows=document.getElementById('componentRows'), barcodeInput=document.getElementById('bookBarcode'), barcodeStatus=document.getElementById('barcodeStatus');
const createBookModalElement=document.getElementById('createCollectionBookModal'), createBookModal=createBookModalElement?new bootstrap.Modal(createBookModalElement,{focus:false}):null;
const newBookCode=document.getElementById('newBookCode'),newBookTitle=document.getElementById('newBookTitle'),newBookSubcategory=document.getElementById('newBookSubcategory'),newBookSalePrice=document.getElementById('newBookSalePrice'),newBookPurchasePrice=document.getElementById('newBookPurchasePrice'),createBookError=document.getElementById('createCollectionBookError'),createBookSubmit=document.getElementById('createCollectionBookSubmit');
function openEditor(){document.getElementById('collectionEditor').style.display='block';document.getElementById('collectionEditor').scrollIntoView({behavior:'smooth'});setTimeout(()=>barcodeInput.focus(),350)}function closeEditor(){location.href=@json(route('book-collections.index'));}
function setBarcodeStatus(message,type=''){barcodeStatus.textContent=message;barcodeStatus.className=`barcode-status mb-3 ${type?`is-${type}`:''}`;}
function addBook(id,qty=1){const book=booksDB.find(item=>String(item.id)===String(id));if(!book)return false;if(rows.querySelector(`[data-id="${id}"]`)){setBarcodeStatus(`${book.title} is already in this collection.`,'error');return false}const row=document.createElement('div');row.className='collection-row';row.dataset.id=id;row.dataset.sale=book.sale;row.dataset.purchase=book.purchase;row.dataset.stock=book.stock;row.innerHTML=`<div><strong>${book.title}</strong><small>${book.code||'No code'} · Stock ${book.stock}</small></div><input class="inv-input component-qty" type="number" min="1" name="items[${id}][quantity]" value="${qty}"><input type="hidden" name="items[${id}][book_id]" value="${id}"><button type="button" class="crud-icon-action border-0 bg-transparent text-danger" aria-label="Remove ${book.title}"><i class="bi bi-trash"></i></button>`;row.querySelector('button').onclick=()=>{row.remove();recalc();barcodeInput.focus()};row.querySelector('.component-qty').oninput=recalc;rows.appendChild(row);recalc();return true;}
function recalc(){let sale=0,purchase=0,available=null;rows.querySelectorAll('.collection-row').forEach(r=>{const q=Math.max(Number(r.querySelector('.component-qty').value)||1,1);sale+=q*Number(r.dataset.sale);purchase+=q*Number(r.dataset.purchase);const n=Math.floor(Number(r.dataset.stock)/q);available=available===null?n:Math.min(available,n)});saleTotal.textContent=sale.toFixed(3);purchaseTotal.textContent=purchase.toFixed(3);availableTotal.textContent=available??0;}
function normalizeBarcode(value){return String(value||'').replace(/[\u0000-\u001f\u007f\s]+/g,'').toUpperCase()}
function barcodeMatches(scanned,stored){if(scanned===stored)return true;return /^\d{8,14}$/.test(stored)&&scanned.endsWith(stored)}
function openCreateBookModal(code){if(!createBookModal){setBarcodeStatus('Book barcode not found. Your account cannot create books.','error');barcodeInput.select();return}newBookCode.value=code;newBookTitle.value='';newBookSubcategory.value='';newBookSalePrice.value='';newBookPurchasePrice.value='';createBookError.classList.add('d-none');createBookError.textContent='';createBookModal.show()}
function addScannedBarcode({silentIfIncomplete=false}={}){const code=normalizeBarcode(barcodeInput.value);if(!code){if(!silentIfIncomplete)setBarcodeStatus('Scan or enter a book barcode.','error');barcodeInput.focus();return false}const matches=booksDB.filter(book=>barcodeMatches(code,normalizeBarcode(book.code)));if(matches.length!==1){if(!silentIfIncomplete){if(matches.length){setBarcodeStatus('This barcode matches more than one book.','error');barcodeInput.select()}else{setBarcodeStatus('Book barcode not found. Create the missing book.','error');openCreateBookModal(code)}}return false}if(addBook(matches[0].id)){barcodeInput.value='';setBarcodeStatus(`${matches[0].title} added.`,'success')}barcodeInput.focus();return true}
barcodeInput.addEventListener('input',()=>setBarcodeStatus('Press Enter or click Add to check the book barcode.'));
barcodeInput.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();addScannedBarcode()}});
document.getElementById('addBarcode').onclick=()=>addScannedBarcode();initialItems.forEach(i=>addBook(i.book_id,i.quantity));
createBookModalElement?.addEventListener('shown.bs.modal',()=>setTimeout(()=>newBookTitle.focus(),100));
createBookModalElement?.addEventListener('hidden.bs.modal',()=>barcodeInput.focus());
createBookSubmit?.addEventListener('click',async()=>{const title=newBookTitle.value.trim();if(!title){createBookError.textContent='Book title is required.';createBookError.classList.remove('d-none');newBookTitle.focus();return}createBookSubmit.disabled=true;createBookError.classList.add('d-none');try{const response=await fetch(@json(route('inventory.create-missing-product')),{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token()),Accept:'application/json'},body:JSON.stringify({type:'book',code:newBookCode.value,name:title,subcategory_id:newBookSubcategory.value||null,sale_price:newBookSalePrice.value||null,purchase_price:newBookPurchasePrice.value||null})});const data=await response.json();if(!response.ok)throw new Error(Object.values(data.errors||{}).flat()[0]||data.message||'Unable to create the book.');const book={id:data.id,title:data.name,code:data.code||'',sale:Number(data.sale_price||0),purchase:Number(data.purchase_price||0),stock:Number(data.remaining_stock||0)};booksDB.push(book);createBookModal.hide();barcodeInput.value='';addBook(book.id);setBarcodeStatus(`${book.title} created and added.`,'success')}catch(error){createBookError.textContent=error.message||'Unable to create the book.';createBookError.classList.remove('d-none')}finally{createBookSubmit.disabled=false}});
document.getElementById('generateCode').onclick=async()=>{const r=await fetch(@json(route('book-collections.generate-code')),{headers:{Accept:'application/json'}});collectionCode.value=(await r.json()).code};
</script>
@endsection
