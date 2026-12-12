<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\StationerySubcategory;

class StationerySubcategoryController extends Controller
{
    public function index()
    {
        $subcategories = StationerySubcategory::latest()->get();
        return view('stationery-subcategories.index', compact('subcategories'));
    }

    public function create()
    {
        return view('stationery-subcategories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:stationery_subcategories,name'
        ]);

        StationerySubcategory::create([
            'name' => $request->name
        ]);

        return redirect()->route('stationery-subcategories.index')
            ->with('success', 'Subcategory added successfully.');
    }

    public function edit(StationerySubcategory $stationery_subcategory)
    {
        return view('stationery-subcategories.edit', ['subcategory' => $stationery_subcategory]);
    }

    public function update(Request $request, StationerySubcategory $stationery_subcategory)
    {
        $request->validate([
            'name' => 'required|unique:stationery_subcategories,name,' . $stationery_subcategory->id
        ]);

        $stationery_subcategory->update(['name' => $request->name]);

        return redirect()->route('stationery-subcategories.index')
            ->with('success', 'Subcategory updated successfully.');
    }

    public function destroy(StationerySubcategory $stationery_subcategory)
    {
        if ($stationery_subcategory->stationeries()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete. Subcategory has stationeries.');
        }

        $stationery_subcategory->delete();
        return redirect()->route('stationery-subcategories.index')
            ->with('success', 'Subcategory deleted successfully.');
    }
}
