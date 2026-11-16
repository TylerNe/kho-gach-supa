<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');
        
        $customers = Customer::query()
            ->when($search, fn($q) => $q->search($search))
            ->withCount('sales')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('customers.index', compact('customers', 'search'));
    }

    public function show(Customer $customer): View
    {
        // Load sales with items and payments
        $sales = $customer->sales()
            ->with(['items.product', 'payments'])
            ->orderBy('sold_at', 'desc')
            ->paginate(15);

        // Calculate statistics
        $stats = [
            'total_sales' => $customer->sales()->count(),
            'total_revenue' => $customer->sales()->sum('total'),
            'total_paid' => $customer->sales()->sum('paid_amount'),
            'total_balance' => $customer->sales()->sum('balance'),
            'completed_sales' => $customer->sales()->where('status', 'completed')->count(),
        ];

        return view('customers.show', compact('customer', 'sales', 'stats'));
    }
}
