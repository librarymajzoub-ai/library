<?php

namespace App\Http\Controllers;

use App\Models\AdminNotificationDismissal;
use App\Models\InventorySession;
use App\Models\Invoice;
use App\Models\Book;
use App\Models\Currency;
use App\Models\OutOfStockAlert;
use App\Models\Stationery;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function dismissNotifications(Request $request)
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $request->validate([
            'notification_keys' => 'required|array|min:1',
            'notification_keys.*' => 'string|max:255',
        ]);

        $notifications = $this->buildAdminNotifications(Auth::user());
        $visibleKeys = $notifications->pluck('key')->all();

        $dismissible = collect($validated['notification_keys'])
            ->filter(fn ($key) => in_array($key, $visibleKeys, true))
            ->values();

        foreach ($dismissible as $key) {
            $notification = $notifications->firstWhere('key', $key);

            if (! $notification) {
                continue;
            }

            AdminNotificationDismissal::firstOrCreate([
                'user_id' => Auth::id(),
                'notification_key' => $key,
            ], [
                'notification_type' => $notification['type'],
                'source_id' => $notification['source_id'] ?? null,
            ]);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', $dismissible->count() . ' notification(s) cleared.');
    }

    public function dismissAllNotifications()
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $notifications = $this->buildAdminNotifications(Auth::user());

        foreach ($notifications as $notification) {
            AdminNotificationDismissal::firstOrCreate([
                'user_id' => Auth::id(),
                'notification_key' => $notification['key'],
            ], [
                'notification_type' => $notification['type'],
                'source_id' => $notification['source_id'] ?? null,
            ]);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', $notifications->count() . ' notification(s) cleared.');
    }

    public function index()
    {
        $currenciesCount = Currency::count();
        $todaySales = $this->calculateTodaySales();

        $salesData = Invoice::query()
            ->select(['created_at', 'invoice_type', 'total'])
            ->whereIn('invoice_type', ['sale', 'sale_return'])
            ->where('created_at', '>=', Carbon::now()->subMonths(12))
            ->get();

        $months = [];
        $totals = [];
        $groupedSalesData = $salesData
            ->groupBy(fn (Invoice $invoice) => Carbon::parse($invoice->created_at)->format('Y-m'))
            ->sortKeys();

        foreach ($groupedSalesData as $monthKey => $invoices) {
            $months[] = Carbon::createFromFormat('Y-m', $monthKey)->format('M');
            $totals[] = $invoices->sum(function (Invoice $invoice) {
                return match ($invoice->invoice_type) {
                    'sale' => (float) $invoice->total,
                    'sale_return' => -(float) $invoice->total,
                    default => 0,
                };
            });
        }

        $usersSales = User::query()
            ->leftJoin('invoices', 'users.id', '=', 'invoices.user_id')
            ->select(
                'users.id',
                'users.name',
                'users.profile_image'
            )
            ->selectRaw("
                COALESCE(SUM(
                    CASE
                        WHEN invoices.invoice_type = 'sale' THEN invoices.total
                        WHEN invoices.invoice_type = 'sale_return' THEN -invoices.total
                        ELSE 0
                    END
                ), 0) as total_sales
            ")
            ->groupBy('users.id', 'users.name', 'users.profile_image')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'total_sales' => $user->total_sales ?? 0,
                    'profile_image_url' => $user->profile_image_url,
                ];
            });

        $adminNotifications = auth()->user()?->isAdmin()
            ? $this->buildAdminNotifications(auth()->user())
            : collect();

        return view('dashboard', compact(
            'currenciesCount',
            'todaySales',
            'months',
            'totals',
            'usersSales',
            'adminNotifications'
        ));
    }

    /**
     * Split today's net sales into the three groups used by the daily sales report.
     * Invoice-level discounts are distributed across lines in proportion to their
     * gross value so the three cards always add up to today's invoice net total.
     */
    private function calculateTodaySales(): array
    {
        $invoices = Invoice::query()
            ->with([
                'customer:id,name,is_system',
                'items:id,invoice_id,item_id,item_type,quantity,sale_price,purchase_price,discount,subtotal',
            ])
            ->whereDate('date', today())
            ->whereIn('invoice_type', ['sale', 'sale_return'])
            ->get();

        $stationeryIds = $invoices->flatMap->items
            ->where('item_type', 'stationery')
            ->pluck('item_id')
            ->unique();
        $bookIds = $invoices->flatMap->items
            ->where('item_type', 'book')
            ->pluck('item_id')
            ->unique();

        $bookPurchasePrices = Book::query()
            ->whereIn('id', $bookIds)
            ->pluck('purchase_price', 'id');
        $stationeryPurchasePrices = Stationery::query()
            ->whereIn('id', $stationeryIds)
            ->pluck('purchase_price', 'id');

        $bagStationeryIds = DB::table('stationeries')
            ->join('stationery_subcategories', 'stationery_subcategories.id', '=', 'stationeries.stationery_subcategory_id')
            ->whereIn('stationeries.id', $stationeryIds)
            ->whereRaw("LOWER(TRIM(stationery_subcategories.name)) IN ('bag', 'bags')")
            ->pluck('stationeries.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $totals = [
            'books' => ['sales' => 0.0, 'cost' => 0.0, 'profit' => 0.0],
            'stationery' => ['sales' => 0.0, 'cost' => 0.0, 'profit' => 0.0],
            'bags' => ['sales' => 0.0, 'cost' => 0.0, 'profit' => 0.0],
        ];

        foreach ($invoices as $invoice) {
            $isCashCustomer = $invoice->customer
                && ((bool) $invoice->customer->is_system
                    || strcasecmp(trim((string) $invoice->customer->name), 'Cash Customer') === 0);
            $lineSubtotal = (float) $invoice->items->sum(fn ($item) => (float) $item->subtotal);
            $invoiceDiscountMultiplier = $lineSubtotal > 0
                ? (float) $invoice->total / $lineSubtotal
                : 1.0;
            $sign = $invoice->invoice_type === 'sale_return' ? -1 : 1;

            foreach ($invoice->items as $item) {
                if ($item->item_type === 'book' && ! $isCashCustomer) {
                    continue;
                }

                $grossLine = (int) $item->quantity * (float) $item->sale_price;
                $lineDiscountMultiplier = $grossLine > 0
                    ? max((float) $item->subtotal, 0) / $grossLine
                    : 1.0;
                $lineSales = $sign * $grossLine * $lineDiscountMultiplier * $invoiceDiscountMultiplier;
                $savedPurchasePrice = (float) $item->purchase_price;
                $fallbackPurchasePrice = $item->item_type === 'book'
                    ? (float) ($bookPurchasePrices[$item->item_id] ?? 0)
                    : (float) ($stationeryPurchasePrices[$item->item_id] ?? 0);
                $purchasePrice = $savedPurchasePrice > 0 ? $savedPurchasePrice : $fallbackPurchasePrice;
                $lineCost = $sign * (int) $item->quantity * $purchasePrice;

                if ($item->item_type === 'book') {
                    $group = 'books';
                } elseif (in_array((int) $item->item_id, $bagStationeryIds, true)) {
                    $group = 'bags';
                } else {
                    $group = 'stationery';
                }

                $totals[$group]['sales'] += $lineSales;
                $totals[$group]['cost'] += $lineCost;
                $totals[$group]['profit'] += $lineSales - $lineCost;
            }
        }

        $totals['total'] = [
            'sales' => array_sum(array_column($totals, 'sales')),
            'cost' => array_sum(array_column($totals, 'cost')),
            'profit' => array_sum(array_column($totals, 'profit')),
        ];

        return array_map(
            fn ($group) => array_map(fn ($total) => round($total, 3), $group),
            $totals
        );
    }

    public function bookInfoSearch(Request $request)
    {
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json([]);
        }

        $books = Book::query()
            ->with('subcategory:id,name')
            ->select([
                'id', 'title', 'code', 'description', 'sale_price', 'purchase_price', 'quantity',
                'book_subcategory_id', 'school_names', 'grade_names', 'updated_at',
            ])
            ->where(function ($builder) use ($query) {
                $builder->where('code', $query)
                    ->orWhere('title', 'like', '%' . $query . '%');
            })
            ->orderByRaw('CASE WHEN code = ? THEN 0 WHEN title = ? THEN 1 ELSE 2 END', [$query, $query])
            ->orderBy('title')
            ->limit(10)
            ->get()
            ->map(fn (Book $book) => [
                'id' => $book->id,
                'title' => $book->title,
                'code' => $book->code,
                'description' => $book->description,
                'sale_price' => (float) ($book->sale_price ?? 0),
                'quantity' => (int) ($book->quantity ?? 0),
                'subcategory' => $book->subcategory?->name ?? 'General',
                'schools' => $book->school_names ?? [],
                'grades' => $book->grade_names ?? [],
                'edit_url' => route('books.edit', $book),
            ]);

        return response()->json($books);
    }

    private function buildAdminNotifications(User $user)
    {
        $dismissedKeys = AdminNotificationDismissal::where('user_id', $user->id)
            ->pluck('notification_key')
            ->all();

        $pendingInventorySessions = InventorySession::with(['user', 'supplier'])
            ->where('status', 'pending_approval')
            ->latest()
            ->get()
            ->map(function (InventorySession $session) {
                $sourceLabel = strtoupper(str_replace('_', ' ', $session->source ?? 'manual_count'));
                $message = match ($session->source) {
                    'supplier_delivery' => 'Supplier delivery check is waiting for approval.',
                    'excel_import' => 'Inventory import is waiting for approval.',
                    default => 'Manual inventory audit is waiting for approval.',
                };

                return [
                    'key' => 'inventory_request:' . $session->id,
                    'type' => 'inventory_request',
                    'source_id' => $session->id,
                    'created_at' => $session->created_at,
                    'title' => $sourceLabel,
                    'message' => $message,
                    'meta' => trim(($session->user->name ?? 'Unknown User') . ($session->supplier ? ' / ' . $session->supplier->name : '')),
                    'url' => route('inventory.index', ['session' => $session->id]),
                ];
            });

        $outOfStockAlerts = OutOfStockAlert::with(['triggerUser', 'customer'])
            ->whereNull('resolved_at')
            ->latest()
            ->get()
            ->map(function (OutOfStockAlert $alert) {
                return [
                    'key' => 'out_of_stock:' . $alert->id,
                    'type' => 'out_of_stock',
                    'source_id' => $alert->id,
                    'created_at' => $alert->updated_at ?? $alert->created_at,
                    'title' => 'Out Of Stock Sale',
                    'message' => $alert->item_name . ' is pending purchase for ' . $alert->pending_quantity . ' unit(s).',
                    'meta' => trim(
                        ($alert->customer?->name ? 'Customer: ' . $alert->customer->name : 'No customer') .
                        ($alert->triggerUser?->name ? ' / Sold by: ' . $alert->triggerUser->name : '')
                    ),
                    'url' => route('invoices.index', ['type' => 'sale']),
                ];
            });

        $missingCodeNotifications = collect();

        $missingBooks = Book::query()
            ->whereRaw("TRIM(COALESCE(code, '')) = ''")
            ->latest('updated_at')
            ->get(['id', 'updated_at']);

        if ($missingBooks->isNotEmpty()) {
            $latestUpdatedAt = optional($missingBooks->max('updated_at'));
            $missingCodeNotifications->push([
                'key' => 'missing_codes:books:' . $missingBooks->count() . ':' . optional($latestUpdatedAt)->timestamp,
                'type' => 'missing_codes',
                'created_at' => $latestUpdatedAt,
                'title' => 'Books Missing Codes',
                'message' => $missingBooks->count() . ' book item(s) still need codes before label printing.',
                'meta' => 'Open Label Studio to generate codes later.',
                'url' => route('item-labels.index'),
            ]);
        }

        $missingStationeries = Stationery::query()
            ->whereRaw("TRIM(COALESCE(code, '')) = ''")
            ->latest('updated_at')
            ->get(['id', 'updated_at']);

        if ($missingStationeries->isNotEmpty()) {
            $latestUpdatedAt = optional($missingStationeries->max('updated_at'));
            $missingCodeNotifications->push([
                'key' => 'missing_codes:stationeries:' . $missingStationeries->count() . ':' . optional($latestUpdatedAt)->timestamp,
                'type' => 'missing_codes',
                'created_at' => $latestUpdatedAt,
                'title' => 'Stationery Missing Codes',
                'message' => $missingStationeries->count() . ' stationery item(s) still need codes before label printing.',
                'meta' => 'Open Label Studio to generate codes later.',
                'url' => route('item-labels.index'),
            ]);
        }

        return $pendingInventorySessions
            ->concat($outOfStockAlerts)
            ->concat($missingCodeNotifications)
            ->reject(fn ($notification) => in_array($notification['key'], $dismissedKeys, true))
            ->sortByDesc('created_at')
            ->values();
    }
}
