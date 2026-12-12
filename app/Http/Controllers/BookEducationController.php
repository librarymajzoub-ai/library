<?php

namespace App\Http\Controllers;

use App\Models\BookClass;
use App\Models\BookSchool;
use Illuminate\Http\Request;

class BookEducationController extends Controller
{
    public function index()
    {
        return view('book-education.index', [
            'schools' => BookSchool::query()->orderBy('name')->get(),
            'classes' => BookClass::query()->orderBy('name')->get(),
        ]);
    }

    public function storeSchool(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:book_schools,name']);
        BookSchool::create(['name' => trim($data['name'])]);

        return back()->with('success', 'School added.');
    }

    public function storeClass(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:book_classes,name']);
        BookClass::create(['name' => trim($data['name'])]);

        return back()->with('success', 'Class added.');
    }

    public function destroySchool(BookSchool $school)
    {
        $school->delete();

        return back()->with('success', 'School removed from the selection list.');
    }

    public function destroyClass(BookClass $bookClass)
    {
        $bookClass->delete();

        return back()->with('success', 'Class removed from the selection list.');
    }
}
