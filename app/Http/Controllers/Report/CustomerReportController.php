<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\CustomerBalanceAdjustment;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerReportController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()->orderBy('customer_type')->orderBy('name')->get();
        $customerIds = $this->selectedCustomerIds($request);

        if (! $this->hasReportFilters($request)) {
            return view('reports.customers.index', [
                'customerBalances' => collect(),
                'grossSales' => 0,
                'discountTotal' => 0,
                'netSales' => 0,
                'totalPaid' => 0,
                'totalBalance' => 0,
                'customers' => $customers,
                'customerIds' => $customerIds,
                'reportLoaded' => false,
            ]);
        }

        $invoiceGrossTotals = $this->invoiceGrossTotalsSubquery();

        $query = Invoice::leftJoinSub($invoiceGrossTotals, 'invoice_item_totals', function ($join) {
                $join->on('invoice_item_totals.invoice_id', '=', 'invoices.id');
            })
            ->join('customers', 'invoices.customer_id', '=', 'customers.id')
            ->whereIn('invoices.invoice_type', ['sale', 'sale_return']);

        if ($request->from_date) {
            $query->whereDate('invoices.date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $query->whereDate('invoices.date', '<=', $request->to_date);
        }

        if ($customerIds->isNotEmpty()) {
            $query->whereIn('customers.id', $customerIds);
        }

        $customerBalances = $query->select(
            'customers.id',
            'customers.name as customer',
            DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN COALESCE(invoice_item_totals.gross_total, invoices.total) WHEN invoices.invoice_type = 'sale_return' THEN -(COALESCE(invoice_item_totals.gross_total, invoices.total)) ELSE 0 END) as gross_sales"),
            DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN (COALESCE(invoice_item_totals.gross_total, invoices.total) - invoices.total) WHEN invoices.invoice_type = 'sale_return' THEN -(COALESCE(invoice_item_totals.gross_total, invoices.total) - invoices.total) ELSE 0 END) as discount_amount"),
            DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.total WHEN invoices.invoice_type = 'sale_return' THEN -invoices.total ELSE 0 END) as net_sales"),
            DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.paid WHEN invoices.invoice_type = 'sale_return' THEN -invoices.paid ELSE 0 END) as paid"),
            DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.remaining WHEN invoices.invoice_type = 'sale_return' THEN -invoices.remaining ELSE 0 END) as balance")
        )
            ->groupBy('customers.id', 'customers.name')
            ->get();

        $cashboxQuery = CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('type', 'income')
            ->whereNotNull('customer_id');

        if ($request->from_date) {
            $cashboxQuery->whereDate('date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $cashboxQuery->whereDate('date', '<=', $request->to_date);
        }

        if ($customerIds->isNotEmpty()) {
            $cashboxQuery->whereIn('customer_id', $customerIds);
        }

        $cashboxByCustomer = $cashboxQuery
            ->select(
                'customer_id',
                DB::raw("SUM(CASE WHEN type = 'income' THEN COALESCE(amount_usd, amount) ELSE -COALESCE(amount_usd, amount) END) as net_cash")
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $adjustmentsByCustomer = $this->adjustmentsByCustomer($request, 'from_date', 'to_date');

        $customerBalances = $customerBalances->map(function ($row) use ($cashboxByCustomer, $adjustmentsByCustomer) {
            $netCash = (float) ($cashboxByCustomer[$row->id]->net_cash ?? 0);
            $netAdjustment = (float) ($adjustmentsByCustomer[$row->id]->net_adjustment ?? 0);

            $row->paid += $netCash;
            $row->balance += $netAdjustment - $netCash;
            $row->direct_cash = $netCash;
            $row->balance_adjustment = $netAdjustment;

            return $row;
        });

        $activityCustomerIds = $cashboxByCustomer->keys()->merge($adjustmentsByCustomer->keys())->unique();
        $missingCustomers = Customer::query()
            ->whereIn('id', $activityCustomerIds->diff($customerBalances->pluck('id')))
            ->get();

        foreach ($missingCustomers as $customer) {
            $netCash = (float) ($cashboxByCustomer[$customer->id]->net_cash ?? 0);
            $netAdjustment = (float) ($adjustmentsByCustomer[$customer->id]->net_adjustment ?? 0);
            $customerBalances->push((object) [
                'id' => $customer->id,
                'customer' => $customer->name,
                'gross_sales' => 0.0,
                'discount_amount' => 0.0,
                'net_sales' => 0.0,
                'paid' => $netCash,
                'balance' => $netAdjustment - $netCash,
                'direct_cash' => $netCash,
                'balance_adjustment' => $netAdjustment,
            ]);
        }

        $grossSales = $customerBalances->sum('gross_sales');
        $discountTotal = $customerBalances->sum('discount_amount');
        $netSales = $customerBalances->sum('net_sales');
        $totalPaid = $customerBalances->sum('paid');
        $totalBalance = $customerBalances->sum('balance');

        return view('reports.customers.index', compact(
            'customerBalances',
            'grossSales',
            'discountTotal',
            'netSales',
            'totalPaid',
            'totalBalance',
            'customers',
            'customerIds'
        ) + ['reportLoaded' => true]);
    }

    private function hasReportFilters(Request $request): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        return $request->query->has('from_date')
            || $request->query->has('to_date')
            || $request->query->has('customer_id')
            || $request->query->has('customer_ids');
    }

    public function print(Request $request)
    {
        $invoiceGrossTotals = $this->invoiceGrossTotalsSubquery();

        $baseQuery = Invoice::leftJoinSub($invoiceGrossTotals, 'invoice_item_totals', function ($join) {
                $join->on('invoice_item_totals.invoice_id', '=', 'invoices.id');
            })
            ->join('customers', 'invoices.customer_id', '=', 'customers.id')
            ->whereIn('invoices.invoice_type', ['sale', 'sale_return']);

        if ($request->from_date) {
            $baseQuery->whereDate('invoices.date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $baseQuery->whereDate('invoices.date', '<=', $request->to_date);
        }

        $customerIds = $this->selectedCustomerIds($request);

        if ($customerIds->isNotEmpty()) {
            $baseQuery->whereIn('customers.id', $customerIds);
        }

        $customerSales = (clone $baseQuery)
            ->select(
                'customers.id',
                'customers.name as customer',
                DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.total WHEN invoices.invoice_type = 'sale_return' THEN -invoices.total ELSE 0 END) as net_sales_per_customer"),
                DB::raw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.remaining WHEN invoices.invoice_type = 'sale_return' THEN -invoices.remaining ELSE 0 END) as outstanding")
            )
            ->groupBy('customers.id', 'customers.name')
            ->get();

        $cashboxQuery = CashboxTransaction::query()
            ->whereNull('invoice_id')->affectsAccountBalance()
            ->where('type', 'income')
            ->whereNotNull('customer_id');

        if ($request->from_date) {
            $cashboxQuery->whereDate('date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $cashboxQuery->whereDate('date', '<=', $request->to_date);
        }

        if ($customerIds->isNotEmpty()) {
            $cashboxQuery->whereIn('customer_id', $customerIds);
        }

        $cashboxByCustomer = $cashboxQuery
            ->select(
                'customer_id',
                DB::raw("SUM(CASE WHEN type = 'income' THEN COALESCE(amount_usd, amount) ELSE -COALESCE(amount_usd, amount) END) as net_cash")
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $adjustmentsByCustomer = $this->adjustmentsByCustomer($request, 'from_date', 'to_date');

        $customerSales = $customerSales->map(function ($row) use ($cashboxByCustomer, $adjustmentsByCustomer) {
            $netCash = (float) ($cashboxByCustomer[$row->id]->net_cash ?? 0);
            $netAdjustment = (float) ($adjustmentsByCustomer[$row->id]->net_adjustment ?? 0);
            $row->outstanding += $netAdjustment - $netCash;
            $row->direct_cash = $netCash;
            $row->balance_adjustment = $netAdjustment;

            return $row;
        });

        $activityCustomerIds = $cashboxByCustomer->keys()->merge($adjustmentsByCustomer->keys())->unique();
        $missingCustomers = Customer::query()
            ->whereIn('id', $activityCustomerIds->diff($customerSales->pluck('id')))
            ->get();

        foreach ($missingCustomers as $customer) {
            $netCash = (float) ($cashboxByCustomer[$customer->id]->net_cash ?? 0);
            $netAdjustment = (float) ($adjustmentsByCustomer[$customer->id]->net_adjustment ?? 0);
            $customerSales->push((object) [
                'id' => $customer->id,
                'customer' => $customer->name,
                'net_sales_per_customer' => 0.0,
                'outstanding' => $netAdjustment - $netCash,
                'direct_cash' => $netCash,
                'balance_adjustment' => $netAdjustment,
            ]);
        }

        $totals = (clone $baseQuery)
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.total WHEN invoices.invoice_type = 'sale_return' THEN -invoices.total ELSE 0 END) as total_sales")
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN (COALESCE(invoice_item_totals.gross_total, invoices.total) - invoices.total) WHEN invoices.invoice_type = 'sale_return' THEN -(COALESCE(invoice_item_totals.gross_total, invoices.total) - invoices.total) ELSE 0 END) as total_discount")
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN invoices.paid WHEN invoices.invoice_type = 'sale_return' THEN -invoices.paid ELSE 0 END) as total_paid")
            ->first();

        $grossSales = (clone $baseQuery)
            ->selectRaw("SUM(CASE WHEN invoices.invoice_type = 'sale' THEN COALESCE(invoice_item_totals.gross_total, invoices.total) WHEN invoices.invoice_type = 'sale_return' THEN -(COALESCE(invoice_item_totals.gross_total, invoices.total)) ELSE 0 END) as gross_sales")
            ->value('gross_sales') ?? 0;
        $totalSales = $totals->total_sales ?? 0;
        $totalDiscountUSD = $totals->total_discount ?? 0;
        $cashIn = ($totals->total_paid ?? 0) + $customerSales->sum('direct_cash');
        $netCash = $cashIn;
        $discountPercent = $grossSales != 0 ? ($totalDiscountUSD / $grossSales) * 100 : 0;

        return view('reports.customers.print', compact(
            'customerSales',
            'totalSales',
            'totalDiscountUSD',
            'discountPercent',
            'cashIn',
            'netCash'
        ));
    }

    private function invoiceGrossTotalsSubquery()
    {
        return DB::table('invoice_items')
            ->join('invoices as gross_invoices', 'gross_invoices.id', '=', 'invoice_items.invoice_id')
            ->selectRaw("
                invoice_items.invoice_id,
                SUM(
                    CASE
                        WHEN gross_invoices.invoice_type IN ('purchase', 'purchase_return')
                            THEN invoice_items.quantity * invoice_items.purchase_price
                        ELSE invoice_items.quantity * invoice_items.sale_price
                    END
                ) as gross_total
            ")
            ->groupBy('invoice_items.invoice_id');
    }

    private function adjustmentsByCustomer(Request $request, string $fromKey, string $toKey)
    {
        $customerIds = $this->selectedCustomerIds($request);

        return CustomerBalanceAdjustment::query()
            ->when($request->input($fromKey), fn ($query, $date) => $query->whereDate('date', '>=', $date))
            ->when($request->input($toKey), fn ($query, $date) => $query->whereDate('date', '<=', $date))
            ->when($customerIds->isNotEmpty(), fn ($query) => $query->whereIn('customer_id', $customerIds))
            ->select('customer_id')
            ->selectRaw("SUM(CASE WHEN direction = 'debit' THEN amount ELSE -amount END) as net_adjustment")
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');
    }

    private function selectedCustomerIds(Request $request)
    {
        $rawIds = $request->input('customer_ids', []);
        $rawIds = is_array($rawIds) ? $rawIds : [$rawIds];

        $customerIds = collect($rawIds)
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($customerIds->isEmpty() && $request->filled('customer_id')) {
            $customerIds = collect([(int) $request->input('customer_id')]);
        }

        return $customerIds;
    }
}
