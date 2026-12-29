<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $ordersCount = $user->orders()->count();
        $recentOrders = $user->orders()->with('items')->latest()->take(5)->get();

        return view('account.dashboard', compact('user', 'ordersCount', 'recentOrders'));
    }

    public function orders()
    {
        $user = Auth::user();
        $orders = $user->orders()->with('items')->latest()->paginate(10);

        return view('account.orders', compact('user', 'orders'));
    }

    /** Save the customer's phone number and delivery address (used to fill in checkout). */
    public function updateDetails(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => ['nullable', 'string', \Illuminate\Validation\Rule::in(\App\Support\NigerianStates::names())],
        ]);

        Auth::user()->update($validated);

        return redirect()->route('account.dashboard')->with('success', 'Your details have been saved. They will be filled in for you at checkout.');
    }

    public function showOrder($orderNumber)
    {
        $user = Auth::user();
        $order = $user->orders()->with('items')->where('order_number', $orderNumber)->firstOrFail();

        return view('account.order_detail', compact('user', 'order'));
    }
}
