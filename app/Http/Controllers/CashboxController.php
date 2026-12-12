<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\CashboxTransaction;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Stationery;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CashboxController extends Controller
{
    protected function getPartyOptions()
    {
        $customers = Customer::query()->orderBy('name')->get()->map(function ($customer) {
            return [
                'id' => 'customer_' . $customer->id,
                'name' => $customer->name,
                'group' => $customer->customer_type === 'employee' ? 'Employees' : 'Customers',
            ];
        });

        $suppliers = Supplier::query()->orderBy('name')->get()->map(function ($supplier) {
            return [
                'id' => 'supplier_' . $supplier->id,
                'name' => $supplier->name,
                'group' => 'Suppliers',
            ];
        });

        return $customers->merge($suppliers)->values();
    }

    public function index(Request $request)
    {
        $query = CashboxTransaction::query()->with([
            'invoice.customer',
            'invoice.supplier',
            'customer',
            'supplier',
        ]);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        $transactions = (clone $query)
            ->latest('id')
            ->paginate(25)
            ->appends($request->query());

        $balance = (float) (clone $query)
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN type = 'income' THEN COALESCE(amount_usd, amount)
                        ELSE -COALESCE(amount_usd, amount)
                    END
                ), 0) as balance
            ")
            ->value('balance');

        return view('cashbox.index', [
            'transactions' => $transactions,
            'balance' => $balance,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'customer_type']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('cashbox.create', [
            'parties' => $this->getPartyOptions(),
            'books' => Book::with('subcategory')->get(),
            'stationeries' => Stationery::with('subcategory')->get(),
            'usd' => $this->resolveUsdCurrency(),
        ]);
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

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
        ]);

        CashboxTransaction::create([
            'type' => $request->type,
            'amount' => $request->amount,
            'amount_usd' => $request->amount,
            'currency' => 'USD',
            'description' => $request->description,
            'date' => $request->date,
            'customer_id' => str_starts_with($request->party, 'customer_')
                ? str_replace('customer_', '', $request->party) : null,
            'supplier_id' => str_starts_with($request->party, 'supplier_')
                ? str_replace('supplier_', '', $request->party) : null,
        ]);

        return redirect()->route('cashbox.index');
    }

    public function edit($id)
    {
        $transaction = CashboxTransaction::findOrFail($id);

        return view('cashbox.edit', [
            'transaction' => $transaction,
            'parties' => $this->getPartyOptions(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $transaction = CashboxTransaction::findOrFail($id);

        $request->validate([
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:2000',
            'date' => 'required|date',
            'party' => 'nullable',
        ]);

        $customer_id = null;
        $supplier_id = null;

        if ($request->party) {
            if (str_starts_with($request->party, 'customer_')) {
                $customer_id = str_replace('customer_', '', $request->party);
            }

            if (str_starts_with($request->party, 'supplier_')) {
                $supplier_id = str_replace('supplier_', '', $request->party);
            }
        }

        $externalEntry = $transaction->externalBalanceEntry();
        if ($externalEntry && (
            $request->type !== $transaction->type
            || (string) $customer_id !== (string) $transaction->customer_id
            || (string) $supplier_id !== (string) $transaction->supplier_id
        )) {
            throw ValidationException::withMessages([
                'party' => 'This payment is linked to an external account entry. Keep its person and payment direction, or delete it and record a new payment.',
            ]);
        }

        DB::transaction(function () use ($transaction, $externalEntry, $request, $customer_id, $supplier_id) {
            $transaction->update([
                'type' => $request->type,
                'amount' => $request->amount,
                'amount_usd' => $request->amount,
                'currency' => $transaction->currency ?? 'USD',
                'description' => $request->description,
                'date' => $request->date,
                'customer_id' => $customer_id,
                'supplier_id' => $supplier_id,
            ]);
            if ($externalEntry) {
                $externalEntry->update([
                    'amount' => $request->amount,
                    'description' => $request->description,
                    'date' => $request->date,
                ]);
            }
        });

        return redirect()->route('cashbox.index')
            ->with('success', 'Transaction updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        DB::transaction(function () use ($id) {
            $transaction = CashboxTransaction::lockForUpdate()->findOrFail($id);
            $externalEntry = $transaction->externalBalanceEntry();
            if ($externalEntry) {
                // Deleting the account entry also cascades to its cash record.
                $externalEntry->delete();
            } else {
                $transaction->delete();
            }
        });

        $returnTo = $request->string('return_to')->toString();
        $redirect = str_starts_with($returnTo, '/') && ! str_starts_with($returnTo, '//')
            ? redirect()->to($returnTo)
            : redirect()->route('cashbox.index');

        return $redirect
            ->with('success', 'Transaction deleted successfully.');
    }
}
