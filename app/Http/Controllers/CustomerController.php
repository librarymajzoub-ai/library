<?php

namespace App\Http\Controllers;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\CustomerBalanceAdjustment;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        $type = $request->input('type', 'customer');
        if (in_array($type, ['customer', 'employee'], true)) {
            $query->where('customer_type', $type);
        }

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
            $sort = $request->sort;
            switch ($sort) {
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
                default: break;
            }
        } else {
            $query->orderBy('name', 'asc'); // default sorting
        }

        $customers = $query->get();

        // Optional stats
        $newThisMonth = Customer::where('customer_type', $type)->whereMonth('created_at', now()->month)->count();

        return view('customers.index', compact('customers', 'newThisMonth'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function show(Request $request, $id)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $customer = Customer::with([
            'invoices' => function ($q) use ($from, $to) {
                $q->whereIn('invoice_type', ['sale', 'sale_return'])
                    ->with('user')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
            'cashTransactions' => function ($q) use ($from, $to) {
                $q->whereNull('invoice_id')->affectsAccountBalance()
                    ->where('type', 'income')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest(); // customer's direct payments received
            },
            'balanceAdjustments' => function ($q) use ($from, $to) {
                $q->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to));
            },
        ])->findOrFail($id);

        $saleInvoices = $customer->invoices->whereIn('invoice_type', ['sale', 'sale_return'])->values();
        $summary = $this->buildCustomerFinancialSummary($customer, $saleInvoices, $customer->cashTransactions, $customer->balanceAdjustments);
        $balanceFlow = $this->buildCustomerBalanceFlowForRange($customer, $from, $to);
        $customer->credit_balance = $summary['balance'];

        return view('customers.show', compact('customer', 'saleInvoices', 'summary', 'balanceFlow', 'from', 'to'));
    }

    public function storeBalanceAdjustment(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'entry_type' => 'required|in:external_sale,external_payment,manual_debit,manual_credit',
            'amount' => 'required|numeric|min:0.001|max:99999999999.999',
            'date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'description' => 'required|string|max:2000',
        ]);

        $direction = in_array($validated['entry_type'], ['external_sale', 'manual_debit'], true)
            ? 'debit'
            : 'credit';

        DB::transaction(function () use ($customer, $validated, $direction, $request) {
            if ($validated['entry_type'] === 'external_payment') {
                // The cashbox payment itself settles the account; do not also
                // create a balance adjustment and deduct the payment twice.
                CashboxTransaction::create([
                    'customer_id' => $customer->id,
                    'type' => 'income',
                    'amount' => $validated['amount'],
                    'amount_usd' => $validated['amount'],
                    'currency' => 'USD',
                    'date' => $validated['date'],
                    'reference' => $validated['reference'] ?? null,
                    'description' => $validated['description'],
                ]);
            } else {
                $customer->balanceAdjustments()->create([
                    ...$validated,
                    'direction' => $direction,
                    'user_id' => $request->user()?->id,
                ]);
            }
        });

        return redirect()->route('customers.show', [
            'customer' => $customer->id,
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ])->with('success', 'External balance entry recorded successfully.');
    }

    public function destroyBalanceAdjustment(Customer $customer, CustomerBalanceAdjustment $adjustment)
    {
        abort_unless($adjustment->customer_id === $customer->id, 404);

        DB::transaction(fn () => $adjustment->delete());

        return back()->with('success', 'External balance entry deleted successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|unique:customers,email',
            'address' => 'nullable|string|max:255',
            'customer_type' => 'nullable|in:customer,employee',
        ]);

        Customer::create([
            ...$request->only(['name', 'phone', 'email', 'address']),
            'customer_type' => $request->input('customer_type', 'customer'),
        ]);

        return $this->redirectToIndexWithFilters($request, 'customers.index')
            ->with('success', 'Customer added successfully');
    }

    public function edit($id)
    {
        $customer = Customer::findOrFail($id);

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|unique:customers,email,'.$customer->id,
            'address' => 'nullable|string|max:255',
            'customer_type' => 'nullable|in:customer,employee',
        ]);

        $customer->update([
            ...$request->only(['name', 'phone', 'email', 'address']),
            'customer_type' => $request->input('customer_type', $customer->customer_type ?: 'customer'),
        ]);

        return $this->redirectToIndexWithFilters($request, 'customers.index')
            ->with('success', 'Customer updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        if ($customer->is_system) {
            return back()->with('error', 'System customer cannot be deleted.');
        }

        if (Schema::hasTable('partner_links') && $customer->partnerLink()->exists()) {
            return back()->with('error', 'A linked business-partner customer cannot be deleted. Deactivate its customer role instead.');
        }

        $customer->delete();

        return $this->redirectToIndexWithFilters($request, 'customers.index')
            ->with('success', 'Customer deleted successfully');
    }

    public function print(Request $request, Customer $customer)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $requestedSections = $request->boolean('sections_selected')
            ? $request->input('sections', [])
            : ['summary', 'balance_activity', 'invoices', 'transactions'];
        $printSections = collect($requestedSections)
            ->intersect(['summary', 'balance_activity', 'invoices', 'transactions'])
            ->values()->all();

        $customer->load([
            'invoices' => function ($q) use ($from, $to) {
                $q->whereIn('invoice_type', ['sale', 'sale_return'])
                    ->with('user')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest('date');
            },
            'cashTransactions' => function ($q) use ($from, $to) {
                $q->whereNull('invoice_id')->affectsAccountBalance()
                    ->where('type', 'income')
                    ->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
                    ->latest();
            },
            'balanceAdjustments' => function ($q) use ($from, $to) {
                $q->when($from, fn ($query) => $query->whereDate('date', '>=', $from))
                    ->when($to, fn ($query) => $query->whereDate('date', '<=', $to));
            },
        ]);

        $saleInvoices = $customer->invoices->whereIn('invoice_type', ['sale', 'sale_return'])->values();
        $summary = $this->buildCustomerFinancialSummary($customer, $saleInvoices, $customer->cashTransactions, $customer->balanceAdjustments);
        $statementFlow = $this->buildCustomerBalanceFlowForRange($customer, null, $to);
        $balanceFlow = $from
            ? $statementFlow->filter(fn ($event) => \Carbon\Carbon::parse($event['date'])->toDateString() >= $from)->values()
            : $statementFlow;
        $statementOpeningBalance = $balanceFlow->isNotEmpty()
            ? (float) $balanceFlow->last()['balance_before']
            : (float) ($statementFlow->first()['balance_after'] ?? 0);
        $customer->credit_balance = $summary['balance'];

        return view('customers.print', compact('customer', 'summary', 'balanceFlow', 'printSections', 'from', 'to', 'statementOpeningBalance'));
    }

    public function combinedInvoicesPrint(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'invoice_ids' => ['required', 'array', 'min:1'],
            'invoice_ids.*' => ['integer', 'distinct'],
        ]);

        $invoices = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereIn('invoice_type', ['sale', 'sale_return'])
            ->whereIn('id', $validated['invoice_ids'])
            ->with(['items.actualItem', 'user'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        abort_unless($invoices->count() === count($validated['invoice_ids']), 404);

        return view('invoices.combined-print', [
            'party' => $customer,
            'partyLabel' => 'Customer',
            'documentLabel' => 'Combined Sales Invoice',
            'invoices' => $invoices,
            'isPurchase' => false,
        ]);
    }

    private function buildCustomerFinancialSummary(Customer $customer, $saleInvoices, $directTransactions = null, $balanceAdjustments = null): array
    {
        $totalSales = (float) $saleInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'sale'
                ? $invoice->total
                : -$invoice->total;
        });

        $invoicePaid = (float) $saleInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'sale'
                ? $invoice->paid
                : -$invoice->paid;
        });

        $invoiceRemaining = (float) $saleInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'sale'
                ? $invoice->remaining
                : -$invoice->remaining;
        });

        $profit = (float) $saleInvoices->sum(function ($invoice) {
            return $invoice->invoice_type === 'sale'
                ? (float) ($invoice->profit ?? 0)
                : -(float) ($invoice->profit ?? 0);
        });

        $directTransactions = $directTransactions ?? CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('customer_id', $customer->id)
            ->where('type', 'income')
            ->get();

        $directCash = (float) $directTransactions
            ->sum(function ($tx) {
                $normalizedAmount = (float) ($tx->amount_usd ?? $tx->amount ?? 0);

                return $tx->type === 'income' ? $normalizedAmount : -$normalizedAmount;
            });

        $balanceAdjustments = $balanceAdjustments ?? $customer->balanceAdjustments()->get();
        $manualAdjustments = (float) collect($balanceAdjustments)->sum(
            fn ($entry) => $entry->direction === 'debit' ? (float) $entry->amount : -(float) $entry->amount
        );

        $netPaid = $invoicePaid + $directCash;
        $balance = $invoiceRemaining - $directCash + $manualAdjustments;
        $balance = round($balance, 3);
        $customerCredit = $balance < 0 ? abs($balance) : 0.0;
        $outstandingBalance = $balance > 0 ? $balance : 0.0;

        if ($balance < 0) {
            $balanceLabel = 'Customer Credit';
        } elseif ($balance > 0) {
            $balanceLabel = 'Outstanding Balance';
        } else {
            $balanceLabel = 'Settled Balance';
        }

        return [
            'total_sales' => round($totalSales, 3),
            'invoice_paid' => round($invoicePaid, 3),
            'direct_cash' => round($directCash, 3),
            'manual_adjustments' => round($manualAdjustments, 3),
            'net_paid' => round($netPaid, 3),
            'balance' => $balance,
            'customer_credit' => round($customerCredit, 3),
            'outstanding_balance' => round($outstandingBalance, 3),
            'balance_label' => $balanceLabel,
            'reconciliation_delta' => round($totalSales + $manualAdjustments - $netPaid, 3),
            'profit' => round($profit, 3),
        ];
    }

    private function buildCustomerBalanceFlow($invoices, $transactions, $adjustments = null)
    {
        $events = collect($invoices)->flatMap(function ($invoice) {
            $isReturn = $invoice->invoice_type === 'sale_return';
            $date = $invoice->date ?? $invoice->created_at;
            $sortAt = $invoice->created_at ?? $invoice->date;
            $reference = 'Invoice #'.$invoice->id;
            $url = route('invoices.show', $invoice->id);

            $events = [[
                'date' => $date,
                'sort_at' => $sortAt,
                'sort_order' => 0,
                'action' => $isReturn ? 'Sale Return' : 'Sale Invoice',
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
                    'action' => $isReturn ? 'Return Refund' : 'Invoice Payment',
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
            return [
                'date' => $transaction->date ?? $transaction->created_at,
                'sort_at' => $transaction->created_at ?? $transaction->date,
                'sort_order' => 0,
                'action' => 'Direct Payment',
                'reference' => $transaction->description ?: ('Cashbox #'.$transaction->id),
                'change' => -(float) ($transaction->amount_usd ?? $transaction->amount ?? 0),
                'actor' => 'Cashbox',
                'url' => null,
                'preview_url' => null,
                'delete_url' => route('cashbox.destroy', $transaction->id),
            ];
        }))->concat(collect($adjustments)->map(function ($adjustment) {
            $labels = [
                'external_sale' => 'External Sale',
                'external_payment' => 'External Payment',
                'manual_debit' => 'Manual Debit',
                'manual_credit' => 'Manual Credit',
            ];

            return [
                'date' => $adjustment->date,
                'sort_at' => $adjustment->created_at ?? $adjustment->date,
                'sort_order' => 0,
                'action' => $labels[$adjustment->entry_type] ?? 'Manual Entry',
                'reference' => trim(($adjustment->reference ?: ('Entry #'.$adjustment->id)).' — '.$adjustment->description),
                'change' => $adjustment->direction === 'debit' ? (float) $adjustment->amount : -(float) $adjustment->amount,
                'actor' => $adjustment->user?->name ?? 'System',
                'url' => null,
                'preview_url' => null,
                'delete_url' => route('customers.balance-adjustments.destroy', [$adjustment->customer_id, $adjustment->id]),
            ];
        }))->filter(fn ($event) => abs($event['change']) >= 0.0005)
            ->sortBy([
                ['sort_at', 'asc'],
                ['sort_order', 'asc'],
            ])->values();

        $runningBalance = 0.0;

        return $events->map(function ($event) use (&$runningBalance) {
            $event['balance_before'] = $runningBalance;
            $event['debit'] = $event['change'] > 0 ? $event['change'] : 0.0;
            $event['credit'] = $event['change'] < 0 ? abs($event['change']) : 0.0;
            $runningBalance = round($runningBalance + $event['change'], 3);
            $event['balance_after'] = $runningBalance;

            return $event;
        })->reverse()->values();
    }

    private function buildCustomerBalanceFlowForRange(Customer $customer, ?string $from, ?string $to)
    {
        $invoices = $customer->invoices()->with('user')
            ->whereIn('invoice_type', ['sale', 'sale_return'])
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->get();
        $transactions = $customer->cashTransactions()
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->get();
        $adjustments = $customer->balanceAdjustments()->with('user')
            ->when($to, fn ($query) => $query->whereDate('date', '<=', $to))
            ->get();
        $flow = $this->buildCustomerBalanceFlow($invoices, $transactions, $adjustments);

        return $from
            ? $flow->filter(fn ($event) => \Carbon\Carbon::parse($event['date'])->toDateString() >= $from)->values()
            : $flow;
    }
}
