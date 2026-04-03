<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\BudgetService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private BudgetService $service) {}

    public function __invoke(Request $request)
    {
        $user    = $request->user();
        $summary = $this->service->monthlySummary($user);

        $start = Carbon::now()->startOfMonth()->toDateString();
        $end   = Carbon::now()->endOfMonth()->toDateString();

        $categoryBreakdown = $this->service->expenseByCategory($user, $start, $end);
        $dailyTotals       = $this->service->dailyTotals($user, 30);
        $recentTransactions = $this->service->recentTransactions($user);

        $budgets = Budget::where('user_id', $user->id)
            ->where('is_active', true)
            ->with('category')
            ->get()
            ->map(fn (Budget $b) => [
                'id'          => $b->id,
                'category'    => $b->category->name,
                'color'       => $b->category->color,
                'icon'        => $b->category->icon,
                'limit'       => $b->limit_amount,
                'spent'       => $b->spent_amount,
                'remaining'   => $b->remaining,
                'percent'     => $b->percent_used,
                'status'      => $b->status,
                'period'      => $b->period,
            ]);

        return view('dashboard', compact(
            'summary',
            'categoryBreakdown',
            'dailyTotals',
            'recentTransactions',
            'budgets',
        ));
    }
}
