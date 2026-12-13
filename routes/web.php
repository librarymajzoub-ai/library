<?php

use App\Http\Controllers\AntoineBookLookupController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookEducationController;
use App\Http\Controllers\BookImportController;
use App\Http\Controllers\BookSubcategoryController;
use App\Http\Controllers\CashboxController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ItemLabelController;
use App\Http\Controllers\LegacyPublisherCleanupController;
use App\Http\Controllers\MissingProductImageController;
use App\Http\Controllers\OnlineOrderController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PriceCheckController;
use App\Http\Controllers\PriceComparisonController;
use App\Http\Controllers\ProductTaxonomyController;
use App\Http\Controllers\Report\CustomerReportController;
use App\Http\Controllers\Report\FinancialReportController;
use App\Http\Controllers\Report\PurchaseReportController;
use App\Http\Controllers\Report\SalesReportController;
use App\Http\Controllers\Report\StockReportController;
use App\Http\Controllers\Report\SupplierReportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StationeryController;
use App\Http\Controllers\StationerySubcategoryController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierDiscountAdjustmentController;
use App\Http\Controllers\UnifiedProductCatalogController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureBusinessPartnersReady;
use App\Http\Middleware\EnsureUnifiedProductCatalogEnabled;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : app(StorefrontController::class)->index(request());
})->name('storefront.home');
Route::get('/shop', [StorefrontController::class, 'index'])->name('storefront.index');
Route::get('/shop/{type}/{id}', [StorefrontController::class, 'show'])
    ->whereIn('type', ['book', 'stationery'])
    ->whereNumber('id')
    ->name('storefront.product');
Route::get('/cart', [StorefrontController::class, 'cart'])->name('storefront.cart');
Route::post('/cart/items', [StorefrontController::class, 'addToCart'])->name('storefront.cart.add');
Route::patch('/cart/items/{type}/{id}', [StorefrontController::class, 'updateCart'])
    ->whereIn('type', ['book', 'stationery'])
    ->whereNumber('id')
    ->name('storefront.cart.update');
Route::delete('/cart/items/{type}/{id}', [StorefrontController::class, 'removeFromCart'])
    ->whereIn('type', ['book', 'stationery'])
    ->whereNumber('id')
    ->name('storefront.cart.remove');
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('storefront.checkout');
Route::post('/checkout', [StorefrontController::class, 'placeOrder'])->name('storefront.checkout.place');
Route::get('/order/{onlineOrder}/success', [StorefrontController::class, 'success'])->name('storefront.order-success');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/products/catalog', [UnifiedProductCatalogController::class, 'index'])
        ->middleware([EnsureUnifiedProductCatalogEnabled::class, 'can:view-unified-catalog'])
        ->name('products.catalog');
    Route::prefix('products/taxonomy')
        ->middleware([EnsureUnifiedProductCatalogEnabled::class, 'can:view-unified-catalog'])
        ->name('products.taxonomy.')
        ->group(function () {
            Route::get('/', [ProductTaxonomyController::class, 'index'])->name('index');
            Route::post('/classifications', [ProductTaxonomyController::class, 'storeClassification'])->name('classifications.store');
            Route::put('/classifications/{classification}', [ProductTaxonomyController::class, 'updateClassification'])->name('classifications.update');
            Route::delete('/classifications/{classification}', [ProductTaxonomyController::class, 'destroyClassification'])->name('classifications.destroy');
            Route::post('/publishers', [ProductTaxonomyController::class, 'storePublisher'])->name('publishers.store');
            Route::put('/publishers/{publisher}', [ProductTaxonomyController::class, 'updatePublisher'])->name('publishers.update');
            Route::delete('/publishers/{publisher}', [ProductTaxonomyController::class, 'destroyPublisher'])->name('publishers.destroy');
            Route::post('/brands', [ProductTaxonomyController::class, 'storeBrand'])->name('brands.store');
            Route::put('/brands/{brand}', [ProductTaxonomyController::class, 'updateBrand'])->name('brands.update');
            Route::delete('/brands/{brand}', [ProductTaxonomyController::class, 'destroyBrand'])->name('brands.destroy');
        });
    Route::get('/price-check', [PriceCheckController::class, 'index'])->name('price-check.index');
    Route::get('/price-check/lookup', [PriceCheckController::class, 'lookup'])->name('price-check.lookup');
    Route::get('/price-check/certificate', [PriceCheckController::class, 'certificate'])->name('price-check.certificate');
    Route::get('/dashboard/book-info-search', [DashboardController::class, 'bookInfoSearch'])
        ->middleware('can:manage-books')
        ->name('dashboard.book-info-search');
    Route::get('/books/legacy-publisher-cleanup', [LegacyPublisherCleanupController::class, 'index'])
        ->middleware('can:manage-books')
        ->name('legacy-publisher-cleanup.index');
    Route::get('/products/missing-images', [MissingProductImageController::class, 'index'])
        ->name('missing-product-images.index');
    Route::post('/products/missing-images/save-all', [MissingProductImageController::class, 'storeAll'])
        ->name('missing-product-images.save-all');
    Route::get('/products/missing-images/tasks/{task}', [MissingProductImageController::class, 'taskStatus'])
        ->whereNumber('task')
        ->name('missing-product-images.tasks.show');
    Route::post('/books/legacy-publisher-cleanup/save-all', [LegacyPublisherCleanupController::class, 'saveAll'])
        ->middleware('can:manage-books')
        ->name('legacy-publisher-cleanup.save-all');
    Route::post('/books/{book}/legacy-publisher-cleanup', [LegacyPublisherCleanupController::class, 'update'])
        ->middleware('can:manage-books')
        ->name('legacy-publisher-cleanup.update');
    Route::post('/dashboard/notifications/dismiss-selected', [DashboardController::class, 'dismissNotifications'])
        ->name('dashboard.notifications.dismiss-selected');
    Route::post('/dashboard/notifications/dismiss-all', [DashboardController::class, 'dismissAllNotifications'])
        ->name('dashboard.notifications.dismiss-all');
    Route::get('/profile/image', [UserController::class, 'editProfileImage'])->name('profile.image.edit');
    Route::put('/profile/image', [UserController::class, 'updateProfileImage'])->name('profile.image.update');
    Route::get('/item-labels', [ItemLabelController::class, 'index'])
        ->middleware('can:manage-books')
        ->name('item-labels.index');
    Route::post('/item-labels/generate-missing', [ItemLabelController::class, 'generateMissing'])
        ->middleware('can:manage-books')
        ->name('item-labels.generate-missing');
    Route::post('/item-labels/print', [ItemLabelController::class, 'print'])
        ->middleware('can:manage-books')
        ->name('item-labels.print');

    /*
    |--------------------------------------------------------------------------
    | BOOKS / STATIONERY / INVOICES
    |--------------------------------------------------------------------------
    */
    Route::resource('books', BookController::class)
        ->except(['show'])
        ->middleware('can:manage-books');
    Route::get('book-collections/generate-code', [\App\Http\Controllers\BookCollectionController::class, 'generateCode'])->middleware('can:manage-books')->name('book-collections.generate-code');
    Route::resource('book-collections', \App\Http\Controllers\BookCollectionController::class)->except(['create', 'show', 'edit'])->middleware('can:manage-books');
    Route::post('books/{book}/generate-barcode', [BookController::class, 'generateBarcode'])
        ->middleware('can:manage-books')
        ->name('books.generate-barcode');
    Route::post('books/import-sessions', [BookImportController::class, 'storeSession'])
        ->middleware('can:manage-books')
        ->name('books.import-sessions.store');
    Route::post('books/import-sessions/spreadsheet', [BookImportController::class, 'storeSpreadsheetSession'])
        ->middleware('can:manage-books')
        ->name('books.import-sessions.spreadsheet');
    Route::post('books/import', [BookImportController::class, 'importCsv'])
        ->middleware('can:manage-books')
        ->name('books.import');
    Route::post('books/import-pdf', [BookImportController::class, 'importPdf'])
        ->middleware('can:manage-books')
        ->name('books.import-pdf');
    Route::post('books/convert-pdf', [BookImportController::class, 'convertPdf'])
        ->middleware('can:manage-books')
        ->name('books.convert-pdf');
    Route::get('books/import-sessions/{token}', [BookImportController::class, 'review'])
        ->middleware('can:manage-books')
        ->name('books.import.review');
    Route::post('books/import-sessions/{token}/launch', [BookImportController::class, 'launchDesktop'])
        ->middleware('can:manage-books')
        ->name('books.import.launch');
    Route::post('books/import-sessions/{token}/confirm', [BookImportController::class, 'confirm'])
        ->middleware('can:manage-books')
        ->name('books.import.confirm');
    Route::get('books/antoine/search', [AntoineBookLookupController::class, 'search'])
        ->middleware('can:create-inventory-items')
        ->name('books.antoine.search');

    Route::resource('stationeries', StationeryController::class)
        ->except(['show'])
        ->middleware('can:manage-stationery');

    Route::middleware('can:manage-invoices')->group(function () {
        Route::post('invoices/bulk-pay', [InvoiceController::class, 'bulkPay'])->name('invoices.bulk-pay');
        Route::post('invoices/bulk-delete', [InvoiceController::class, 'bulkDestroy'])->name('invoices.bulk-destroy');
    });

    Route::middleware('can:manage-supplier-adjustments')->group(function () {
        Route::get('supplier-discount-adjustments', [SupplierDiscountAdjustmentController::class, 'index'])->name('supplier-discount-adjustments.index');
        Route::post('supplier-discount-adjustments', [SupplierDiscountAdjustmentController::class, 'store'])->name('supplier-discount-adjustments.store');
    });

    Route::resource('invoices', InvoiceController::class)
        ->middleware('can:manage-invoices');
    Route::get('online-orders', [OnlineOrderController::class, 'index'])
        ->middleware('can:manage-invoices')
        ->name('online-orders.index');
    Route::get('online-orders/{onlineOrder}', [OnlineOrderController::class, 'show'])
        ->middleware('can:manage-invoices')
        ->name('online-orders.show');
    Route::patch('online-orders/{onlineOrder}/status', [OnlineOrderController::class, 'updateStatus'])
        ->middleware('can:manage-invoices')
        ->name('online-orders.status');

    Route::middleware('can:manage-invoices')->group(function () {
        Route::get('/daily-sales', [DailySaleController::class, 'index'])->name('daily-sales.index');
        Route::post('/daily-sales/start', [DailySaleController::class, 'start'])->name('daily-sales.start');
    });

    /*
    |--------------------------------------------------------------------------
    | BOOK SUBCATEGORIES
    |--------------------------------------------------------------------------
    */
    Route::resource('bookSubcategories', BookSubcategoryController::class)
        ->except(['show'])
        ->middleware('can:manage-books');
    Route::get('book-education', [BookEducationController::class, 'index'])
        ->middleware('can:manage-books')
        ->name('book-education.index');
    Route::post('book-education/schools', [BookEducationController::class, 'storeSchool'])
        ->middleware('can:manage-books')
        ->name('book-education.schools.store');
    Route::delete('book-education/schools/{school}', [BookEducationController::class, 'destroySchool'])
        ->middleware('can:manage-books')
        ->name('book-education.schools.destroy');
    Route::post('book-education/classes', [BookEducationController::class, 'storeClass'])
        ->middleware('can:manage-books')
        ->name('book-education.classes.store');
    Route::delete('book-education/classes/{bookClass}', [BookEducationController::class, 'destroyClass'])
        ->middleware('can:manage-books')
        ->name('book-education.classes.destroy');

    Route::get('book-lists', [\App\Http\Controllers\BookListController::class, 'index'])
        ->middleware('can:manage-books')
        ->name('book-lists.index');
    Route::post('book-lists', [\App\Http\Controllers\BookListController::class, 'store'])
        ->middleware('can:manage-books')
        ->name('book-lists.store');
    Route::get('book-lists/{bookList}/print', [\App\Http\Controllers\BookListController::class, 'print'])
        ->middleware('can:manage-books')
        ->name('book-lists.print');
    Route::get('book-lists/{bookList}/items', [\App\Http\Controllers\BookListController::class, 'items'])
        ->middleware('can:manage-invoices')
        ->name('book-lists.items');
    Route::put('book-lists/{bookList}', [\App\Http\Controllers\BookListController::class, 'update'])
        ->middleware('can:manage-books')
        ->name('book-lists.update');
    Route::delete('book-lists/{bookList}', [\App\Http\Controllers\BookListController::class, 'destroy'])
        ->middleware('can:manage-books')
        ->name('book-lists.destroy');

    /*
    |--------------------------------------------------------------------------
    | STATIONERY SUBCATEGORIES
    |--------------------------------------------------------------------------
    */
    Route::resource('stationery-subcategories', StationerySubcategoryController::class)
        ->except(['show'])
        ->middleware('can:manage-stationery');

    /*
    |--------------------------------------------------------------------------
    | CUSTOMERS / SUPPLIERS
    |--------------------------------------------------------------------------
    */
    Route::resource('customers', CustomerController::class)
        ->middleware('can:manage-customers');

    Route::resource('suppliers', SupplierController::class)
        ->middleware('can:manage-suppliers');

    Route::middleware(['can:manage-partners', EnsureBusinessPartnersReady::class])->group(function () {
        Route::get('partners/associate', [PartnerController::class, 'association'])->name('partners.association');
        Route::post('partners/associate', [PartnerController::class, 'associate'])->name('partners.associate');
        Route::delete('partners/{partner}/links/{role}', [PartnerController::class, 'unlink'])->name('partners.unlink');
        Route::resource('partners', PartnerController::class)->except(['destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | USERS (ADMIN)
    |--------------------------------------------------------------------------
    */
    Route::resource('users', UserController::class)
        ->except(['show'])
        ->middleware('can:manage-users');

    /*
    |--------------------------------------------------------------------------
    | CASHBOX
    |--------------------------------------------------------------------------
    */
    Route::resource('cashbox', CashboxController::class)
        ->except(['show'])
        ->middleware('can:manage-cashbox');

    /*
    |--------------------------------------------------------------------------
    | CURRENCY
    |--------------------------------------------------------------------------
    */
    Route::prefix('currencies')
        ->middleware('can:manage-currency')
        ->group(function () {

            Route::get('/', [CurrencyController::class, 'index'])->name('currencies.index');
            Route::post('/', [CurrencyController::class, 'store'])->name('currencies.store');
            Route::post('/seed-defaults', [CurrencyController::class, 'seedDefaults'])->name('currencies.seed-defaults');

            Route::get('/{currency}/edit', [CurrencyController::class, 'edit'])->name('currencies.edit');

            Route::put('/{currency}', [CurrencyController::class, 'update'])->name('currencies.update');

        });

    /*
    |--------------------------------------------------------------------------
    | STOCK OVERVIEW
    |--------------------------------------------------------------------------
    */
    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');

    /*
    |--------------------------------------------------------------------------
    | STOCK PDF EXPORT
    |--------------------------------------------------------------------------
    */
    Route::get('/stocks/pdf/books', [StockController::class, 'exportBooksPdf'])->name('stocks.pdf.books');
    Route::get('/stocks/pdf/stationery', [StockController::class, 'exportStationeryPdf'])->name('stocks.pdf.stationery');
    Route::get('/stocks/pdf/all', [StockController::class, 'exportAllPdf'])->name('stocks.pdf.all');

    /*
    |--------------------------------------------------------------------------
    | PRINT ROUTES
    |--------------------------------------------------------------------------
    */
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/preview', [InvoiceController::class, 'preview'])->middleware('can:manage-invoices')->name('invoices.preview');
    Route::post('/invoices/{invoice}/direct-print', [InvoiceController::class, 'directPrint'])->name('invoices.direct-print');
    Route::get('/customers/{customer}/print', [CustomerController::class, 'print'])->name('customers.print');
    Route::get('/customers/{customer}/combined-invoices-print', [CustomerController::class, 'combinedInvoicesPrint'])->name('customers.combined-invoices-print');
    Route::post('/customers/{customer}/balance-adjustments', [CustomerController::class, 'storeBalanceAdjustment'])->middleware('can:manage-customers')->name('customers.balance-adjustments.store');
    Route::delete('/customers/{customer}/balance-adjustments/{adjustment}', [CustomerController::class, 'destroyBalanceAdjustment'])->middleware('can:manage-customers')->name('customers.balance-adjustments.destroy');
    Route::get('/suppliers/{supplier}/print', [SupplierController::class, 'print'])->name('suppliers.print');
    Route::get('/suppliers/{supplier}/combined-invoices-print', [SupplierController::class, 'combinedInvoicesPrint'])->name('suppliers.combined-invoices-print');
    Route::post('/suppliers/{supplier}/balance-adjustments', [SupplierController::class, 'storeBalanceAdjustment'])->middleware('can:manage-suppliers')->name('suppliers.balance-adjustments.store');
    Route::delete('/suppliers/{supplier}/balance-adjustments/{adjustment}', [SupplierController::class, 'destroyBalanceAdjustment'])->middleware('can:manage-suppliers')->name('suppliers.balance-adjustments.destroy');

    /*
    |--------------------------------------------------------------------------
    | PRODUCT SEARCH (AJAX)
    |--------------------------------------------------------------------------
    */
    Route::get('/products/search', [InvoiceController::class, 'searchProducts'])->name('products.search');

    Route::get('/stationeries/check-code/{code}', [StationeryController::class, 'checkCode']);
    Route::get('/books/check-code/{code}', function ($code) {
        return \App\Models\Book::where('code', $code)->first();
    });

    /*
    |--------------------------------------------------------------------------
    | PRICE HISTORY / COMPARISON
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth', 'can:manage-reports'])->group(function () {
        Route::get('/price-comparison', [ReportController::class, 'priceComparison'])->name('price.comparison');
        Route::post('/price-comparison/save', [ReportController::class, 'savePrices']);
        Route::get('/products/search', [InvoiceController::class, 'searchProducts']);

        // Print page for admin
        Route::get('/price-comparison/print', [ReportController::class, 'printPriceComparison'])
            ->name('price.comparison.print');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/product-price-history/{itemId}/{itemType}', [PriceComparisonController::class, 'priceHistory']);
        Route::get('/price-comparison/history/{itemId}/{itemType}', [PriceComparisonController::class, 'priceHistory'])->name('price-comparison.history');

        // Inventory listing
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

        // Store inventory
        Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::post('/inventory/supplier-delivery', [InventoryController::class, 'storeSupplierDelivery'])->name('inventory.store-supplier-delivery');
        Route::post('/inventory/import', [InventoryController::class, 'uploadImport'])->name('inventory.import');
        Route::post('/inventory/{session}/approve', [InventoryController::class, 'approveImport'])->name('inventory.approve');
        Route::delete('/inventory/{session}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
        Route::post('/inventory/delete-selected', [InventoryController::class, 'destroySelected'])->name('inventory.destroy-selected');
        Route::post('/inventory/delete-all', [InventoryController::class, 'destroyAll'])->name('inventory.destroy-all');

        // Search products
        Route::get('/inventory/search-products', [InventoryController::class, 'searchProducts']);
        Route::post('/inventory/create-missing-product', [InventoryController::class, 'createMissingProduct'])->name('inventory.create-missing-product');

        Route::get('/inventory/{session}', [\App\Http\Controllers\InventoryController::class, 'show'])->name('inventory.show');
        Route::get('/inventory/{session}/print', [InventoryController::class, 'print'])->name('inventory.print');
    });
    /*
    |--------------------------------------------------------------------------
    | REPORTS (ADMIN ONLY)
    |--------------------------------------------------------------------------
    */
    Route::prefix('reports')
        ->middleware('can:manage-reports')
        ->group(function () {

            Route::get('/', [ReportController::class, 'index'])->name('reports.index');

            Route::get('/stocks', [StockReportController::class, 'index'])->name('reports.stocks');
            Route::get('/stocks/print', [StockReportController::class, 'print'])->name('reports.stocks.print');
            Route::get('/stock-adjustments', [StockReportController::class, 'adjustment'])->name('reports.stock-adjustments');
            Route::post('/stock-adjustments', [StockReportController::class, 'prepareAdjustmentInvoice'])->name('reports.stock-adjustments.invoice');

            Route::get('/sales', [SalesReportController::class, 'index'])->name('reports.sales');
            Route::get('/sales/print', [SalesReportController::class, 'print'])->name('reports.sales.print');

            Route::get('/purchases', [PurchaseReportController::class, 'hub'])->name('reports.purchases');
            Route::get('/purchases/calculations', [SupplierReportController::class, 'index'])->name('reports.purchases.calculations');
            Route::get('/purchases/orders', [PurchaseReportController::class, 'orders'])->name('reports.purchases.orders');
            Route::post('/purchases/orders/print', [PurchaseReportController::class, 'print'])->name('reports.purchases.orders.print');

            Route::get('/suppliers', [SupplierReportController::class, 'index'])->name('reports.suppliers');
            Route::get('/suppliers/print', [SupplierReportController::class, 'print'])->name('reports.suppliers.print');

            Route::get('/customers', [CustomerReportController::class, 'index'])->name('reports.customers');
            Route::get('/customers/print', [CustomerReportController::class, 'print'])->name('reports.customers.print');

            Route::get('/financial', [FinancialReportController::class, 'index'])->name('reports.financial');
            Route::get('/financial/print', [FinancialReportController::class, 'print'])->name('reports.financial.print');

        });

    // AJAX route for invoice product search (optional duplicate, can remove if needed)
    Route::get('/invoices/products/search', [InvoiceController::class, 'searchProducts'])
        ->name('invoices.products.search');

});
