<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BudgetService
{
    /**
     * Dashboard summary: totals, balance, trend for current month.
     */
    public function monthlySummary(User $user, ?string $month = null): array
    {
        $date  = $month ? Carbon::parse($month) : Carbon::now();
        $start = $date->copy()->startOfMonth()->toDateString();
        $end   = $date->copy()->endOfMonth()->toDateString();

        $income  = (float) Transaction::where('user_id', $user->id)
    ->where('type', 'income')
    ->whereBetween('date', [$start, $end])
    ->sum('amount');

$expense = (float) Transaction::where('user_id', $user->id)
    ->where('type', 'expense')
    ->whereBetween('date', [$start, $end])
    ->sum('amount');

        // Previous month for trend
        $prevStart = $date->copy()->subMonth()->startOfMonth()->toDateString();
        $prevEnd   = $date->copy()->subMonth()->endOfMonth()->toDateString();
       $prevExpense = (float) Transaction::where('user_id', $user->id)
    ->where('type', 'expense')
    ->whereBetween('date', [$prevStart, $prevEnd])
    ->sum('amount');

        return [
            'income'         => $income,
            'expense'        => $expense,
            'balance'        => $income - $expense,
            'savings_rate'   => $income > 0 ? round((($income - $expense) / $income) * 100, 1) : 0,
            'expense_trend'  => $prevExpense > 0 ? round((($expense - $prevExpense) / $prevExpense) * 100, 1) : 0,
            'period_label'   => $date->format('F Y'),
        ];
    }

    /**
     * Monthly expense grouped by category (for pie/bar chart).
     */
    public function expenseByCategory(User $user, string $start, string $end): Collection
    {
        return Transaction::forUser($user->id)
            ->expense()
            ->forPeriod($start, $end)
            ->with('category')
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category->name,
                'color'    => $row->category->color,
                'icon'     => $row->category->icon,
                'total'    => (float) $row->total,
            ])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Daily totals for the past N days (sparkline / line chart).
     */
    public function dailyTotals(User $user, int $days = 30): Collection
    {
        $start = Carbon::now()->subDays($days - 1)->toDateString();
        $end   = Carbon::now()->toDateString();

        $rows = Transaction::forUser($user->id)
            ->forPeriod($start, $end)
            ->selectRaw('date, type, SUM(amount) as total')
            ->groupBy('date', 'type')
            ->orderBy('date')
            ->get()
            ->groupBy('date');

        // Fill every day, including zero-spend days
        $result = [];
        $cursor = Carbon::parse($start);
        while ($cursor->toDateString() <= $end) {
            $key  = $cursor->toDateString();
            $day  = $rows->get($key, collect());
            $result[] = [
                'date'    => $key,
                'income'  => (float) $day->where('type', 'income')->sum('total'),
                'expense' => (float) $day->where('type', 'expense')->sum('total'),
            ];
            $cursor->addDay();
        }

        return collect($result);
    }

    /**
     * Last N transactions for the dashboard feed.
     */
    public function recentTransactions(User $user, int $limit = 8): Collection
    {
        return Transaction::forUser($user->id)
            ->with('category')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
