<?php

namespace App\Http\Controllers;

use App\Jobs\RebuildInventoryCosting;
use App\Models\Book;
use App\Models\BookCollection;
use App\Models\BookList;
use App\Models\BookSubcategory;
use App\Models\CashboxTransaction;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\InventorySession;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\OutOfStockAlert;
use App\Models\ProductUnit;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\SupplierDiscountAdjustment;
use App\Services\ReceiptPrinterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceController extends Controller
{
    private const TRANSACTION_ATTEMPTS = 5;

    private function deletableInvoicesQuery()
    {
        $query = Invoice::query();

        if (Auth::user()->role !== 'admin') {
            $query->whereIn('invoice_type', ['sale', 'sale_return'])
                ->where('user_id', Auth::id());
        }

        return $query;
    }

    public function bulkPay(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array|min:1|max:500',
            'invoice_ids.*' => 'required|integer|distinct',
        ]);

        $updated = DB::transaction(function () use ($request, $validated) {
            $invoices = $this->deletableInvoicesQuery()
                ->whereKey($validated['invoice_ids'])->orderBy('id')->lockForUpdate()->get();

            abort_unless($invoices->count() === count($validated['invoice_ids']), 403);

            $updated = 0;
            foreach ($invoices as $invoice) {
                // Repeated submissions must not create duplicate payments or undo credits.
                if (round((float) $invoice->total - (float) $invoice->paid, 3) <= 0) {
                    continue;
                }

                $this->ensurePurchaseInvoiceIsNotAdjustmentLocked($invoice);
                $invoice->update([
                    'paid' => $invoice->total,
                    'remaining' => 0,
                    'payment_type' => 'cash',
                ]);
                $this->processCashTransaction($request, $invoice, $invoice->paid, $invoice->exchange_rate);
                $updated++;
            }

            return $updated;
        }, self::TRANSACTION_ATTEMPTS);

        return response()->json([
            'message' => $updated.' invoice(s) paid in full. '.(count($validated['invoice_ids']) - $updated).' already settled.',
        ]);
    }

    // ---------------- INDEX ----------------
    public function index(Request $request)
    {
        $filterKeys = [
            'invoice_number',
            'type',
            'from_date',
            'to_date',
            'payment_status',
            'customer_id',
            'supplier_id',
            'product_search',
        ];
        $filterSessionKey = 'invoices.index.filters';

        if ($request->boolean('reset_filters')) {
            $request->session()->forget($filterSessionKey);

            return redirect()->route('invoices.index');
        }

        if ($request->hasAny($filterKeys)) {
            $filters = collect($request->only($filterKeys))
                ->reject(fn ($value) => $value === null || $value === '')
                ->all();

            $request->session()->put($filterSessionKey, $filters);
        } elseif ($request->session()->has($filterSessionKey)) {
            $filters = $request->session()->get($filterSessionKey, []);

            if ($filters !== []) {
                return redirect()->route('invoices.index', $filters);
            }
        }

        $invoiceRelations = ['customer', 'supplier', 'items.actualItem'];
        if ($this->businessPartnersReady()) {
            $invoiceRelations = ['customer.partnerLink.partner', 'supplier.partnerLink.partner', 'items.actualItem'];
        }

        $query = $this->deletableInvoicesQuery()->with($invoiceRelations);
        $productSearch = trim((string) $request->input('product_search', ''));
        $productSearchMatches = $this->invoiceProductSearchMatches($productSearch);

        if ($request->filled('invoice_number')) {
            $query->whereKey($request->integer('invoice_number'));
        }

        // 🔐 Role filtering
        if (auth::user()->role !== 'admin') {
            $query->whereIn('invoice_type', ['sale', 'sale_return'])
                ->where('user_id', auth::id());
        }

        // ✅ Filter by type
        if ($request->filled('type')) {
            $query->where('invoice_type', $request->type);
        }

        // ✅ Filter by date
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // ✅ Filter by payment status
        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'paid') {
                $query->where('remaining', 0);
            } elseif ($request->payment_status === 'unpaid') {
                $query->where('paid', 0);
            } elseif ($request->payment_status === 'partial') {
                $query->where('paid', '>', 0)
                    ->where('remaining', '>', 0);
            }
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        if ($productSearch !== '') {
            $query->whereHas('items', function ($itemQuery) use ($productSearchMatches) {
                $itemQuery->where(function ($inner) use ($productSearchMatches) {
                    $hasMatches = false;

                    foreach (['book', 'stationery'] as $type) {
                        $ids = $productSearchMatches[$type] ?? [];

                        if ($ids === []) {
                            continue;
                        }

                        $hasMatches = true;
                        $inner->orWhere(function ($branch) use ($type, $ids) {
                            $branch->where('item_type', $type)
                                ->whereIn('item_id', $ids);
                        });
                    }

                    if (! $hasMatches) {
                        $inner->whereRaw('1 = 0');
                    }
                });
            });
        }

        // Bound invoice and item hydration to the current page; avoid a full-table count.
        $invoices = $query->latest('id')->simplePaginate(25)->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
            'customers' => $this->invoiceCustomerFilterOptions('customer'),
            'employeeCustomers' => $this->invoiceCustomerFilterOptions('employee'),
            'suppliers' => $this->invoiceSupplierFilterOptions(),
            'productSearchMatches' => $productSearchMatches,
        ]);
    }

    private function invoiceProductSearchMatches(string $search): array
    {
        $tokens = $this->tokenizeProductSearch($search);

        if ($tokens === []) {
            return [
                'book' => [],
                'stationery' => [],
            ];
        }

        $booksQuery = Book::query()->select(['id', 'title', 'code', 'school_names', 'grade_names']);
        $this->applyBookProductSearchConstraints($booksQuery, $tokens);

        $stationeriesQuery = Stationery::query()->select(['id', 'name', 'code']);
        $this->applyProductSearchConstraints($stationeriesQuery, 'name', $tokens);

        return [
            'book' => $booksQuery->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'stationery' => $stationeriesQuery->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ];
    }

    // ---------------- CREATE ----------------
    public function create(Request $request)
    {
        $inventoryDraft = [];
        $inventorySession = null;
        $prefillSupplierId = old('supplier_id');
        $preferredInvoiceType = old('invoice_type');
        $preferredCustomerId = old('customer_id');
        $isDailySale = $request->boolean('daily_sale');
        $dailySaleDate = $isDailySale
            ? ($request->input('daily_sale_date') ?: now()->toDateString())
            : null;
        $inventoryDraftMessage = null;
        $inventorySessionId = $request->integer('inventory_session_id');
        $stockAdjustmentDraftToken = trim((string) $request->query('stock_adjustment_draft', ''));
        $invoiceBackUrl = $this->validatedInvoicePrintBackUrl($request);

        if (! $isDailySale && $request->input('invoice_type') === 'sale' && $request->filled('customer_id')) {
            $preferredInvoiceType = 'sale';
            $preferredCustomerId = $request->integer('customer_id');
        }

        if ($isDailySale) {
            $preferredInvoiceType = 'sale';
            $preferredCustomerId = $request->integer('customer_id');
        }

        if (Auth::user()->role !== 'admin' && blank($preferredInvoiceType)) {
            $preferredInvoiceType = 'sale';
        }

        if (Auth::user()->role !== 'admin' && blank($preferredCustomerId)) {
            $preferredCustomerId = Customer::query()
                ->where('name', 'Cash Customer')
                ->where('is_system', true)
                ->value('id');

            if (! $preferredCustomerId) {
                $preferredCustomerId = Customer::query()
                    ->where('name', 'Cash Customer')
                    ->value('id');
            }

            if (! $preferredCustomerId) {
                $preferredCustomerId = Customer::query()
                    ->where('is_system', true)
                    ->orderBy('name')
                    ->value('id');
            }
        }

        if ($inventorySessionId) {
            abort_unless(Auth::user()->role === 'admin', 403);

            $inventorySession = \App\Models\InventorySession::with(['items', 'supplier'])->findOrFail($inventorySessionId);

            abort_unless(
                in_array($inventorySession->source, ['excel_import', 'manual_count', 'supplier_delivery'], true) && $inventorySession->status === 'approved',
                422
            );

            $inventoryDraft = $this->buildInventoryDraftFromSession($inventorySession);

            if ($inventorySession->source === 'supplier_delivery') {
                $prefillSupplierId = $inventorySession->supplier_id;
                $preferredInvoiceType = 'purchase';
                $inventoryDraftMessage = 'Verified supplier delivery detected. This purchase invoice is prefilled from the checked delivery quantities. Review prices, paid amount, and save the final purchase invoice.';
            } else {
                $inventoryDraftMessage = 'Approved inventory session detected. This purchase invoice is prefilled from the verified quantities. Complete the supplier and pricing details before saving.';
            }
        }

        if ($stockAdjustmentDraftToken !== '') {
            abort_unless(Str::isUuid($stockAdjustmentDraftToken), 404);

            $stockAdjustmentDraft = $request->session()->get('stock_adjustment_drafts.'.$stockAdjustmentDraftToken);
            abort_unless(
                is_array($stockAdjustmentDraft)
                && (int) ($stockAdjustmentDraft['user_id'] ?? 0) === (int) Auth::id(),
                404
            );

            $inventoryDraft = collect($stockAdjustmentDraft['items'] ?? [])
                ->map(function (array $item) {
                    if (($item['type'] ?? null) !== 'book') {
                        return $item;
                    }

                    $salePrice = (float) ($item['sale_price'] ?? 0);
                    $item['purchase_price'] = $salePrice;
                    $item['units'] = collect($item['units'] ?? [])
                        ->map(function (array $unit) use ($salePrice) {
                            $unit['purchase_price'] = (float) ($unit['sale_price'] ?? $salePrice);

                            return $unit;
                        })
                        ->values()
                        ->all();

                    return $item;
                })
                ->values()
                ->all();
            $preferredInvoiceType = $stockAdjustmentDraft['invoice_type'] ?? null;
            $prefillSupplierId = $stockAdjustmentDraft['supplier_id'] ?? null;
            $preferredCustomerId = $stockAdjustmentDraft['customer_id'] ?? null;
            $direction = $preferredInvoiceType === 'sale' ? 'decrease' : 'increase';
            $inventoryDraftMessage = 'Stock count '.$direction.' detected. This invoice contains only the difference between system stock and the physical count. Review prices and save when ready.';
        }

        return view('invoices.create', [
            'customers' => $this->eligibleCustomerOptions(),
            'suppliers' => $this->eligibleSupplierOptions(),
            'bookSubcategories' => BookSubcategory::query()->orderBy('name')->get(['id', 'name']),
            'stationerySubcategories' => StationerySubcategory::query()->orderBy('name')->get(['id', 'name']),
            'bookLists' => BookList::query()
                ->with(['school', 'bookClass'])
                ->withCount('items')
                ->orderBy('book_school_id')
                ->orderBy('book_class_id')
                ->get(),
            'usd' => $this->resolveUsdCurrency(),
            'inventoryDraft' => $inventoryDraft,
            'inventorySessionId' => $inventorySessionId,
            'prefillSupplierId' => $prefillSupplierId,
            'preferredInvoiceType' => $preferredInvoiceType,
            'preferredCustomerId' => $preferredCustomerId,
            'inventoryDraftMessage' => $inventoryDraftMessage,
            'stockAdjustmentDraftToken' => $stockAdjustmentDraftToken,
            'invoiceBackUrl' => $invoiceBackUrl,
            'canUseProductUnits' => Auth::user()->canUseProductUnits(),
            'isDailySale' => $isDailySale,
            'dailySaleDate' => $dailySaleDate,
        ]);
    }

    private function buildInventoryDraftFromSession($inventorySession)
    {
        $bookIds = $inventorySession->items
            ->where('item_type', 'book')
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        $stationeryIds = $inventorySession->items
            ->where('item_type', 'stationery')
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        $books = $bookIds->isEmpty()
            ? collect()
            : Book::query()
                ->with(['subcategory', 'units'])
                ->whereIn('id', $bookIds->all())
                ->get()
                ->keyBy('id');

        $stationeries = $stationeryIds->isEmpty()
            ? collect()
            : Stationery::query()
                ->with('subcategory')
                ->whereIn('id', $stationeryIds->all())
                ->get()
                ->keyBy('id');

        return $inventorySession->items
            ->map(function ($item) use ($books, $stationeries) {
                $product = $item->item_type === 'book'
                    ? $books->get($item->item_id)
                    : $stationeries->get($item->item_id);

                if (! $product) {
                    return null;
                }

                return [
                    'id' => $product->id,
                    'type' => $item->item_type,
                    'code' => $product->code,
                    'desc' => $item->item_type === 'book' ? $product->title : $product->name,
                    'image_url' => $product->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) : null,
                    'subcategory' => $product->subcategory->name ?? '-',
                    'quantity' => (int) $item->quantity,
                    'sale_price' => (float) ($item->sale_price ?? $product->sale_price ?? 0),
                    'purchase_price' => (float) ($item->purchase_price ?? $product->purchase_price ?? 0),
                    'remaining_stock' => (int) ($product->quantity ?? 0),
                    'units' => $this->productUnitsPayload($product),
                ];
            })
            ->filter()
            ->values();
    }

    // ---------------- EDIT ----------------
    public function edit(Request $request, Invoice $invoice)
    {
        if ($invoice->invoice_type === 'purchase' && $invoice->supplierDiscountAdjustmentLines()->exists()) {
            return redirect()
                ->route('invoices.print', $invoice)
                ->with('error', 'This purchase invoice is locked because a supplier discount adjustment was created from it.');
        }

        $invoice->load('items.actualItem'); // ✅ Load items with actualItem relation

        $customers = $this->eligibleCustomerOptions($invoice->customer_id);
        $suppliers = $this->eligibleSupplierOptions($invoice->supplier_id);
        $bookSubcategories = BookSubcategory::query()->orderBy('name')->get(['id', 'name']);
        $stationerySubcategories = StationerySubcategory::query()->orderBy('name')->get(['id', 'name']);
        [$books, $stationeries, $bookCollections] = $this->loadProductsWithHistoricalSalePrices();
        $usd = $this->resolveUsdCurrency();
        $canUseProductUnits = Auth::user()->canUseProductUnits();
        $invoiceBackUrl = $this->validatedInvoicePrintBackUrl($request);

        return view('invoices.edit', compact(
            'invoice',
            'customers',
            'suppliers',
            'bookSubcategories',
            'stationerySubcategories',
            'books',
            'stationeries',
            'bookCollections',
            'usd',
            'canUseProductUnits',
            'invoiceBackUrl'
        ) + [
            'bookLists' => BookList::query()
                ->with(['school', 'bookClass'])
                ->withCount('items')
                ->orderBy('book_school_id')
                ->orderBy('book_class_id')
                ->get(),
        ]);
    }

    public function show(Request $request, Invoice $invoice)
    {
        return $this->redirectToRouteWithQuery('invoices.print', [
            'invoice' => $invoice->id,
        ], $request->query());
    }

    private function resolveUsdCurrency(): Currency
    {
        $usd = Currency::query()->where('name', 'USD')->first();

        if ($usd) {
            return $usd;
        }

        $fallbackRate = 90000;

        if (Schema::hasTable('settings')) {
            $fallbackRate = (float) (DB::table('settings')->where('key', 'usd_to_lbp')->value('value') ?? $fallbackRate);
        }

        return new Currency([
            'name' => 'USD',
            'rate_to_lbp' => $fallbackRate > 0 ? $fallbackRate : 90000,
        ]);
    }

    // ---------------- STORE ----------------
    public function store(Request $request)
    {
        $this->hydrateInvoiceItemsPayload($request);
        $this->normalizeReturnQuantities($request);

        $request->validate([
            'invoice_type' => 'required|in:sale,sale_return,purchase,purchase_return',
            'currency' => 'required|in:USD,LBP',
            'exchange_rate' => 'required|numeric|min:1',
            'discount' => 'nullable|numeric|min:0|max:100',
            'paid' => 'nullable|numeric|min:0',
            'received_usd' => 'nullable|numeric|min:0',
            'received_lbp' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.item_type' => 'required|in:book,stationery,book_collection',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'items.*.purchase_price' => 'nullable|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'allow_out_of_stock' => 'nullable|boolean',
            'is_daily_sale' => 'nullable|boolean',
            'daily_sale_date' => 'nullable|required_if:is_daily_sale,1|date',
        ]);

        $this->ensureEligibleInvoiceParty(
            (string) $request->input('invoice_type'),
            $request->integer('customer_id'),
            $request->integer('supplier_id')
        );

        if ($request->boolean('is_daily_sale')) {
            $alreadyExists = Invoice::query()
                ->where('is_daily_sale', true)
                ->where('customer_id', $request->integer('customer_id'))
                ->whereDate('daily_sale_date', $request->input('daily_sale_date'))
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer already has a daily invoice for the selected date.',
                ]);
            }
        }

        $invoice = null;
        $printPaymentSummary = null;
        $outOfStockLines = $this->collectOutOfStockLines($request->items, $request->invoice_type);

        if (! empty($outOfStockLines) && ! $request->boolean('allow_out_of_stock')) {
            throw ValidationException::withMessages([
                'items' => 'This sale includes out-of-stock items. Confirm the out-of-stock warning to continue.',
            ]);
        }

        DB::transaction(function () use ($request, &$invoice, &$printPaymentSummary, $outOfStockLines) {

            $rate = $request->exchange_rate;
            $paidUSD = 0; // temporary (real calculation later)

            $customerId = in_array($request->invoice_type, ['sale', 'sale_return'])
    ? $request->customer_id
    : null;

            $supplierId = in_array($request->invoice_type, ['purchase', 'purchase_return'])
                ? $request->supplier_id
                : null;

            $invoice = Invoice::create([
                'invoice_type' => $request->invoice_type,
                'is_daily_sale' => $request->boolean('is_daily_sale'),
                'daily_sale_date' => $request->boolean('is_daily_sale') ? $request->input('daily_sale_date') : null,
                'customer_id' => $customerId,
                'supplier_id' => $supplierId,
                'payment_type' => 'on_account',
                'currency' => $request->currency,
                'exchange_rate' => $rate,
                'discount' => $request->discount ?? 0,
                'paid' => $paidUSD,
                'total' => 0,
                'remaining' => 0,
                'date' => now(),
                'user_id' => Auth::id(), // ← add this
            ]);

            $this->processItems($request, $invoice, $rate);
            $this->processCashTransaction($request, $invoice, $invoice->paid, $rate);
            $printPaymentSummary = $this->buildPrintablePaymentSummary($request, $invoice);

            if (! empty($outOfStockLines)) {
                $this->recordOutOfStockAlerts($outOfStockLines, $invoice, Auth::user());
            }

            $this->scheduleInventoryCostingRebuild();
        }, self::TRANSACTION_ATTEMPTS);

        if (! $invoice) {
            return $this->redirectAfterInvoiceCreationFailure($request)
                ->with('error', 'Invoice creation failed.');
        }

        $stockAdjustmentDraftToken = trim((string) $request->query('stock_adjustment_draft', ''));
        if ($stockAdjustmentDraftToken !== '' && Str::isUuid($stockAdjustmentDraftToken)) {
            $request->session()->forget('stock_adjustment_drafts.'.$stockAdjustmentDraftToken);
        }

        if ($invoice->is_daily_sale) {
            return redirect()->route('daily-sales.index', [
                'date' => $invoice->daily_sale_date?->toDateString(),
                'invoice' => $invoice->id,
            ])->with('success', 'Daily customer invoice created successfully.');
        }

        return $this->redirectToInvoicePrintAfterSave(
            $invoice,
            $this->invoiceCreationSuccessReturnUrl($request)
        )
            ->with('success', 'Invoice created successfully.')
            ->with('invoice_payment_summary', $printPaymentSummary);
    }

    // ---------------- UPDATE ----------------
    public function update(Request $request, Invoice $invoice)
    {
        $this->ensurePurchaseInvoiceIsNotAdjustmentLocked($invoice);

        $this->hydrateInvoiceItemsPayload($request);
        $this->normalizeReturnQuantities($request, $invoice->invoice_type);

        if ($request->boolean('delete_when_empty') && empty($request->input('items', []))) {
            abort_unless(Auth::user()->role === 'admin' || (int) $invoice->user_id === (int) Auth::id(), 403);

            if (in_array($invoice->invoice_type, ['sale', 'sale_return'], true)
                && (string) $request->input('invoice_updated_at') !== (string) optional($invoice->updated_at)->timestamp) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice was updated from another device. Refresh the page and try again.',
                ]);
            }

            $backUrl = $invoice->is_daily_sale
                ? route('daily-sales.index', [
                    'date' => $invoice->daily_sale_date?->toDateString(),
                ])
                : ($this->validatedInvoicePrintBackUrl($request) ?: route('invoices.index'));

            $invoiceId = $invoice->getKey();

            DB::transaction(function () use ($invoiceId) {
                $lockedInvoice = $this->deletableInvoicesQuery()
                    ->whereKey($invoiceId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensurePurchaseInvoiceIsNotAdjustmentLocked($lockedInvoice);
                $this->deleteInvoiceRecord($lockedInvoice);
                $this->scheduleInventoryCostingRebuild();
            }, self::TRANSACTION_ATTEMPTS);

            return redirect($backUrl)->with('success', 'Empty invoice deleted successfully.');
        }

        $request->validate([
            'invoice_type' => 'nullable|in:sale,sale_return,purchase,purchase_return',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.item_type' => 'required|in:book,stationery,book_collection',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.sale_price' => 'nullable|numeric|min:0',
            'items.*.purchase_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0|max:100',
            'items.*.discount' => 'nullable|numeric|min:0|max:100',
            'paid' => 'nullable|numeric|min:0',
            'received_usd' => 'nullable|numeric|min:0',
            'received_lbp' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'invoice_updated_at' => 'nullable',
            'allow_out_of_stock' => 'nullable|boolean',
        ]);

        $newInvoiceType = (string) $request->input('invoice_type', $invoice->invoice_type);

        $this->ensureEligibleInvoiceParty(
            $newInvoiceType,
            $request->integer('customer_id'),
            $request->integer('supplier_id'),
            $invoice
        );

        if ($invoice->is_daily_sale && $newInvoiceType !== 'sale') {
            throw ValidationException::withMessages([
                'invoice_type' => 'A daily customer invoice must remain a sale invoice.',
            ]);
        }

        if ($invoice->is_daily_sale && $request->filled('customer_id')) {
            $alreadyExists = Invoice::query()
                ->where('id', '!=', $invoice->id)
                ->where('is_daily_sale', true)
                ->where('customer_id', $request->integer('customer_id'))
                ->whereDate('daily_sale_date', $invoice->daily_sale_date)
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer already has a daily invoice for the selected date.',
                ]);
            }
        }

        $originalQuantities = $invoice->items
            ->groupBy(fn ($item) => $item->item_type.':'.$item->item_id)
            ->map(fn ($items) => (int) $items->sum(fn ($item) => $this->invoiceItemBaseQuantity($item)))
            ->all();

        $availableOriginalQuantities = $invoice->invoice_type === 'sale' && $newInvoiceType === 'sale'
            ? $originalQuantities
            : [];
        $outOfStockLines = $this->collectOutOfStockLines($request->items, $newInvoiceType, $availableOriginalQuantities);

        if (! empty($outOfStockLines) && ! $request->boolean('allow_out_of_stock')) {
            throw ValidationException::withMessages([
                'items' => 'This sale includes out-of-stock items. Confirm the out-of-stock warning to continue.',
            ]);
        }

        $printPaymentSummary = null;

        DB::transaction(function () use ($request, $invoice, $newInvoiceType, &$printPaymentSummary, $outOfStockLines) {
            $invoice->refresh();

            $oldInvoiceType = (string) $invoice->invoice_type;
            $invoiceTypeChanged = $oldInvoiceType !== $newInvoiceType;

            if (in_array($invoice->invoice_type, ['sale', 'sale_return'], true)
                && (string) $request->input('invoice_updated_at') !== (string) optional($invoice->updated_at)->timestamp) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice was updated from another device. Refresh the page and try again.',
                ]);
            }

            $newItems = $request->items;
            $customerId = in_array($newInvoiceType, ['sale', 'sale_return'], true)
                ? ($request->filled('customer_id')
                    ? $request->integer('customer_id')
                    : (in_array($oldInvoiceType, ['sale', 'sale_return'], true) ? $invoice->customer_id : null))
                : null;
            $supplierId = in_array($newInvoiceType, ['purchase', 'purchase_return'], true)
                ? ($request->filled('supplier_id')
                    ? $request->integer('supplier_id')
                    : (in_array($oldInvoiceType, ['purchase', 'purchase_return'], true) ? $invoice->supplier_id : null))
                : null;
            $affectedPurchaseItems = [];
            $purchasedItems = [];
            $purchaseStockHandled = false;
            $purchaseQuantitiesChanged = ! $invoiceTypeChanged && $oldInvoiceType === 'purchase'
                ? $this->purchaseInvoiceQuantitiesChanged($invoice->items, $newItems)
                : false;
            // An unchanged sale return has no net inventory effect. Reversing and
            // reapplying it during an edit can fail when a later sale has already
            // used the returned stock, even though the final stock would be the
            // same. Leave stock untouched in that case.
            $saleReturnStockUnchanged = ! $invoiceTypeChanged
                && $oldInvoiceType === 'sale_return'
                && ! $this->invoiceQuantitiesChanged($invoice->items, $newItems, 'sale_return');

            // ---------------- Step 1: Revert old invoice stock ----------------
            foreach ($invoice->items as $oldItem) {
                if (! $invoiceTypeChanged && $oldInvoiceType === 'purchase') {
                    $oldKey = $oldItem->item_type.':'.$oldItem->item_id;
                    $affectedPurchaseItems[$oldKey] = [
                        'item_type' => $oldItem->item_type,
                        'item_id' => $oldItem->item_id,
                    ];

                    continue;
                }

                if ($saleReturnStockUnchanged) {
                    continue;
                }

                $this->updateStock(
                    $oldItem->item_type,
                    $oldItem->item_id,
                    $oldItem->base_quantity ?: ($oldItem->quantity * max((int) ($oldItem->unit_multiplier ?? 1), 1)),
                    $oldInvoiceType,
                    true
                );
            }

            if (! $invoiceTypeChanged && $oldInvoiceType === 'purchase' && $purchaseQuantitiesChanged) {
                $purchasedItems = $this->applyPurchaseInvoiceStockDelta($invoice->items, $newItems);
                $purchaseStockHandled = true;
            }

            // ---------------- Step 2: Delete old invoice items ----------------
            $invoice->items()->delete();

            // ---------------- Step 3: Add new items and adjust stock ----------------
            $total = 0;
            foreach ($newItems as $lineIndex => $item) {
                $qty = $item['quantity'] ?? 0;
                $unit = $this->resolveInvoiceLineUnit($item, (string) $item['item_type'], (int) $item['item_id'], $newInvoiceType);
                $baseQty = (int) $qty * $unit['multiplier'];
                $salePrice = (float) ($item['sale_price'] ?? 0);
                $purchasePrice = (float) ($item['purchase_price'] ?? 0);
                $lineDiscount = (float) ($item['discount'] ?? 0);

                if ($invoice->currency === 'LBP') {
                    $salePrice = $salePrice / $invoice->exchange_rate;
                    $purchasePrice = $purchasePrice / $invoice->exchange_rate;
                }

                if ($item['item_type'] === 'book_collection') {
                    $collection = BookCollection::with('items.book')->findOrFail($item['item_id']);
                    $salePrice = $collection->sale_price;
                    if (! in_array($newInvoiceType, ['purchase', 'purchase_return'], true)) {
                        $purchasePrice = $collection->purchase_price;
                    }
                }

                if ($newInvoiceType === 'purchase') {
                    $product = $this->findInvoiceProduct($item['item_type'], $item['item_id']);

                    if ($product && ! $product instanceof BookCollection) {
                        $product->purchase_price = $this->effectiveSubmittedPurchaseUnitCost(
                            $purchasePrice,
                            $lineDiscount,
                            (float) ($request->discount ?? 0),
                            $unit['multiplier']
                        );
                        $product->sale_price = $salePrice;
                        $product->save();
                        $this->syncPieceSalePrice($product);
                    }
                }

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => $item['item_type'],
                    'item_id' => $item['item_id'],
                    'quantity' => $qty,
                    'unit_name' => $unit['name'],
                    'unit_multiplier' => $unit['multiplier'],
                    'base_quantity' => $baseQty,
                    'discount' => $lineDiscount,
                    'sale_price' => $salePrice,
                    'purchase_price' => $purchasePrice,
                    'subtotal' => $this->calculateInvoiceLineSubtotal(
                        (float) $qty,
                        $salePrice,
                        $purchasePrice,
                        $lineDiscount,
                        $newInvoiceType
                    ),
                ]);

                $total += $this->calculateInvoiceLineSubtotal(
                    (float) $qty,
                    $salePrice,
                    $purchasePrice,
                    $lineDiscount,
                    $newInvoiceType
                );

                // Update stock properly
                if (($newInvoiceType !== 'purchase' || $invoiceTypeChanged) && ! $saleReturnStockUnchanged) {
                    $this->updateStock($item['item_type'], $item['item_id'], $baseQty, $newInvoiceType, false, $lineIndex);
                }

                if ($newInvoiceType === 'purchase') {
                    $key = $item['item_type'].':'.$item['item_id'];
                    $affectedPurchaseItems[$key] = [
                        'item_type' => $item['item_type'],
                        'item_id' => $item['item_id'],
                    ];
                    if ($invoiceTypeChanged) {
                        $purchasedItems[$key] = [
                            'item_type' => $item['item_type'],
                            'item_id' => (int) $item['item_id'],
                            'quantity' => $baseQty,
                        ];
                    }
                }
            }

            // ---------------- Step 4: Update invoice totals ----------------
            $discount = (float) ($request->discount ?? 0);
            $totalAfterDiscount = round($total - ($total * $discount / 100), 3);
            $paymentSummary = $this->resolveInvoicePaymentSummary(
                $request,
                (float) $invoice->exchange_rate,
                (float) $totalAfterDiscount,
                $newInvoiceType,
                (string) $invoice->currency,
                treatSaleOverpaymentAsChange: false
            );
            $paidUSD = (float) $paymentSummary['paid_usd'];
            $remaining = round($totalAfterDiscount - $paidUSD, 3);

            $invoice->update([
                'invoice_type' => $newInvoiceType,
                'customer_id' => $customerId,
                'supplier_id' => $supplierId,
                'discount' => $discount,
                'paid' => $paidUSD,
                'total' => $totalAfterDiscount,
                'remaining' => $remaining,
                'payment_type' => $paidUSD > 0 ? 'cash' : 'on_account',
            ]);

            // ---------------- Step 5: Update cash transaction ----------------
            $this->processCashTransaction($request, $invoice, $paidUSD, $invoice->exchange_rate);
            $printPaymentSummary = $this->buildPrintablePaymentSummary(
                $request,
                $invoice,
                treatSaleOverpaymentAsChange: false
            );

            if (! empty($outOfStockLines)) {
                $this->recordOutOfStockAlerts($outOfStockLines, $invoice, Auth::user());
            }

            if (! empty($purchasedItems)) {
                $this->resolveOutOfStockAlerts($purchasedItems);
            }

            $this->scheduleInventoryCostingRebuild();

        }, self::TRANSACTION_ATTEMPTS); // End of DB transaction

        $backUrl = $invoice->is_daily_sale
            ? route('daily-sales.index', [
                'date' => $invoice->daily_sale_date?->toDateString(),
                'invoice' => $invoice->id,
            ])
            : $this->validatedInvoicePrintBackUrl($request);

        return $this->redirectToInvoicePrintAfterSave($invoice, $backUrl)
            ->with('success', 'Invoice updated successfully.')
            ->with('invoice_payment_summary', $printPaymentSummary);
    }

    // ---------------- DESTROY ----------------
    public function destroy(Request $request, $id)
    {
        $invoice = $this->deletableInvoicesQuery()->findOrFail($id);
        $this->ensurePurchaseInvoiceIsNotAdjustmentLocked($invoice);

        $invoiceId = $invoice->getKey();

        DB::transaction(function () use ($invoiceId) {
            $lockedInvoice = $this->deletableInvoicesQuery()
                ->whereKey($invoiceId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePurchaseInvoiceIsNotAdjustmentLocked($lockedInvoice);
            $this->deleteInvoiceRecord($lockedInvoice);
            $this->scheduleInventoryCostingRebuild();
        }, self::TRANSACTION_ATTEMPTS);

        return $this->redirectToIndexWithFilters($request, 'invoices.index')
            ->with('success', 'Invoice deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'integer',
        ]);

        $invoiceIds = collect($validated['invoice_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $invoices = $this->deletableInvoicesQuery()
            ->whereIn('id', $invoiceIds)
            ->orderBy('id')
            ->with(['items', 'cashTransactions'])
            ->get();

        if ($invoices->isEmpty()) {
            return $this->redirectToIndexWithFilters($request, 'invoices.index')
                ->with('error', 'No valid invoices were selected.');
        }

        $deletableInvoiceIds = $invoices->pluck('id')->all();

        DB::transaction(function () use ($deletableInvoiceIds) {
            $lockedInvoices = $this->deletableInvoicesQuery()
                ->whereIn('id', $deletableInvoiceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lockedInvoices as $invoice) {
                $this->ensurePurchaseInvoiceIsNotAdjustmentLocked($invoice);
                $this->deleteInvoiceRecord($invoice);
            }

            $this->scheduleInventoryCostingRebuild();
        }, self::TRANSACTION_ATTEMPTS);

        $deletedCount = $invoices->count();

        return $this->redirectToIndexWithFilters($request, 'invoices.index')
            ->with('success', $deletedCount === 1 ? '1 invoice deleted successfully.' : "{$deletedCount} invoices deleted successfully.");
    }

    private function deleteInvoiceRecord(Invoice $invoice): void
    {
        $invoice->loadMissing('items', 'cashTransactions');
        $affectedPurchaseItems = [];

        foreach ($invoice->items as $item) {
            if ($invoice->invoice_type === 'purchase') {
                $key = $item->item_type.':'.$item->item_id;
                $affectedPurchaseItems[$key] = [
                    'item_type' => $item->item_type,
                    'item_id' => $item->item_id,
                ];
            }

            $this->updateStock(
                $item->item_type,
                $item->item_id,
                $this->invoiceItemBaseQuantity($item),
                $invoice->invoice_type,
                restore: true,
                allowNegativePurchaseReversal: true
            );
        }

        $invoice->cashTransactions()->delete();
        $invoice->items()->delete();
        $invoice->delete();

    }

    // ---------------- HELPER: PROCESS ITEMS ----------------
    private function processItems($request, $invoice, $rate)
    {
        $totalUSD = 0;
        $purchasedItems = [];

        foreach ($request->items as $lineIndex => $item) {
            if (empty($item['item_id'])) {
                continue;
            }

            $product = $this->findInvoiceProduct($item['item_type'], $item['item_id']);

            if (! $product) {
                continue;
            }

            $unit = $this->resolveInvoiceLineUnit($item, (string) $item['item_type'], (int) $item['item_id'], (string) $request->invoice_type);
            $qty = (int) ($item['quantity'] ?? 0);
            $baseQty = $qty * $unit['multiplier'];
            // Empty optional inputs arrive as an empty string from HTML forms.
            // MySQL strict mode rejects that value for decimal columns.
            $salePrice = ($item['sale_price'] ?? null) === '' ? 0 : ($item['sale_price'] ?? 0);
            $purchasePrice = ($item['purchase_price'] ?? null) === '' ? 0 : ($item['purchase_price'] ?? 0);
            $lineDiscount = (float) ($item['discount'] ?? 0);

            // Convert to USD if needed
            if ($request->currency === 'LBP') {
                $salePrice = $salePrice / $rate;
                $purchasePrice = $purchasePrice / $rate;
            }

            if ($product instanceof BookCollection) {
                $salePrice = $product->sale_price;
                if (! in_array((string) $request->invoice_type, ['purchase', 'purchase_return'], true)) {
                    $purchasePrice = $product->purchase_price;
                }
            }

            // Save Invoice Item
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'item_type' => $item['item_type'],
                'item_id' => $item['item_id'],
                'quantity' => $qty,
                'unit_name' => $unit['name'],
                'unit_multiplier' => $unit['multiplier'],
                'base_quantity' => $baseQty,
                'discount' => $lineDiscount,
                'sale_price' => $salePrice,
                'purchase_price' => $purchasePrice,
                'subtotal' => $this->calculateInvoiceLineSubtotal(
                    (float) $qty,
                    (float) $salePrice,
                    (float) $purchasePrice,
                    $lineDiscount,
                    (string) $request->invoice_type
                ),
            ]);

            // Update stock
            $this->updateStock(
                $item['item_type'],
                $item['item_id'],
                $baseQty,
                $request->invoice_type,
                false,
                $lineIndex
            );

            // A collection has no persisted supplier or price columns: its prices and
            // available quantity are calculated from its component books.
            if ($request->invoice_type === 'purchase' && $product instanceof BookCollection) {
                Book::query()
                    ->whereIn('id', $product->items->pluck('book_id'))
                    ->update(['supplier_id' => $request->supplier_id]);
            } elseif ($request->invoice_type === 'purchase') {
                $product->supplier_id = $request->supplier_id;
                $product->purchase_price = $this->effectiveSubmittedPurchaseUnitCost(
                    (float) $purchasePrice,
                    $lineDiscount,
                    (float) ($request->discount ?? 0),
                    $unit['multiplier']
                );
                $product->sale_price = $salePrice;
                $product->save();
                $this->syncPieceSalePrice($product);
            }

            if ($request->invoice_type === 'purchase') {
                $key = $item['item_type'].':'.$item['item_id'];
                $purchasedItems[$key] = [
                    'item_type' => $item['item_type'],
                    'item_id' => $item['item_id'],
                    'quantity' => ($purchasedItems[$key]['quantity'] ?? 0) + $baseQty,
                ];
            }

            $totalUSD += $this->calculateInvoiceLineSubtotal(
                (float) $qty,
                (float) $salePrice,
                (float) $purchasePrice,
                $lineDiscount,
                (string) $request->invoice_type
            );
        }

        // ---------------- FINAL CALCULATIONS ----------------

        // Discount
        $discount = (float) ($request->discount ?? 0);
        $discountAmountUSD = $totalUSD * $discount / 100;

        // Total after discount
        $totalAfterDiscount = round($totalUSD - $discountAmountUSD, 3);

        $paymentSummary = $this->resolveInvoicePaymentSummary(
            $request,
            (float) $rate,
            (float) $totalAfterDiscount,
            (string) $request->invoice_type,
            (string) $request->currency
        );

        $paidUSD = (float) $paymentSummary['paid_usd'];

        // Remaining can go negative to represent customer/supplier credit from overpayment.
        $remainingUSD = round($totalAfterDiscount - $paidUSD, 3);

        // ---------------- SAVE ----------------
        $invoice->update([
            'total' => $totalAfterDiscount,
            'paid' => $paidUSD,
            'remaining' => $remainingUSD,
            'payment_type' => $paidUSD > 0 ? 'cash' : 'on_account',
        ]);

        if (! empty($purchasedItems)) {
            $this->resolveOutOfStockAlerts($purchasedItems);
        }
    }

    private function resolveInvoicePaymentSummary(
        Request $request,
        float $rate,
        float $totalAfterDiscount,
        string $invoiceType,
        string $invoiceCurrency,
        bool $treatSaleOverpaymentAsChange = true
    ): array {
        $receivedUsdInput = (float) $request->input('received_usd', 0);
        $receivedLbpInput = (float) $request->input('received_lbp', 0);
        $hasMixedReceivedInput = $request->filled('received_usd') || $request->filled('received_lbp');

        if ($hasMixedReceivedInput) {
            $receivedTotalUsd = $receivedUsdInput + ($rate > 0 ? ($receivedLbpInput / $rate) : 0.0);
            $paidUsd = $invoiceType === 'sale' && $treatSaleOverpaymentAsChange
                ? min($receivedTotalUsd, $totalAfterDiscount)
                : $receivedTotalUsd;

            return [
                'paid_usd' => round($paidUsd, 3),
                'received_usd' => round($receivedTotalUsd, 3),
                'change_usd' => round(
                    $invoiceType === 'sale' && $treatSaleOverpaymentAsChange
                        ? max($receivedTotalUsd - $totalAfterDiscount, 0)
                        : 0.0,
                    3
                ),
            ];
        }

        $paidInput = (float) $request->input('paid', 0);
        $paidUsd = $invoiceCurrency === 'LBP' && $rate > 0
            ? $paidInput / $rate
            : $paidInput;

        return [
            'paid_usd' => round($paidUsd, 3),
            'received_usd' => round($paidUsd, 3),
            'change_usd' => 0.0,
        ];
    }

    private function buildPrintablePaymentSummary(
        Request $request,
        Invoice $invoice,
        bool $treatSaleOverpaymentAsChange = true
    ): array {
        $receivedUsd = (float) $request->input('received_usd', 0);
        $receivedLbp = (float) $request->input('received_lbp', 0);
        $hasMixedReceivedInput = $request->filled('received_usd') || $request->filled('received_lbp');
        $paidUsd = round((float) ($invoice->paid ?? 0), 3);
        $changeUsd = $hasMixedReceivedInput
            && $invoice->invoice_type === 'sale'
            && $treatSaleOverpaymentAsChange
            ? round(max(($receivedUsd + ($receivedLbp / max((float) $invoice->exchange_rate, 1))) - (float) $invoice->total, 0), 3)
            : 0.0;

        return [
            'received_usd' => round($hasMixedReceivedInput ? $receivedUsd : $paidUsd, 3),
            'received_lbp' => round($hasMixedReceivedInput ? $receivedLbp : 0, 3),
            'applied_usd' => $paidUsd,
            'change_usd' => $changeUsd,
            'change_lbp' => round($changeUsd * (float) $invoice->exchange_rate, 3),
            'has_mixed_received_input' => $hasMixedReceivedInput,
        ];
    }

    private function loadProductsWithHistoricalSalePrices(): array
    {
        return [
            Book::with(['subcategory', 'units'])->get(),
            Stationery::with(['subcategory', 'units'])->get(),
            BookCollection::with('items.book')->get(),
        ];
    }

    private function effectiveSubmittedPurchaseUnitCost(
        float $purchasePrice,
        float $lineDiscountPercent,
        float $invoiceDiscountPercent,
        int $unitMultiplier = 1
    ): float {
        $lineMultiplier = 1 - (min(max($lineDiscountPercent, 0), 100) / 100);
        $invoiceMultiplier = 1 - (min(max($invoiceDiscountPercent, 0), 100) / 100);

        return round(
            ($purchasePrice / max($unitMultiplier, 1)) * $lineMultiplier * $invoiceMultiplier,
            4
        );
    }

    private function calculateInvoiceLineSubtotal(
        float $quantity,
        float $salePrice,
        float $purchasePrice,
        float $discountPercent,
        string $invoiceType
    ): float {
        $unitPrice = in_array($invoiceType, ['purchase', 'purchase_return'], true)
            ? $purchasePrice
            : $salePrice;

        $grossSubtotal = round($quantity * $unitPrice, 3);
        $discountAmount = round($grossSubtotal * ($discountPercent / 100), 3);

        return (float) round(max($grossSubtotal - $discountAmount, 0), 3);
    }

    private function redirectAfterInvoiceCreationFailure(Request $request): \Illuminate\Http\RedirectResponse
    {
        if ($this->isInventoryPurchaseInvoiceRequest($request)) {
            return $this->redirectToRouteWithQuery('invoices.create', [
                'inventory_session_id' => (int) $request->input('inventory_session_id'),
            ], $request->query());
        }

        return $this->redirectToRouteWithQuery('invoices.create', [], $request->query());
    }

    private function redirectAfterInvoiceCreationSuccess(Request $request): \Illuminate\Http\RedirectResponse
    {
        if ($this->isInventoryPurchaseInvoiceRequest($request)) {
            return $this->redirectToRouteWithQuery(
                'inventory.index',
                [],
                $this->inventoryRedirectQueryAfterInvoiceSave($request)
            );
        }

        return $this->redirectToRouteWithQuery('invoices.create', [], $request->query());
    }

    private function invoiceCreationSuccessReturnUrl(Request $request): string
    {
        if ($request->filled('stock_adjustment_draft')) {
            return $this->validatedInvoicePrintBackUrl($request);
        }

        if ($this->isInventoryPurchaseInvoiceRequest($request)) {
            return route('inventory.index', $this->inventoryRedirectQueryAfterInvoiceSave($request));
        }

        return route('invoices.create', $request->query());
    }

    private function redirectToInvoicePrintAfterSave(Invoice $invoice, string $backUrl): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('invoices.print', [
            'invoice' => $invoice->id,
            'back' => $backUrl,
        ]);
    }

    private function isInventoryPurchaseInvoiceRequest(Request $request): bool
    {
        $inventorySessionId = (int) $request->input('inventory_session_id');

        if ($inventorySessionId <= 0) {
            return false;
        }

        if (! in_array((string) $request->input('invoice_type'), ['purchase', 'purchase_return'], true)) {
            return false;
        }

        return InventorySession::query()->whereKey($inventorySessionId)->exists();
    }

    private function inventoryRedirectQueryAfterInvoiceSave(Request $request): array
    {
        $query = $request->query();

        if (($query['approval_status'] ?? null) === 'pending_approval') {
            $query['approval_status'] = 'approved';
        }

        return $query;
    }

    // ---------------- HELPER: CASH TRANSACTION ----------------
    private function processCashTransaction($request, $invoice, $paidUSD, $rate)
    {
        $transaction = $invoice->cashTransactions()->latest()->first();

        if ((float) $paidUSD <= 0) {
            if ($transaction) {
                $transaction->delete();
            }

            return;
        }

        $type = match ($invoice->invoice_type) {
            'sale', 'purchase_return' => 'income',
            'purchase', 'sale_return' => 'expense',
            default => 'income',
        };

        $payload = [
            'type' => $type,
            'invoice_id' => $invoice->id,
            'amount' => ($invoice->currency === 'LBP' && $rate > 0)
                ? round(abs($paidUSD) * $rate, 3)
                : round(abs($paidUSD), 3),
            'amount_usd' => abs($paidUSD),
            // FIX: Use $invoice->currency instead of $request->currency
            'currency' => $invoice->currency ?? 'USD',
            'description' => 'Invoice payment',
            'date' => now(),
            'customer_id' => $invoice->customer_id,
            'supplier_id' => $invoice->supplier_id,
        ];

        if ($transaction) {
            $transaction->update($payload);

            return;
        }

        CashboxTransaction::create($payload);
    }

    private function scheduleInventoryCostingRebuild(): void
    {
        DB::afterCommit(function () {
            RebuildInventoryCosting::dispatch()->delay(now()->addSeconds(5));
        });
    }

    private function applyPurchaseInvoiceStockDelta($oldItems, array $newItems): array
    {
        $oldGrouped = collect($oldItems)
            ->groupBy(fn ($item) => $item->item_type.':'.$item->item_id)
            ->map(fn ($items) => (int) $items->sum(fn ($item) => $this->invoiceItemBaseQuantity($item)));

        $newGrouped = collect($newItems)
            ->filter(fn ($item) => ! empty($item['item_type']) && ! empty($item['item_id']))
            ->groupBy(fn ($item) => $item['item_type'].':'.$item['item_id'])
            ->map(fn ($items) => (int) collect($items)->sum(fn ($item) => $this->requestedLineBaseQuantity($item, 'purchase')));

        $lineIndexes = [];
        foreach ($newItems as $lineIndex => $item) {
            $itemType = $item['item_type'] ?? null;
            $itemId = $item['item_id'] ?? null;

            if (! $itemType || ! $itemId) {
                continue;
            }

            $key = $itemType.':'.$itemId;
            $lineIndexes[$key] ??= $lineIndex;
        }

        $purchasedItems = [];
        $allKeys = $oldGrouped->keys()->merge($newGrouped->keys())->unique()->values();

        foreach ($allKeys as $key) {
            [$itemType, $itemId] = explode(':', $key);
            $oldQty = (int) ($oldGrouped[$key] ?? 0);
            $newQty = (int) ($newGrouped[$key] ?? 0);
            $delta = $newQty - $oldQty;

            if ($delta === 0) {
                continue;
            }

            $lineIndex = $lineIndexes[$key] ?? null;

            if ($delta > 0) {
                $this->updateStock($itemType, (int) $itemId, $delta, 'purchase', false, $lineIndex);
                $purchasedItems[$key] = [
                    'item_type' => $itemType,
                    'item_id' => (int) $itemId,
                    'quantity' => $delta,
                ];

                continue;
            }

            $this->updateStock($itemType, (int) $itemId, abs($delta), 'purchase', true, $lineIndex);
        }

        return $purchasedItems;
    }

    private function purchaseInvoiceQuantitiesChanged($oldItems, array $newItems): bool
    {
        return $this->invoiceQuantitiesChanged($oldItems, $newItems, 'purchase');
    }

    private function invoiceQuantitiesChanged($oldItems, array $newItems, string $invoiceType): bool
    {
        $oldGrouped = collect($oldItems)
            ->groupBy(fn ($item) => data_get($item, 'item_type').':'.data_get($item, 'item_id'))
            ->map(fn ($items) => (int) $items->sum(fn ($item) => $this->invoiceItemBaseQuantity($item)))
            ->sortKeys();

        $newGrouped = collect($newItems)
            ->filter(fn ($item) => ! empty($item['item_type']) && ! empty($item['item_id']))
            ->groupBy(fn ($item) => $item['item_type'].':'.$item['item_id'])
            ->map(fn ($items) => (int) collect($items)->sum(fn ($item) => $this->requestedLineBaseQuantity($item, $invoiceType)))
            ->sortKeys();

        return $oldGrouped->toArray() !== $newGrouped->toArray();
    }

    private function resolveInvoiceLineUnit(array $item, string $itemType, int $itemId, string $invoiceType): array
    {
        if ($itemType === 'book_collection') {
            return ['name' => 'Collection', 'multiplier' => 1];
        }
        $isPurchaseFlow = in_array($invoiceType, ['purchase', 'purchase_return'], true);

        // Selling units are part of normal checkout. The user permission only
        // restricts advanced unit use in purchase flows and product maintenance.
        if ($isPurchaseFlow && ! Auth::user()?->canUseProductUnits()) {
            return [
                'name' => 'Piece',
                'multiplier' => 1,
            ];
        }

        $requestedName = trim((string) ($item['unit_name'] ?? ''));

        $query = ProductUnit::query()
            ->where('item_type', $itemType)
            ->where('item_id', $itemId);

        if ($requestedName !== '') {
            $unit = (clone $query)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($requestedName)])
                ->first();

            if ($unit && ($isPurchaseFlow ? $unit->can_purchase : $unit->can_sell)) {
                return [
                    'name' => $unit->name,
                    'multiplier' => max((int) $unit->multiplier, 1),
                ];
            }
        }

        $defaultUnit = (clone $query)
            ->where($isPurchaseFlow ? 'is_default_purchase' : 'is_default_sale', true)
            ->first();

        if ($defaultUnit) {
            return [
                'name' => $defaultUnit->name,
                'multiplier' => max((int) $defaultUnit->multiplier, 1),
            ];
        }

        return [
            'name' => 'Piece',
            'multiplier' => 1,
        ];
    }

    private function requestedLineBaseQuantity(array $item, string $invoiceType): int
    {
        $quantity = (int) ($item['quantity'] ?? 0);

        if ($quantity <= 0 || empty($item['item_type']) || empty($item['item_id'])) {
            return 0;
        }

        $unit = $this->resolveInvoiceLineUnit($item, (string) $item['item_type'], (int) $item['item_id'], $invoiceType);

        return $quantity * $unit['multiplier'];
    }

    private function invoiceItemBaseQuantity($item): int
    {
        $baseQuantity = (int) data_get($item, 'base_quantity', 0);

        if ($baseQuantity > 0) {
            return $baseQuantity;
        }

        return (int) data_get($item, 'quantity', 0) * max((int) data_get($item, 'unit_multiplier', 1), 1);
    }

    private function syncPieceSalePrice(Book|Stationery $product): void
    {
        $product->units()
            ->where('name', 'Piece')
            ->where('multiplier', 1)
            ->update(['sale_price' => $product->sale_price]);
    }

    private function productUnitsPayload($product): array
    {
        if ($product instanceof BookCollection) {
            return [[
                'name' => 'Collection', 'multiplier' => 1,
                'sale_price' => $product->sale_price,
                'purchase_price' => $product->purchase_price,
                'can_sell' => true, 'can_purchase' => true,
                'is_default_sale' => true, 'is_default_purchase' => true,
            ]];
        }
        $units = $product->relationLoaded('units')
            ? $product->units
            : $product->units()->get();

        if ($units->isEmpty()) {
            return [[
                'name' => 'Piece',
                'multiplier' => 1,
                'sale_price' => (float) ($product->sale_price ?? 0),
                'purchase_price' => (float) ($product->purchase_price ?? 0),
                'can_sell' => true,
                'can_purchase' => true,
            ]];
        }

        return $units->map(fn ($unit) => [
            'name' => $unit->name,
            'multiplier' => (int) $unit->multiplier,
            'sale_price' => $unit->sale_price === null ? null : (float) $unit->sale_price,
            'purchase_price' => $unit->purchase_price === null ? null : (float) $unit->purchase_price,
            'can_sell' => (bool) $unit->can_sell,
            'can_purchase' => (bool) $unit->can_purchase,
            'is_default_sale' => (bool) $unit->is_default_sale,
            'is_default_purchase' => (bool) $unit->is_default_purchase,
        ])->values()->all();
    }

    private function findInvoiceProduct(string $itemType, int $itemId)
    {
        return match ($itemType) {
            'book' => Book::find($itemId),
            'stationery' => Stationery::find($itemId),
            'book_collection' => BookCollection::with('items.book')->find($itemId),
            default => null,
        };
    }

    // ---------------- HELPER: UPDATE STOCK ----------------
    private function updateStock(
        $type,
        $id,
        $qty,
        $invoiceType,
        $restore = false,
        $lineIndex = null,
        $allowNegativePurchaseReversal = false
    ) {
        $qty = (int) $qty;
        if ($qty <= 0) {
            return;
        }

        if ($type === 'book_collection') {
            $collection = BookCollection::with('items.book')->find($id);
            if (! $collection) {
                return;
            }
            foreach ($collection->items->sortBy('book_id') as $component) {
                $this->updateStock(
                    'book',
                    $component->book_id,
                    $qty * $component->quantity,
                    $invoiceType,
                    $restore,
                    $lineIndex,
                    $allowNegativePurchaseReversal
                );
            }

            return;
        }

        $modelClass = $type === 'book' ? Book::class : Stationery::class;
        $model = $modelClass::find($id);

        if (! $model) {
            return;
        }

        $name = $type === 'book' ? ($model->title ?? 'Unknown Book') : ($model->name ?? 'Unknown Stationery');
        $table = $model->getTable();

        switch ($invoiceType) {
            case 'sale':
                if ($restore) {
                    $updated = $modelClass::whereKey($id)
                        ->where('sold_quantity', '>=', $qty)
                        ->update([
                            'quantity' => DB::raw("quantity + {$qty}"),
                            'sold_quantity' => DB::raw("sold_quantity - {$qty}"),
                        ]);

                    if (! $updated) {
                        throw $this->stockConflictException(
                            $lineIndex,
                            "Unable to reopen sale item [{$name}] because stock history changed on another device."
                        );
                    }

                    return;
                }

                $updated = $modelClass::whereKey($id)
                    ->update([
                        // Keep backordered sales visible as negative inventory.
                        // Later purchases naturally reduce this deficit.
                        'quantity' => DB::raw("quantity - {$qty}"),
                        'sold_quantity' => DB::raw("sold_quantity + {$qty}"),
                    ]);

                if (! $updated) {
                    $currentQty = (float) DB::table($table)->where('id', $id)->value('quantity');
                    throw $this->stockConflictException(
                        $lineIndex,
                        "Stock changed for [{$name}]. Requested {$qty}, available now {$currentQty}."
                    );
                }

                return;

            case 'sale_return':
                if ($restore) {
                    $modelClass::whereKey($id)->update([
                        'quantity' => DB::raw("quantity - {$qty}"),
                        'sold_quantity' => DB::raw("sold_quantity + {$qty}"),
                    ]);

                    return;
                }

                $modelClass::whereKey($id)->update([
                    'quantity' => DB::raw("quantity + {$qty}"),
                    'sold_quantity' => DB::raw("sold_quantity - {$qty}"),
                ]);

                return;

            case 'purchase':
                if ($restore) {
                    // Deleting a purchase removes that stock movement completely.
                    // Units sold afterwards remain valid and make live stock negative,
                    // just like a sale entered before its replenishing purchase.
                    if ($allowNegativePurchaseReversal) {
                        $modelClass::whereKey($id)->update([
                            'quantity' => DB::raw("quantity - {$qty}"),
                        ]);

                        return;
                    }

                    $updated = $modelClass::whereKey($id)
                        ->where('quantity', '>=', $qty)
                        ->update(['quantity' => DB::raw("quantity - {$qty}")]);

                    if (! $updated) {
                        $currentQty = (float) DB::table($table)->where('id', $id)->value('quantity');
                        throw $this->stockConflictException(
                            $lineIndex,
                            "Unable to reduce purchase item [{$name}] by {$qty}. Only {$currentQty} unused units can be removed because the rest was already used."
                        );
                    }

                    return;
                }

                $modelClass::whereKey($id)->update([
                    'quantity' => DB::raw("quantity + {$qty}"),
                ]);

                return;

            case 'purchase_return':
                if ($restore) {
                    $modelClass::whereKey($id)->update([
                        'quantity' => DB::raw("quantity + {$qty}"),
                    ]);

                    return;
                }

                $modelClass::whereKey($id)
                    ->update(['quantity' => DB::raw("quantity - {$qty}")]);

                return;
        }
    }

    private function normalizeReturnQuantities(Request $request, ?string $fallbackInvoiceType = null): void
    {
        $invoiceType = (string) $request->input('invoice_type', $fallbackInvoiceType);

        if (! in_array($invoiceType, ['sale_return', 'purchase_return'], true)) {
            return;
        }

        $items = $request->input('items', []);

        foreach ($items as $index => $item) {
            if (! isset($item['quantity']) || ! is_numeric($item['quantity'])) {
                continue;
            }

            // A return is recorded as a positive quantity; accept a negative
            // entry as its matching return quantity instead of rejecting it.
            $items[$index]['quantity'] = abs((float) $item['quantity']);
        }

        $request->merge(['items' => $items]);
    }

    private function hydrateInvoiceItemsPayload(Request $request): void
    {
        $payload = $request->input('invoice_items_payload');

        if (! is_string($payload) || $payload === '') {
            return;
        }

        $items = json_decode($payload, true);

        if (is_array($items)) {
            $request->merge(['items' => $items]);
        }
    }

    private function stockConflictException($lineIndex, string $message): ValidationException
    {
        $key = $lineIndex === null ? 'items' : "items.{$lineIndex}.quantity";

        return ValidationException::withMessages([
            $key => $message,
        ]);
    }

    private function collectOutOfStockLines(array $items, string $invoiceType, array $originalQuantities = []): array
    {
        if ($invoiceType !== 'sale') {
            return [];
        }

        $grouped = [];

        foreach ($items as $item) {
            $itemType = $item['item_type'] ?? null;
            $itemId = $item['item_id'] ?? null;
            $qty = $this->requestedLineBaseQuantity($item, $invoiceType);

            if (! $itemType || ! $itemId || $qty <= 0) {
                continue;
            }

            $key = $itemType.':'.$itemId;
            $grouped[$key] = ($grouped[$key] ?? 0) + $qty;
        }

        $shortages = [];

        foreach ($grouped as $key => $requestedQty) {
            [$itemType, $itemId] = explode(':', $key);
            $model = $this->findInvoiceProduct($itemType, $itemId);

            if (! $model) {
                continue;
            }

            $availableQty = (int) $model->quantity + (int) ($originalQuantities[$key] ?? 0);
            // An existing negative balance is already represented by its open
            // shortage alert. A new sale adds only its own uncovered quantity.
            $shortageQty = $requestedQty - max($availableQty, 0);

            if ($shortageQty <= 0) {
                continue;
            }

            $shortages[] = [
                'item_type' => $itemType,
                'item_id' => (int) $itemId,
                'item_name' => $itemType === 'book' ? ($model->title ?? 'Unknown Book') : ($model->name ?? 'Unknown Item'),
                'requested_quantity' => $requestedQty,
                'available_quantity' => $availableQty,
                'shortage_quantity' => $shortageQty,
            ];
        }

        return $shortages;
    }

    private function recordOutOfStockAlerts(array $shortages, Invoice $invoice, $user): void
    {
        foreach ($shortages as $shortage) {
            $alert = OutOfStockAlert::query()
                ->where('item_type', $shortage['item_type'])
                ->where('item_id', $shortage['item_id'])
                ->whereNull('resolved_at')
                ->latest()
                ->first();

            if ($alert) {
                $alert->update([
                    'pending_quantity' => (int) $alert->pending_quantity + (int) $shortage['shortage_quantity'],
                    'last_shortage_quantity' => (int) $shortage['shortage_quantity'],
                    'stock_before' => (int) $shortage['available_quantity'],
                    'triggered_by_user_id' => $user?->id,
                    'customer_id' => $invoice->customer_id,
                    'last_invoice_id' => $invoice->id,
                    'resolved_at' => null,
                ]);

                continue;
            }

            OutOfStockAlert::create([
                'item_type' => $shortage['item_type'],
                'item_id' => $shortage['item_id'],
                'pending_quantity' => (int) $shortage['shortage_quantity'],
                'last_shortage_quantity' => (int) $shortage['shortage_quantity'],
                'stock_before' => (int) $shortage['available_quantity'],
                'triggered_by_user_id' => $user?->id,
                'customer_id' => $invoice->customer_id,
                'last_invoice_id' => $invoice->id,
            ]);
        }
    }

    private function resolveOutOfStockAlerts(array $purchasedItems): void
    {
        foreach ($purchasedItems as $purchase) {
            $remainingPurchaseQty = (int) ($purchase['quantity'] ?? 0);

            if ($remainingPurchaseQty <= 0) {
                continue;
            }

            $alerts = OutOfStockAlert::query()
                ->where('item_type', $purchase['item_type'])
                ->where('item_id', $purchase['item_id'])
                ->whereNull('resolved_at')
                ->orderBy('created_at')
                ->get();

            foreach ($alerts as $alert) {
                if ($remainingPurchaseQty <= 0) {
                    break;
                }

                $pendingQty = (int) $alert->pending_quantity;
                if ($pendingQty <= 0) {
                    $alert->update(['resolved_at' => now()]);

                    continue;
                }

                $settledQty = min($pendingQty, $remainingPurchaseQty);

                // Stock was made negative when the backordered sale was recorded,
                // so the purchase increment has already reduced the deficit. Only
                // settle the alert here; deducting stock again would count it twice.

                $newPendingQty = $pendingQty - $settledQty;
                $remainingPurchaseQty -= $settledQty;

                $alert->update([
                    'pending_quantity' => $newPendingQty,
                    'resolved_at' => $newPendingQty === 0 ? now() : null,
                ]);
            }
        }
    }

    // ---------------- PRINT ----------------
    public function preview(Invoice $invoice)
    {
        $invoice->load(['items.actualItem', 'customer:id,name', 'supplier:id,name', 'user:id,name']);

        return view('invoices.partials.hover-preview-content', compact('invoice'));
    }

    public function print(Request $request, Invoice $invoice)
    {
        $invoice->load('items.actualItem', 'customer', 'supplier');
        $user = Auth::user();
        $receiptPrinterService = app(ReceiptPrinterService::class);
        $isCashCustomerInvoice = $this->isCashCustomerInvoice($invoice);
        $printLayout = (string) $request->query('layout', '');

        if (! in_array($printLayout, ['receipt', 'a4', 'large'], true)) {
            $printLayout = $isCashCustomerInvoice ? 'receipt' : 'a4';
        }

        $supplierOutstandingBalance = $invoice->supplier
            ? $this->calculateSupplierOutstandingBalance($invoice->supplier->id)
            : null;
        $customerOutstandingBalance = $invoice->customer
            ? $this->calculateCustomerOutstandingBalance($invoice->customer->id)
            : null;

        return view('invoices.print', [
            'invoice' => $invoice,
            'user' => $user,
            'supplierOutstandingBalance' => $supplierOutstandingBalance,
            'customerOutstandingBalance' => $customerOutstandingBalance,
            'paymentSummary' => session('invoice_payment_summary')
                ?? $this->buildPrintablePaymentSummary(request(), $invoice),
            'receiptPrinters' => $receiptPrinterService->availablePrinters(),
            'printLayout' => $printLayout,
            'isCashCustomerInvoice' => $isCashCustomerInvoice,
            'supplierBalanceSummary' => $supplierOutstandingBalance !== null
                ? $this->formatSupplierBalanceSummary($supplierOutstandingBalance)
                : null,
            'customerBalanceSummary' => $customerOutstandingBalance !== null
                ? $this->formatCustomerBalanceSummary($customerOutstandingBalance)
                : null,
            'printBackUrl' => $this->validatedInvoicePrintBackUrl($request),
        ]);
    }

    public function directPrint(Request $request, Invoice $invoice, ReceiptPrinterService $receiptPrinterService)
    {
        try {
            $printerLabels = $receiptPrinterService->printInvoiceToAll($invoice);
        } catch (Throwable $exception) {
            return redirect()
                ->route('invoices.print', [
                    'invoice' => $invoice->id,
                    'back' => $request->input('back'),
                    'layout' => $request->input('layout'),
                ])
                ->with('error', 'Direct printer connection failed. '.$exception->getMessage());
        }

        return redirect()
            ->route('invoices.print', [
                'invoice' => $invoice->id,
                'back' => $request->input('back'),
                'layout' => $request->input('layout'),
            ])
            ->with('success', 'Invoice sent to '.implode(' and ', $printerLabels).'.');
    }

    private function isCashCustomerInvoice(Invoice $invoice): bool
    {
        $customer = $invoice->customer;

        if (! $customer) {
            return false;
        }

        return (bool) $customer->is_system
            || strcasecmp(trim((string) $customer->name), 'Cash Customer') === 0;
    }

    private function validatedInvoicePrintBackUrl(Request $request): string
    {
        $backUrl = (string) $request->query('back', '');

        if ($backUrl !== '') {
            $appUrl = rtrim(url('/'), '/');

            if (str_starts_with($backUrl, $appUrl.'/') || $backUrl === $appUrl) {
                return $backUrl;
            }

            if (str_starts_with($backUrl, '/') && ! str_starts_with($backUrl, '//')) {
                return $backUrl;
            }
        }

        return route('invoices.index');
    }

    private function validatePurchaseReturnItemsForSupplier(
        string $invoiceType,
        ?int $supplierId,
        array $items,
        ?Invoice $existingInvoice = null
    ): void {
        if ($invoiceType !== 'purchase_return' || ! $supplierId) {
            return;
        }

        $requestedByItem = [];

        foreach ($items as $index => $item) {
            $itemType = $item['item_type'] ?? null;
            $itemId = (int) ($item['item_id'] ?? 0);
            $quantity = $this->requestedLineBaseQuantity($item, $invoiceType);

            if (! $itemType || $itemId <= 0 || $quantity <= 0) {
                continue;
            }

            $key = $itemType.':'.$itemId;
            $requestedByItem[$key]['item_type'] = $itemType;
            $requestedByItem[$key]['item_id'] = $itemId;
            $requestedByItem[$key]['quantity'] = ($requestedByItem[$key]['quantity'] ?? 0) + $quantity;
        }

        foreach ($requestedByItem as $row) {
            $baseQuantityExpression = DB::raw(
                'COALESCE(NULLIF(invoice_items.base_quantity, 0), invoice_items.quantity * COALESCE(NULLIF(invoice_items.unit_multiplier, 0), 1))'
            );

            $purchasedQuantity = (int) InvoiceItem::query()
                ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
                ->where('invoices.supplier_id', $supplierId)
                ->where('invoices.invoice_type', 'purchase')
                ->where('invoice_items.item_type', $row['item_type'])
                ->where('invoice_items.item_id', $row['item_id'])
                ->sum($baseQuantityExpression);

            $returnedQuantity = (int) InvoiceItem::query()
                ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
                ->where('invoices.supplier_id', $supplierId)
                ->where('invoices.invoice_type', 'purchase_return')
                ->where('invoice_items.item_type', $row['item_type'])
                ->where('invoice_items.item_id', $row['item_id'])
                ->when($existingInvoice, fn ($query) => $query->where('invoices.id', '!=', $existingInvoice->id))
                ->sum($baseQuantityExpression);

            $product = $this->findInvoiceProduct($row['item_type'], $row['item_id']);

            $stockQuantity = max((int) ($product?->quantity ?? 0), 0);

            if ($existingInvoice
                && $existingInvoice->invoice_type === 'purchase_return'
                && (int) $existingInvoice->supplier_id === $supplierId) {
                $stockQuantity += (int) $existingInvoice->items
                    ->where('item_type', $row['item_type'])
                    ->where('item_id', $row['item_id'])
                    ->sum(fn ($item) => $this->invoiceItemBaseQuantity($item));
            }

            $availableQuantity = min(
                max($purchasedQuantity - $returnedQuantity, 0),
                $stockQuantity
            );

            if ($availableQuantity >= (int) $row['quantity']) {
                continue;
            }

            $itemName = $row['item_type'] === 'book'
                ? ($product?->title ?? 'Unknown Book')
                : ($product?->name ?? 'Unknown Item');

            throw ValidationException::withMessages([
                'items' => "You cannot return [{$itemName}] to this supplier. Available returnable quantity for the selected supplier is {$availableQuantity}.",
            ]);
        }
    }

    private function calculateSupplierOutstandingBalance(int $supplierId): float
    {
        $invoiceBalance = (float) Invoice::query()
            ->where('supplier_id', $supplierId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoice_type = 'purchase' THEN remaining
                        WHEN invoice_type = 'purchase_return' THEN -remaining
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $adjustmentCredits = Schema::hasTable('supplier_discount_adjustments')
            ? (float) SupplierDiscountAdjustment::query()
                ->where('supplier_id', $supplierId)
                ->sum('total_amount')
            : 0.0;

        $directCashSettlements = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('supplier_id', $supplierId)
            ->get()
            ->sum(function (CashboxTransaction $tx) {
                $normalizedAmount = (float) ($tx->amount_usd ?? $tx->amount ?? 0);

                return $tx->type === 'expense' ? $normalizedAmount : -$normalizedAmount;
            });

        $manualBalanceChange = Schema::hasTable('supplier_balance_adjustments')
            ? (float) \App\Models\SupplierBalanceAdjustment::query()
                ->where('supplier_id', $supplierId)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
                ->value('balance')
            : 0.0;

        return $invoiceBalance - $adjustmentCredits - $directCashSettlements + $manualBalanceChange;
    }

    private function ensurePurchaseInvoiceIsNotAdjustmentLocked(Invoice $invoice): void
    {
        if ($invoice->invoice_type !== 'purchase') {
            return;
        }

        $hasAdjustments = $invoice->supplierDiscountAdjustmentLines()->exists();

        if (! $hasAdjustments) {
            return;
        }

        throw ValidationException::withMessages([
            'invoice' => 'This purchase invoice is locked because a supplier discount adjustment was created from it. Create a new adjustment document instead of editing or deleting the original purchase.',
        ]);
    }

    private function calculateCustomerOutstandingBalance(int $customerId): float
    {
        $invoiceBalance = (float) Invoice::query()
            ->where('customer_id', $customerId)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoice_type = 'sale' THEN remaining
                        WHEN invoice_type = 'sale_return' THEN -remaining
                        ELSE 0
                    END
                ), 0) as balance
            ")
            ->value('balance');

        $directCashBalance = (float) CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('customer_id', $customerId)
            ->where('type', 'income')
            ->get()
            ->sum(function (CashboxTransaction $tx) {
                $normalizedAmount = (float) ($tx->amount_usd ?? $tx->amount ?? 0);

                return $tx->type === 'income' ? $normalizedAmount : -$normalizedAmount;
            });

        $manualBalanceChange = Schema::hasTable('customer_balance_adjustments')
            ? (float) \App\Models\CustomerBalanceAdjustment::query()
                ->where('customer_id', $customerId)
                ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END), 0) as balance")
                ->value('balance')
            : 0.0;

        return $invoiceBalance - $directCashBalance + $manualBalanceChange;
    }

    private function formatSupplierBalanceSummary(float $balance): array
    {
        return [
            'label' => $balance < 0 ? 'Supplier Owes Us:' : 'Supplier Credit:',
            'amount' => abs($balance),
        ];
    }

    private function formatCustomerBalanceSummary(float $balance): array
    {
        return [
            'label' => $balance < 0 ? 'Customer Credit:' : 'Customer Balance:',
            'amount' => abs($balance),
        ];
    }

    // ---------------- SEARCH PRODUCTS ----------------
    public function searchProducts(Request $request)
    {
        $query = trim((string) ($request->get('search') ?: $request->get('query', '')));

        if (! $query) {
            return response()->json([], 200); // return empty if no input
        }

        try {
            $tokens = $this->tokenizeProductSearch($query);
            if ($tokens === []) {
                return response()->json([], 200);
            }

            $booksQuery = \App\Models\Book::query()
                ->with(['subcategory', 'units'])
                ->select(['id', 'title', 'image_path', 'code', 'sale_price', 'purchase_price', 'quantity', 'book_subcategory_id', 'school_names', 'grade_names']);
            $this->applyBookProductSearchConstraints($booksQuery, $tokens);
            $books = $booksQuery
                ->limit(50)
                ->get()
                ->map(function ($b) {
                    return [
                        'id' => $b->id,
                        'unique_id' => 'book_'.$b->id,
                        'name' => $b->title,
                        'image_url' => $b->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($b->image_path) : null,
                        'code' => $b->code,
                        'item_type' => 'book',
                        'desc' => $b->title,
                        'sale_price' => (float) ($b->sale_price ?? 0),
                        'purchase_price' => (float) ($b->purchase_price ?? 0),
                        'subcategory' => $b->subcategory->name ?? '-',
                        'schools' => $b->school_names ?? [],
                        'grades' => $b->grade_names ?? [],
                        'search_terms' => collect([$b->school_names ?? [], $b->grade_names ?? []])->flatten()->implode(' '),
                        'remaining_stock' => (int) ($b->quantity ?? 0),
                        'units' => $this->productUnitsPayload($b),
                    ];
                });

            $stationeriesQuery = \App\Models\Stationery::query()
                ->with(['subcategory', 'units'])
                ->select(['id', 'name', 'image_path', 'code', 'sale_price', 'purchase_price', 'quantity', 'stationery_subcategory_id']);
            $this->applyProductSearchConstraints($stationeriesQuery, 'name', $tokens);
            $stationeries = $stationeriesQuery
                ->limit(50)
                ->get()
                ->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'unique_id' => 'stationery_'.$s->id,
                        'name' => $s->name,
                        'image_url' => $s->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->image_path) : null,
                        'code' => $s->code,
                        'item_type' => 'stationery',
                        'desc' => $s->name,
                        'sale_price' => (float) ($s->sale_price ?? 0),
                        'purchase_price' => (float) ($s->purchase_price ?? 0),
                        'subcategory' => $s->subcategory->name ?? '-',
                        'remaining_stock' => (int) ($s->quantity ?? 0),
                        'units' => $this->productUnitsPayload($s),
                    ];
                });

            $collections = BookCollection::query()
                ->with('items.book')
                ->where(function ($builder) use ($tokens) {
                    foreach ($tokens as $token) {
                        $builder->where(function ($inner) use ($token) {
                            $inner->whereRaw('LOWER(name) like ?', ['%'.$token.'%'])
                                ->orWhereRaw('LOWER(code) like ?', ['%'.$token.'%']);
                        });
                    }
                })
                ->limit(50)->get()->map(fn (BookCollection $collection) => [
                    'id' => $collection->id,
                    'unique_id' => 'book_collection_'.$collection->id,
                    'name' => $collection->name,
                    'code' => $collection->code,
                    'item_type' => 'book_collection',
                    'desc' => $collection->name,
                    'sale_price' => $collection->sale_price,
                    'purchase_price' => $collection->purchase_price,
                    'subcategory' => 'Book Collection',
                    'remaining_stock' => $collection->quantity,
                    'units' => $this->productUnitsPayload($collection),
                ]);

            $results = $this->rankProductSearchResults($books->concat($stationeries)->concat($collections)->values(), $query)
                ->values()
                ->take(20)
                ->map(function (array $item) use ($query) {
                    $item['is_exact_barcode_match'] = $this->invoiceBarcodeMatchesScan(
                        (string) ($item['code'] ?? ''),
                        $query
                    );

                    return $item;
                });

            if ($results->isEmpty()) {
                return response()->json([], 200);
            }

            return response()->json($results);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function invoiceBarcodeMatchesScan(string $storedCode, string $scannedCode): bool
    {
        $storedCode = strtoupper(trim($storedCode));
        $scannedCode = strtoupper(trim($scannedCode));

        if ($storedCode === '' || $scannedCode === '') {
            return false;
        }

        if ($storedCode === $scannedCode) {
            return true;
        }

        // Some keyboard-wedge readers omit the first character from the generated
        // ST######## and BK######## labels. Treat those shortened values as exact
        // invoice scans without changing the barcode saved on the product.
        if (preg_match('/^T\d{8}$/', $scannedCode) === 1) {
            return $storedCode === 'S'.$scannedCode;
        }

        if (preg_match('/^K\d{8}$/', $scannedCode) === 1) {
            return $storedCode === 'B'.$scannedCode;
        }

        return false;
    }

    private function applyBookProductSearchConstraints($query, array $tokens): void
    {
        $title = $this->normalizedProductSearchSqlExpression('title');
        $code = $this->normalizedProductSearchSqlExpression('code');
        $schools = $this->normalizedProductSearchSqlExpression('school_names');
        $grades = $this->normalizedProductSearchSqlExpression('grade_names');

        $query->where(function ($builder) use ($tokens, $title, $code, $schools, $grades) {
            foreach ($tokens as $token) {
                $builder->where(function ($inner) use ($title, $code, $schools, $grades, $token) {
                    $inner->whereRaw($title.' like ?', ['%'.$token.'%'])
                        ->orWhereRaw($code.' like ?', ['%'.$token.'%'])
                        ->orWhereRaw($schools.' like ?', ['%'.$token.'%'])
                        ->orWhereRaw($grades.' like ?', ['%'.$token.'%']);
                });
            }
        });
    }

    private function eligibleCustomerOptions(?int $includeCustomerId = null)
    {
        if (! $this->businessPartnersReady()) {
            return Customer::query()
                ->orderBy('customer_type')
                ->orderBy('name')
                ->get(['id', 'name', 'customer_type']);
        }

        return Customer::query()
            ->with('partnerLink.partner')
            ->where(function ($query) use ($includeCustomerId) {
                $query->whereDoesntHave('partnerLink')
                    ->orWhereHas('partnerLink.partner', function ($partnerQuery) {
                        $partnerQuery->where('is_active', true)
                            ->where('is_customer', true)
                            ->where('customer_role_active', true);
                    });

                if ($includeCustomerId) {
                    $query->orWhereKey($includeCustomerId);
                }
            })
            ->orderBy('customer_type')
            ->orderBy('name')
            ->get(['id', 'name', 'customer_type']);
    }

    private function eligibleSupplierOptions(?int $includeSupplierId = null)
    {
        if (! $this->businessPartnersReady()) {
            return Supplier::query()->orderBy('name')->get(['id', 'name']);
        }

        return Supplier::query()
            ->with('partnerLink.partner')
            ->where(function ($query) use ($includeSupplierId) {
                $query->whereDoesntHave('partnerLink')
                    ->orWhereHas('partnerLink.partner', function ($partnerQuery) {
                        $partnerQuery->where('is_active', true)
                            ->where('is_supplier', true)
                            ->where('supplier_role_active', true);
                    });

                if ($includeSupplierId) {
                    $query->orWhereKey($includeSupplierId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function ensureEligibleInvoiceParty(
        string $invoiceType,
        int $customerId,
        int $supplierId,
        ?Invoice $existingInvoice = null
    ): void {
        if (! $this->businessPartnersReady()) {
            return;
        }

        if (in_array($invoiceType, ['sale', 'sale_return'], true) && $customerId) {
            if ($existingInvoice?->customer_id === $customerId) {
                return;
            }

            $customer = Customer::query()->with('partnerLink.partner')->find($customerId);
            $partner = $customer?->partnerLink?->partner;
            if ($partner && (! $partner->is_active || ! $partner->is_customer || ! $partner->customer_role_active)) {
                throw ValidationException::withMessages(['customer_id' => 'The selected partner does not have an active customer role.']);
            }
        }

        if (in_array($invoiceType, ['purchase', 'purchase_return'], true) && $supplierId) {
            if ($existingInvoice?->supplier_id === $supplierId) {
                return;
            }

            $supplier = Supplier::query()->with('partnerLink.partner')->find($supplierId);
            $partner = $supplier?->partnerLink?->partner;
            if ($partner && (! $partner->is_active || ! $partner->is_supplier || ! $partner->supplier_role_active)) {
                throw ValidationException::withMessages(['supplier_id' => 'The selected partner does not have an active supplier role.']);
            }
        }
    }

    private function invoiceCustomerFilterOptions(string $customerType)
    {
        $query = Customer::query()->where('customer_type', $customerType)->orderBy('name');

        if ($this->businessPartnersReady()) {
            $query->with('partnerLink.partner');
        }

        return $query->get(['id', 'name']);
    }

    private function invoiceSupplierFilterOptions()
    {
        $query = Supplier::query()->orderBy('name');

        if ($this->businessPartnersReady()) {
            $query->with('partnerLink.partner');
        }

        return $query->get(['id', 'name']);
    }

    private function businessPartnersReady(): bool
    {
        return Schema::hasTable('partners') && Schema::hasTable('partner_links');
    }

    /**
     * Fetch latest purchase price of a product from a supplier
     */
    public function getItemPrice($type, $itemId, $supplierId)
    {
        $item = InvoiceItem::whereHas('invoice', function ($q) use ($supplierId) {
            $q->where('invoice_type', 'purchase')->where('supplier_id', $supplierId);
        })->where('item_id', $itemId)
            ->where('item_type', $type)
            ->orderBy('created_at', 'desc')
            ->first();

        return response()->json(['price' => $item->purchase_price ?? null]);
    }

    /**
     * Fetch price history for comparison table
     */
    public function priceHistory($id)
    {
        $items = \App\Models\InvoiceItem::with(['invoice.supplier'])
            ->where('item_id', $id)
            ->whereHas('invoice', function ($q) {
                $q->where('invoice_type', 'purchase');
            })
            ->get();

        $history = [];

        foreach ($items as $item) {
            $supplier = $item->invoice->supplier->name ?? 'Unknown';
            $price = $item->purchase_price;

            if (! isset($history[$supplier]) || $price < $history[$supplier]) {
                $history[$supplier] = $price;
            }
        }

        return response()->json($history);
    }
}
