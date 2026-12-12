<?php

namespace App\Http\Controllers;

use App\Models\BookSubcategory;
use Illuminate\Http\Request;

class BookSubcategoryController extends Controller
{
    // List all subcategories
    public function index()
    {
        $subcategories = BookSubcategory::latest()->get();
        return view('bookSubcategories.index', compact('subcategories'));
    }

    // Show create form
    public function create()
    {
        return view('bookSubcategories.create');
    }

    // Store new subcategory
    public function store(Request $request)
{
    $request->validate([
        'name' => 'required|unique:book_subcategories,name'
    ]);

    $subcategory = BookSubcategory::create([
        'name' => $request->name
    ]);

    if ($request->ajax()) {
        return response()->json([
            'id' => $subcategory->id,
            'name' => $subcategory->name
        ]);
    }

    return redirect()->route('bookSubcategories.index')
        ->with('success', 'Subcategory created successfully');
}

public function destroy(BookSubcategory $bookSubcategory, Request $request)
{
    if ($bookSubcategory->books()->exists()) {
        if ($request->ajax()) {
            return response()->json(['error' => 'Cannot delete. Subcategory has books.'], 400);
        }
        return redirect()->back()->with('error', 'Cannot delete. Subcategory has books.');
    }

    $bookSubcategory->delete();

    if ($request->ajax()) {
        return response()->json(['success' => true]);
    }

    return redirect()->route('bookSubcategories.index')
        ->with('success', 'Subcategory deleted successfully');
}


    // Show edit form
    public function edit(BookSubcategory $bookSubcategory)
    {
        return view('bookSubcategories.edit', compact('bookSubcategory'));
    }

    // Update subcategory
    public function update(Request $request, BookSubcategory $bookSubcategory)
    {
        $request->validate([
            'name' => 'required|unique:book_subcategories,name,' . $bookSubcategory->id
        ]);

        $bookSubcategory->update([
            'name' => $request->name
        ]);

        return redirect()->route('bookSubcategories.index')
            ->with('success', 'Subcategory updated successfully');
    }


}
