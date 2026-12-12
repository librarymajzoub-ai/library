<?php

namespace App\Http\Controllers;

use App\Models\CashboxTransaction;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Models\SupplierBalanceAdjustment;
use App\Models\SupplierDiscountAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SupplierController extends Controller
{
    /**
     * Display a listing of suppliers
     */
    public function index(Request $request)
    {
        $query = Supplier::with(['invoices' => function ($q) {
            $q->whereIn('invoice_type', ['purchase', 'purchase_return']);
        }]);

        // Search by name, phone, or email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('phone', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%");
            });
        }

        // Sorting
        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'name_asc': $query->orderBy('name', 'asc');
                    break;
                case 'name_desc': $query->orderBy('name', 'desc');
                    break;
                case 'phone_asc': $query->orderBy('phone', 'asc');
                    break;
                case 'phone_desc': $query->orderBy('phone', 'desc');
                    break;
                case 'email_asc': $query->orderBy('email', 'asc');
                    break;
                case 'email_desc': $query->orderBy('email', 'desc');
                    break;
            }
        } else {
            $query->orderBy('name', 'asc'); // default sort
        }

        $suppliers = $query->get()->map(function ($supplier) {
            $summary = $this->buildSupplierFinancialSummary($supplier, $supplier->invoices);
            $supplier->credit_balance = $summary['balance'];
            $supplier->invoice_paid_total = $summary['invoice_paid'];
            $supplier->direct_cash_total = $summary['direct_cash'];
            $supplier->net_paid_total = $summary['net_paid'];

            return $supplier;
        });

        return view('suppliers.index', compact('suppliers'));
    }

    /**
     * Show the form for creating a new supplier
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Store a newly created supplier
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:suppliers,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
        ]);

        Supplier::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'credit_balance' => 0, // start clean
        ]);

        return $this->redirectToIndexWithFilters($request, 'suppliers.index')
            ->with('success', 'Supplier added successfully');
    }

    /**
     * Display supplier details + financial info
     */
    public function show(Request $request, $id)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $supplier = Supplier::with([
            'invoices' => function ($q) use ($from, $to) {
                $q->whereIn('invoice_type', ['purchase', 'purchase_return'])
                    ->with('user')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
            'cashTransactions' => function ($q) use ($from, $to) {
                $q->whereNull('invoice_id')->affectsAccountBalance()
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest();
            },
            'discountAdjustments' => function ($q) use ($from, $to) {
                $q->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
            'balanceAdjustments' => function ($q) use ($from, $to) {
                $q->with('user')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
        ])->findOrFail($id);

        $purchaseInvoices = $supplier->invoices->whereIn('invoice_type', ['purchase', 'purchase_return'])->values();
        $summary = $this->buildSupplierFinancialSummary(
            $supplier,
            $purchaseInvoices,
            $supplier->cashTransactions,
            $supplier->discountAdjustments,
            $supplier->balanceAdjustments
        );
        $balanceFlow = $this->buildSupplierBalanceFlowForRange($supplier, $from, $to);
        $supplier->credit_balance = $summary['balance'];

        return view('suppliers.show', compact('supplier', 'purchaseInvoices', 'summary', 'balanceFlow', 'from', 'to'));
    }

    public function storeBalanceAdjustment(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'entry_type' => 'required|in:external_purchase,external_payment,manual_debit,manual_credit',
            'amount' => 'required|numeric|min:0.001|max:99999999999.999',
            'date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'description' => 'required|string|max:2000',
        ]);

        $validated['direction'] = in_array($validated['entry_type'], ['external_purchase', 'manual_debit'], true)
            ? 'debit'
            : 'credit';
        $validated['user_id'] = $request->user()?->id;
        DB::transaction(function () use ($supplier, $validated) {
            if ($validated['entry_type'] === 'external_payment') {
                CashboxTransaction::create([
                    'supplier_id' => $supplier->id,
                    'type' => 'expense',
                    'amount' => $validated['amount'],
                    'amount_usd' => $validated['amount'],
                    'currency' => 'USD',
                    'date' => $validated['date'],
                    'reference' => $validated['reference'] ?? null,
                    'description' => $validated['description'],
                ]);
            } else {
                $supplier->balanceAdjustments()->create($validated);
            }
        });

        return redirect()->route('suppliers.show', [
            'supplier' => $supplier->id,
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ])->with('success', 'Supplier balance entry recorded successfully.');
    }

    public function destroyBalanceAdjustment(Supplier $supplier, SupplierBalanceAdjustment $adjustment)
    {
        abort_unless($adjustment->supplier_id === $supplier->id, 404);
        DB::transaction(fn () => $adjustment->delete());

        return back()->with('success', 'Supplier balance entry deleted successfully.');
    }

    /**
     * Show the form for editing the supplier
     */
    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update the supplier
     */
    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:suppliers,email,'.$supplier->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
        ]);

        $supplier->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
        ]);

        return $this->redirectToIndexWithFilters($request, 'suppliers.index')
            ->with('success', 'Supplier updated successfully');
    }

    /**
     * Remove the supplier
     */
    public function destroy(Request $request, Supplier $supplier)
    {
        if (Schema::hasTable('partner_links') && $supplier->partnerLink()->exists()) {
            return $this->redirectToIndexWithFilters($request, 'suppliers.index')
                ->with('error', 'A linked business-partner supplier cannot be deleted. Deactivate its supplier role instead.');
        }

        // Prevent delete if supplier has invoices
        if ($supplier->invoices()->count() > 0) {
            return $this->redirectToIndexWithFilters($request, 'suppliers.index')
                ->with('error', 'Cannot delete supplier with invoices');
        }

        $supplier->delete();

        return $this->redirectToIndexWithFilters($request, 'suppliers.index')
            ->with('success', 'Supplier deleted successfully');
    }

    public function print(Request $request, Supplier $supplier)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $requestedSections = $request->boolean('sections_selected')
            ? $request->input('sections', [])
            : ['summary', 'balance_activity', 'invoices', 'transactions', 'rebates'];
        $printSections = collect($requestedSections)
            ->intersect(['summary', 'balance_activity', 'invoices', 'transactions', 'rebates'])
            ->values()->all();

        $supplier->load([
            'invoices' => function ($q) use ($from, $to) {
                $q->whereIn('invoice_type', ['purchase', 'purchase_return'])
                    ->with('user')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
            'cashTransactions' => function ($q) use ($from, $to) {
                $q->whereNull('invoice_id')->affectsAccountBalance()
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest();
            },
            'discountAdjustments' => function ($q) use ($from, $to) {
                $q->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
            'balanceAdjustments' => function ($q) use ($from, $to) {
                $q->with('user')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to));
            },
        ]);

        $summary = $this->buildSupplierFinancialSummary(
            $supplier,
            $supplier->invoices->whereIn('invoice_type', ['purchase', 'purchase_return'])->values(),
            $supplier->cashTransactions,
            $supplier->discountAdjustments,
            $supplier->balanceAdjustments
        );
        $supplier->credit_balance = $summary['balance'];
        $statementFlow = $this->buildSupplierBalanceFlowForRange($supplier, null, $to);
        $balanceFlow = $from
            ? $statementFlow->filter(fn ($event) => \Carbon\Carbon::parse($event['date'])->toDateString() >= $from)->values()
            : $statementFlow;
        $statementOpeningBalance = $balanceFlow->isNotEmpty()
            ? (float) $balanceFlow->last()['balance_before']
            : (float) ($statementFlow->first()['balance_after'] ?? 0);

        return view('suppliers.print', compact('supplier', 'summary', 'balanceFlow', 'printSections', 'from', 'to', 'statementOpeningBalance'));
    }

    public function combinedInvoicesPrint(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'invoice_ids' => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['integer', 'distinct'],
        ]);

        $invoices = Invoice::query()
            ->where('supplier_id', $supplier->id)
            ->whereIn('invoice_type', ['purchase', 'purchase_return'])
            ->whereIn('id', $validated['invoice_ids'])
            ->with(['items.actualItem', 'user'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        abort_unless($invoices->count() === count($validated['invoice_ids']), 404);

        return view('invoices.combined-print', [
            'party' => $supplier,
            'partyLabel' => 'Supplier',
            'documentLabel' => 'Combined Purchase Invoice',
            'invoices' => $invoices,
            'isPurchase' => true,
        ]);
    }

    private function buildSupplierFinancialSummary(Supplier $supplier, $purchaseInvoices, $directTransactions = null, $discountAdjustments = null, $balanceAdjustments = null): array
    {
        $invoicePurchases = (float) $purchaseInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'purchase'
                ? $invoice->total
                : -$invoice->total;
        });

        $invoicePaid = (float) $purchaseInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'purchase'
                ? $invoice->paid
                : -$invoice->paid;
        });

        $invoiceRemaining = (float) $purchaseInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'purchase'
                ? $invoice->remaining
                : -$invoice->remaining;
        });

        $directTransactions = $directTransactions ?? CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('supplier_id', $supplier->id)
            ->get();

        $directExpenseTotal = (float) $directTransactions
            ->where('type', 'expense')
            ->sum(fn ($tx) => (float) ($tx->amount_usd ?? $tx->amount ?? 0));

        $directIncomeTotal = (float) $directTransactions
            ->where('type', 'income')
            ->sum(fn ($tx) => (float) ($tx->amount_usd ?? $tx->amount ?? 0));

        $directCash = $directExpenseTotal - $directIncomeTotal;
        $directBalanceChange = -$directExpenseTotal + $directIncomeTotal;
        $discountAdjustments = $discountAdjustments
            ?? (Schema::hasTable('supplier_discount_adjustments')
                ? SupplierDiscountAdjustment::query()
                    ->where('supplier_id', $supplier->id)
                    ->get()
                : collect());
        $adjustmentCredits = (float) collect($discountAdjustments)->sum('total_amount');
        $balanceAdjustments = $balanceAdjustments ?? (Schema::hasTable('supplier_balance_adjustments')
            ? $supplier->balanceAdjustments()->get()
            : collect());
        $manualBalanceChange = (float) collect($balanceAdjustments)->sum(
            fn ($entry) => $entry->direction === 'debit' ? (float) $entry->amount : -(float) $entry->amount
        );

        return [
            'total_purchases' => $invoicePurchases,
            'invoice_paid' => $invoicePaid,
            'direct_cash' => $directCash,
            'direct_expense_total' => $directExpenseTotal,
            'direct_income_total' => $directIncomeTotal,
            'direct_balance_change' => $directBalanceChange,
            'adjustment_credits' => $adjustmentCredits,
            'manual_adjustments' => $manualBalanceChange,
            'net_paid' => $invoicePaid + $directCash,
            'balance' => $invoiceRemaining - $adjustmentCredits + $directBalanceChange + $manualBalanceChange,
        ];
    }

    private function buildSupplierBalanceFlow($invoices, $transactions, $adjustments, $balanceAdjustments = null)
    {
        $events = collect($invoices)->flatMap(function ($invoice) {
            $isReturn = $invoice->invoice_type === 'purchase_return';
            $date = $invoice->date ?? $invoice->created_at;
            $sortAt = $invoice->created_at ?? $invoice->date;
            $reference = 'Invoice #'.$invoice->id;
            $url = route('invoices.show', $invoice->id);

            $events = [[
                'date' => $date,
                'sort_at' => $sortAt,
                'sort_order' => 0,
                'action' => $isReturn ? 'Purchase Return' : 'Purchase Invoice',
                'reference' => $reference,
                'change' => (float) ($isReturn ? -$invoice->total : $invoice->total),
                'actor' => $invoice->user?->name ?? 'System',
                'invoice_id' => $invoice->id,
                'url' => $url,
                'preview_url' => route('invoices.preview', $invoice->id),
                'delete_url' => null,
            ]];

            if (abs((float) $invoice->paid) >= 0.0005) {
                $events[] = [
                    'date' => $date,
                    'sort_at' => $sortAt,
                    'sort_order' => 1,
                    'action' => $isReturn ? 'Refund From Supplier' : 'Invoice Payment',
                    'reference' => $reference,
                    'change' => (float) ($isReturn ? $invoice->paid : -$invoice->paid),
                    'actor' => $invoice->user?->name ?? 'System',
                    'invoice_id' => null,
                    'url' => $url,
                    'preview_url' => route('invoices.preview', $invoice->id),
                    'delete_url' => null,
                ];
            }

            return $events;
        })->concat(collect($transactions)->map(function ($transaction) {
            $amount = (float) ($transaction->amount_usd ?? $transaction->amount ?? 0);

            return [
                'date' => $transaction->date ?? $transaction->created_at,
                'sort_at' => $transaction->created_at ?? $transaction->date,
                'sort_order' => 0,
                'action' => $transaction->type === 'expense' ? 'Payment To Supplier' : 'Cash From Supplier',
                'reference' => $transaction->description ?: ('Cashbox #'.$transaction->id),
                'change' => $transaction->type === 'expense' ? -$amount : $amount,
                'actor' => 'Cashbox',
                'url' => null,
                'preview_url' => null,
                'delete_url' => route('cashbox.destroy', $transaction->id),
            ];
        }))->concat(collect($adjustments)->map(function ($adjustment) {
            return [
                'date' => $adjustment->date ?? $adjustment->created_at,
                'sort_at' => $adjustment->created_at ?? $adjustment->date,
                'sort_order' => 0,
                'action' => 'Supplier Rebate',
                'reference' => 'Adjustment #'.$adjustment->id,
                'remarks' => collect([$adjustment->reference, $adjustment->notes])->filter(fn ($value) => filled($value))->implode(' - '),
                'change' => -(float) $adjustment->total_amount,
                'actor' => 'System',
                'url' => null,
                'preview_url' => null,
                'delete_url' => null,
            ];
        }))->concat(collect($balanceAdjustments)->map(function ($adjustment) {
            $labels = [
                'external_purchase' => 'External Purchase',
                'external_payment' => 'External Payment',
                'manual_debit' => 'Manual Debit',
                'manual_credit' => 'Manual Credit',
            ];

            return [
                'date' => $adjustment->date,
                'sort_at' => $adjustment->created_at ?? $adjustment->date,
                'sort_order' => 0,
                'action' => $labels[$adjustment->entry_type] ?? 'Manual Entry',
                'reference' => trim(($adjustment->reference ?: ('Entry #'.$adjustment->id)).' - '.$adjustment->description),
                'change' => $adjustment->direction === 'debit' ? (float) $adjustment->amount : -(float) $adjustment->amount,
                'actor' => $adjustment->user?->name ?? 'System',
                'url' => null,
                'preview_url' => null,
                'delete_url' => route('suppliers.balance-adjustments.destroy', [$adjustment->supplier_id, $adjustment->id]),
            ];
        }))->filter(fn ($event) => abs($event['change']) >= 0.0005)
            ->sortBy([
                ['sort_at', 'asc'],
                ['sort_order', 'asc'],
            ])->values();

        $runningBalance = 0.0;

        return $events->map(function ($event) use (&$runningBalance) {
            $event['balance_before'] = $runningBalance;
            $event['debit'] = $event['change'] < 0 ? abs($event['change']) : 0.0;
            $event['credit'] = $event['change'] > 0 ? $event['change'] : 0.0;
            $runningBalance = round($runningBalance + $event['change'], 3);
            $event['balance_after'] = $runningBalance;

            return $event;
        })->reverse()->values();
    }

    private function buildSupplierBalanceFlowForRange(Supplier $supplier, ?string $from, ?string $to)
    {
        $invoices = $supplier->invoices()->with('user')
            ->whereIn('invoice_type', ['purchase', 'purchase_return'])
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->get();
        $transactions = $supplier->cashTransactions()
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->get();
        $adjustments = $supplier->discountAdjustments()
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->get();
        $balanceAdjustments = Schema::hasTable('supplier_balance_adjustments')
            ? $supplier->balanceAdjustments()->with('user')
                ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                ->get()
            : collect();
        $flow = $this->buildSupplierBalanceFlow($invoices, $transactions, $adjustments, $balanceAdjustments);

        return $from
            ? $flow->filter(fn ($event) => \Carbon\Carbon::parse($event['date'])->toDateString() >= $from)->values()
            : $flow;
    }
}
