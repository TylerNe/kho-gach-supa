<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Models\Payment;
use App\Models\ReportPasscode;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        // Check if passcode is verified in session
        if (!$request->session()->has('report_access_granted')) {
            return view('reports.passcode');
        }
        $period = $request->input('period', 'month');
        $start = $request->input('start');
        $end = $request->input('end');

        [$startDate, $endDate] = $this->getDateRange($period, $start, $end);

        $sales = Sale::whereIn('status', SaleStatus::effective())
            ->whereBetween('sold_at', [$startDate, $endDate])
            ->get();

        $salesCount = $sales->count();
        $salesTotal = $sales->sum('total');
        $salesSubtotal = $sales->sum('subtotal');
        $salesDiscount = $sales->sum('discount_amount');
        $salesPaid = $sales->sum('paid_amount');
        $salesBalance = $sales->sum('balance');
        $salesCost = $sales->sum('cogs_amount');
        $grossProfit = Money::sub((string)$salesSubtotal, (string)$salesCost);
        $profitMargin = Money::isZero((string)$salesSubtotal) ? '0' : Money::mul(Money::div($grossProfit, (string)$salesSubtotal, 6), '100', 2);

        $paymentsIn = Payment::valid()
            ->where('direction', 'in')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('amount');

        $paymentsOut = Payment::valid()
            ->where('direction', 'out')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('amount');

        $netCashFlow = Money::sub((string)$paymentsIn, (string)$paymentsOut);

        $topProducts = SaleItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(line_total) as total_revenue'))
            ->whereHas('sale', function($q) use ($startDate, $endDate) {
                $q->whereIn('status', SaleStatus::effective())
                    ->whereBetween('sold_at', [$startDate, $endDate]);
            })
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        $chartData = $this->getChartData($startDate, $endDate, $period);

        return view('reports.index', compact(
            'period',
            'startDate',
            'endDate',
            'salesCount',
            'salesTotal',
            'salesSubtotal',
            'salesDiscount',
            'salesPaid',
            'salesBalance',
            'salesCost',
            'grossProfit',
            'profitMargin',
            'paymentsIn',
            'paymentsOut',
            'netCashFlow',
            'topProducts',
            'chartData'
        ));
    }

    private function getDateRange(string $period, ?string $start, ?string $end): array
    {
        $now = Carbon::now();

        return match($period) {
            'week' => [
                $now->copy()->startOfWeek(),
                $now->copy()->endOfWeek()
            ],
            'month' => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth()
            ],
            'year' => [
                $now->copy()->startOfYear(),
                $now->copy()->endOfYear()
            ],
            'custom' => [
                $start ? Carbon::parse($start)->startOfDay() : $now->copy()->startOfMonth(),
                $end ? Carbon::parse($end)->endOfDay() : $now->copy()->endOfMonth()
            ],
            default => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth()
            ]
        };
    }

    private function getChartData(Carbon $start, Carbon $end, string $period): array
    {
        $groupBy = match($period) {
            'week' => 'DATE(sold_at)',
            'month' => 'DATE(sold_at)',
            'year' => 'DATE_FORMAT(sold_at, "%Y-%m")',
            'custom' => $start->diffInDays($end) <= 31 ? 'DATE(sold_at)' : 'DATE_FORMAT(sold_at, "%Y-%m")',
            default => 'DATE(sold_at)'
        };

        $data = Sale::whereIn('status', SaleStatus::effective())
            ->whereBetween('sold_at', [$start, $end])
            ->select(
                DB::raw("{$groupBy} as period"),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as total'),
                DB::raw('SUM(paid_amount) as paid')
            )
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return [
            'labels' => $data->pluck('period')->toArray(),
            'sales' => $data->pluck('total')->toArray(),
            'payments' => $data->pluck('paid')->toArray(),
            'count' => $data->pluck('count')->toArray(),
        ];
    }

    /**
     * Show passcode entry form
     */
    public function showPasscode(): View
    {
        return view('reports.passcode');
    }

    /**
     * Verify passcode and grant access
     */
    public function verifyPasscode(Request $request)
    {
        $request->validate([
            'passcode' => 'required|string|size:6',
        ]);

        if (ReportPasscode::verify($request->passcode)) {
            $request->session()->put('report_access_granted', true);
            return response()->json(['success' => true]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Mã PIN không đúng'
        ], 403);
    }

    /**
     * Lock/logout from reports
     */
    public function lock(Request $request)
    {
        $request->session()->forget('report_access_granted');
        return redirect()->route('reports.passcode');
    }
}