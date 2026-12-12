<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailySaleController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->date('date')?->toDateString() ?? now()->toDateString();
        $invoices = Invoice::query()
            ->where('is_daily_sale', true)
            ->whereDate('daily_sale_date', $date)
            ->with(['customer', 'items.actualItem'])
            ->orderByDesc('id')
            ->get();
        $selectedInvoice = $request->filled('invoice')
            ? $invoices->firstWhere('id', $request->integer('invoice'))
            : $invoices->first();

        return view('daily-sales.index', [
            'date' => $date,
            'invoices' => $invoices,
            'selectedInvoice' => $selectedInvoice,
            'customers' => Customer::query()->where('is_system', false)->orderBy('name')->get(['id', 'name', 'phone', 'customer_type']),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'date' => 'required|date',
        ]);

        $existing = Invoice::query()
            ->where('is_daily_sale', true)
            ->where('customer_id', $validated['customer_id'])
            ->whereDate('daily_sale_date', $validated['date'])
            ->first();

        if ($existing) {
            return redirect()->route('daily-sales.index', ['date' => $validated['date'], 'invoice' => $existing->id])
                ->with('success', 'This customer already has a daily invoice for the selected date.');
        }

        return redirect()->route('invoices.create', [
            'daily_sale' => 1,
            'daily_sale_date' => $validated['date'],
            'customer_id' => $validated['customer_id'],
        ]);
    }
}
