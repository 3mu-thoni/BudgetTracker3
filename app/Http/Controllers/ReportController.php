<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BudgetService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private BudgetService $service) {}

    public function index(Request $request)
    {
        $user  = $request->user();
        $month = $request->input('month', now()->format('Y-m'));

        $date  = Carbon::parse($month . '-01');
        $start = $date->copy()->startOfMonth()->toDateString();
        $end   = $date->copy()->endOfMonth()->toDateString();

        $summary           = $this->service->monthlySummary($user, $month);
        $categoryBreakdown = $this->service->expenseByCategory($user, $start, $end);
        $dailyTotals       = $this->service->dailyTotals($user, $date->daysInMonth);

        // Top 10 expenses for this period
        $topExpenses = Transaction::forUser($user->id)
            ->expense()
            ->forPeriod($start, $end)
            ->with('category')
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        // 6-month overview
        $monthly6 = collect(range(5, 0))->map(function (int $i) use ($user) {
            $m     = Carbon::now()->subMonths($i);
            $start = $m->copy()->startOfMonth()->toDateString();
            $end   = $m->copy()->endOfMonth()->toDateString();

            return [
                'label'   => $m->format('M Y'),
                'income'  => (float) Transaction::forUser($user->id)->income()->forPeriod($start, $end)->sum('amount'),
                'expense' => (float) Transaction::forUser($user->id)->expense()->forPeriod($start, $end)->sum('amount'),
            ];
        });

        return view('reports.index', compact(
            'summary', 'categoryBreakdown', 'dailyTotals',
            'topExpenses', 'monthly6', 'month'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $user  = $request->user();
        $month = $request->input('month', now()->format('Y-m'));
        $date  = Carbon::parse($month . '-01');
        $start = $date->copy()->startOfMonth()->toDateString();
        $end   = $date->copy()->endOfMonth()->toDateString();

        $transactions = Transaction::forUser($user->id)
            ->forPeriod($start, $end)
            ->with('category')
            ->orderBy('date')
            ->get();

        $filename = 'transactions-' . $month . '.csv';

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Title', 'Category', 'Type', 'Amount', 'Notes']);

            foreach ($transactions as $tx) {
                fputcsv($handle, [
                    $tx->date->format('Y-m-d'),
                    $tx->title,
                    $tx->category->name,
                    $tx->type,
                    number_format($tx->amount, 2),
                    $tx->notes ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
