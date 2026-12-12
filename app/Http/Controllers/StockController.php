<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Stationery;
use App\Models\BookSubcategory;
use App\Models\StationerySubcategory;
use Barryvdh\DomPDF\Facade\Pdf;

class StockController extends Controller
{
    /**
     * Show stock overview page.
     */
    public function index(Request $request)
    {
        // ----------- BOOKS -----------
        $bookQuery = Book::with('subcategory');

        if ($request->book_search) {
            $bookQuery->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->book_search . '%')
                  ->orWhere('code', 'like', '%' . $request->book_search . '%');
            });
        }

        if ($request->book_subcategory) {
            $bookQuery->where('book_subcategory_id', $request->book_subcategory);
        }

        $books = $bookQuery->orderBy('title')->paginate(100, ['*'], 'books_page')->withQueryString();
        $bookSubcategories = BookSubcategory::all();

        // ----------- STATIONERIES -----------
        $stQuery = Stationery::with('subcategory');

        if ($request->st_search) {
            $stQuery->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->st_search . '%')
                  ->orWhere('code', 'like', '%' . $request->st_search . '%');
            });
        }

        if ($request->st_subcategory) {
            $stQuery->where('stationery_subcategory_id', $request->st_subcategory);
        }

        $stationeries = $stQuery->orderBy('name')->paginate(100, ['*'], 'stationery_page')->withQueryString();
        $stSubcategories = StationerySubcategory::all();

        return view('stocks.index', compact(
            'books', 'stationeries', 'bookSubcategories', 'stSubcategories'
        ));
    }

    /**
     * Export Books only PDF
     */
    public function exportBooksPdf(Request $request)
    {
        $bookQuery = Book::with('subcategory');

        if ($request->book_search) {
            $bookQuery->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->book_search . '%')
                  ->orWhere('code', 'like', '%' . $request->book_search . '%');
            });
        }

        if ($request->book_subcategory) {
            $bookQuery->where('book_subcategory_id', $request->book_subcategory);
        }

        $books = $bookQuery->get();

        $pdf = Pdf::loadView('stocks.pdf_books', compact('books'));
        return $pdf->download('books_stock_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export Stationery only PDF
     */
    public function exportStationeryPdf(Request $request)
    {
        $stQuery = Stationery::with('subcategory');

        if ($request->st_search) {
            $stQuery->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->st_search . '%')
                  ->orWhere('code', 'like', '%' . $request->st_search . '%');
            });
        }

        if ($request->st_subcategory) {
            $stQuery->where('stationery_subcategory_id', $request->st_subcategory);
        }

        $stationeries = $stQuery->get();

        $pdf = Pdf::loadView('stocks.pdf_stationery', compact('stationeries'));
        return $pdf->download('stationery_stock_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export Both Books & Stationery PDF
     */
    public function exportAllPdf(Request $request)
    {
        // Books
        $bookQuery = Book::with('subcategory');
        if ($request->book_search) {
            $bookQuery->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->book_search . '%')
                  ->orWhere('code', 'like', '%' . $request->book_search . '%');
            });
        }
        if ($request->book_subcategory) {
            $bookQuery->where('book_subcategory_id', $request->book_subcategory);
        }
        $books = $bookQuery->get();

        // Stationery
        $stQuery = Stationery::with('subcategory');
        if ($request->st_search) {
            $stQuery->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->st_search . '%')
                  ->orWhere('code', 'like', '%' . $request->st_search . '%');
            });
        }
        if ($request->st_subcategory) {
            $stQuery->where('stationery_subcategory_id', $request->st_subcategory);
        }
        $stationeries = $stQuery->get();

        $pdf = Pdf::loadView('stocks.pdf_all', compact('books', 'stationeries'));
        return $pdf->download('stock_overview_' . date('Y-m-d') . '.pdf');
    }
}
