<?php

namespace App\Http\Controllers;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\Supplier;
use App\Services\PartnerManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    public function __construct(private readonly PartnerManagementService $partners) {}

    public function index(Request $request)
    {
        $query = Partner::query()
            ->select('partners.*')
            ->leftJoin('partner_links', 'partner_links.partner_id', '=', 'partners.id')
            ->leftJoin('customers', 'customers.id', '=', 'partner_links.customer_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'partner_links.supplier_id')
            ->with(['link.customer', 'link.supplier']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search) {
                $builder->where('partners.name', 'like', "%{$search}%")
                    ->orWhere('partners.phone', 'like', "%{$search}%")
                    ->orWhere('partners.email', 'like', "%{$search}%")
                    ->orWhere('customers.name', 'like', "%{$search}%")
                    ->orWhere('suppliers.name', 'like', "%{$search}%");
            });
        }

        match ($request->input('type')) {
            'customer' => $query->where('partners.is_customer', true)->where('partners.is_supplier', false),
            'supplier' => $query->where('partners.is_supplier', true)->where('partners.is_customer', false),
            'both' => $query->where('partners.is_customer', true)->where('partners.is_supplier', true),
            default => null,
        };

        match ($request->input('status')) {
            'active' => $query->where('partners.is_active', true),
            'inactive' => $query->where('partners.is_active', false),
            default => null,
        };

        if ($request->input('balance') === 'outstanding') {
            $query->where(function ($builder) {
                $builder->where('customers.credit_balance', '!=', 0)
                    ->orWhere('suppliers.credit_balance', '!=', 0);
            });
        }

        if ($request->input('type') === 'unassociated') {
            $query->whereRaw('1 = 0');
        }

        match ($request->input('sort', 'name_asc')) {
            'name_desc' => $query->orderByDesc('partners.name'),
            'newest' => $query->orderByDesc('partners.id'),
            'receivable_desc' => $query->orderByRaw('COALESCE(customers.credit_balance, 0) DESC'),
            'payable_desc' => $query->orderByRaw('COALESCE(suppliers.credit_balance, 0) DESC'),
            default => $query->orderBy('partners.name'),
        };

        $partners = $query->paginate(25)->withQueryString();
        $summary = [
            'total' => Partner::query()->count(),
            'customer_only' => Partner::query()->where('is_customer', true)->where('is_supplier', false)->count(),
            'supplier_only' => Partner::query()->where('is_supplier', true)->where('is_customer', false)->count(),
            'both' => Partner::query()->where('is_customer', true)->where('is_supplier', true)->count(),
            'receivable' => (float) Customer::query()->where('credit_balance', '>', 0)->whereHas('partnerLink')->sum('credit_balance'),
            'payable' => (float) Supplier::query()->where('credit_balance', '>', 0)->whereHas('partnerLink')->sum('credit_balance'),
        ];

        $unlinkedCustomers = Customer::query()->whereDoesntHave('partnerLink')->orderBy('name')->limit(100)->get();
        $unlinkedSuppliers = Supplier::query()->whereDoesntHave('partnerLink')->orderBy('name')->limit(100)->get();

        return view('partners.index', compact('partners', 'summary', 'unlinkedCustomers', 'unlinkedSuppliers'));
    }

    public function create()
    {
        return view('partners.create', [
            'partner' => new Partner(['is_active' => true]),
            'creationToken' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->partnerRules() + [
            'account_type' => ['required', Rule::in(['customer', 'supplier', 'both'])],
            'creation_token' => ['required', 'uuid'],
        ]);

        $partner = $this->partners->create($validated, $request->user());

        return redirect()->route('partners.show', $partner)->with('success', 'Business partner created successfully.');
    }

    public function show(Partner $partner)
    {
        $partner->load([
            'link.customer.invoices' => fn ($query) => $query->whereIn('invoice_type', ['sale', 'sale_return'])->latest('date'),
            'link.customer.cashTransactions' => fn ($query) => $query->latest('date'),
            'link.customer.balanceAdjustments' => fn ($query) => $query->latest('date'),
            'link.supplier.invoices' => fn ($query) => $query->whereIn('invoice_type', ['purchase', 'purchase_return'])->latest('date'),
            'link.supplier.cashTransactions' => fn ($query) => $query->latest('date'),
            'link.supplier.balanceAdjustments' => fn ($query) => $query->latest('date'),
            'link.supplier.discountAdjustments' => fn ($query) => $query->latest('date'),
            'activityLogs.user',
        ]);

        $customerInvoices = collect($partner->customer?->invoices ?? []);
        $supplierInvoices = collect($partner->supplier?->invoices ?? []);
        $customerCash = collect($partner->customer?->cashTransactions ?? []);
        $supplierCash = collect($partner->supplier?->cashTransactions ?? []);

        $financials = [
            'sales' => (float) $customerInvoices->where('invoice_type', 'sale')->sum('total'),
            'sales_returns' => (float) $customerInvoices->where('invoice_type', 'sale_return')->sum('total'),
            'purchases' => (float) $supplierInvoices->where('invoice_type', 'purchase')->sum('total'),
            'purchase_returns' => (float) $supplierInvoices->where('invoice_type', 'purchase_return')->sum('total'),
            'customer_payments' => (float) $customerInvoices->sum('paid') + (float) $customerCash->where('type', 'income')->sum('amount_usd'),
            'supplier_payments' => (float) $supplierInvoices->sum('paid') + (float) $supplierCash->where('type', 'expense')->sum('amount_usd'),
            'receivable' => $partner->accounts_receivable,
            'payable' => $partner->accounts_payable,
            'net' => $partner->net_balance,
        ];

        $statement = $customerInvoices->concat($supplierInvoices)->map(fn (Invoice $invoice) => [
            'date' => $invoice->date,
            'kind' => Str::headline($invoice->invoice_type),
            'reference' => 'Invoice #'.$invoice->id,
            'amount' => (float) $invoice->total,
            'url' => route('invoices.show', $invoice),
        ])->concat($customerCash->concat($supplierCash)->map(fn (CashboxTransaction $transaction) => [
            'date' => $transaction->date,
            'kind' => $transaction->type === 'income' ? 'Receipt' : 'Payment',
            'reference' => $transaction->reference ?: 'Cashbox #'.$transaction->id,
            'amount' => (float) ($transaction->amount_usd ?? $transaction->amount),
            'url' => route('cashbox.index'),
        ]))->sortByDesc('date')->values();

        return view('partners.show', compact('partner', 'customerInvoices', 'supplierInvoices', 'customerCash', 'supplierCash', 'financials', 'statement'));
    }

    public function edit(Partner $partner)
    {
        $partner->load('link.customer', 'link.supplier');

        return view('partners.edit', compact('partner'));
    }

    public function update(Request $request, Partner $partner)
    {
        $validated = $request->validate($this->partnerRules() + [
            'is_active' => ['nullable', 'boolean'],
            'customer_role_active' => ['nullable', 'boolean'],
            'supplier_role_active' => ['nullable', 'boolean'],
            'add_customer_role' => ['nullable', 'boolean'],
            'add_supplier_role' => ['nullable', 'boolean'],
        ]);

        $partner = $this->partners->update($partner, $validated, $request->user());

        return redirect()->route('partners.show', $partner)->with('success', 'Business partner updated successfully.');
    }

    public function association()
    {
        $customers = Customer::query()
            ->with('partnerLink.partner')
            ->withCount(['invoices as sales_count' => fn ($query) => $query->whereIn('invoice_type', ['sale', 'sale_return'])])
            ->orderBy('name')->get();
        $suppliers = Supplier::query()
            ->with('partnerLink.partner')
            ->withCount(['invoices as purchases_count' => fn ($query) => $query->whereIn('invoice_type', ['purchase', 'purchase_return'])])
            ->orderBy('name')->get();

        return view('partners.associate', compact('customers', 'suppliers'));
    }

    public function associate(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id', 'required_without:supplier_id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id', 'required_without:customer_id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'confirmed' => ['accepted'],
        ]);

        $partner = $this->partners->associate($validated, $request->user());

        return redirect()->route('partners.show', $partner)->with('success', 'Accounts associated without changing any historical transaction.');
    }

    public function unlink(Request $request, Partner $partner, string $role)
    {
        $request->validate(['confirmed' => ['accepted']]);
        $partner = $this->partners->unlinkRole($partner, $role, $request->user());

        return redirect()->route('partners.show', $partner)->with('success', 'The incorrect association was split safely. Original records and transactions were preserved.');
    }

    private function partnerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
