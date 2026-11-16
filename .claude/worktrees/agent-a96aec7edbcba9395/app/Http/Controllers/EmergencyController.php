<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmergencyController extends Controller
{
    public function reset(Request $request)
    {
        // Validate password
        $request->validate([
            'password' => 'required',
        ]);

        $user = Auth::user();

        // Check if password matches
        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors([
                'password' => 'Password is incorrect.'
            ])->with('error', 'Password verification failed.');
        }

        // Begin transaction
        DB::beginTransaction();
        try {
            // Delete all transactional data (respecting foreign keys)
            DB::table('payments')->delete();
            DB::table('sales_return_items')->delete();
            DB::table('sales_returns')->delete();
            DB::table('sales_quote_items')->delete();
            DB::table('sales_quotes')->delete();
            DB::table('sale_items')->delete();
            DB::table('sales')->delete();
            DB::table('purchase_order_items')->delete();
            DB::table('purchase_orders')->delete();
            DB::table('stock_adjustment_items')->delete();
            DB::table('stock_adjustments')->delete();
            DB::table('stock_movements')->delete();
            DB::table('stock_lots')->delete();
            DB::table('expense_categories')->delete();
            DB::table('expenses')->delete();
            DB::table('e_invoices')->delete();
            DB::table('audit_logs')->delete();
            
            // Delete master data
            DB::table('products')->delete();
            DB::table('product_categories')->delete();
            DB::table('customers')->delete();
            DB::table('suppliers')->delete();
            DB::table('warehouses')->delete();
            DB::table('payment_methods')->delete();

            DB::commit();

            return redirect()->route('dashboard')->with('success', '🚨 Emergency reset completed. All data has been deleted.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Emergency reset failed: ' . $e->getMessage());
        }
    }
}