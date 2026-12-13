<?php

namespace App\Http\Controllers;

use App\Models\OnlineOrder;
use Illuminate\Http\Request;

class OnlineOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');
        $orders = OnlineOrder::query()
            ->withCount('items')
            ->when(in_array($status, ['pending', 'confirmed', 'cancelled'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('online-orders.index', compact('orders', 'status'));
    }

    public function show(OnlineOrder $onlineOrder)
    {
        return view('online-orders.show', ['order' => $onlineOrder->load('items')]);
    }

    public function updateStatus(Request $request, OnlineOrder $onlineOrder)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,confirmed,cancelled']]);
        $onlineOrder->update(['status' => $data['status']]);

        return back()->with('success', 'Online order status updated.');
    }
}
