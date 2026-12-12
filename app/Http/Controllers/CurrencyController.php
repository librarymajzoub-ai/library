<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Currency;

class CurrencyController extends Controller
{
    public function index()
    {
        $currencies = Currency::orderBy('name')->get();

        return view('currencies.index', compact('currencies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:10|unique:currencies,name',
            'rate_to_lbp' => 'required|numeric|min:0',
        ]);

        Currency::create([
            'name' => strtoupper(trim($validated['name'])),
            'rate_to_lbp' => $validated['rate_to_lbp'],
        ]);

        return redirect()
            ->route('currencies.index')
            ->with('success', 'Currency created successfully.');
    }

    public function seedDefaults()
    {
        Currency::updateOrCreate(['name' => 'LBP'], ['rate_to_lbp' => 1]);
        Currency::updateOrCreate(['name' => 'USD'], ['rate_to_lbp' => 90000]);

        return redirect()
            ->route('currencies.index')
            ->with('success', 'Default currencies are ready to manage.');
    }

    public function edit(Currency $currency)
    {
        return view('currencies.edit', compact('currency'));
    }

    public function update(Request $request, Currency $currency)
    {
        $request->validate([
            'rate_to_lbp' => 'required|numeric|min:0',
        ]);

        $currency->rate_to_lbp = $request->rate_to_lbp;
        $currency->save();

        return redirect()->route('currencies.index')->with('success', 'Currency rate updated successfully.');
    }
}
