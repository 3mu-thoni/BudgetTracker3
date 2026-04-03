@extends('layouts.app')
@section('title', 'Reports & Analytics')

@section('content')

{{-- Period selector --}}
<form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-3 mb-6">
    <label class="text-sm font-medium text-slate-600">Period:</label>
    <input type="month" name="month" value="{{ $month }}"
           class="text-sm border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-violet-400">
    <button type="submit"
            class="px-4 py-2 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
            style="background: var(--brand)">
        Apply
    </button>
    <a href="{{ route('reports.export', ['month' => $month]) }}"
       class="ml-auto px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 border border-slate-200 hover:bg-slate-50 transition flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        Export CSV
    </a>
</form>

{{-- Summary stat row --}}
<div class="grid grid-cols-4 gap-4 mb-6">
    @php
        $statCards = [
            ['label' => 'Total Income',   'value' => 'KES ' . number_format($summary['income'], 2),           'color' => 'text-emerald-600'],
            ['label' => 'Total Expenses', 'value' => 'KES ' . number_format($summary['expense'], 2),          'color' => 'text-rose-600'],
            ['label' => 'Net Savings',    'value' => 'KES ' . number_format(abs($summary['balance']), 2),     'color' => $summary['balance'] >= 0 ? 'text-violet-600' : 'text-orange-600'],
            ['label' => 'Savings Rate',   'value' => $summary['savings_rate'] . '%',                          'color' => 'text-sky-600'],
        ];
    @endphp
    @foreach ($statCards as $s)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 text-center">
            <p class="text-xs text-slate-400 font-medium uppercase tracking-wide mb-1">{{ $s['label'] }}</p>
            <p class="font-display text-xl font-bold {{ $s['color'] }}">{{ $s['value'] }}</p>
        </div>
    @endforeach
</div>

{{-- Charts row --}}
<div class="grid grid-cols-2 gap-4 mb-6">

    {{-- Expenses by category (horizontal bar) --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <h2 class="font-semibold text-slate-800 mb-4">Expenses by Category</h2>
        @if ($categoryBreakdown->isEmpty())
            <p class="text-sm text-slate-400 text-center py-8">No expense data for this period.</p>
        @else
            <canvas id="catBarChart" height="220"></canvas>
        @endif
    </div>

    {{-- Income vs Expense (bar chart) --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <h2 class="font-semibold text-slate-800 mb-4">Daily Cash Flow</h2>
        <canvas id="cashflowChart" height="220"></canvas>
    </div>
</div>

{{-- Monthly comparison (last 6 months) --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 mb-6">
    <h2 class="font-semibold text-slate-800 mb-4">6-Month Overview</h2>
    <canvas id="monthlyChart" height="80"></canvas>
</div>

{{-- Top transactions table --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-semibold text-slate-800">Top Expenses this Period</h2>
    </div>
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 border-b border-slate-100">
                <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Title</th>
                <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Category</th>
                <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Date</th>
                <th class="text-right px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($topExpenses as $tx)
                <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition">
                    <td class="px-5 py-3 font-medium text-slate-800">{{ $tx->title }}</td>
                    <td class="px-5 py-3">
                        <span class="text-xs font-medium px-2.5 py-1 rounded-full"
                              style="background: {{ $tx->category->color }}20; color: {{ $tx->category->color }}">
                            {{ $tx->category->name }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-slate-500">{{ $tx->date->format('d M Y') }}</td>
                    <td class="px-5 py-3 text-right font-bold text-rose-600 tabular-nums">
                        KES {{ number_format($tx->amount, 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">No expenses found for this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const catData     = @json($categoryBreakdown);
const dailyData   = @json($dailyTotals);
const monthly6    = @json($monthly6);

Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.font.size   = 11;

/* Category horizontal bar */
if (catData.length > 0 && document.getElementById('catBarChart')) {
    new Chart(document.getElementById('catBarChart'), {
        type: 'bar',
        data: {
            labels: catData.map(c => c.category),
            datasets: [{
                data: catData.map(c => c.total),
                backgroundColor: catData.map(c => c.color + 'cc'),
                borderRadius: 6,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: '#f1f5f9' }, ticks: { callback: v => 'KES ' + v.toLocaleString() } },
                y: { grid: { display: false } },
            },
        },
    });
}

/* Daily cashflow bar chart */
new Chart(document.getElementById('cashflowChart'), {
    type: 'bar',
    data: {
        labels: dailyData.map(d => {
            const dt = new Date(d.date);
            return dt.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
        }),
        datasets: [
            { label: 'Income',   data: dailyData.map(d => d.income),  backgroundColor: '#34d39988', borderRadius: 4 },
            { label: 'Expenses', data: dailyData.map(d => d.expense), backgroundColor: '#fb718588', borderRadius: 4 },
        ],
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'top', labels: { boxWidth: 12, usePointStyle: true } } },
        scales: {
            x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
            y: { grid: { color: '#f1f5f9' }, ticks: { callback: v => 'KES ' + v.toLocaleString() } },
        },
    },
});

/* 6-month grouped bar */
new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: monthly6.map(m => m.label),
        datasets: [
            { label: 'Income',   data: monthly6.map(m => m.income),  backgroundColor: '#34d39988', borderRadius: 6 },
            { label: 'Expenses', data: monthly6.map(m => m.expense), backgroundColor: '#fb718588', borderRadius: 6 },
        ],
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top', labels: { boxWidth: 12, usePointStyle: true } } },
        scales: {
            x: { grid: { display: false } },
            y: { grid: { color: '#f1f5f9' }, ticks: { callback: v => 'KES ' + v.toLocaleString() } },
        },
    },
});
</script>
@endpush
